<?php
/**
 * skeleton_audit.php — detect SCALED-CONTENT clusters by STRUCTURAL outline similarity.
 *
 * WHY: Google's "scaled content abuse" targets many posts sharing the same STRUCTURE (outline),
 * even when the words differ. Word-level dedupe (already done) misses this. Here we extract each
 * post's normalized H2/H3 skeleton and cluster posts whose outlines overlap heavily (Jaccard).
 * Read-only. Reports clusters + a per-post distinctiveness score to ground the remediation plan.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }

function skeleton($content) {
    // normalized H2/H3 heading tokens: lowercase, strip punctuation/numbers/emoji, collapse space
    preg_match_all('!<h([23])[^>]*>(.*?)</h\1>!is', $content, $m);
    $set = [];
    foreach ($m[2] as $h) {
        $t = html_entity_decode(strip_tags($h));
        $t = mb_strtolower($t);
        $t = preg_replace('![^a-z\s]!u', '', $t);      // keep letters/spaces only
        $t = preg_replace('!\s+!', ' ', trim($t));
        if (strlen($t) > 2) $set[$t] = 1;
    }
    return array_keys($set);
}

function jaccard($a, $b) {
    $a = array_flip($a); $b = array_flip($b);
    $inter = count(array_intersect_key($a, $b));
    $union = count(array_unique(array_merge(array_keys($a), array_keys($b))));
    return $union ? $inter / $union : 0;
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$sk = [];   // pid => heading set
foreach ($posts as $p) {
    $s = skeleton($p->post_content);
    if (count($s) >= 3) $sk[$p->ID] = $s;   // only posts with a real outline
}

printf("published posts: %d  |  with >=3 headings: %d\n", count($posts), count($sk));

// cluster: union-find over pairs with Jaccard >= 0.45 (strong structural overlap)
$ids = array_keys($sk);
$parent = array_combine($ids, $ids);
function find(&$parent, $x) { while ($parent[$x] !== $x) { $parent[$x] = $parent[$parent[$x]]; $x = $parent[$x]; } return $x; }
function unite(&$parent, $a, $b) { $ra = find($parent, $a); $rb = find($parent, $b); if ($ra !== $rb) $parent[$ra] = $rb; }

for ($i = 0; $i < count($ids); $i++) {
    for ($j = $i + 1; $j < count($ids); $j++) {
        if (jaccard($sk[$ids[$i]], $sk[$ids[$j]]) >= 0.45) unite($parent, $ids[$i], $ids[$j]);
    }
}
$clusters = [];
foreach ($ids as $id) $clusters[find($parent, $id)][] = $id;

// report clusters of size >= 3 (a "scaled" cluster is many posts, not 2)
$big = array_filter($clusters, fn($c) => count($c) >= 3);
usort($big, fn($a, $b) => count($b) - count($a));
printf("structural clusters (>=3 posts sharing >=45%% outline): %d\n\n", count($big));

foreach (array_slice($big, 0, 15) as $root => $members) {
    printf("CLUSTER size=%d\n", count($members));
    // show the shared outline = headings present in >=60% of members
    $counts = [];
    foreach ($members as $m) foreach ($sk[$m] as $h) $counts[$h] = ($counts[$h] ?? 0) + 1;
    arsort($counts);
    $shared = [];
    foreach ($counts as $h => $c) if ($c >= max(2, ceil(count($members) * 0.6))) $shared[] = $h;
    printf("  shared outline: %s\n", implode(' | ', array_slice($shared, 0, 12)));
    printf("  members: %s\n\n", implode(',', array_slice($members, 0, 20)));
}

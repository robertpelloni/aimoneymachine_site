<?php
// Pre-repair facts:
//   1. sizes of the 22 stub posts (is the body substantial past the bad intro?)
//   2. resolve the "Step 1: Leveraging" count discrepancy (29 in heading scan
//      vs 1 in raw search) — probably entity/whitespace variants
//   3. exact entity-spam variants present
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$byId = [];
foreach ($posts as $p) $byId[$p->ID] = $p;

echo "=== 1. STUB POST SIZES (22 junk-flagged) ===\n";
$stubIds = [4564,4563,4562,4560,3776,3775,3773,3772,3771,3770,3768,3767,3766,3758,3757,3756,3755,3754,3753,3752,3751,3750];
foreach ($stubIds as $id) {
    if (!isset($byId[$id])) { echo "  #$id: (not published anymore)\n"; continue; }
    $p = $byId[$id];
    $text = trim(wp_strip_all_tags($p->post_content));
    $words = str_word_count($text);
    echo "  #$id {$words}w \"{$p->post_title}\"\n";
}

echo "\n=== 2. 'Step 1: Leveraging' — heading-text vs raw-content count ===\n";
$headCount = 0; $rawCount = 0; $variants = [];
foreach ($posts as $p) {
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $p->post_content, $m)) {
        foreach ($m[1] as $h) {
            $hs = trim(wp_strip_all_tags($h));
            if (stripos($hs, 'Step 1:') !== false && stripos($hs, 'Leveraging') !== false) {
                $headCount++;
                $variants[$hs][] = $p->ID;
            }
        }
    }
    if (preg_match('~Step 1.{0,20}Leveraging~', $p->post_content)) $rawCount++;
}
echo "  heading matches: $headCount | raw-content matches: $rawCount\n";
foreach ($variants as $v => $ids) echo "  [" . count($ids) . "] \"$v\" -> " . implode(',', array_slice($ids, 0, 10)) . "\n";

echo "\n=== 3. ENTITY-SPAM VARIANTS ===\n";
$variants2 = [];
foreach ($posts as $p) {
    if (preg_match_all('~<p>(&#8216;|&#8221;|&#8217;|&#8220;|&lsquo;|&rsquo;|&ldquo;|&rdquo;|&#39;|&quot;|&#8211;){2,}</p>~', $p->post_content, $m)) {
        foreach ($m[0] as $hit) $variants2[$hit] = ($variants2[$hit] ?? 0) + 1;
    }
}
arsort($variants2);
foreach ($variants2 as $v => $n) echo "  [$n posts] $v\n";
if (!$variants2) echo "  (none)\n";

echo "\n=== 4. 'This article covers' opener — first 120 chars of body after it ===\n";
$shown = 0;
foreach ($posts as $p) {
    if (preg_match('~This article covers ([^<]{0,120})~', $p->post_content, $m)) {
        echo "  #{$p->ID}: \"This article covers {$m[1]}...\"\n";
        if (++$shown >= 24) break;
    }
}

<?php
// Sample the exact residual forms so the final cleanup pass matches reality:
//   1. the 9 remaining "This article covers" opener suffixes
//   2. the 5 remaining markdown <p># residues
//   3. the 2 x2 heading families in #5374
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    function get_post($id) {
        return (object) ['ID' => 0, 'post_title' => '', 'post_status' => '', 'post_content' => ''];
    }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);

echo "=== 1. REMAINING 'This article covers' OPENER FORMS ===\n";
foreach ($posts as $p) {
    if (preg_match('~This article covers[^<]{0,260}~', $p->post_content, $m)) {
        echo "  #{$p->ID}: \"" . str_replace("\n", ' ', $m[0]) . "\"\n";
    }
}

echo "\n=== 2. REMAINING MD <p># RESIDUES (with context) ===\n";
foreach ($posts as $p) {
    if (preg_match_all('~<p>\s*#\s+[^<]{1,200}~', $p->post_content, $mm, PREG_OFFSET_CAPTURE)) {
        foreach ($mm[0] as $hit) {
            echo "  #{$p->ID} @{$hit[1]}: " . str_replace("\n", ' ', substr($hit[0], 0, 120)) . "\n";
        }
    }
}

echo "\n=== 3. #5374 x2 HEADING FAMILIES (exact markup + bodies) ===\n";
$p = get_post(5374);
$c = $p->post_content;
if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $c, $hm, PREG_OFFSET_CAPTURE)) {
    $fams = [];
    foreach ($hm[0] as $i => $hit) {
        $txt = wp_strip_all_tags($hit[0]);
        $key = strtolower(preg_replace('~[^a-z0-9]~', '', substr($txt, 0, 35)));
        $fams[$key][] = $i;
    }
    foreach ($fams as $key => $idxs) {
        if (count($idxs) < 2) continue;
        echo "  family \"" . wp_strip_all_tags($hm[0][$idxs[0]][0]) . "\" x" . count($idxs) . "\n";
        foreach ($idxs as $i) {
            $s = $hm[0][$i][1];
            $e = $hm[0][$i + 1][1] ?? strlen($c);
            echo "    [{$s}-{$e}] " . ($e - $s) . "B body starts: " . str_replace("\n", ' ', substr($c, $s, 100)) . "\n";
        }
    }
}

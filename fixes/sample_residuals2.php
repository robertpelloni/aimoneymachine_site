<?php
// Final residual sampling: exact forms of (a) inline spam-glyph runs in the 9
// stub posts, (b) <p># <tag> heading residue, (c) #1320's two odd paragraphs.
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);

echo "=== A. INLINE SPAM-GLYPH RUNS (2+ quote entities in a row, anywhere) ===\n";
$seen = 0;
foreach ($posts as $p) {
    if (preg_match_all('~(&#8216;|&#8221;|&#8217;|&#8220;){2,}~', $p->post_content, $m, PREG_OFFSET_CAPTURE)) {
        foreach (array_slice($m[0], 0, 2) as $hit) {
            $pos = $hit[1];
            echo "  #{$p->ID} @{$pos}: " . str_replace("\n", ' ', substr($p->post_content, max(0, $pos - 60), 160)) . "\n";
            if (++$seen >= 12) break 2;
        }
    }
}

echo "\n=== B. <p># <TAG> FORMS ===\n";
foreach ($posts as $p) {
    if (preg_match_all('~<p>\s*#\s+<[^>]+>[^<]{0,80}~', $p->post_content, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) {
            echo "  #{$p->ID} @{$hit[1]}: " . str_replace("\n", ' ', substr($hit[0], 0, 140)) . "\n";
        }
    }
}

echo "\n=== C. #1320 CONTEXT @43211 and @48182 ===\n";
foreach ($posts as $p) {
    if ($p->ID !== 1320) continue;
    echo "  [43211]: " . str_replace("\n", ' ', substr($p->post_content, 43100, 260)) . "\n\n";
    echo "  [48182]: " . str_replace("\n", ' ', substr($p->post_content, 48080, 300)) . "\n";
}

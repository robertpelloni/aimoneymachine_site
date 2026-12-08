<?php
// Structure analysis for the 3 reasoning-dump posts + byline markup check.
// Boundaries must be exact before surgical excision — we cut only leaked
// reasoning, never genuine article prose.
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    // Typed placeholder for analyzer null-safety; wp-load.php replaces at runtime.
    function get_post($id) {
        return (object) ['ID' => 0, 'post_title' => '', 'post_status' => '', 'post_content' => ''];
    }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
}

// 1. BYLINE markup — verify "AAI" typo and spacing
$p = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1])[0] ?? null;
if ($p) {
    echo "=== BYLINE MARKUP (first 500 chars of #{$p->ID}) ===\n";
    echo substr($p->post_content, 0, 500) . "\n\n";
}

// 2. #5374 heading map — where are the 29 duplicate headings?
foreach ([5374, 5157, 3753] as $id) {
    $p = get_post($id);
    if (!$p) { echo "=== #$id: not found ===\n"; continue; }
    $c = $p->post_content;
    echo "=== #{$id} \"{$p->post_title}\" — " . strlen($c) . "B, status {$p->post_status} ===\n";
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        echo "  h2 count: " . count($m[0]) . "\n";
        $seen = [];
        foreach ($m[0] as $i => $hit) {
            $txt = trim(wp_strip_all_tags($hit[0]));
            $key = mb_substr($txt, 0, 55);
            $seen[$key] = ($seen[$key] ?? 0) + 1;
        }
        foreach ($seen as $k => $n) if ($n > 1) echo "    x$n \"$k\"\n";
    }
    // reasoning-dump markers with offsets
    $markers = ['Self-Correction', "Let's re-read", 'Wait, if', 'Standard strategy', 'Word count estimation',
                "Let's write compelling", 'Chunk 3', 'chunk #3', 'Let\'s structure', 'Drafting the HTML',
                'Restriction: "Just output', 'Analyze the Target Audience'];
    foreach ($markers as $mk) {
        if (preg_match_all('~' . preg_quote($mk, '~') . '~i', $c, $mm, PREG_OFFSET_CAPTURE)) {
            foreach ($mm[0] as $hit) echo "    MARKER \"$mk\" @ {$hit[1]}\n";
        }
    }
    echo "\n";
}

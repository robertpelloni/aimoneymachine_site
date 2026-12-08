<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== FIND PROTOCOL-RELATIVE HOMEPAGE LINKS ===\n\n";

// The rendered page shows href="//aimoneymachine.site" (protocol-relative,
// double slash) with empty text. Locate every stored occurrence so it can be
// normalized to a clean root-relative "/".

$targets = [
    'posts'    => "SELECT ID, post_type, post_content FROM {$w->posts} WHERE post_content LIKE '%//aimoneymachine.site%'",
    'meta'     => "SELECT meta_id AS ID, meta_key AS post_type, meta_value AS post_content FROM {$w->postmeta} WHERE meta_value LIKE '%//aimoneymachine.site%'",
    'options'  => "SELECT option_id AS ID, option_name AS post_type, option_value AS post_content FROM {$w->options} WHERE option_value LIKE '%//aimoneymachine.site%'",
];

foreach ($targets as $label => $sql) {
    $rows = $w->get_results($sql);
    echo "$label: " . count($rows) . " rows\n";
    foreach ($rows as $r) {
        // Show a short context window around the match.
        $pos = strpos($r->post_content, '//aimoneymachine.site');
        if ($pos === false) continue;
        $start = max(0, $pos - 60);
        $snippet = substr($r->post_content, $start, 140);
        $snippet = str_replace(["\n", "\r"], ' ', $snippet);
        echo "  [" . $r->post_type . " #" . $r->ID . "] ..." . $snippet . "...\n";
    }
}

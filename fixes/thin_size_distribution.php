<?php
// Size distribution of published posts + true thin inventory at a realistic
// threshold. The "23 seed posts (960B)" note from earlier context didn't match
// any <2000B rows — verify what actually exists now.
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== SIZE DISTRIBUTION (published posts) ===\n";
$buckets = [
    '<1KB'      => "LENGTH(post_content) < 1024",
    '1-2KB'     => "LENGTH(post_content) BETWEEN 1024 AND 2047",
    '2-5KB'     => "LENGTH(post_content) BETWEEN 2048 AND 5119",
    '5-10KB'    => "LENGTH(post_content) BETWEEN 5120 AND 10239",
    '10-30KB'   => "LENGTH(post_content) BETWEEN 10240 AND 30719",
    '30KB+'     => "LENGTH(post_content) >= 30720",
];
foreach ($buckets as $label => $cond) {
    $n = $w->get_var("SELECT COUNT(*) FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post' AND $cond");
    echo "  $label: $n\n";
}

echo "\n=== POSTS UNDER 5KB (thin-content risk for AdSense) ===\n";
$rows = $w->get_results(
    "SELECT ID, post_name, post_title, LENGTH(post_content) AS len, CHAR_LENGTH(post_content) AS chars
     FROM {$w->posts}
     WHERE post_status = 'publish' AND post_type = 'post' AND LENGTH(post_content) < 5120
     ORDER BY LENGTH(post_content) ASC LIMIT 30"
);
echo "count (up to 30 shown): " . count($rows) . "\n";
foreach ($rows as $r) {
    echo "  #{$r->ID} ({$r->len}B/{$r->chars}ch) /{$r->post_name}\n    \"{$r->post_title}\"\n";
}

echo "\n=== WORD-COUNT ESTIMATE of the 5 smallest ===\n";
foreach (array_slice($rows, 0, 5) as $r) {
    $full = $w->get_var($w->prepare("SELECT post_content FROM {$w->posts} WHERE ID = %d", $r->ID));
    $text = trim(wp_strip_all_tags($full));
    $words = str_word_count($text);
    echo "  #{$r->ID}: ~{$words} words\n";
}

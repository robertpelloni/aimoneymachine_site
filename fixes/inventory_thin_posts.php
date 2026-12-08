<?php
// Inventory the thin "seed" posts: 960-byte stub bodies that survived the
// content pipeline. Decide per-post: expand (unique topic, no overlap) vs
// consolidate via redirect (topic covered by a fuller sibling).
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== THIN PUBLISHED POSTS (< 2000 bytes content) ===\n";
$rows = $w->get_results(
    "SELECT ID, post_name, post_title, LENGTH(post_content) AS len
     FROM {$w->posts}
     WHERE post_status = 'publish' AND post_type = 'post' AND LENGTH(post_content) < 2000
     ORDER BY LENGTH(post_content) ASC"
);
echo "count: " . count($rows) . "\n\n";
foreach ($rows as $r) {
    // Is there a fuller sibling with the exact same title? (would make it a
    // consolidation candidate rather than an expansion candidate)
    $sib = $w->get_var($w->prepare(
        "SELECT COUNT(*) FROM {$w->posts}
         WHERE post_status = 'publish' AND post_type = 'post'
           AND post_title = %s AND ID <> %d AND LENGTH(post_content) > 5000",
        $r->post_title, $r->ID));
    $verdict = $sib > 0 ? "CONSOLIDATE ({$sib} fuller sibling)" : "EXPAND (unique topic)";
    echo "  #{$r->ID} ({$r->len}B) /{$r->post_name}\n    \"{$r->post_title}\" -> $verdict\n";
}

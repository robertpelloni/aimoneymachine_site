<?php
// Diagnose the /resources route shadow: a physical root-owned directory
// (containing 2 stub PDFs, no index) answers before WordPress, returning
// nginx 403. Check whether a WP page named 'resources' exists underneath.
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== WP pages with slug 'resources' (shadowed by the physical dir) ===\n";
$rows = $w->get_results("SELECT ID, post_title, post_status, post_name FROM {$w->posts} WHERE post_name = 'resources' AND post_type IN ('page','post')");
foreach ($rows as $r) echo "  #{$r->ID} {$r->post_type} [{$r->post_status}] {$r->post_title}\n";
if (!$rows) echo "  (none — no WP route underneath)\n";

echo "\n=== content linking /resources/... ===\n";
$rows = $w->get_results("SELECT ID, post_name FROM {$w->posts} WHERE post_status = 'publish' AND post_content LIKE '%/resources/%'");
foreach ($rows as $r) echo "  #{$r->ID} /{$r->post_name}\n";
if (!$rows) echo "  (none)\n";

echo "\n=== pdf links in content ===\n";
$rows = $w->get_results("SELECT ID, post_name FROM {$w->posts} WHERE post_status = 'publish' AND post_content LIKE '%.pdf%'");
foreach ($rows as $r) echo "  #{$r->ID} /{$r->post_name}\n";
if (!$rows) echo "  (none)\n";

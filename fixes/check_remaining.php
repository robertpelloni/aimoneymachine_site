<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== REMAINING THINKING BLOCKS ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, LEFT(post_content, 500) as head 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%Thinking%' 
     LIMIT 5"
);

echo "Total remaining: " . count($posts) . "\n\n";

foreach ($posts as $p) {
    echo "[" . $p->ID . "] " . substr($p->post_title, 0, 60) . "\n";
    echo $p->head . "\n---\n\n";
}

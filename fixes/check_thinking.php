<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

$n = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%Analyze the Request%'"
);
echo "Posts with 'Analyze the Request': $n\n\n";

$s = $wpdb->get_row(
    "SELECT ID, LEFT(post_content, 600) as head 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%Analyze the Request%' 
     LIMIT 1"
);
if ($s) {
    echo "Sample ID: {$s->ID}\n";
    echo "First 600 chars:\n";
    echo $s->head . "\n";
}

// Also check for Thinking pattern
$n2 = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%Thinking. 1.%'"
);
echo "\n\nPosts with 'Thinking. 1.': $n2\n";

$s2 = $wpdb->get_row(
    "SELECT ID, LEFT(post_content, 600) as head 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%Thinking. 1.%' 
     LIMIT 1"
);
if ($s2) {
    echo "Sample ID: {$s2->ID}\n";
    echo "First 600 chars:\n";
    echo $s2->head . "\n";
}

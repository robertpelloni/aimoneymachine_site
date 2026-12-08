<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== ORPHANED POST CHECK ===\n\n";

$posts = $w->get_results("SELECT ID, post_name, post_title FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post'");
echo "Total posts: " . count($posts) . "\n\n";

$orphaned = [];
foreach ($posts as $p) {
    $like = '%' . $w->esc_like($p->post_name) . '%';
    $linked = $w->get_var($w->prepare(
        "SELECT COUNT(*) FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post' AND ID != %d AND post_content LIKE %s",
        $p->ID,
        $like
    ));
    if ($linked == 0) {
        $orphaned[] = $p;
    }
}

echo "Orphaned posts (no inbound links): " . count($orphaned) . "\n\n";

foreach (array_slice($orphaned, 0, 10) as $p) {
    echo "  [" . $p->ID . "] " . substr($p->post_title, 0, 60) . "\n";
}

if (count($orphaned) > 10) {
    echo "  ... and " . (count($orphaned) - 10) . " more\n";
}

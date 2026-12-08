<?php
// Show exact markup context around each /resources/ reference so the fix
// regex matches reality (bare URLs, markdown links, or href attrs).
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

$rows = $w->get_results("SELECT ID, post_content FROM {$w->posts} WHERE post_status = 'publish' AND post_content LIKE '%/resources/%'");
foreach ($rows as $r) {
    if (preg_match_all('~/resources/[A-Za-z0-9/_-]*~', $r->post_content, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) {
            $pos = $hit[1];
            $start = max(0, $pos - 100);
            $ctx = substr($r->post_content, $start, 220);
            echo "=== post {$r->ID} @ $pos ===\n";
            echo str_replace("\n", ' ', $ctx) . "\n\n";
        }
    }
}

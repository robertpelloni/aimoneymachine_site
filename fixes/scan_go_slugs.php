<?php
// Scan published post content for /go/ slugs and cross-check against the
// registered affiliate_redirects option. Reports missing registrations
// (broken affiliate links = lost revenue + dead user clicks).
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

$rows = $w->get_results("SELECT ID, post_content FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post'");
$slugs = [];
foreach ($rows as $r) {
    if (preg_match_all('~/go/([a-z0-9-]+)~', $r->post_content, $m)) {
        foreach ($m[1] as $s) {
            $slugs[$s] = ($slugs[$s] ?? 0) + 1;
        }
    }
}
$reg = get_option('affiliate_redirects');
if (!is_array($reg)) $reg = [];
arsort($slugs);
echo "=== /go/ SLUGS IN PUBLISHED CONTENT vs REGISTRY ===\n";
$missing = [];
foreach ($slugs as $s => $n) {
    $ok = isset($reg[$s]) ? 'OK' : 'MISSING';
    if ($ok === 'MISSING') $missing[$s] = $n;
    echo "  /go/$s x$n [$ok]\n";
}
echo "\nRegistered but never used in content:\n";
foreach ($reg as $s => $url) {
    if (!isset($slugs[$s])) echo "  /go/$s (unused)\n";
}
echo "\nMISSING REGISTRATIONS: " . count($missing) . "\n";
foreach ($missing as $s => $n) echo "  $s referenced $n times\n";

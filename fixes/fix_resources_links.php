<?php
// Retarget 5 dead /resources/... content links to the real resources page.
// The physical /resources/ directory (2 stub PDFs, root-owned, no index) shadows
// these paths with an nginx 403; the targets (email-subject-lines, use-cases,
// articles/customer-expectations, world, email-marketing-benchmarks) never
// existed as WP routes. The real resources page is /ai-money-machine-resources.
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

$target = '/ai-money-machine-resources';
$fixed = 0;

// Rewrite any href whose path starts with /resources/ (except the two real
// stub PDFs, which are being archived separately) to the resources page.
$rows = $w->get_results("SELECT ID, post_name, post_content FROM {$w->posts} WHERE post_status = 'publish' AND post_content LIKE '%/resources/%'");
foreach ($rows as $r) {
    $new = preg_replace('~href="(?:https?://aimoneymachine\.site)?/resources/(?!ai-automation-roadmap\.pdf|ai-market-research-playbook\.pdf)[^"]*"~',
        'href="' . $target . '"', $r->post_content);
    if ($new !== $r->post_content) {
        $w->update($w->posts, ['post_content' => $new], ['ID' => $r->ID]);
        echo "  fixed #{$r->ID} /{$r->post_name}\n";
        $fixed++;
    }
}
echo "posts fixed: $fixed\n";

// Report any remaining /resources/ references (should only be the 2 stub PDFs
// if anything still links them).
$rows = $w->get_results("SELECT ID, post_name, post_content FROM {$w->posts} WHERE post_status = 'publish' AND post_content LIKE '%/resources/%'");
echo "posts still referencing /resources/: " . count($rows) . "\n";
foreach ($rows as $r) {
    if (preg_match_all('~(?:href=")?(/resources/[^"\s>]+)~', $r->post_content, $m)) {
        foreach (array_unique($m[1]) as $t) echo "  #{$r->ID} -> $t\n";
    }
}

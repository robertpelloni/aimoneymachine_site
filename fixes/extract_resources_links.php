<?php
// Extract the exact /resources/... hrefs from the 5 posts that link into the
// shadowed directory, so we know which targets are real (the 2 stub PDFs
// respond 200) vs dead (403 from the missing index).
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

$rows = $w->get_results("SELECT ID, post_name, post_content FROM {$w->posts} WHERE post_status = 'publish' AND post_content LIKE '%/resources/%'");
echo "=== EXACT /resources/... TARGETS IN CONTENT ===\n";
$targets = [];
foreach ($rows as $r) {
    if (preg_match_all('~(?:href=")?(/resources/[^"\s>]+)~', $r->post_content, $m)) {
        foreach (array_unique($m[1]) as $t) {
            $targets[$t][] = $r->ID;
        }
    }
}
foreach ($targets as $t => $ids) {
    echo "  $t  (posts: " . implode(',', $ids) . ")\n";
}
if (!$targets) echo "  (no href targets found — bare text mentions only)\n";

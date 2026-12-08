<?php
// Draft every published post whose slug is a redirect-map SOURCE.
//
// Why: those posts are unreachable at their own URLs (the map 301s them to the
// family keeper), yet they remain "published" — so they pollute the sitemap and
// blog listings with redirecting URLs, and their duplicate titles are exactly
// the "scaled content abuse" signal that got the site rejected. Drafting is
// non-destructive (content stays in wp_posts, recoverable by flipping status)
// and matches the established pattern for post 5249. The path-based enforcer
// (aimm-301-redirects.php) keeps every old URL 301-ing to the keeper.
//
// Safety rules:
//   - only draft POSTS (pages/none stay untouched)
//   - keeper must exist, be published, and must NOT itself be a map key
//   - never draft the keeper
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

$file = WP_CONTENT_DIR . '/aimm-redirects.json';
$map = json_decode(file_get_contents($file), true);
if (!is_array($map)) { echo "FATAL: map unreadable\n"; exit(1); }

$drafted = 0; $skipped = 0; $problems = [];
foreach ($map as $from => $to) {
    $row = $w->get_row($w->prepare(
        "SELECT ID, post_status, post_type FROM {$w->posts} WHERE post_name = %s LIMIT 1", $from));
    if (!$row || $row->post_type !== 'post' || $row->post_status !== 'publish') {
        $skipped++;
        continue;
    }
    $keeper = $w->get_row($w->prepare(
        "SELECT ID, post_status FROM {$w->posts} WHERE post_name = %s AND post_type = 'post' LIMIT 1", $to));
    if (!$keeper || $keeper->post_status !== 'publish' || isset($map[$to])) {
        $problems[] = "$from -> $to (keeper missing/unpublished/itself-mapped)";
        continue;
    }
    $w->update($w->posts, ['post_status' => 'draft', 'post_modified' => current_time('mysql'), 'post_modified_gmt' => current_time('mysql', 1)], ['ID' => $row->ID]);
    echo "  drafted #{$row->ID} /$from -> /$to\n";
    $drafted++;
}
echo "\ndrafted: $drafted, skipped (not published posts): $skipped, blocked by safety rules: " . count($problems) . "\n";
foreach ($problems as $p) echo "  BLOCKED: $p\n";

// recount
$pub = $w->get_var("SELECT COUNT(*) FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post'");
echo "published posts remaining: $pub\n";

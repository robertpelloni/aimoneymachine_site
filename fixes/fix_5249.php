<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== FIX POST 5249 (duplicate content shell) ===\n\n";

// Diagnosis: #5249 ('best-ai-tools-for-legal-research-and-document-analysis-3')
// is a boilerplate-only shell (2,090B, zero <p> body text) duplicating #5219
// ('...-2', 85KB real content) and #5136 ('...document-review', 91KB).
// Published thin duplicates are exactly what Google's low-value-content
// classifier penalizes.
//
// Fix (non-destructive):
//   1. Register a 301 from 5249's slug -> 5219's canonical slug via the
//      aimm_301_redirects option + a mu-plugin that issues the redirect
//      early (works whether the post is published or draft).
//   2. Flip 5249 to draft so it drops out of the sitemap and index while
//      its URL still redirects (no deletion).

// 1) Install/refresh the redirect mu-plugin (idempotent).
$mu = ABSPATH . 'wp-content/mu-plugins/aimm-301-redirects.php';
$muCode = <<<'MUPHP'
<?php
/**
 * Plugin Name: AIMM 301 Redirects
 * Description: Option-driven 301 redirects for retired/duplicate content.
 * Why: duplicate content shells were published alongside canonical posts;
 * unpublishing alone leaves 404s, and hardcoding rules in nginx is harder
 * to audit. This keeps the redirect map in the wp_options 'aimm_301_redirects'
 * (array: '/old-slug' => '/new-slug') so it is inspectable and reversible.
 * The hook runs on template_redirect which fires before the template (and
 * before a draft post would 404), so the redirect works regardless of the
 * target row's post_status.
 */
add_action('template_redirect', function () {
    $map = get_option('aimm_301_redirects');
    if (!is_array($map) || !$map) {
        return;
    }
    $path = '/' . trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/') . '/';
    $path = str_replace('//', '/', $path === '//' ? '/' : $path);
    $key = '/' . trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($key === '') {
        $key = '/';
    }
    if (isset($map[$key])) {
        $target = $map[$key];
        // Preserve query string (UTM params etc.) on the redirect.
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        if ($qs !== '') {
            $target .= (strpos($target, '?') === false ? '?' : '&') . $qs;
        }
        wp_redirect(home_url($target), 301);
        exit;
    }
}, 0);
MUPHP;

file_put_contents($mu, $muCode);
echo "  mu-plugin written: aimm-301-redirects.php\n";

// 2) Register the redirect entry (slug -> canonical slug).
$map = get_option('aimm_301_redirects');
if (!is_array($map)) $map = [];
$map['/best-ai-tools-for-legal-research-and-document-analysis-3'] =
    '/best-ai-tools-for-legal-research-and-document-analysis-2';
update_option('aimm_301_redirects', $map);
echo "  redirect registered: ...analysis-3 -> ...analysis-2\n";

// 3) Unpublish the shell (draft, NOT deleted).
$w->update($w->posts, ['post_status' => 'draft'], ['ID' => 5249]);
echo "  post 5249 -> draft (kept in DB, out of index/sitemap)\n";

// 4) Find the other thin shell (500-2500B) and report it.
echo "\n=== OTHER THIN SHELL (500-2500B) ===\n";
$thin = $w->get_results(
    "SELECT ID, post_name, post_title, LENGTH(post_content) AS len
     FROM {$w->posts}
     WHERE post_status = 'publish' AND post_type = 'post'
       AND LENGTH(post_content) BETWEEN 500 AND 2500
     ORDER BY LENGTH(post_content)"
);
foreach ($thin as $t) {
    echo "  #{$t->ID} ({$t->len}B) {$t->post_name}\n";
    echo "    title: {$t->post_title}\n";
}

echo "\nDone. Flush cache after this script.\n";

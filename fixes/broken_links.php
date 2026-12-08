<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== BROKEN INTERNAL LINK CHECK ===\n\n";

// Get all post slugs
$posts = $w->get_results("SELECT ID, post_name FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post'");
$slugs = array_column($posts, 'post_name');
echo 'Total slugs: ' . count($slugs) . "\n";

// Extract all internal links from content
$all = $w->get_results("SELECT ID, post_content FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post'");
$broken = [];
$total_links = 0;

foreach ($all as $p) {
    // Use ~ as delimiter to avoid # conflict
    preg_match_all('~href="(/[^"]+?)"~', $p->post_content, $matches);
    if (empty($matches[1])) continue;
    foreach ($matches[1] as $url) {
        // Skip external links, /go/, /wp-, /feed/, etc.
        if (strpos($url, '/go/') === 0) continue;
        if (strpos($url, '/wp-') === 0) continue;
        if (strpos($url, '/feed') === 0) continue;
        if (strpos($url, '/category/') === 0) continue;
        if (strpos($url, '/tag/') === 0) continue;
        if (strpos($url, '/page/') === 0) continue;
        if ($url === '/') continue;
        if (strpos($url, '#') !== false) continue;

        $total_links++;

        // Check if slug exists
        $slug = trim($url, '/');
        if (!in_array($slug, $slugs)) {
            $broken[$url] = ($broken[$url] ?? 0) + 1;
        }
    }
}

echo 'Total internal links checked: ' . $total_links . "\n";
echo 'Broken links found: ' . count($broken) . "\n\n";

foreach (array_slice($broken, 0, 20, true) as $url => $count) {
    echo "  $url ($count refs)\n";
}

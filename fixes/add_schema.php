<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

echo "=== ADD ARTICLE SCHEMA TO POSTS ===\n\n";

// Add Article schema to single post pages via wp_head
$code = <<<'PHPEOF'
// AI Money Machine — Article Schema for SEO (added by auto-fix)
add_action('wp_head', function() {
    if (!is_single() || !is_singular('post')) return;
    
    $post = get_queried_object();
    if (!$post) return;
    
    $author = get_the_author_meta('display_name', $post->post_author);
    $date_pub = get_the_date('c', $post);
    $date_mod = get_the_modified_date('c', $post);
    $excerpt = wp_trim_words(wp_strip_all_tags($post->post_content), 30, '...');
    $image = get_the_post_thumbnail_url($post, 'large');
    
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => wp_strip_all_tags($post->post_title),
        'description' => $excerpt,
        'datePublished' => $date_pub,
        'dateModified' => $date_mod,
        'author' => [
            '@type' => 'Person',
            'name' => $author,
            'url' => get_author_posts_url($post->post_author),
        ],
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'AI Hustle Machine',
            'url' => home_url('/'),
            'logo' => [
                '@type' => 'ImageObject',
                'url' => home_url('/wp-content/uploads/2026/08/cropped-AI-MONEY-MACHINE-150x150.png'),
            ],
        ],
        'mainEntityOfPage' => [
            '@type' => 'WebPage',
            '@id' => get_permalink($post),
        ],
    ];
    
    if ($image) {
        $schema['image'] = $image;
    }
    
    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}, 5);

// AI Money Machine — Breadcrumb Schema
add_action('wp_head', function() {
    if (!is_single() || !is_singular('post')) return;
    
    $post = get_queried_object();
    if (!$post) return;
    
    $cats = get_the_category($post->ID);
    $cat_name = !empty($cats) ? $cats[0]->name : 'Blog';
    $cat_url = !empty($cats) ? get_category_link($cats[0]->term_id) : home_url('/blog/');
    
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $cat_name, 'item' => $cat_url],
            ['@type' => 'ListItem', 'position' => 3, 'name' => wp_strip_all_tags($post->post_title), 'item' => get_permalink($post)],
        ],
    ];
    
    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}, 6);
PHPEOF;

// Read current functions.php and find the marker
$functions = file_get_contents(ABSPATH . 'wp-content/themes/twentytwentyfive/functions.php');
$marker = '// AI Money Machine';

if (strpos($functions, 'Article Schema for SEO') !== false) {
    echo "Article schema already present — skipping.\n";
} else {
    // Insert before the marker
    $functions = str_replace($marker, $code . "\n\n" . $marker, $functions);
    file_put_contents(ABSPATH . 'wp-content/themes/twentytwentyfive/functions.php', $functions);
    echo "Article schema injected into functions.php\n";
}

// Verify
echo "\n=== VERIFICATION ===\n";
echo 'Functions.php size: ' . strlen(file_get_contents(ABSPATH . 'wp-content/themes/twentytwentyfive/functions.php')) . " bytes\n";
echo 'Article schema present: ' . (strpos(file_get_contents(ABSPATH . 'wp-content/themes/twentytwentyfive/functions.php'), 'Article Schema for SEO') !== false ? 'YES' : 'NO') . "\n";
echo 'Breadcrumb schema present: ' . (strpos(file_get_contents(ABSPATH . 'wp-content/themes/twentytwentyfive/functions.php'), 'BreadcrumbList') !== false ? 'YES' : 'NO') . "\n";

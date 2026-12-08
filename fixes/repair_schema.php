<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

echo "=== REPAIR ARTICLE SCHEMA (utf8-safe) ===\n\n";

$functions_path = ABSPATH . 'wp-content/themes/twentytwentyfive/functions.php';
$functions = file_get_contents($functions_path);

// Remove the previously injected non-working schema blocks (from
// '// AI Money Machine — Article Schema' up to but excluding the
// INFINITE WEALTH marker) and replace with a hardened version.
$start = strpos($functions, '// AI Money Machine — Article Schema');
$end   = strpos($functions, '// AI Money Machine - INFINITE WEALTH');
if ($start === false || $end === false || $end < $start) {
    echo "Markers not found — aborting to avoid corrupting functions.php.\n";
    exit(1);
}

$code = <<<'PHPEOF'
// AI Money Machine — Article Schema for SEO (utf8-safe rewrite).
// Why: wp_json_encode() returns false on invalid UTF-8, which produced
// empty <script type="application/ld+json"> blocks. Every string now goes
// through wp_check_invalid_utf8() before encoding, and the encode result
// is checked so we never emit an empty schema block.
add_action('wp_head', function () {
    if (!is_singular('post')) {
        return;
    }
    $post = get_queried_object();
    if (!$post instanceof WP_Post) {
        return;
    }

    $clean = static function ($value) {
        return wp_check_invalid_utf8((string) $value, true);
    };

    $author = $clean(get_the_author_meta('display_name', $post->post_author));
    $excerpt = $clean(wp_trim_words(wp_strip_all_tags($post->post_content), 30, '...'));
    $image = get_the_post_thumbnail_url($post, 'large');

    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $clean(wp_strip_all_tags($post->post_title)),
        'description' => $excerpt,
        'datePublished' => get_the_date('c', $post),
        'dateModified' => get_the_modified_date('c', $post),
        'author' => array(
            '@type' => 'Person',
            'name' => $author,
            'url' => get_author_posts_url($post->post_author),
        ),
        'publisher' => array(
            '@type' => 'Organization',
            'name' => 'AI Hustle Machine',
            'url' => home_url('/'),
            'logo' => array(
                '@type' => 'ImageObject',
                'url' => home_url('/wp-content/uploads/2026/08/cropped-AI-MONEY-MACHINE-150x150.png'),
            ),
        ),
        'mainEntityOfPage' => array(
            '@type' => 'WebPage',
            '@id' => get_permalink($post),
        ),
    );
    if ($image) {
        $schema['image'] = $clean($image);
    }

    $json = wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json !== false && $json !== '') {
        echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
    }
}, 5);

// AI Money Machine — Breadcrumb Schema (utf8-safe).
add_action('wp_head', function () {
    if (!is_singular('post')) {
        return;
    }
    $post = get_queried_object();
    if (!$post instanceof WP_Post) {
        return;
    }

    $clean = static function ($value) {
        return wp_check_invalid_utf8((string) $value, true);
    };

    $cats = get_the_category($post->ID);
    $cat_name = !empty($cats) ? $clean($cats[0]->name) : 'Blog';
    $cat_url = !empty($cats) ? get_category_link($cats[0]->term_id) : home_url('/blog/');

    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => array(
            array('@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => home_url('/')),
            array('@type' => 'ListItem', 'position' => 2, 'name' => $cat_name, 'item' => $cat_url),
            array('@type' => 'ListItem', 'position' => 3, 'name' => $clean(wp_strip_all_tags($post->post_title)), 'item' => get_permalink($post)),
        ),
    );

    $json = wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json !== false && $json !== '') {
        echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
    }
}, 6);

PHPEOF;

$functions = substr_replace($functions, $code, $start, $end - $start);
file_put_contents($functions_path, $functions);
echo "Schema block rewritten (utf8-safe).\n";

// Syntax check via exec to avoid loading WP twice
exec('php -l ' . escapeshellarg($functions_path) . ' 2>&1', $out, $rc);
echo 'Syntax: ' . implode("\n", $out) . "\n";

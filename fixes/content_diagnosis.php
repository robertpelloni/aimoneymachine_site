#!/usr/bin/env php
<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

global $wpdb;

echo "=== CONTENT QUALITY DIAGNOSIS ===\n\n";

// Sample 5 random posts
$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post' 
     ORDER BY RAND() LIMIT 5"
);

foreach ($posts as $p) {
    echo "=== [" . $p->ID . "] " . substr($p->post_title, 0, 70) . " ===\n";
    $text = strip_tags($p->post_content);
    $words = str_word_count($text);
    echo "Word count: $words\n";
    echo "First 500 chars:\n";
    echo substr($text, 0, 500) . "\n";
    echo "---\n\n";
}

// Check for AI-generated patterns
echo "=== AI CONTENT PATTERNS ===\n";
$patterns = [
    'Introduction' => 'Generic intro paragraphs',
    'In today' => 'Cliché openings',
    'rapidly evolving' => 'AI cliché',
    'game-changing' => 'AI cliché',
    'transformative technology' => 'AI cliché',
    'leverage' => 'Buzzword',
    'harness the power' => 'Buzzword',
    'unlock' => 'Buzzword',
    'dive deep' => 'AI cliché',
    'In this comprehensive guide' => 'Template phrase',
    'Whether you' => 'Template phrase',
    'Let us explore' => 'Template phrase',
    'It is important to note' => 'Filler phrase',
    'In conclusion' => 'Generic conclusion',
    'Key Takeaways' => 'Template structure',
    'Key Benefits' => 'Template structure',
    'Final Thoughts' => 'Template structure',
];

foreach ($patterns as $pattern => $desc) {
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM wp_posts 
         WHERE post_status = 'publish' AND post_type = 'post' 
         AND post_content LIKE %s",
        '%' . $wpdb->esc_like($pattern) . '%'
    ));
    if ($count > 0) {
        echo "  '$pattern' ($desc): $count posts\n";
    }
}

// Check for duplicate structures
echo "\n=== DUPLICATE CONTENT CHECK ===\n";
$intro_count = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%In today%'"
);
echo "  Posts starting with 'In today...': $intro_count\n";

$conclusion_count = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%In conclusion%'"
);
echo "  Posts with 'In conclusion': $conclusion_count\n";

$disclosure_count = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%This post may contain affiliate%'"
);
echo "  Posts with affiliate disclosure: $disclosure_count\n";

// Check for original value signals
echo "\n=== ORIGINALITY SIGNALS ===\n";
$has_images = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND (post_content LIKE '%<img%' OR post_content LIKE '%wp-image%')"
);
echo "  Posts with inline images: $has_images\n";

$has_links = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%<a href%'"
);
echo "  Posts with internal/external links: $has_links\n";

$has_data = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND (post_content LIKE '%$%' OR post_content LIKE '%<table%' OR post_content LIKE '%<ol>%')"
);
echo "  Posts with data/tables/lists: $has_data\n";

// Average word count
$avg_words = $wpdb->get_var(
    "SELECT AVG(LENGTH(post_content) - LENGTH(REPLACE(post_content, ' ', '')) + 1) 
     FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post'"
);
echo "  Avg word count: " . round($avg_words) . " words\n";

// Check for author/byline
echo "\n=== E-E-A-T SIGNALS ===\n";
$has_author = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND (post_content LIKE '%by %' OR post_content LIKE '%author%' 
          OR post_content LIKE '%written by%')"
);
echo "  Posts with author attribution: $has_author\n";

$has_sources = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND (post_content LIKE '%according to%' OR post_content LIKE '%source:%' 
          OR post_content LIKE '%research shows%' OR post_content LIKE '%study%')"
);
echo "  Posts with sources/citations: $has_sources\n";

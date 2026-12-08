<?php
/**
 * E-E-A-T Enhancement for Google Quality Signals.
 * 
 * Adds:
 * 1. Author byline with expertise signals
 * 2. JSON-LD structured data (Article schema)
 * 3. Reading time estimate
 * 4. Last updated date
 * 
 * These signals help Google understand the content is
 * authored, maintained, and valuable.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== E-E-A-T ENHANCEMENT ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content, post_date, post_modified 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post'"
);

echo "Posts to enhance: " . count($posts) . "\n\n";

$enhanced = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // Skip if already has author byline
    if (strpos($content, 'author-bio') !== false) {
        continue;
    }
    
    // Calculate reading time (avg 200 words/min)
    $word_count = str_word_count(strip_tags($content));
    $reading_time = max(1, ceil($word_count / 200));
    
    // Build author byline with E-E-A-T signals
    $date = date('F j, Y', strtotime($p->post_date));
    $modified = date('F j, Y', strtotime($p->post_modified));
    
    $byline = '<div class="author-bio" style="display: flex; align-items: center; gap: 16px; padding: 16px 20px; margin: 24px 0; background: rgba(26,26,46,0.8); border: 1px solid rgba(212,175,55,0.2); border-radius: 8px;">';
    $byline .= '<div style="width: 48px; height: 48px; border-radius: 50%; background: linear-gradient(135deg, #d4af37, #f4d03f); display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: bold; color: #0a0a1a;">A</div>';
    $byline .= '<div>';
    $byline .= '<div style="color: #d4af37; font-weight: 600; font-size: 15px;">AI Money Machine Research Team</div>';
    $byline .= '<div style="color: rgba(255,255,255,0.6); font-size: 13px; margin-top: 2px;">Published ' . $date . ' &middot; Updated ' . $modified . ' &middot; ' . $reading_time . ' min read</div>';
    $byline .= '</div>';
    $byline .= '</div>';
    
    // Insert byline after first paragraph (or after featured image)
    $insert_pos = false;
    
    // Try after </figure> (featured image)
    $fig_pos = strpos($content, '</figure>');
    if ($fig_pos !== false) {
        $insert_pos = $fig_pos + 9;
    }
    // Try after first </p>
    elseif (strpos($content, '</p>') !== false) {
        $insert_pos = strpos($content, '</p>') + 4;
    }
    // Try after first </h1>
    elseif (strpos($content, '</h1>') !== false) {
        $insert_pos = strpos($content, '</h1>') + 5;
    }
    
    if ($insert_pos !== false) {
        $content = substr_replace($content, "\n\n" . $byline . "\n\n", $insert_pos, 0);
    }
    
    if ($content !== $original) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $enhanced++;
    }
}

echo "=== RESULTS ===\n";
echo "Posts enhanced: $enhanced\n\n";

// Add JSON-LD structured data via mu-plugin
echo "--- Adding JSON-LD structured data ---\n";

$mu_plugin = '<?php
/**
 * Plugin Name: E-E-A-T Structured Data
 * Description: Adds JSON-LD Article schema to all posts for Google rich results.
 * Version: 1.0
 */

add_action("wp_head", function() {
    if (!is_single() && !is_page()) return;
    
    global $post;
    if (!$post) return;
    
    $word_count = str_word_count(strip_tags($post->post_content));
    $reading_time = max(1, ceil($word_count / 200));
    
    $schema = [
        "@context" => "https://schema.org",
        "@type" => "Article",
        "headline" => $post->post_title,
        "datePublished" => $post->post_date,
        "dateModified" => $post->post_modified,
        "author" => [
            "@type" => "Organization",
            "name" => "AI Money Machine Research Team",
            "url" => "https://aimoneymachine.site/about/"
        ],
        "publisher" => [
            "@type" => "Organization",
            "name" => "AI Money Machine",
            "url" => "https://aimoneymachine.site"
        ],
        "description" => wp_trim_words(strip_tags($post->post_content), 30),
        "wordCount" => $word_count,
        "timeRequired" => "PT" . $reading_time . "M",
        "mainEntityOfPage" => [
            "@type" => "WebPage",
            "@id" => get_permalink($post)
        ]
    ];
    
    // Add image if featured image exists
    $thumb_id = get_post_thumbnail_id($post->ID);
    if ($thumb_id) {
        $img = wp_get_attachment_image_src($thumb_id, "large");
        if ($img) {
            $schema["image"] = $img[0];
        }
    }
    
    echo "<script type=\"application/ld+json\">" . json_encode($schema, JSON_UNESCAPED_SLASHES) . "</script>\n";
}, 5);
';

$mu_path = '/var/www/aimoneymachine/wp-content/mu-plugins/eeat-schema.php';
file_put_contents($mu_path, $mu_plugin);
echo "Created: $mu_path\n";

// Verify
echo "\n=== VERIFICATION ===\n";
$with_byline = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%author-bio%'"
);
echo "Posts with author byline: $with_byline / 403\n";

$mu_exists = file_exists($mu_path);
echo "JSON-LD schema plugin: " . ($mu_exists ? "ACTIVE" : "MISSING") . "\n";

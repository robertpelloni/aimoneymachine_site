<?php
/**
 * Internal Link Builder for SEO.
 * 
 * Connects related posts with contextual internal links to:
 * 1. Improve crawlability and PageRank flow
 * 2. Reduce "orphan page" signals
 * 3. Show Google topical authority clusters
 * 
 * Strategy: For each post, find 2-3 related posts by shared
 * categories/tags and inject a "Related Articles" section
 * at the end of the content.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== INTERNAL LINK BUILDER ===\n\n";

// Get all published posts with categories
$posts = $wpdb->get_results(
    "SELECT p.ID, p.post_title, p.post_name, p.post_content
     FROM wp_posts p
     WHERE p.post_status = 'publish' AND p.post_type = 'post'
     ORDER BY p.ID ASC"
);

echo "Total posts: " . count($posts) . "\n\n";

// Build category map for each post
$post_cats = [];
foreach ($posts as $p) {
    $cats = wp_get_post_categories($p->ID);
    $post_cats[$p->ID] = $cats;
}

$linked = 0;
$skipped = 0;

foreach ($posts as $p) {
    // Skip if already has related links
    if (strpos($p->post_content, 'Related Articles') !== false || 
        strpos($p->post_content, 'related-articles') !== false) {
        $skipped++;
        continue;
    }
    
    $my_cats = $post_cats[$p->ID] ?? [];
    if (empty($my_cats)) {
        $skipped++;
        continue;
    }
    
    // Find related posts by shared categories
    $related = [];
    foreach ($posts as $q) {
        if ($q->ID == $p->ID) continue;
        $their_cats = $post_cats[$q->ID] ?? [];
        $shared = array_intersect($my_cats, $their_cats);
        if (count($shared) >= 1) {
            $related[$q->ID] = [
                'title' => $q->post_title,
                'url' => '/' . $q->post_name . '/',
                'score' => count($shared),
            ];
        }
    }
    
    // Sort by relevance (most shared categories first)
    uasort($related, function($a, $b) {
        return $b['score'] <=> $a['score'];
    });
    
    // Take top 3
    $top = array_slice($related, 0, 3, true);
    
    if (empty($top)) {
        $skipped++;
        continue;
    }
    
    // Build related articles section
    $html = "\n\n<div class=\"related-articles\" style=\"margin-top: 40px; padding-top: 20px; border-top: 2px solid rgba(212,175,55,0.3);\">";
    $html .= "\n<h3 style=\"color: #d4af37; margin-bottom: 16px;\">Related Articles</h3>";
    $html .= "\n<ul style=\"list-style: none; padding: 0;\">";
    
    foreach ($top as $rid => $r) {
        $html .= "\n<li style=\"margin-bottom: 12px;\">";
        $html .= "\n<a href=\"" . $r['url'] . "\" style=\"color: rgba(255,255,255,0.85); text-decoration: none; font-size: 16px; border-bottom: 1px solid rgba(212,175,55,0.3); padding-bottom: 2px;\">";
        $html .= esc_html($r['title']);
        $html .= "</a>";
        $html .= "\n</li>";
    }
    
    $html .= "\n</ul>";
    $html .= "\n</div>";
    
    // Append to content
    $new_content = $p->post_content . $html;
    
    wp_update_post([
        'ID' => $p->ID,
        'post_content' => $new_content,
    ]);
    
    $linked++;
}

echo "=== RESULTS ===\n";
echo "Posts linked: $linked\n";
echo "Posts skipped: $skipped\n";
echo "Total processed: " . count($posts) . "\n\n";

// Verify
echo "=== VERIFICATION ===\n";
$with_links = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%related-articles%'"
);
echo "Posts with related articles: $with_links / 403\n";

$with_internal = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%<a href%'"
);
echo "Posts with internal links: $with_internal / 403\n";

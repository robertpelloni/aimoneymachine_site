<?php
/**
 * Fix: remove inline [Continued with Model: ...] markers.
 * These appear as plain text mid-content, not wrapped in <p> tags.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== REMOVE INLINE MODEL MARKERS ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%[Continued with Model%'"
);

echo "Posts to fix: " . count($posts) . "\n\n";

$fixed = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // Remove inline [Continued with Model: xxx | Provider: xxx] markers
    $content = preg_replace('/\[Continued with Model:[^\]]*\]/', '', $content);
    
    // Also remove "Thinking. 1." blocks that appear as inline text
    // Pattern: "Thinking. 1.  <strong>Analyze the Request:</strong>..." until next heading
    $content = preg_replace('/Thinking\.\s*\d+\.\s+<strong>Analyze the Request:?<\/strong>[\s\S]*?(?=<h[12][^>]*>|<\/li>|<\/ul>|<\/ol>)/i', '', $content);
    
    // Remove "Thinking. 1." at start of <li> or <p>
    $content = preg_replace('/(<li>|<p>)\s*Thinking\.\s*\d+\.[\s\S]*?(<\/li>|<\/p>)/i', '$1$2', $content);
    
    // Clean up
    $content = preg_replace('/\n{3,}/', "\n\n", $content);
    $content = preg_replace('/<p>\s*<\/p>/i', '', $content);
    $content = preg_replace('/<li>\s*<\/li>/i', '', $content);
    
    if ($content !== $original && strlen(trim($content)) > 50) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $fixed++;
    }
}

echo "Fixed: $fixed posts\n\n";

// Verify
echo "=== VERIFICATION ===\n";
$remaining = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post' AND post_content LIKE '%[Continued with Model%'"
);
echo "Posts with [Continued with Model]: $remaining\n";

$remaining2 = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post' AND post_content LIKE '%Thinking. 1.%'"
);
echo "Posts with Thinking. 1.: $remaining2\n";

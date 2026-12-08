<?php
/**
 * Strip remaining inline "Thinking. 1." LLM chain-of-thought blocks.
 * Format: "Thinking. 1.  <strong>Analyze the ...</strong>..." embedded mid-content.
 * These appear as plain text with <strong>/<em> tags, not wrapped in <p>.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== STRIP INLINE THINKING BLOCKS ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%Thinking. 1.%'"
);

echo "Posts to fix: " . count($posts) . "\n\n";

$fixed = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // Strategy: Find "Thinking. 1." and remove everything from there
    // until the next <h2>, <h3>, or <p> with substantial content
    // The thinking block typically ends when real article content resumes
    
    $pos = strpos($content, 'Thinking. 1.');
    if ($pos === false) continue;
    
    // Find the end of the thinking block
    // Look for the next heading or paragraph with real content
    $search_from = $pos;
    $end = strlen($content);
    
    // Pattern 1: Next <h2> or <h3> heading
    if (preg_match('/<h[23][^>]*>/i', substr($content, $search_from, 50000), $m, PREG_OFFSET_CAPTURE)) {
        $end = $search_from + $m[0][1];
    }
    // Pattern 2: Next <p> with substantial text (not thinking continuation)
    elseif (preg_match('/<p>[A-Z][a-z]{3,}[^<]{50,}/', substr($content, $search_from, 50000), $m, PREG_OFFSET_CAPTURE)) {
        $end = $search_from + $m[0][1];
    }
    // Pattern 3: Next <li> with substantial text
    elseif (preg_match('/<li><strong>[A-Z]/', substr($content, $search_from, 50000), $m, PREG_OFFSET_CAPTURE)) {
        $end = $search_from + $m[0][1];
    }
    
    // Remove the thinking block
    $content = substr_replace($content, '', $pos, $end - $pos);
    
    // Clean up
    $content = preg_replace('/\n{3,}/', "\n\n", $content);
    $content = preg_replace('/<p>\s*<\/p>/i', '', $content);
    $content = preg_replace('/<li>\s*<\/li>/i', '', $content);
    
    if (strlen(trim($content)) > 50) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $fixed++;
    }
}

echo "Fixed: $fixed posts\n\n";

// Verify
$remaining = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post' AND post_content LIKE '%Thinking. 1.%'"
);
echo "Remaining with Thinking. 1.: $remaining\n";

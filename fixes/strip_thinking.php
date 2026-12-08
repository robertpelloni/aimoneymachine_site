<?php
/**
 * Strip LLM chain-of-thought blocks from WordPress posts.
 * 
 * These blocks look like:
 *   Thinking. 1.  **Analyze the Request:**
 *     * **Topic:** ...
 *     * **Word Count:** ...
 *     * **Tone:** ...
 *   2.  **Outline the Article:**
 *   ...
 *   3.  **Write the Article:**
 *   ...
 *   # Actual Article Title
 * 
 * The real article content starts at the first markdown H1 (#) or HTML heading.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== STRIP LLM THINKING BLOCKS ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND (post_content LIKE 'Thinking.%' OR post_content LIKE '%**Analyze the Request%')"
);

echo "Posts to fix: " . count($posts) . "\n\n";

$fixed = 0;
$skipped = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original_len = strlen($content);
    
    // Strategy 1: Find where the actual article starts
    // Look for the first markdown H1 (# ) or HTML <h1>/<h2>
    $pos = false;
    
    // Try markdown H1 first
    if (preg_match('/^#\s+/m', $content, $m, PREG_OFFSET_CAPTURE)) {
        $pos = $m[0][1];
    }
    // Try HTML heading
    elseif (preg_match('/<h[12][^>]*>/i', $content, $m, PREG_OFFSET_CAPTURE)) {
        $pos = $m[0][1];
    }
    // Try "Article:" or similar markers
    elseif (preg_match('/^(Article|Title|Post):\s*/mi', $content, $m, PREG_OFFSET_CAPTURE)) {
        $pos = $m[0][1];
    }
    
    if ($pos !== false && $pos > 0) {
        // Strip everything before the actual article
        $content = substr($content, $pos);
        
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $fixed++;
        $removed = $original_len - strlen($content);
        echo "  [FIXED] [" . $p->ID . "] Removed $removed bytes of thinking\n";
    } else {
        // Strategy 2: Remove thinking patterns inline
        $original = $content;
        
        // Remove "Thinking. N." blocks
        $content = preg_replace('/^Thinking\.\s*\d+\.\s+\*\*[^*]+\*\*:?\s*.*?(?=\n#|\n\n#|<h[12]|$)/ims', '', $content);
        
        // Remove "Analyze the Request" blocks
        $content = preg_replace('/\*?\*?Analyze the Request:?\*?\*?.*?(?=\n#|\n\n#|<h[12]|$)/ims', '', $content);
        
        // Remove outline blocks
        $content = preg_replace('/\*?\*?Outline the Article:?\*?\*?.*?(?=\n#|\n\n#|<h[12]|$)/ims', '', $content);
        
        // Remove "Write the Article" blocks
        $content = preg_replace('/\*?\*?Write the Article:?\*?\*?.*?(?=\n#|\n\n#|<h[12]|$)/ims', '', $content);
        
        // Clean up leading whitespace
        $content = ltrim($content);
        
        if ($content !== $original && strlen($content) > 100) {
            wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
            $fixed++;
            echo "  [FIXED] [" . $p->ID . "] Inline thinking removed\n";
        } else {
            $skipped++;
            echo "  [SKIP]  [" . $p->ID . "] No safe extraction point\n";
        }
    }
}

echo "\n=== RESULTS ===\n";
echo "Fixed: $fixed\n";
echo "Skipped: $skipped\n";
echo "Total processed: " . count($posts) . "\n";

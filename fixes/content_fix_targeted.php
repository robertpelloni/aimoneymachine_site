<?php
/**
 * Targeted fix for remaining content artifacts.
 * 
 * 1. Remove stray leading quote+angle artifacts: '<h1> -> <h1>
 * 2. Strip deep LLM chain-of-thought from post 37
 * 3. Clean up orphaned closing tags
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== TARGETED CONTENT FIX ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post'"
);

$fixed = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // 1. Remove stray quote artifacts before headings and paragraphs
    $content = preg_replace('/^\'<(h[1-6]|p|div|figure)/m', '<$1', $content);
    $content = preg_replace('/\'<(h[1-6]|p|div|figure)/', '<$1', $content);
    
    // 2. Remove orphaned </p> after headings
    $content = preg_replace('/(<\/h[1-6]>)\s*<\/p>/i', '$1', $content);
    
    // 3. Strip LLM thinking: "Let's be very careful..." and similar
    // These appear as <p> or <strong> blocks with planning language
    $thinking_markers = [
        "Let's be very careful",
        "Let's outline the entire",
        "Let's outline",
        "I need to write a very substantial",
        "Chunk 1 Title:",
        "Chunk 2 Title:",
        "Chunk 3 Title:",
        "Introduction to the Chunk",
        "Transition from the intro",
    ];
    
    foreach ($thinking_markers as $marker) {
        $pos = strpos($content, $marker);
        if ($pos !== false) {
            // Find the start of this thinking block (back up to nearest <p>, <strong>, or newline)
            $block_start = $pos;
            while ($block_start > 0 && $content[$block_start - 1] !== '>' && $content[$block_start - 1] !== "\n") {
                $block_start--;
            }
            // Also check for opening tag
            $tag_start = strrpos(substr($content, 0, $pos), '<p>');
            if ($tag_start !== false && $tag_start > $block_start - 100) {
                $block_start = $tag_start;
            }
            
            // Find the end: next <h1>, <h2>, or double newline after substantial content
            $search_from = $pos + strlen($marker);
            $end = strlen($content);
            
            // Look for heading markers
            if (preg_match('/<h[12]/i', substr($content, $search_from, 5000), $m, PREG_OFFSET_CAPTURE)) {
                $end = $search_from + $m[0][1];
            }
            // Look for "..." pattern indicating end of thinking
            elseif (preg_match('/\.\.\.\s*`/', substr($content, $search_from, 2000), $m, PREG_OFFSET_CAPTURE)) {
                $end = $search_from + $m[0][1] + strlen($m[0][0]);
            }
            
            // Remove the thinking block
            $content = substr_replace($content, '', $block_start, $end - $block_start);
        }
    }
    
    // 4. Clean up remaining artifacts
    $content = preg_replace('/\n{3,}/', "\n\n", $content);
    $content = preg_replace('/<p>\s*<\/p>/i', '', $content);
    
    if ($content !== $original && strlen(trim($content)) > 50) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $fixed++;
        echo "  [FIXED] [" . $p->ID . "] " . substr($p->post_title, 0, 50) . "\n";
    }
}

echo "\n=== RESULTS ===\n";
echo "Posts fixed: $fixed\n";

// Verify
echo "\n=== VERIFICATION ===\n";
$remaining = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%Analyze the Request%'"
);
echo "Posts with 'Analyze the Request': $remaining\n";

$remaining2 = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%Let''s be very careful%'"
);
echo "Posts with 'Let's be very careful': $remaining2\n";

$remaining3 = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%''<h%'"
);
echo "Posts with stray quote artifacts: $remaining3\n";

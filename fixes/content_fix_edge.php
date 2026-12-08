<?php
/**
 * Strip residual LLM thinking blocks (pass 8 - edge cases).
 * These survive because they appear mid-sentence without <p> or heading boundaries.
 * Pattern: "...textThinking. 1.  <strong>Analyze the..." — glued to real content.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== STRIP RESIDUAL THINKING BLOCKS ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND (post_content LIKE '%Thinking. 1.%' OR post_content LIKE '%Analyze the Request%')"
);

echo "Posts to fix: " . count($posts) . "\n\n";

$fixed = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // Pattern: "xxxThinking. 1.  <strong>Analyze the..." — find the "Thinking." and
    // remove everything from there to the next <h2>, <h3>, </li>, or </ol>/</ul>
    // We need to keep the real content BEFORE "Thinking." and AFTER the block.
    
    // Find all occurrences
    $offset = 0;
    while (($pos = strpos($content, 'Thinking. 1.', $offset)) !== false) {
        // Find the end: next heading or list close
        $search_from = $pos + 12;
        $remaining = substr($content, $search_from, 50000);
        
        $end = false;
        
        // Look for heading
        if (preg_match('/<h[23][^>]*>/i', $remaining, $m, PREG_OFFSET_CAPTURE)) {
            $end = $search_from + $m[0][1];
        }
        // Look for closing list items
        elseif (preg_match('/<\/li>\s*<\/[ou]l>/i', $remaining, $m, PREG_OFFSET_CAPTURE)) {
            $end = $search_from + $m[0][1] + strlen($m[0][0]);
        }
        // Look for </li> followed by new <li> with real content
        elseif (preg_match('/<\/li>\s*<li><strong>[A-Z]/i', $remaining, $m, PREG_OFFSET_CAPTURE)) {
            $end = $search_from + $m[0][1];
        }
        // Look for <p> with substantial text
        elseif (preg_match('/<p>[A-Z][a-z]{3,}[^<]{50,}/', $remaining, $m, PREG_OFFSET_CAPTURE)) {
            $end = $search_from + $m[0][1];
        }
        
        if ($end === false) {
            // Can't find safe end — skip this occurrence
            $offset = $pos + 12;
            continue;
        }
        
        // Also trim back to word boundary before "Thinking."
        // The text before "Thinking." might be cut mid-word
        $cut_start = $pos;
        // Move back to last space or tag close
        while ($cut_start > 0 && !in_array($content[$cut_start - 1], [' ', '>', "\n"])) {
            $cut_start--;
        }
        
        // Remove the thinking block
        $content = substr_replace($content, '', $cut_start, $end - $cut_start);
        $offset = $cut_start;
    }
    
    // Same for "Analyze the Request" that aren't preceded by "Thinking. 1."
    $offset = 0;
    while (($pos = strpos($content, 'Analyze the Request', $offset)) !== false) {
        $search_from = $pos + 19;
        $remaining = substr($content, $search_from, 50000);
        
        $end = false;
        if (preg_match('/<h[23][^>]*>/i', $remaining, $m, PREG_OFFSET_CAPTURE)) {
            $end = $search_from + $m[0][1];
        } elseif (preg_match('/<\/li>\s*<\/[ou]l>/i', $remaining, $m, PREG_OFFSET_CAPTURE)) {
            $end = $search_from + $m[0][1] + strlen($m[0][0]);
        }
        
        if ($end === false) {
            $offset = $pos + 19;
            continue;
        }
        
        $cut_start = $pos;
        while ($cut_start > 0 && !in_array($content[$cut_start - 1], [' ', '>', "\n"])) {
            $cut_start--;
        }
        
        $content = substr_replace($content, '', $cut_start, $end - $cut_start);
        $offset = $cut_start;
    }
    
    // Clean up
    $content = preg_replace('/\n{3,}/', "\n\n", $content);
    $content = preg_replace('/<p>\s*<\/p>/i', '', $content);
    $content = preg_replace('/<li>\s*<\/li>/i', '', $content);
    
    if (strlen(trim($content)) > 50) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $fixed++;
        echo "  [FIXED] [" . $p->ID . "] " . substr($p->post_title, 0, 50) . "\n";
    }
}

echo "\n=== RESULTS ===\n";
echo "Fixed: $fixed\n";

// Verify
$remaining = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post' 
     AND (post_content LIKE '%Thinking. 1.%' OR post_content LIKE '%Analyze the Request%')"
);
echo "Remaining: $remaining\n";

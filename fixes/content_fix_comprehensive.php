<?php
/**
 * Comprehensive content fix for Google "low value content" rejection.
 * 
 * Fixes:
 * 1. Strip LLM chain-of-thought blocks ("Thinking. 1. **Analyze the Request:**...")
 * 2. Remove BOM characters and markdown code fences
 * 3. Clean up corrupted HTML artifacts
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== COMPREHENSIVE CONTENT FIX ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post'"
);

echo "Total posts: " . count($posts) . "\n\n";

$stats = [
    'thinking_stripped' => 0,
    'bom_removed' => 0,
    'code_fence_fixed' => 0,
    'html_cleaned' => 0,
    'skipped' => 0,
];

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    $changed = false;
    
    // 1. Remove BOM characters
    $content = str_replace("\xEF\xBB\xBF", '', $content);
    $content = str_replace('﻿', '', $content);
    if ($content !== $original) {
        $stats['bom_removed']++;
        $changed = true;
    }
    
    // 2. Fix markdown code fences rendered as text
    // Pattern: <p>&#8220;`html</p> or <p>"`html</p>
    $content = preg_replace('/<p>[&#8220;"\'`]*`?(html|php|css|js|python|bash)?`?<\/p>/i', '', $content);
    // Pattern: ```html or ``` at start/end
    $content = preg_replace('/^```(html|php|css|js|python|bash)?\s*$/m', '', $content);
    // Pattern: `html` inline
    $content = str_replace(['`html`', '`php`', '`css`', '`js`'], '', $content);
    
    if ($content !== $original) {
        $stats['code_fence_fixed']++;
        $changed = true;
    }
    
    // 3. Strip LLM thinking blocks
    // The thinking block typically appears after a figure or at the start
    // and contains "Thinking." or "Analyze the Request" followed by numbered steps
    // The actual article starts at the first <h1> or <h2> or # heading
    
    $thinking_patterns = [
        // "Thinking. 1. **Analyze the Request:**..." blocks
        '/^[\s<figure][\s\S]*?Thinking\.\s*\d+\.[\s\S]*?(?=<h[12]|#\s)/i',
        // "Thinking." at start of content
        '/^<p>[\s]*Thinking\.[\s\S]*?(?=<h[12]|#\s)/i',
        // "Analyze the Request" blocks
        '/[\s\S]*?Analyze the Request:?\*?\*?[\s\S]*?(?=<h[12]|#\s)/i',
    ];
    
    foreach ($thinking_patterns as $pattern) {
        if (preg_match($pattern, $content, $m)) {
            $content = substr($content, strlen($m[0]));
            $changed = true;
            $stats['thinking_stripped']++;
            break;
        }
    }
    
    // 4. Clean up HTML artifacts
    // Remove empty <p> tags
    $content = preg_replace('/<p>\s*<\/p>/i', '', $content);
    // Remove stray backticks
    $content = str_replace(['`html', 'html`', '`php', 'php`'], '', $content);
    // Clean up multiple blank lines
    $content = preg_replace('/\n{3,}/', "\n\n", $content);
    
    if ($content !== $original) {
        $stats['html_cleaned']++;
        $changed = true;
    }
    
    // Save if changed
    if ($changed && strlen(trim($content)) > 100) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
    } else {
        $stats['skipped']++;
    }
}

echo "=== RESULTS ===\n";
echo "Thinking blocks stripped: {$stats['thinking_stripped']}\n";
echo "BOM characters removed: {$stats['bom_removed']}\n";
echo "Code fences fixed: {$stats['code_fence_fixed']}\n";
echo "HTML cleaned: {$stats['html_cleaned']}\n";
echo "Skipped (no change): {$stats['skipped']}\n";

// Verify
echo "\n=== VERIFICATION ===\n";
$remaining = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND (post_content LIKE '%Thinking. 1.%' OR post_content LIKE '%Analyze the Request%')"
);
echo "Posts still with thinking blocks: $remaining\n";

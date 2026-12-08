<?php
/**
 * Final pass: strip remaining deep LLM chain-of-thought blocks.
 * 
 * Patterns found:
 * 1. <p>[Continued with Model: ... | Provider: ...]</p>
 *    <p>Thinking. 1. <strong>Analyze the Request:</strong>...
 * 2. Mid-content "Thinking. 1." blocks with <strong>Role:</strong> etc.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== FINAL THINKING BLOCK STRIP ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND (post_content LIKE '%Thinking. 1.%' 
          OR post_content LIKE '%Analyze the Request%'
          OR post_content LIKE '%[Continued with Model%')"
);

echo "Posts to fix: " . count($posts) . "\n\n";

$fixed = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // Pattern 1: Remove "[Continued with Model...]" blocks and everything after
    // until the next <h2> or substantial content
    $content = preg_replace(
        '/<p>\[Continued with Model:[^\]]*\]<\/p>[\s\S]*?(?=<h[12][^>]*>|<p>[A-Z][a-z]{3,})/i',
        '',
        $content
    );
    
    // Pattern 2: Remove "Thinking. 1." blocks mid-content
    // From "Thinking. 1." to next <h2> or <p> with real content
    $content = preg_replace(
        '/<p>Thinking\.\s*\d+\.[\s\S]*?(?=<h[12][^>]*>|<p>[A-Z][a-z]{3,}\s)/i',
        '',
        $content
    );
    
    // Pattern 3: Remove standalone "Thinking. 1." blocks without <p> wrapper
    $content = preg_replace(
        '/\s*Thinking\.\s*\d+\.\s+<strong>Analyze the Request:?<\/strong>[\s\S]*?(?=<h[12][^>]*>|<p>[A-Z][a-z]{3,}\s|<ol>|<ul>)/i',
        '',
        $content
    );
    
    // Pattern 4: Remove "Let's be very careful" blocks
    $content = preg_replace(
        "/<p>Let's be very careful[\s\S]*?(?=<h[12][^>]*>|<p>[A-Z][a-z]{3,}\s)/i",
        '',
        $content
    );
    
    // Pattern 5: Remove "Chunk N Title:" blocks
    $content = preg_replace(
        '/<p>Chunk \d+ Title:[\s\S]*?(?=<h[12][^>]*>|<p>[A-Z][a-z]{3,}\s)/i',
        '',
        $content
    );
    
    // Clean up
    $content = preg_replace('/\n{3,}/', "\n\n", $content);
    $content = preg_replace('/<p>\s*<\/p>/i', '', $content);
    
    if ($content !== $original && strlen(trim($content)) > 50) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $fixed++;
        echo "  [FIXED] [" . $p->ID . "] " . substr($p->post_title, 0, 50) . "\n";
    } else {
        echo "  [SKIP]  [" . $p->ID . "] No change\n";
    }
}

echo "\n=== RESULTS ===\n";
echo "Fixed: $fixed\n";

// Final verification
echo "\n=== FINAL VERIFICATION ===\n";
$checks = [
    'Analyze the Request' => 'LLM planning',
    'Thinking. 1.' => 'Chain-of-thought',
    '[Continued with Model' => 'Model continuation',
    "Let's be very careful" => 'LLM reasoning',
];
foreach ($checks as $pat => $desc) {
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post' AND post_content LIKE %s",
        '%' . $wpdb->esc_like($pat) . '%'
    ));
    echo "  $desc: $count posts remaining\n";
}

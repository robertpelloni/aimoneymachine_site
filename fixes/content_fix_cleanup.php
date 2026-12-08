<?php
/**
 * Final cleanup pass: remove remaining LLM artifacts.
 * Targets: [Continued with Model], residual Thinking blocks, stray quote artifacts.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== FINAL CLEANUP PASS ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND (post_content LIKE '%[Continued with Model%' 
          OR post_content LIKE '%Thinking. 1.%'
          OR post_content LIKE '%Analyze the Request%')"
);

echo "Posts to clean: " . count($posts) . "\n\n";

$fixed = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // 1. Remove [Continued with Model...] blocks and everything after until next heading
    $content = preg_replace(
        '/<p>\[Continued with Model:[^\]]*\]<\/p>[\s\S]*?(?=<h[12][^>]*>)/i',
        '',
        $content
    );
    
    // 2. Remove residual Thinking blocks (any format)
    $content = preg_replace(
        '/<p>Thinking\.\s*\d+\.[\s\S]*?(?=<h[12][^>]*>)/i',
        '',
        $content
    );
    
    // 3. Remove "Analyze the Request" blocks
    $content = preg_replace(
        '/<p>[^<]*Analyze the Request:[\s\S]*?(?=<h[12][^>]*>)/i',
        '',
        $content
    );
    
    // 4. Remove stray quote artifacts
    $content = preg_replace('/^\'<(h[1-6]|p|div|figure)/m', '<$1', $content);
    
    // 5. Clean up empty paragraphs and excessive whitespace
    $content = preg_replace('/<p>\s*<\/p>/i', '', $content);
    $content = preg_replace('/\n{3,}/', "\n\n", $content);
    
    if ($content !== $original && strlen(trim($content)) > 50) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $fixed++;
    }
}

echo "Fixed: $fixed posts\n\n";

// Final verification
echo "=== FINAL STATUS ===\n";
$checks = [
    '[Continued with Model' => 'Model continuation',
    'Thinking. 1.' => 'Chain-of-thought',
    'Analyze the Request' => 'LLM planning',
];
foreach ($checks as $pat => $desc) {
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post' AND post_content LIKE %s",
        '%' . $wpdb->esc_like($pat) . '%'
    ));
    echo "  $desc: $count posts\n";
}

echo "\nTotal posts: " . $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post'"
) . "\n";

<?php
/**
 * AI Cliché Varier - Pass 6 (final sweep).
 * 
 * Handles remaining "Whether you" (119) and "In today" (36)
 * with broader pattern matching including all HTML entity variants.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== AI CLICHÉ VARIER - PASS 6 ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post'"
);

$changed = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // Normalize ALL apostrophe variants to plain ' first, then replace
    $apostrophe_variants = ['&#8217;', '&rsquo;', '&#39;', '\'', "\u{2019}", "\u{2018}"];
    foreach ($apostrophe_variants as $a) {
        $content = str_replace("Whether you{$a}re", 'If you are', $content);
        $content = str_replace("Whether you{$a}re", 'If you are', $content);
        $content = str_replace("In today{$a}s", 'The', $content);
    }
    
    // Direct replacements for any remaining
    $content = preg_replace('/Whether you\'re/i', 'If you are', $content);
    $content = preg_replace('/Whether you&#8217;re/i', 'If you are', $content);
    $content = preg_replace('/Whether you&rsquo;re/i', 'If you are', $content);
    
    // "In today" at start of sentence/paragraph
    $content = preg_replace('/In today\'s (\w+)/i', 'The $1', $content);
    $content = preg_replace('/In today&#8217;s (\w+)/i', 'The $1', $content);
    $content = preg_replace('/In today&rsquo;s (\w+)/i', 'The $1', $content);
    
    // Bare "In today" (no apostrophe-s)
    $content = preg_replace('/\bIn today\b/i', 'Today', $content);
    
    // "Whether you" bare
    $content = preg_replace('/\bWhether you\b/i', 'If you', $content);
    
    if ($content !== $original) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $changed++;
    }
}

echo "Posts modified: $changed\n\n";

// Final verification
echo "=== FINAL STATUS ===\n";
$checks = [
    'Whether you' => 'Template phrase',
    'In today' => 'Generic openings',
    'leverage' => 'Buzzword',
    'Key Takeaways' => 'Template structure',
    'comprehensive guide' => 'Template phrase',
    'In conclusion' => 'Generic conclusion',
    'game-changing' => 'AI cliche',
    'rapidly evolving' => 'AI cliche',
    'harness the power' => 'Buzzword',
    'dive deep' => 'AI cliche',
];
foreach ($checks as $pat => $desc) {
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM wp_posts 
         WHERE post_status = 'publish' AND post_type = 'post' 
         AND post_content LIKE %s",
        '%' . $wpdb->esc_like($pat) . '%'
    ));
    $status = $count == 0 ? 'CLEAN' : "$count posts";
    echo "$desc ($pat): $status\n";
}

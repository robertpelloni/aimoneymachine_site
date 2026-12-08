<?php
/**
 * AI Cliché Varier - Pass 2.
 * 
 * Broader matching for patterns that survived pass 1:
 * - "Whether you" (231 posts) - match all variants
 * - "In today" (95 posts) - match all variants  
 * - "comprehensive guide" (72 posts)
 * - "In conclusion" (34 posts)
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== AI CLICHÉ VARIER - PASS 2 ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post'"
);

$replacements = [
    // "Whether you're..." - all variants
    '/Whether you\'re a\b/i' => ['If you\'re a', 'As a'],
    '/Whether you\'re new/i' => ['If you\'re new', 'Starting out'],
    '/Whether you\'re an/i' => ['If you\'re an', 'As an'],
    '/Whether you\'re looking/i' => ['If you\'re looking', 'When looking'],
    '/Whether you want/i' => ['If you want', 'To'],
    '/Whether you need/i' => ['If you need', 'For'],
    '/Whether you are/i' => ['If you are', 'As'],
    
    // "In today's..." - all variants
    '/In today\'s fast-paced/i' => ['The modern', 'Current'],
    '/In today\'s rapidly evolving/i' => ['The evolving', 'Modern'],
    '/In today\'s competitive/i' => ['The competitive', 'Modern'],
    '/In today\'s digital/i' => ['The digital', 'Online'],
    '/In today\'s world/i' => ['Today', 'Now'],
    '/In today\'s market/i' => ['The current market', 'Markets'],
    '/In today\'s business/i' => ['Modern business', 'Business'],
    
    // "comprehensive guide"
    '/comprehensive guide/i' => ['complete walkthrough', 'full breakdown', 'detailed look', 'step-by-step'],
    
    // "In conclusion"
    '/In conclusion/i' => ['The bottom line', 'Looking ahead', 'What this means'],
    
    // "It is important to note"
    '/It is important to note/i' => ['Keep in mind', 'Note that', 'Remember'],
    
    // "Let us explore"
    '/Let us explore/i' => ['Let\'s look at', 'Consider', 'Here\'s how'],
    
    // "transformative technology"
    '/transformative technology/i' => ['powerful tool', 'game-changer', 'major shift'],
    
    // "rapidly evolving"
    '/rapidly evolving/i' => ['fast-changing', 'constantly shifting', 'moving fast'],
    
    // "game-changing"
    '/game-changing/i' => ['major', 'significant', 'powerful'],
];

$changed = 0;
$total = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    foreach ($replacements as $pattern => $alternatives) {
        if (!preg_match($pattern, $content)) continue;
        
        $replacement = $alternatives[array_rand($alternatives)];
        $content = preg_replace($pattern, $replacement, $content);
        $total++;
    }
    
    if ($content !== $original) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $changed++;
    }
}

echo "Posts modified: $changed\n";
echo "Total replacements: $total\n\n";

// Verify
echo "=== VERIFICATION ===\n";
$checks = [
    'Whether you' => 'Template phrase',
    'In today' => 'Generic openings',
    'comprehensive guide' => 'Template phrase',
    'In conclusion' => 'Generic conclusion',
    'It is important to note' => 'Filler phrase',
    'game-changing' => 'AI cliche',
    'rapidly evolving' => 'AI cliche',
];
foreach ($checks as $pat => $desc) {
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM wp_posts 
         WHERE post_status = 'publish' AND post_type = 'post' 
         AND post_content LIKE %s",
        '%' . $wpdb->esc_like($pat) . '%'
    ));
    echo "$desc ($pat): $count posts\n";
}

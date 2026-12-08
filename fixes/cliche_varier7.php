<?php
/**
 * AI Cliché Varier - Pass 7 (final).
 * 
 * Last sweep for "Whether you" (41 posts). These are likely
 * in HTML attributes, meta descriptions, or complex sentence
 * structures where simple replacement missed them.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== AI CLICHÉ VARIER - PASS 7 (FINAL) ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%Whether you%'"
);

echo "Posts remaining: " . count($posts) . "\n\n";

$changed = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // Nuclear option: replace ALL variants of "Whether you" with "If you"
    // This catches every possible encoding
    $patterns = [
        'Whether you\'re',
        'Whether you&#8217;re',
        'Whether you&rsquo;re',
        'Whether you&#39;re',
        'Whether you&#x27;re',
        "Whether you\u{2019}re",
        'Whether you',
    ];
    
    foreach ($patterns as $pat) {
        $content = str_ireplace($pat, 'If you', $content);
    }
    
    // Also handle "whether you" lowercase (mid-sentence)
    $content = str_ireplace('whether you\'re', 'if you\'re', $content);
    $content = str_ireplace('whether you', 'if you', $content);
    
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
    'whether you' => 'Template phrase (lowercase)',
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

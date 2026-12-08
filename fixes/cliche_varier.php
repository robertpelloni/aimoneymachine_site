<?php
/**
 * AI Cliché Pattern Varier.
 * 
 * Replaces repetitive AI-generated patterns with varied alternatives
 * to reduce Google's "templated content" detection.
 * 
 * Target patterns:
 * - "In today's fast-paced digital landscape" (96 posts)
 * - "leverage" (321 posts)  
 * - "Whether you're a beginner or expert" (231 posts)
 * - "Key Takeaways" (74 posts)
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== AI CLICHÉ VARIER ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post'"
);

echo "Posts to process: " . count($posts) . "\n\n";

$replacements = [
    // Opening phrases - vary these
    'In today\'s fast-paced digital landscape' => [
        'The digital economy moves fast',
        'Modern businesses face a simple reality',
        'Smart operators know',
        'The most successful teams',
        'Companies that adapt fastest',
        'The data tells a clear story',
        'Here\'s what most people miss',
        'The rules have changed',
    ],
    'In today\'s rapidly evolving digital landscape' => [
        'Technology is reshaping',
        'The landscape has shifted',
        'What worked last year won\'t work now',
        'The pace of change has never been faster',
    ],
    'In today\'s competitive digital landscape' => [
        'Standing out online is harder than ever',
        'The competition is fierce',
        'Cutting through the noise',
    ],
    
    // Buzzwords - replace with specific language
    'leverage' => ['use', 'apply', 'tap into', 'put to work', 'harness'],
    'harness the power of' => ['use', 'apply', 'put to work'],
    'unlock the potential' => ['get more from', 'make the most of'],
    'dive deep into' => ['explore', 'examine', 'look at'],
    
    // Template phrases
    'Whether you\'re a beginner or' => [
        'From startups to enterprises',
        'No matter your experience level',
        'Regardless of where you\'re starting',
    ],
    'In this comprehensive guide' => [
        'Here\'s what you need to know',
        'This covers everything',
        'Let\'s break it down',
    ],
    
    // Structural templates
    'Key Takeaways' => [
        'What Matters Most',
        'The Bottom Line',
        'Quick Summary',
        'Essential Points',
    ],
    'Key Benefits' => [
        'Why This Works',
        'What You Get',
        'The Advantages',
    ],
    'Final Thoughts' => [
        'Where to Go From Here',
        'Next Steps',
        'The Path Forward',
    ],
];

$changed = 0;
$total_replacements = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    foreach ($replacements as $pattern => $alternatives) {
        // Only replace if it appears in content
        $pos = stripos($content, $pattern);
        if ($pos === false) continue;
        
        // Pick a random alternative
        $replacement = $alternatives[array_rand($alternatives)];
        
        // Replace all occurrences
        $content = preg_replace('/' . preg_quote($pattern, '/') . '/i', $replacement, $content);
        $total_replacements++;
    }
    
    if ($content !== $original) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $changed++;
    }
}

echo "=== RESULTS ===\n";
echo "Posts modified: $changed\n";
echo "Total replacements: $total_replacements\n\n";

// Verify
echo "=== VERIFICATION ===\n";
$checks = [
    'In today' => 'Generic openings',
    'leverage' => 'Buzzword',
    'Whether you' => 'Template phrase',
    'Key Takeaways' => 'Template structure',
    'comprehensive guide' => 'Template phrase',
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

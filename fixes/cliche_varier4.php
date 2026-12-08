<?php
/**
 * AI Cliché Varier - Pass 4 (deep clean).
 * 
 * Targets remaining patterns with sentence-level replacement:
 * - "Whether you're X" (173 posts) - replace entire opening clause
 * - "In today's X" (82 posts) - replace with varied alternatives
 * - "dive deep" (42 posts)
 * - Other remaining AI artifacts
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== AI CLICHÉ VARIER - PASS 4 ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post'"
);

$changed = 0;
$total = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // "Whether you're X, Y, or Z" -> varied alternatives
    // Pattern: "Whether you're a [noun] or [noun]"
    $content = preg_replace(
        '/Whether you\'re a (beginner|newcomer|newbie|rookie)/i',
        'If you\'re a $1',
        $content
    );
    $content = preg_replace(
        '/Whether you\'re an (expert|experienced|advanced|seasoned)/i',
        'If you\'re an $1',
        $content
    );
    $content = preg_replace(
        '/Whether you\'re (just starting|new to|looking|trying|working|building|running|managing|creating|selling|investing|trading)/i',
        'If you\'re $1',
        $content
    );
    $content = preg_replace(
        '/Whether you\'re (a|an) ([a-z]+) (or|and)/i',
        'If you\'re $1 $2 $3',
        $content
    );
    
    // Generic "Whether you're" fallback
    $content = preg_replace('/Whether you\'re\b/i', 'If you\'re', $content);
    $content = preg_replace('/Whether you are\b/i', 'If you are', $content);
    
    // "In today's X" -> varied
    $alternatives = [
        '/In today\'s fast-paced world/i' => ['The pace of business today', 'Modern business moves fast', 'Today\'s landscape'],
        '/In today\'s digital landscape/i' => ['The digital landscape', 'Online business today', 'The digital world'],
        '/In today\'s digital age/i' => ['The digital age', 'Modern technology', 'Today\'s tech landscape'],
        '/In today\'s digital world/i' => ['The digital world', 'Online today', 'The connected world'],
        '/In today\'s competitive market/i' => ['The competitive market', 'Standing out today', 'The current market'],
        '/In today\'s competitive landscape/i' => ['The competitive landscape', 'Competition today', 'The current landscape'],
        '/In today\'s business world/i' => ['The business world', 'Modern business', 'Today\'s market'],
        '/In today\'s marketplace/i' => ['The marketplace', 'Today\'s market', 'The current market'],
        '/In today\'s world/i' => ['Today', 'Now', 'Currently'],
        '/In today\'s market/i' => ['The market', 'Today\'s market', 'The current market'],
        '/In today\'s economy/i' => ['The economy', 'Today\'s economy', 'The current economy'],
        '/In today\'s society/i' => ['Society today', 'Modern life', 'Today\'s world'],
        '/In today\'s environment/i' => ['The environment', 'Today\'s landscape', 'The current environment'],
    ];
    
    foreach ($alternatives as $pattern => $replacements) {
        if (preg_match($pattern, $content)) {
            $replacement = $replacements[array_rand($replacements)];
            $content = preg_replace($pattern, $replacement, $content);
        }
    }
    
    // Generic "In today's" fallback
    $content = preg_replace('/In today\'s (\w+)/i', 'The $1', $content);
    
    // "dive deep" variants
    $content = preg_replace('/dive deep(?:er)? into/i', 'explore', $content);
    $content = preg_replace('/dive deep(?:er)?/i', 'look closer', $content);
    $content = preg_replace('/deep dive into/i', 'closer look at', $content);
    $content = preg_replace('/deep dive/i', 'closer look', $content);
    
    // Other remaining patterns
    $content = preg_replace('/It\'s important to (note|remember|understand)/i', 'Keep in mind', $content);
    $content = preg_replace('/It is important to (note|remember|understand)/i', 'Keep in mind', $content);
    $content = preg_replace('/Let\'s (explore|dive|take a look)/i', 'Let\'s look at', $content);
    $content = preg_replace('/Let us (explore|dive|take a look)/i', 'Let\'s look at', $content);
    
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
    'dive deep' => 'AI cliche',
    'deep dive' => 'AI cliche',
    'leverage' => 'Buzzword',
    'Key Takeaways' => 'Template structure',
    'comprehensive guide' => 'Template phrase',
    'In conclusion' => 'Generic conclusion',
    'game-changing' => 'AI cliche',
    'rapidly evolving' => 'AI cliche',
    'harness the power' => 'Buzzword',
    'It is important to note' => 'Filler phrase',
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

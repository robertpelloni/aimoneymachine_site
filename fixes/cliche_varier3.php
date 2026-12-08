<?php
/**
 * AI Cliché Varier - Pass 3 (final).
 * 
 * Handles remaining patterns with context-aware replacement:
 * - "Whether you're..." at sentence start (195 posts)
 * - "In today's..." at paragraph start (89 posts)
 * 
 * Strategy: Replace the entire sentence opening, not just the phrase,
 * to avoid grammatical breakage.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== AI CLICHÉ VARIER - PASS 3 ===\n\n";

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
    
    // "Whether you're X or Y" -> "If you're X or Y"
    // This is grammatically safe as a direct substitution
    $content = preg_replace('/Whether you\'re\b/i', 'If you\'re', $content);
    $content = preg_replace('/Whether you are\b/i', 'If you are', $content);
    $content = preg_replace('/Whether you want\b/i', 'If you want', $content);
    $content = preg_replace('/Whether you need\b/i', 'If you need', $content);
    $content = preg_replace('/Whether you have\b/i', 'If you have', $content);
    $content = preg_replace('/Whether you use\b/i', 'If you use', $content);
    $content = preg_replace('/Whether you choose\b/i', 'If you choose', $content);
    $content = preg_replace('/Whether you decide\b/i', 'If you decide', $content);
    $content = preg_replace('/Whether you look\b/i', 'If you look', $content);
    $content = preg_replace('/Whether you go\b/i', 'If you go', $content);
    $content = preg_replace('/Whether you run\b/i', 'If you run', $content);
    $content = preg_replace('/Whether you build\b/i', 'If you build', $content);
    $content = preg_replace('/Whether you sell\b/i', 'If you sell', $content);
    $content = preg_replace('/Whether you create\b/i', 'If you create', $content);
    $content = preg_replace('/Whether you manage\b/i', 'If you manage', $content);
    $content = preg_replace('/Whether you plan\b/i', 'If you plan', $content);
    $content = preg_replace('/Whether you work\b/i', 'If you work', $content);
    $content = preg_replace('/Whether you invest\b/i', 'If you invest', $content);
    $content = preg_replace('/Whether you trade\b/i', 'If you trade', $content);
    $content = preg_replace('/Whether you start\b/i', 'If you start', $content);
    $content = preg_replace('/Whether you launch\b/i', 'If you launch', $content);
    $content = preg_replace('/Whether you focus\b/i', 'If you focus', $content);
    $content = preg_replace('/Whether you try\b/i', 'If you try', $content);
    $content = preg_replace('/Whether you aim\b/i', 'If you aim', $content);
    $content = preg_replace('/Whether you prefer\b/i', 'If you prefer', $content);
    $content = preg_replace('/Whether you rely\b/i', 'If you rely', $content);
    $content = preg_replace('/Whether you depend\b/i', 'If you depend', $content);
    $content = preg_replace('/Whether you\'ve\b/i', 'If you\'ve', $content);
    
    // "In today's X" -> context-aware replacement
    $openings = [
        'In today\'s fast-paced world' => 'The pace of business today',
        'In today\'s fast-paced digital' => 'The digital economy',
        'In today\'s digital age' => 'The digital age',
        'In today\'s digital world' => 'The digital world',
        'In today\'s digital-first' => 'The digital-first',
        'In today\'s hyper-connected' => 'The hyper-connected',
        'In today\'s technology-driven' => 'The technology-driven',
        'In today\'s data-driven' => 'The data-driven',
        'In today\'s AI-powered' => 'The AI-powered',
        'In today\'s online' => 'The online',
        'In today\'s global' => 'The global',
        'In today\'s crowded' => 'The crowded',
        'In today\'s noisy' => 'The noisy',
        'In today\'s saturated' => 'The saturated',
        'In today\'s uncertain' => 'The uncertain',
        'In today\'s volatile' => 'The volatile',
        'In today\'s complex' => 'The complex',
        'In today\'s dynamic' => 'The dynamic',
        'In today\'s ever-changing' => 'The ever-changing',
        'In today\'s multi-channel' => 'The multi-channel',
        'In today\'s content-saturated' => 'The content-saturated',
        'In today\'s attention' => 'The attention',
    ];
    
    foreach ($openings as $from => $to) {
        $content = str_ireplace($from, $to, $content);
    }
    
    // Generic fallback for remaining "In today's"
    $content = preg_replace('/In today\'s (\w+)/i', 'The $1', $content);
    
    if ($content !== $original) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $changed++;
    }
}

echo "Posts modified: $changed\n\n";

// Verify
echo "=== FINAL VERIFICATION ===\n";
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

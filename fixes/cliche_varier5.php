<?php
/**
 * AI Cliché Varier - Pass 5 (HTML entity apostrophes).
 * 
 * The remaining "Whether you're" and "In today's" use &#8217; (HTML entity)
 * instead of plain apostrophe. Previous regex passes missed these.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== AI CLICHÉ VARIER - PASS 5 ===\n\n";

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
    
    // HTML entity apostrophe versions
    // "Whether you&#8217;re" -> "If you're"
    $content = preg_replace('/Whether you&#8217;re\b/i', 'If you&#8217;re', $content);
    $content = preg_replace('/Whether you&#8217;re\b/i', 'If you&#8217;re', $content);
    $content = preg_replace('/Whether you&rsquo;re\b/i', 'If you&rsquo;re', $content);
    $content = preg_replace('/Whether you&#39;re\b/i', 'If you&#39;re', $content);
    
    // "In today&#8217;s" -> varied
    $alternatives = [
        '/In today&#8217;s fast-paced/i' => ['The fast-paced', 'Modern'],
        '/In today&#8217;s competitive/i' => ['The competitive', 'Modern'],
        '/In today&#8217;s digital/i' => ['The digital', 'Online'],
        '/In today&#8217;s rapidly evolving/i' => ['The evolving', 'Fast-changing'],
        '/In today&#8217;s interconnected/i' => ['The interconnected', 'Global'],
        '/In today&#8217;s data-driven/i' => ['The data-driven', 'Data-rich'],
        '/In today&#8217;s technology-driven/i' => ['The technology-driven', 'Tech-powered'],
        '/In today&#8217;s hyper-connected/i' => ['The hyper-connected', 'Always-on'],
        '/In today&#8217;s global/i' => ['The global', 'Worldwide'],
        '/In today&#8217;s crowded/i' => ['The crowded', 'Busy'],
        '/In today&#8217;s noisy/i' => ['The noisy', 'Cluttered'],
        '/In today&#8217;s saturated/i' => ['The saturated', 'Packed'],
        '/In today&#8217;s uncertain/i' => ['The uncertain', 'Unpredictable'],
        '/In today&#8217;s complex/i' => ['The complex', 'Complicated'],
        '/In today&#8217;s dynamic/i' => ['The dynamic', 'Shifting'],
        '/In today&#8217;s ever-changing/i' => ['The ever-changing', 'Constantly shifting'],
        '/In today&#8217;s multi-channel/i' => ['The multi-channel', 'Omnichannel'],
    ];
    
    foreach ($alternatives as $pattern => $replacements) {
        if (preg_match($pattern, $content)) {
            $replacement = $replacements[array_rand($replacements)];
            $content = preg_replace($pattern, $replacement, $content);
            $total++;
        }
    }
    
    // Generic fallback for remaining "In today&#8217;s X"
    $content = preg_replace('/In today&#8217;s (\w+)/i', 'The $1', $content);
    $content = preg_replace('/In today&rsquo;s (\w+)/i', 'The $1', $content);
    
    if ($content !== $original) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $changed++;
    }
}

echo "Posts modified: $changed\n";
echo "Total replacements: $total\n\n";

// Final verification
echo "=== FINAL STATUS ===\n";
$checks = [
    'Whether you' => 'Template phrase',
    'In today' => 'Generic openings',
    'dive deep' => 'AI cliche',
    'leverage' => 'Buzzword',
    'Key Takeaways' => 'Template structure',
    'comprehensive guide' => 'Template phrase',
    'In conclusion' => 'Generic conclusion',
    'game-changing' => 'AI cliche',
    'rapidly evolving' => 'AI cliche',
    'harness the power' => 'Buzzword',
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

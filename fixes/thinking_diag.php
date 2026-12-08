<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== THINKING BLOCK DIAGNOSIS ===\n\n";

// Find posts still with thinking blocks
$posts = $wpdb->get_results(
    "SELECT ID, LEFT(post_content, 300) as head 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND (post_content LIKE 'Thinking.%' OR post_content LIKE '%**Analyze the Request%')
     LIMIT 10"
);
echo "Posts with Thinking/Analyze blocks: " . count($posts) . "\n\n";
foreach ($posts as $p) {
    echo "[" . $p->ID . "]\n";
    echo substr($p->head, 0, 250) . "\n---\n\n";
}

// Also check for other LLM artifact patterns
$patterns = [
    'Analyze the Request' => 'LLM planning',
    '**Word Count:**' => 'LLM meta',
    '**Tone:**' => 'LLM meta',
    '**Structure:**' => 'LLM meta',
    '**Content requirements:**' => 'LLM meta',
    '**SEO:**' => 'LLM meta',
    '**Target Audience:**' => 'LLM meta',
    'Thinking. 1.' => 'LLM chain-of-thought',
];
echo "=== ARTIFACT PATTERN COUNTS ===\n";
foreach ($patterns as $pat => $desc) {
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post' AND post_content LIKE %s",
        '%' . $wpdb->esc_like($pat) . '%'
    ));
    echo "  $desc ('$pat'): $count posts\n";
}

// Check the specific post format
echo "\n=== SAMPLE THINKING BLOCK (raw) ===\n";
$sample = $wpdb->get_row(
    "SELECT ID, LEFT(post_content, 800) as head 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE 'Thinking.%'
     LIMIT 1"
);
if ($sample) {
    echo "Post ID: " . $sample->ID . "\n";
    echo "RAW:\n";
    echo $sample->head . "\n";
}

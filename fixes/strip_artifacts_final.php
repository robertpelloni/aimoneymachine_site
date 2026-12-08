<?php
/**
 * Strip remaining LLM artifact patterns: "Content Requirements" and "Constraints:"
 * These are thinking-block fragments that survived earlier passes.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

echo "=== STRIP REMAINING LLM ARTIFACTS ===\n\n";

// WordPress wpdb global defined at runtime by wp-load.php
// phpcs:disable WordPress.DB
$posts = $GLOBALS['wpdb']->get_results(
    "SELECT ID, post_title, post_content 
     FROM {$GLOBALS['wpdb']->posts} 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND (post_content LIKE '%Content Requirements%' OR post_content LIKE '%Constraints:%')"
);

echo "Posts to fix: " . count($posts) . "\n\n";

$fixed = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // These appear inside <em> or <strong> blocks as thinking fragments.
    // Pattern: "<em>   <strong>Content Requirements:</strong> ..." or similar
    // Remove from the thinking start to the next real heading/paragraph
    
    // Strategy 1: Remove <em> blocks containing these patterns
    $content = preg_replace('/<em>\s*<strong>Content Requirements:?<\/strong>[\s\S]*?<\/em>/i', '', $content);
    $content = preg_replace('/<em>\s*<strong>Constraints:?<\/strong>[\s\S]*?<\/em>/i', '', $content);
    
    // Strategy 2: Remove inline "Content Requirements:" text and surrounding context
    $content = preg_replace('/<strong>Content Requirements:?<\/strong>\s*[^<]*/i', '', $content);
    $content = preg_replace('/<strong>Constraints:?<\/strong>\s*[^<]*/i', '', $content);
    
    // Strategy 3: Remove standalone text lines with these patterns
    $content = preg_replace('/\s*Content Requirements:\s*[^<\n]*/i', '', $content);
    $content = preg_replace('/\s*Constraints:\s*[^<\n]*/i', '', $content);
    
    // Clean up empty tags
    $content = preg_replace('/<em>\s*<\/em>/i', '', $content);
    $content = preg_replace('/<strong>\s*<\/strong>/i', '', $content);
    $content = preg_replace('/\n{3,}/', "\n\n", $content);
    
    if ($content !== $original && strlen(trim(strip_tags($content))) > 20) {
        $GLOBALS['wpdb']->update($GLOBALS['wpdb']->posts, ['post_content' => $content], ['ID' => $p->ID]);
        $fixed++;
    }
}

echo "Fixed: $fixed posts\n\n";

// Verify
foreach (['Content Requirements', 'Constraints:'] as $pat) {
    $count = $GLOBALS['wpdb']->get_var($GLOBALS['wpdb']->prepare(
        "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->posts} WHERE post_status = 'publish' AND post_type = 'post' AND post_content LIKE %s",
        '%' . $GLOBALS['wpdb']->esc_like($pat) . '%'
    ));
    echo "$pat: " . ($count == 0 ? 'CLEAN' : "$count posts") . "\n";
}

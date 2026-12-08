<?php
/**
 * Fix orphaned posts: 347 of 403 have no inbound links.
 * The internal link builder creates 3 links/post = 1,209 total,
 * concentrated on popular posts. Fix: add 5 more links per post
 * targeting orphaned posts specifically.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== FIX ORPHANED POSTS ===\n\n";

// Get all posts with their categories
$posts = $w->get_results("SELECT ID, post_title, post_name, post_content FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post'");
echo "Total posts: " . count($posts) . "\n\n";

// Find orphaned posts (no inbound links)
$orphaned = [];
foreach ($posts as $p) {
    $like = '%' . $w->esc_like($p->post_name) . '%';
    $linked = $w->get_var($w->prepare(
        "SELECT COUNT(*) FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post' AND ID != %d AND post_content LIKE %s",
        $p->ID,
        $like
    ));
    if ($linked == 0) {
        $orphaned[] = $p;
    }
}

echo "Orphaned posts: " . count($orphaned) . "\n\n";

// For each orphaned post, find 5 other posts that should link to it
// and add a contextual link in their content
$fixed = 0;

foreach ($orphaned as $target) {
    $target_cats = wp_get_post_categories($target->ID);
    
    // Find 5 posts with similar categories that don't already link to this post
    $candidates = [];
    foreach ($posts as $source) {
        if ($source->ID == $target->ID) continue;
        
        // Skip if already links to target
        if (strpos($source->post_content, $target->post_name) !== false) continue;
        
        $source_cats = wp_get_post_categories($source->ID);
        $shared = array_intersect($target_cats, $source_cats);
        if (count($shared) >= 1) {
            $candidates[] = ['post' => $source, 'score' => count($shared)];
        }
    }
    
    // Sort by relevance
    usort($candidates, function($a, $b) { return $b['score'] <=> $a['score']; });
    
    // Take top 5
    $sources = array_slice($candidates, 0, 5);
    
    foreach ($sources as $src) {
        $content = $src['post']->post_content;
        $link = '<a href="/' . $target->post_name . '/" style="color: #d4af37; text-decoration: underline; text-decoration-color: rgba(212,175,55,0.3);">' . $target->post_title . '</a>';
        
        // Insert link at end of content (before related-articles if present)
        $rel_pos = strpos($content, '<div class="related-articles"');
        if ($rel_pos !== false) {
            $content = substr_replace($content, "\n\n<p>See also: " . $link . "</p>\n\n", $rel_pos, 0);
        } else {
            $content .= "\n\n<p>See also: " . $link . "</p>";
        }
        
        $w->update($w->posts, ['post_content' => $content], ['ID' => $src['post']->ID]);
    }
    
    if (count($sources) > 0) {
        $fixed++;
    }
}

echo "=== RESULTS ===\n";
echo "Orphaned posts fixed: $fixed\n";

// Re-check orphaned count
$remaining = 0;
foreach ($posts as $p) {
    $like = '%' . $w->esc_like($p->post_name) . '%';
    $linked = $w->get_var($w->prepare(
        "SELECT COUNT(*) FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post' AND ID != %d AND post_content LIKE %s",
        $p->ID,
        $like
    ));
    if ($linked == 0) $remaining++;
}
echo "Remaining orphaned: $remaining\n";

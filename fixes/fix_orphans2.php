<?php
/**
 * Orphan fix pass 2: target remaining 322 orphaned posts.
 * Strategy: link from ALL non-orphaned posts (not just category matches)
 * to ensure every post gets at least one inbound link.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== ORPHAN FIX PASS 2 ===\n\n";

$posts = $w->get_results("SELECT ID, post_title, post_name, post_content FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post'");
echo "Total posts: " . count($posts) . "\n\n";

// Find orphaned posts
$orphaned = [];
$non_orphaned = [];
foreach ($posts as $p) {
    $like = '%' . $w->esc_like($p->post_name) . '%';
    $linked = $w->get_var($w->prepare(
        "SELECT COUNT(*) FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post' AND ID != %d AND post_content LIKE %s",
        $p->ID,
        $like
    ));
    if ($linked == 0) {
        $orphaned[] = $p;
    } else {
        $non_orphaned[] = $p;
    }
}

echo "Orphaned: " . count($orphaned) . ", Non-orphaned: " . count($non_orphaned) . "\n\n";

// For each orphaned post, link from 3 non-orphaned posts
$fixed = 0;
foreach ($orphaned as $target) {
    // Pick 3 random non-orphaned sources
    $sources = array_rand(array_flip(array_column($non_orphaned, 'ID')), min(3, count($non_orphaned)));
    if (!is_array($sources)) $sources = [$sources];
    
    foreach ($sources as $src_id) {
        $src = null;
        foreach ($non_orphaned as $s) {
            if ($s->ID == $src_id) { $src = $s; break; }
        }
        if (!$src) continue;
        
        // Skip if already links to target
        if (strpos($src->post_content, $target->post_name) !== false) continue;
        
        $content = $src->post_content;
        $link = '<a href="/' . $target->post_name . '/" style="color: #d4af37; text-decoration: underline; text-decoration-color: rgba(212,175,55,0.3);">' . $target->post_title . '</a>';
        
        $rel_pos = strpos($content, '<div class="related-articles"');
        if ($rel_pos !== false) {
            $content = substr_replace($content, "\n\n<p>See also: " . $link . "</p>\n\n", $rel_pos, 0);
        } else {
            $content .= "\n\n<p>See also: " . $link . "</p>";
        }
        
        $w->update($w->posts, ['post_content' => $content], ['ID' => $src->ID]);
    }
    $fixed++;
}

echo "Orphaned posts processed: $fixed\n";

// Quick verify (sample 10)
$still_orphaned = 0;
foreach (array_slice($orphaned, 0, 50) as $p) {
    $like = '%' . $w->esc_like($p->post_name) . '%';
    $linked = $w->get_var($w->prepare(
        "SELECT COUNT(*) FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post' AND ID != %d AND post_content LIKE %s",
        $p->ID,
        $like
    ));
    if ($linked == 0) $still_orphaned++;
}
echo "Sample check (50): $still_orphaned still orphaned\n";

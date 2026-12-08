<?php
/**
 * Orphan fix pass 3: fix the read-before-write bug.
 * Pass 2 overwrote post_content with stale data, losing previous links.
 * This pass reads fresh content before each update.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== ORPHAN FIX PASS 3 ===\n\n";

$posts = $w->get_results("SELECT ID, post_title, post_name FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post'");
echo "Total posts: " . count($posts) . "\n\n";

// Find orphaned and non-orphaned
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

// Build a map of non-orphaned IDs for quick lookup
$non_orph_ids = array_column($non_orphaned, 'ID');

$fixed = 0;
foreach ($orphaned as $target) {
    // Pick 3 random non-orphaned sources
    $shuffled = $non_orph_ids;
    shuffle($shuffled);
    $source_ids = array_slice($shuffled, 0, 3);
    
    foreach ($source_ids as $src_id) {
        // READ FRESH content before writing (fixes the stale-overwrite bug)
        $src_content = $w->get_var($w->prepare("SELECT post_content FROM {$w->posts} WHERE ID = %d", $src_id));
        if (!$src_content) continue;
        
        // Skip if already links to target
        if (strpos($src_content, $target->post_name) !== false) continue;
        
        $link = '<a href="/' . $target->post_name . '/" style="color: #d4af37; text-decoration: underline; text-decoration-color: rgba(212,175,55,0.3);">' . $target->post_title . '</a>';
        
        $rel_pos = strpos($src_content, '<div class="related-articles"');
        if ($rel_pos !== false) {
            $src_content = substr_replace($src_content, "\n\n<p>See also: " . $link . "</p>\n\n", $rel_pos, 0);
        } else {
            $src_content .= "\n\n<p>See also: " . $link . "</p>";
        }
        
        $w->update($w->posts, ['post_content' => $src_content], ['ID' => $src_id]);
    }
    $fixed++;
}

echo "Orphaned posts processed: $fixed\n";

// Verify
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

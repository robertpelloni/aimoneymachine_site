<?php
/**
 * Add author-bio byline to the 6 posts missing it.
 * These are posts that were purged/rebuilt and lost their byline.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

$w = $GLOBALS['wpdb'];

echo "=== ADD AUTHOR BYLINE TO 6 POSTS ===\n\n";

$byline = '<div class="author-bio" style="display: flex; align-items: center; gap: 16px; padding: 16px 20px; margin: 24px 0; background: rgba(26,26,46,0.8); border: 1px solid rgba(212,175,55,0.2); border-radius: 8px;"><div style="width: 48px; height: 48px; border-radius: 50%; background: linear-gradient(135deg, #d4af37, #f4d03f); display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: bold; color: #0a0a1a;">A</div><div><div style="color: #d4af37; font-weight: 600; font-size: 15px;">AI Money Machine Research Team</div><div style="color: rgba(255,255,255,0.6); font-size: 13px; margin-top: 2px;">Expert insights on AI tools, automation, and digital income strategies</div></div></div>';

$posts = $w->get_results(
    "SELECT ID, post_title, post_content 
     FROM {$w->posts} 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content NOT LIKE '%author-bio%'"
);

$fixed = 0;
foreach ($posts as $p) {
    $content = $p->post_content;
    
    // Find insertion point: after </figure> or after first </p> or </h1>
    $insert = false;
    $fig_end = strpos($content, '</figure>');
    if ($fig_end !== false) {
        $insert = $fig_end + 9;
    } else {
        $h1_end = strpos($content, '</h1>');
        if ($h1_end !== false) $insert = $h1_end + 5;
        if ($insert === false) {
            $first_p = strpos($content, '</p>');
            if ($first_p !== false) $insert = $first_p + 4;
        }
    }
    
    if ($insert !== false) {
        $content = substr_replace($content, "\n\n" . $byline . "\n\n", $insert, 0);
    } else {
        $content = $byline . "\n\n" . $content;
    }
    
    $w->update($w->posts, ['post_content' => $content], ['ID' => $p->ID]);
    $fixed++;
    echo "  [FIXED] [" . $p->ID . "] " . substr($p->post_title, 0, 50) . "\n";
}

echo "\nFixed: $fixed\n";

// Verify
$remaining = $w->get_var(
    "SELECT COUNT(*) FROM {$w->posts} 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content NOT LIKE '%author-bio%'"
);
echo "Remaining without byline: $remaining\n";

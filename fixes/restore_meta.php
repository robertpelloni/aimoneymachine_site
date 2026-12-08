<?php
/**
 * Restore meta descriptions lost during wp_update_post calls.
 * Yoast meta keys get wiped when post_content is updated via wp_update_post
 * if the meta fields aren't passed along.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== RESTORE META DESCRIPTIONS ===\n\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post'"
);

echo "Total posts: " . count($posts) . "\n\n";

$fixed = 0;

foreach ($posts as $p) {
    $existing = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
    
    if (!empty($existing)) {
        continue;
    }
    
    // Generate meta description from content
    $text = wp_strip_all_tags($p->post_content);
    $text = preg_replace('/\s+/', ' ', $text);
    $text = trim($text);
    
    // Take first 25 words
    $words = explode(' ', $text);
    $desc = implode(' ', array_slice($words, 0, 25));
    if (count($words) > 25) {
        $desc .= '...';
    }
    
    // Cap at 155 chars
    if (strlen($desc) > 155) {
        $desc = substr($desc, 0, 152) . '...';
    }
    
    update_post_meta($p->ID, '_yoast_wpseo_metadesc', $desc);
    $fixed++;
}

echo "Restored: $fixed meta descriptions\n\n";

// Verify
$meta = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND ID IN (SELECT post_id FROM wp_postmeta WHERE meta_key = '_yoast_wpseo_metadesc' AND meta_value != '')"
);
echo "Meta descriptions now: $meta / 403\n";

// Also fix the 4 remaining disclosure gaps
echo "\n--- Fixing remaining disclosure gaps ---\n";
$disclosure = '<div style="background: #1a1a2e; border: 1px solid rgba(212,175,55,0.3); border-radius: 8px; padding: 12px 16px; margin: 20px 0; font-size: 13px; color: rgba(255,255,255,0.7);"><strong style="color: #d4af37;">Disclosure:</strong> This post may contain affiliate links. We earn a commission if you make a purchase through our links, at no additional cost to you. We only recommend products we genuinely believe in.</div>';

$no_disc = $wpdb->get_results(
    "SELECT ID, post_content FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content NOT LIKE '%Disclosure%'"
);
$fixed_disc = 0;
foreach ($no_disc as $p) {
    $content = $p->post_content;
    $fig_end = strpos($content, '</figure>');
    if ($fig_end !== false) {
        $content = substr_replace($content, "\n\n" . $disclosure . "\n\n", $fig_end + 9, 0);
    } else {
        $first_p = strpos($content, '</p>');
        if ($first_p !== false) {
            $content = substr_replace($content, "\n\n" . $disclosure . "\n\n", $first_p + 4, 0);
        }
    }
    wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
    // Re-save meta to prevent wipe
    $text = wp_strip_all_tags($content);
    $words = explode(' ', preg_replace('/\s+/', ' ', trim($text)));
    $desc = implode(' ', array_slice($words, 0, 25));
    if (count($words) > 25) $desc .= '...';
    if (strlen($desc) > 155) $desc = substr($desc, 0, 152) . '...';
    update_post_meta($p->ID, '_yoast_wpseo_metadesc', $desc);
    $fixed_disc++;
}
echo "Fixed: $fixed_disc disclosures\n";

// Final verify
echo "\n=== FINAL ===\n";
$meta = $wpdb->get_var("SELECT COUNT(*) FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post' AND ID IN (SELECT post_id FROM wp_postmeta WHERE meta_key = '_yoast_wpseo_metadesc' AND meta_value != '')");
$disc = $wpdb->get_var("SELECT COUNT(*) FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post' AND post_content LIKE '%Disclosure%'");
echo "Meta: $meta / 403 | Disclosure: $disc / 403\n";

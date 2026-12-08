<?php
/**
 * Deep featured-image verification (v2.0.51): distinguish orphaned /tmp/
 * attachment ROWS (dead DB records from the old broken pipeline) from ACTIVE
 * thumbnails that still resolve to /tmp/ files (user-visible 404s).
 * The regen job created fresh attachments (#6400 class); old rows linger.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;
// Posts whose ACTIVE thumbnail file path is still a /tmp/ temp file -> visible 404
$activeBroken = $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->posts} p
     JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_thumbnail_id'
     JOIN {$wpdb->postmeta} f ON f.post_id = t.meta_value AND f.meta_key = '_wp_attached_file'
     WHERE p.post_status = 'publish' AND p.post_type = 'post'
       AND f.meta_value LIKE '/tmp/%'"
);
// Orphaned attachment rows: attachments with /tmp/ file path not referenced as anyone's thumbnail
$orphanTmp = $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->postmeta} f
     WHERE f.meta_key = '_wp_attached_file' AND f.meta_value LIKE '/tmp/%'
       AND f.post_id NOT IN (SELECT t.meta_value FROM {$wpdb->postmeta} t WHERE t.meta_key = '_thumbnail_id')"
);
// Active thumbnails resolving to real uploads
$activeGood = $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->posts} p
     JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_thumbnail_id'
     JOIN {$wpdb->postmeta} f ON f.post_id = t.meta_value AND f.meta_key = '_wp_attached_file'
     WHERE p.post_status = 'publish' AND p.post_type = 'post'
       AND f.meta_value NOT LIKE '/tmp/%'"
);
echo "  ACTIVE thumbnails resolving to /tmp/ (user-visible 404s): $activeBroken (want 0)\n";
echo "  ACTIVE thumbnails resolving to uploads: $activeGood\n";
echo "  ORPHANED /tmp/ attachment rows (dead DB records, harmless): $orphanTmp\n";

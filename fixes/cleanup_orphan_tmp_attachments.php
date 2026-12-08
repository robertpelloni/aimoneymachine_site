<?php
/**
 * Orphaned /tmp/ attachment cleanup (v2.0.51 follow-up, NON-DESTRUCTIVE).
 * The old image pipeline left 397 attachment rows whose _wp_attached_file
 * points at never-copied /tmp/wp_img_*.jpg temp files. The regen job created
 * fresh attachments; these old rows are unreferenced dead records.
 * Action: set their post_status to 'draft' (recoverable; never deleted),
 * mirroring the duplicate-source cleanup pattern. Also leaves any attachment
 * still referenced as a thumbnail untouched (defense in depth, even though
 * the deep verify showed 0 such).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;
// Find orphaned /tmp/ attachments not referenced by any _thumbnail_id
$ids = $wpdb->get_col(
    "SELECT f.post_id FROM {$wpdb->postmeta} f
     WHERE f.meta_key = '_wp_attached_file' AND f.meta_value LIKE '/tmp/%'
       AND f.post_id NOT IN (SELECT t.meta_value FROM {$wpdb->postmeta} t WHERE t.meta_key = '_thumbnail_id')
       AND f.post_id NOT IN (SELECT m2.post_id FROM {$wpdb->postmeta} m2
             JOIN {$wpdb->posts} p2 ON p2.ID = m2.post_id
             WHERE m2.meta_key = '_wp_attached_file' AND p2.post_status = 'draft')"
);
echo '  orphaned /tmp/ attachments found: ' . count($ids) . "\n";
$drafted = 0;
foreach ($ids as $id) {
    $r = wp_update_post(['ID' => (int) $id, 'post_status' => 'draft'], true);
    if (!is_wp_error($r)) $drafted++;
}
echo "  set to draft (recoverable): $drafted\n";
// Verify nothing referenced is affected
$activeBroken = $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->posts} p
     JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_thumbnail_id'
     JOIN {$wpdb->postmeta} f ON f.post_id = t.meta_value AND f.meta_key = '_wp_attached_file'
     WHERE p.post_status = 'publish' AND p.post_type = 'post' AND f.meta_value LIKE '/tmp/%'"
);
echo "  post-check: active thumbnails still pointing at /tmp/: $activeBroken (want 0)\n";

<?php
/**
 * Featured-image completion verification (v2.0.51 follow-up).
 * regen_featured.py reported "235 repaired, 0 failed"; this independently
 * confirms zero posts remain with /tmp/ attachments and counts coverage.
 * Piped over SSH stdin to avoid shell quote mangling.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;
$tmp = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key='_wp_attached_file' AND meta_value LIKE '/tmp/%'");
$pub = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status='publish' AND post_type='post'");
$noThumb = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} p WHERE p.post_status='publish' AND p.post_type='post' AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id=p.ID AND m.meta_key='_thumbnail_id')");
$broken = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE m.meta_key='_wp_attached_file' AND p.post_type='attachment' AND m.meta_value NOT LIKE '/tmp/%'");
echo "  tmp-attached files: $tmp (want 0)\n";
echo "  published posts: $pub\n";
echo "  published without thumbnail: $noThumb\n";
echo "  healthy attachment file paths: $broken\n";

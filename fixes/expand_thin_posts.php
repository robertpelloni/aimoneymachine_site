<?php
// Expand the 3 thin published posts with full article bodies.
// Each content file is read from /tmp/content_{ID}.html (uploaded separately).
// wp_update_post() wipes Yoast metadesc (known gotcha) — re-assert it after.
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

$ids = [37, 155, 190];
foreach ($ids as $id) {
    $file = "/tmp/content_{$id}.html";
    if (!is_readable($file)) { echo "SKIP #$id: content file missing\n"; continue; }
    $content = file_get_contents($file);
    $row = $w->get_row($w->prepare("SELECT ID, post_title, post_status FROM {$w->posts} WHERE ID = %d", $id));
    if (!$row) { echo "SKIP #$id: no such post\n"; continue; }

    // preserve the existing meta description (wp_update_post wipes Yoast fields)
    $metaDesc = get_post_meta($id, '_yoast_wpseo_metadesc', true);

    $oldLen = strlen($w->get_var($w->prepare("SELECT post_content FROM {$w->posts} WHERE ID = %d", $id)));
    wp_update_post(['ID' => $id, 'post_content' => $content]);

    if ($metaDesc !== '') {
        update_post_meta($id, '_yoast_wpseo_metadesc', $metaDesc); // re-assert
    }
    $newLen = strlen($content);
    $words = str_word_count(trim(wp_strip_all_tags($content)));
    echo "  #$id \"{$row->post_title}\": {$oldLen}B -> {$newLen}B (~{$words} words)\n";
}

echo "\n=== verify all 3 + word counts ===\n";
foreach ($ids as $id) {
    $c = $w->get_var($w->prepare("SELECT post_content FROM {$w->posts} WHERE ID = %d", $id));
    $words = str_word_count(trim(wp_strip_all_tags($c)));
    $len = strlen($c);
    $status = ($words > 1000 && $len > 8000) ? "OK" : "STILL THIN";
    echo "  #$id: {$len}B ~{$words} words [$status]\n";
}

// final site-wide thin check
$thin = $w->get_var("SELECT COUNT(*) FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post' AND LENGTH(post_content) < 5120");
echo "\npublished posts under 5KB: $thin\n";

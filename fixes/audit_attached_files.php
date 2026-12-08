<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== BROKEN ATTACHED_FILE PATHS (tmp leaks) ===\n\n";

// _wp_attached_file should be a path RELATIVE to uploads (e.g. 2026/07/x.jpg).
// The image pipeline wrote absolute /tmp/wp_img_*.jpg values, so every
// derived URL becomes /wp-content/uploads//tmp/... -> 404.
$rows = $w->get_results(
    "SELECT p.ID, p.guid, pm.meta_value AS attached
     FROM {$w->posts} p
     JOIN {$w->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_wp_attached_file'
     WHERE p.post_type = 'attachment' AND pm.meta_value LIKE '/tmp/%'"
);
echo "Attachments with /tmp/ attached_file: " . count($rows) . "\n";

// How many of those are actually used as featured images?
$used = 0; $orphan = 0;
foreach ($rows as $r) {
    $n = $w->get_var($w->prepare(
        "SELECT COUNT(*) FROM {$w->postmeta} WHERE meta_key='_thumbnail_id' AND meta_value=%d", $r->ID
    ));
    if ($n > 0) $used += $n; else $orphan++;
}
echo "  used as featured image: $used post links\n";
echo "  not referenced (orphan attachments): $orphan\n";

// Check if the real image files exist in uploads under their basename.
echo "\n=== DO THE REAL FILES EXIST? ===\n";
$exists = 0; $missing = 0; $samples = [];
foreach ($rows as $r) {
    $base = basename($r->attached);
    // Search anywhere under uploads.
    $found = false;
    foreach (['2026/06', '2026/07', '2026/08'] as $dir) {
        if (is_file(ABSPATH . "wp-content/uploads/$dir/$base")) {
            $found = "2026/" . substr($dir, -2) . "/$base";
            break;
        }
    }
    if ($found) {
        $exists++;
        if (count($samples) < 5) $samples[] = "#$r->ID $base -> $found";
    } else {
        $missing++;
        if (count($samples) < 8) $samples[] = "#$r->ID $base -> MISSING ON DISK";
    }
}
echo "  file found in uploads: $exists\n";
echo "  file missing everywhere: $missing\n";
foreach ($samples as $s) echo "    $s\n";

// Also: do any featured images resolve to 200 right now?
echo "\n=== SECOND ARTICLE EMITTER CHECK ===\n";
$emitters = [
    'eeat-schema' => is_file(ABSPATH . 'wp-content/mu-plugins/eeat-schema.php'),
    'functions.php Article marker' => strpos(file_get_contents(ABSPATH . 'wp-content/themes/twentytwentyfive/functions.php'), "Article Schema") !== false,
];
foreach ($emitters as $name => $present) {
    echo "  $name: " . ($present ? 'STILL ACTIVE' : 'disabled/removed') . "\n";
}

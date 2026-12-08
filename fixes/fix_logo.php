<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

echo "=== FIX SCHEMA LOGO URL + SET SITE ICON ===\n\n";

$functions_path = ABSPATH . 'wp-content/themes/twentytwentyfive/functions.php';
$functions = file_get_contents($functions_path);

// The schema referenced a nonexistent PNG (404). Swap in the real SVG logo
// that was just deployed to /wp-content/uploads/logo.svg.
$bad = "/wp-content/uploads/2026/08/cropped-AI-MONEY-MACHINE-150x150.png";
$good = "/wp-content/uploads/logo.svg";

if (strpos($functions, $bad) !== false) {
    $functions = str_replace($bad, $good, $functions);
    file_put_contents($functions_path, $functions);
    echo "  schema logo URL fixed -> $good\n";
} elseif (strpos($functions, $good) !== false) {
    echo "  schema logo URL already correct\n";
} else {
    echo "  WARNING: no logo URL found in functions.php\n";
}

// Verify syntax after edit
exec('php -l ' . escapeshellarg($functions_path) . ' 2>&1', $out, $rc);
echo '  syntax: ' . implode("\n", $out) . "\n";

// Also set the WordPress site_icon to the SVG so the browser tab matches the
// brand (site_icon is currently 0 = unset).
$icon_id = $w = $GLOBALS['wpdb']->get_var(
    "SELECT ID FROM {$GLOBALS['wpdb']->posts} WHERE guid LIKE '%/uploads/logo.svg' AND post_type = 'attachment' LIMIT 1"
);
if (!$icon_id) {
    // Register the SVG as a proper attachment so site_icon can reference it.
    $attach = array(
        'post_title'     => 'AI Money Machine Logo',
        'post_mime_type' => 'image/svg+xml',
        'post_status'    => 'inherit',
        'guid'           => home_url('/wp-content/uploads/logo.svg'),
    );
    $icon_id = wp_insert_attachment($attach, ABSPATH . 'wp-content/uploads/logo.svg');
    echo "  registered logo attachment: #$icon_id\n";
}
if ($icon_id) {
    update_option('site_icon', $icon_id);
    echo "  site_icon set to attachment #$icon_id\n";
}

echo "\nDone. Flush cache via WP-CLI after this script.\n";

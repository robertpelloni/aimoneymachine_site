<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== FIX NAV BLOCK-JSON URLS + BROKEN MENU ITEM ===\n\n";

// 1) wp_navigation block markup stores URLs as JSON attributes
//    ("url":"/about/"), not href= attributes — normalize those.
//    Keep "/" (home) and external URLs untouched.
$nav = $w->get_row("SELECT ID, post_content FROM {$w->posts} WHERE ID = 4 AND post_type = 'wp_navigation'");
if ($nav) {
    $orig = $nav->post_content;
    // Only rewrite site-internal paths that look like single-object slugs.
    $new = preg_replace_callback(
        '~"url":"(/[^"]*?)/"~',
        function ($m) {
            $path = $m[1];
            if ($path === '') return $m[0]; // home "/"
            if (preg_match('~\.[a-z0-9]+$~i', $path)) return $m[0]; // files
            return '"url":"' . $path . '"';
        },
        $orig
    );
    if ($new !== null && $new !== $orig) {
        $w->update($w->posts, ['post_content' => $new], ['ID' => $nav->ID]);
        echo "  nav #{$nav->ID}: URL attrs normalized\n";
    } else {
        echo "  nav #{$nav->ID}: no change needed\n";
    }
}

// 2) Menu item 3761 (Blog) keeps a trailing slash in its absolute URL.
$rows = $w->get_results("SELECT meta_id, post_id, meta_value FROM {$w->postmeta} WHERE meta_key = '_menu_item_url'");
foreach ($rows as $r) {
    $val = $r->meta_value;
    if ($val === '' || $val === null) continue;
    $new = preg_replace('~^(https?://(?:www\.)?aimoneymachine\.site)?(/[^"#?]*?)/$~', '$1$2', $val);
    // Don't strip the bare domain root "https://aimoneymachine.site/"
    if ($new === 'https://aimoneymachine.site') $new = 'https://aimoneymachine.site/';
    if ($new !== $val) {
        $w->update($w->postmeta, ['meta_value' => $new], ['meta_id' => $r->meta_id]);
        echo "  menu item {$r->post_id}: $val -> $new\n";
    }
}

// 3) Menu item 6161 "Services" has an EMPTY URL — a dead nav link.
//    Point it at the Services page (verified live earlier: /ai-automation-services 200).
$empty = $w->get_results("SELECT meta_id, post_id FROM {$w->postmeta} WHERE meta_key = '_menu_item_url' AND (meta_value = '' OR meta_value IS NULL)");
foreach ($empty as $e) {
    $w->update($w->postmeta, ['meta_value' => 'https://aimoneymachine.site/ai-automation-services'], ['meta_id' => $e->meta_id]);
    echo "  menu item {$e->post_id}: empty URL -> /ai-automation-services\n";
}

echo "\nDone. Flush cache with WP-CLI after running.\n";

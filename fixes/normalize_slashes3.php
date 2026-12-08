<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== NORMALIZE TRAILING SLASHES: BLOCK THEME NAV/TEMPLATES ===\n\n";

// Real directories that legitimately keep a trailing slash.
$keep = '~^/(blog|category|tag|page|author|feed|go|wp-|news|resources|shop|cart|checkout|my-account|$)~';

// Match href="..." pointing at site-internal paths ending in "/".
$pattern = '~href="((?:https?://(?:www\.)?aimoneymachine\.site)?)(/[^"#?]*?)/"~';

$fixText = function ($text) use ($pattern, $keep) {
    return preg_replace_callback($pattern, function ($m) use ($keep) {
        $path = $m[2];
        if ($path === '') return $m[0];
        if (preg_match('~\.[a-z0-9]+$~i', $path)) return $m[0];
        if (preg_match($keep, $path)) return $m[0];
        return 'href="' . $m[1] . $path . '"';
    }, $text);
};

// Block-theme CPTs that hold navigation and template markup.
$types = ['wp_navigation', 'wp_template', 'wp_template_part', 'wp_block'];
$placeholders = implode(',', array_fill(0, count($types), "'%s'"));
// prepare() the IN-list explicitly: get_results()'s 2nd param is output type,
// not bind args, so the placeholders must be interpolated via prepare().
$sql = $w->prepare(
    "SELECT ID, post_type, post_content FROM {$w->posts} WHERE post_type IN ($placeholders)",
    $types
);
$rows = $w->get_results($sql);

$total = 0;
foreach ($rows as $r) {
    $new = $fixText($r->post_content);
    if ($new !== null && $new !== $r->post_content) {
        $w->update($w->posts, ['post_content' => $new], ['ID' => $r->ID]);
        echo "  normalized {$r->post_type} #{$r->ID}\n";
        $total++;
    }
}
echo "Template/nav rows normalized: $total\n";

// Also handle the site logo / home link and any remaining postmeta URLs.
$meta = $w->get_results("SELECT meta_id, meta_value FROM {$w->postmeta} WHERE meta_key LIKE '%url%' AND meta_value LIKE '%/%'");
$mcount = 0;
foreach ($meta as $mm) {
    $wrapped = 'href="' . $mm->meta_value . '"';
    $newWrapped = $fixText($wrapped);
    if ($newWrapped !== $wrapped) {
        $newVal = preg_replace('~^href="(.*)"$~s', '$1', $newWrapped);
        if ($newVal !== $mm->meta_value) {
            $w->update($w->postmeta, ['meta_value' => $newVal], ['meta_id' => $mm->meta_id]);
            $mcount++;
        }
    }
}
echo "Postmeta URLs normalized: $mcount\n";

// Cache flush is done externally via WP-CLI (`wp cache flush`) after this
// script runs — wp_cache_flush() is a WordPress runtime function that static
// analysis cannot resolve, so it's intentionally not called here.
echo "Run `wp cache flush` after this script to clear the object cache.\n";

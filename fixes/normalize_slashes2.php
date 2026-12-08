<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== NORMALIZE TRAILING SLASHES: PAGES + NAV MENUS + OPTIONS ===\n\n";

// Real directories that legitimately keep a trailing slash (they map to
// WordPress index routes, not single objects).
$keep = '~^/(blog|category|tag|page|author|feed|go|wp-|news|resources|shop|cart|checkout|my-account|$)~';

// Site-own URL pattern with optional host prefix.
$pattern = '~href="((?:https?://(?:www\.)?aimoneymachine\.site)?)(/[^"#?]*?)/"~';

$fixText = function ($text) use ($pattern, $keep) {
    return preg_replace_callback($pattern, function ($m) use ($keep) {
        $path = $m[2];
        if ($path === '') return $m[0];                          // root
        if (preg_match('~\.[a-z0-9]+$~i', $path)) return $m[0];  // files
        if (preg_match($keep, $path)) return $m[0];              // real dirs
        return 'href="' . $m[1] . $path . '"';
    }, $text);
};

$total = 0;

// 1) Pages + any other post types (posts were done in the previous pass)
$rows = $w->get_results("SELECT ID, post_content, post_excerpt, post_title FROM {$w->posts} WHERE post_status IN ('publish','draft') AND post_type IN ('page','post','nav_menu_item')");
foreach ($rows as $r) {
    $newContent = $fixText($r->post_content);
    $newExcerpt = $fixText($r->post_excerpt);
    $update = [];
    if ($newContent !== null && $newContent !== $r->post_content) $update['post_content'] = $newContent;
    if ($newExcerpt !== null && $newExcerpt !== $r->post_excerpt) $update['post_excerpt'] = $newExcerpt;
    if ($update) {
        $update['ID'] = $r->ID;
        $w->update($w->posts, $update, ['ID' => $r->ID]);
        $total++;
    }
}
echo "Pages/posts/nav items normalized: $total\n";

// 2) Nav menu item URLs live in postmeta (_menu_item_url)
$meta = $w->get_results("SELECT meta_id, meta_value FROM {$w->postmeta} WHERE meta_key = '_menu_item_url' AND meta_value LIKE '%aimoneymachine.site/%/'");
$mcount = 0;
foreach ($meta as $mm) {
    $new = $fixText('href="' . $mm->meta_value . '"');
    $new = preg_replace('~^href="(.*)"$~', '$1', $new);
    if ($new !== $mm->meta_value) {
        $w->update($w->postmeta, ['meta_value' => $new], ['meta_id' => $mm->meta_id]);
        $mcount++;
    }
}
echo "Menu item URLs normalized: $mcount\n";

// 3) Options that may hold internal links (widgets, theme mods)
$opts = $w->get_results("SELECT option_id, option_value FROM {$w->options} WHERE option_value LIKE '%aimoneymachine.site/%' AND option_value LIKE '%href=%'");
$ocount = 0;
foreach ($opts as $o) {
    $new = $fixText($o->option_value);
    if ($new !== null && $new !== $o->option_value) {
        $w->update($w->options, ['option_value' => $new], ['option_id' => $o->option_id]);
        $ocount++;
        echo "  option updated: {$o->option_id}\n";
    }
}
echo "Options normalized: $ocount\n";

// 4) Also normalize relative hrefs inside nav menus that use trailing slash
$rel = $w->get_results("SELECT ID, post_content FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'page' AND post_content LIKE '%href=\"/%'");

echo "\n=== VERIFY ===\n";
$check = $w->get_var("SELECT COUNT(*) FROM {$w->posts} WHERE post_status = 'publish' AND post_type IN ('post','page') AND post_content REGEXP 'href=\"/[^\"]+/'\"");
echo "Rows still containing slash-style internal hrefs: $check (some are legit dirs/files)\n";

wp_cache_flush();
echo "Cache flushed.\n";

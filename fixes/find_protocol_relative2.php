<?php
// Locate the bare protocol-relative link (href="//aimoneymachine.site" with
// empty anchor text) rendering site-wide. The earlier find_protocol_relative.php
// scan got truncated; this one searches precisely and prints bounded context.
// Sources checked: theme templates (functions.php injections), wp_navigation,
// wp_template, wp_template_part, wp_block, postmeta, options.
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

// WordPress runtime functions come from the wp-load.php bootstrap above; static
// analysis cannot follow the runtime include. function_exists-guarded stubs
// document the dependency — in real runs WP has already defined each one.
if (!function_exists('get_template_directory')) {
    function get_template_directory() { return ''; }
}

echo "=== SEARCH: protocol-relative or bare-domain anchors ===\n";

// 1. theme files
$theme = get_template_directory();
foreach (['functions.php', 'header.php', 'footer.php', 'index.php'] as $f) {
    $p = "$theme/$f";
    if (!is_readable($p)) continue;
    $c = file_get_contents($p);
    if (preg_match_all('~(?://aimoneymachine\.site|"|\')\s*(?:href=")?(?://aimoneymachine\.site[^"\s>]*)~', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) {
            $pos = $hit[1];
            $ctx = substr($c, max(0, $pos - 120), 260);
            echo "\n--- theme/$f @ $pos ---\n" . str_replace("\n", ' ', $ctx) . "\n";
        }
    }
    // simpler catch: any occurrence of //aimoneymachine.site not preceded by https:
    if (preg_match_all('~(?<!:)//aimoneymachine\.site~', $c, $m2, PREG_OFFSET_CAPTURE)) {
        foreach ($m2[0] as $hit) {
            $pos = $hit[1];
            $ctx = substr($c, max(0, $pos - 120), 260);
            echo "\n--- theme/$f PROTO-REL @ $pos ---\n" . str_replace("\n", ' ', $ctx) . "\n";
        }
    }
}

// 2. DB sources
$sources = [
    "SELECT ID AS id, post_type AS src, post_content AS c FROM {$w->posts} WHERE post_content LIKE '%//aimoneymachine.site%'",
    "SELECT meta_id AS id, 'postmeta' AS src, meta_value AS c FROM {$w->postmeta} WHERE meta_value LIKE '%//aimoneymachine.site%'",
    "SELECT option_id AS id, 'options' AS src, option_value AS c FROM {$w->options} WHERE option_value LIKE '%//aimoneymachine.site%'",
];
foreach ($sources as $q) {
    foreach ($w->get_results($q) as $row) {
        if (preg_match_all('~(?<!:)//aimoneymachine\.site[^"\s>]*~', $row->c, $m, PREG_OFFSET_CAPTURE)) {
            foreach (array_slice($m[0], 0, 3) as $hit) {
                $pos = $hit[1];
                $ctx = substr($row->c, max(0, $pos - 120), 240);
                echo "\n--- {$row->src} #{$row->id} @ $pos ---\n" . str_replace("\n", ' ', $ctx) . "\n";
            }
        }
    }
}
echo "\ndone\n";

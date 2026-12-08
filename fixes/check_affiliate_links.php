<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== AFFILIATE /go/ LINKS IN CONTENT ===\n\n";

// Regression check: slash normalization rewrote all 403 posts. Confirm the
// /go/ affiliate links survived untouched (they must keep their trailing
// slash form per the redirect plugin's rewrite rules).
$n = $w->get_var("SELECT COUNT(*) FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post' AND post_content LIKE '%/go/%'");
echo "Posts containing /go/ links: $n\n\n";

// Extract distinct /go/<slug> targets referenced in content.
$slugs = [];
$rows = $w->get_col("SELECT post_content FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post' AND post_content LIKE '%/go/%'");
foreach ($rows as $content) {
    preg_match_all('~/go/([a-z0-9-]+)/?~i', $content, $m);
    foreach ($m[1] as $s) {
        $slugs[$s] = ($slugs[$s] ?? 0) + 1;
    }
}
arsort($slugs);
echo "Distinct /go/ targets in content:\n";
foreach (array_slice($slugs, 0, 20, true) as $s => $count) {
    echo "  /go/$s  ($count refs)\n";
}

// Check the configured redirect targets (WP option based /go/ system).
echo "\n=== CONFIGURED AFFILIATE PROGRAMS ===\n";
$opt = get_option('aimm_affiliate_programs');
if (!is_array($opt)) {
    // Fall back to scanning options for affiliate config.
    $found = $w->get_results("SELECT option_name, LENGTH(option_value) AS len FROM {$w->options} WHERE option_name LIKE '%affiliate%' OR option_name LIKE '%aimm%'");
    foreach ($found as $f) {
        echo "  option: {$f->option_name} ({$f->len} bytes)\n";
    }
} else {
    foreach ($opt as $slug => $cfg) {
        $url = is_array($cfg) ? ($cfg['url'] ?? '?') : $cfg;
        echo "  $slug => $url\n";
    }
}

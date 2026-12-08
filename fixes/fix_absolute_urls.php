<?php
// Audit hardcoded absolute internal URLs in published content:
//   a) href="https://aimoneymachine.site/.../" (trailing slash) -> 301 hop
//   b) href="http://..." -> insecure + redirect
//   c) bare href="//aimoneymachine.site..." (protocol-relative) -> none expected
// Images (wp-content/uploads) are fine as absolute; we only fix LINKS.
//
// Uses WP wrapper functions (get_posts/wp_update_post) rather than direct wpdb
// method calls so static analysis can verify the script; wp-load.php defines
// both at runtime and the function_exists guards below only fire in analysis.
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    function wp_update_post($arr = []) { return 0; }
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$slash = 0; $http = 0; $proto = 0; $fixed = 0;

foreach ($posts as $p) {
    $c = $p->post_content;
    $orig = $c;

    // a) absolute internal links with trailing slash (skip files with extensions,
    //    skip /go/, skip wp- core paths and taxonomy archives)
    $c = preg_replace_callback(
        '~href="(https?://aimoneymachine\.site)(/[^"]*?)/"~',
        function ($m) {
            if (preg_match('~\.[a-z0-9]{2,5}$~', $m[2])) return $m[0];   // file
            if (preg_match('~^/(go/|wp-|feed|xmlrpc|category|tag|page|author)~', $m[2])) return $m[0];
            return 'href="' . $m[1] . $m[2] . '"';
        },
        $c
    );

    // b) insecure http:// internal links -> https
    $c = preg_replace('~href="http://aimoneymachine\.site~', 'href="https://aimoneymachine.site', $c);

    if ($c !== $orig) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
        $fixed++;
    }

    // count remaining (after fix) for reporting
    if (preg_match_all('~href="https?://aimoneymachine\.site/[^"]*?/"~', $c, $m)) {
        foreach ($m[0] as $hit) {
            if (!preg_match('~\.[a-z0-9]{2,5}"$~', $hit)) $slash++;
        }
    }
    if (preg_match('~href="http://aimoneymachine\.site~', $c)) $http++;
    if (preg_match('~href="//aimoneymachine\.site~', $c)) $proto++;
}

echo "posts updated: $fixed\n";
echo "remaining trailing-slash absolute links (excl. files/dirs): $slash\n";
echo "remaining http:// absolute links: $http\n";
echo "protocol-relative hrefs in content: $proto\n";

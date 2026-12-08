<?php
// Dump exact HTML regions around the reasoning-dump markers so excision
// regexes can match real markup boundaries (not guess them).
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_post')) {
    // Stub returns a well-typed placeholder so null-safety analysis passes;
    // at runtime wp-load.php's real get_post replaces this entirely.
    function get_post($id) {
        return (object) ['ID' => 0, 'post_title' => '', 'post_status' => '', 'post_content' => ''];
    }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
}

function show($c, $from, $len, $label) {
    echo "--- $label [$from, +$len] ---\n";
    echo str_replace("\n", '\n', substr($c, $from, $len)) . "\n\n";
}

$p = get_post(3753); $c = $p->post_content;
echo "===== #3753 head region (0-6300) =====\n";
show($c, 0, 1500, 'start');
show($c, 4900, 1300, 'around Lets-write/Word-count');
show($c, 5950, 900, 'around Drafting-the-HTML');
// find where real prose starts after 6100: first <h2> after the dump
if (preg_match('~<h2~', $c, $m, PREG_OFFSET_CAPTURE, 6100)) {
    show($c, max(0, $m[0][1] - 300), 700, 'first h2 after 6100 @' . $m[0][1]);
}

$p = get_post(5157); $c = $p->post_content;
echo "\n===== #5157 dump regions =====\n";
show($c, 12600, 1600, 'dump A 12600-14200');
show($c, 14200, 1200, 'dump A cont');
show($c, 15700, 1400, 'dump A tail');
show($c, 16400, 700, 'dump A end -> real content?');
show($c, 50100, 1800, 'dump B 50100-51900');
show($c, 51900, 1200, 'dump B cont');
show($c, 53800, 1200, 'dump B tail -> real content?');
show($c, 78150, 800, 'dump C 78150');

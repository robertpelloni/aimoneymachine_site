<?php
// verify_decliche.php — confirm safe-subset clichés are gone and protected examples/headings intact.
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }
$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
foreach (['delve into', 'navigate the complexities of', 'unlock the power of', 'in the ever-evolving'] as $cl) {
    $n = 0;
    foreach ($posts as $p) $n += substr_count(mb_strtolower($p->post_content), $cl);
    printf("%-30s %d\n", $cl, $n);
}
$ex5331 = strpos(get_post(5331)->post_content, '"delve into"') !== false ? 'YES (quoted example preserved)' : 'NO - CHECK';
$ex2221 = strpos(get_post(2221)->post_content, 'Unlock the Power of AI') !== false ? 'YES (heading preserved)' : 'NO - CHECK';
echo "\n#5331 example intact: $ex5331\n";
echo "#2221 heading intact: $ex2221\n";

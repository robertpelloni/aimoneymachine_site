<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== FIX REMAINING THIN SHELLS (same pattern as 5249) ===\n\n";

// Generic version of the 5249 fix: any published post under 2,500 bytes whose
// title has a same-title sibling with far more content is a duplicate shell.
// Unpublish it (draft, not deleted) and register a 301 to the fattest sibling.

// 1) Find thin shells among published posts.
$thin = $w->get_results(
    "SELECT ID, post_name, post_title, post_content, LENGTH(post_content) AS len
     FROM {$w->posts}
     WHERE post_status = 'publish' AND post_type = 'post'
       AND LENGTH(post_content) < 2500"
);
echo "Published posts under 2,500B: " . count($thin) . "\n\n";

$map = get_option('aimm_301_redirects');
if (!is_array($map)) $map = [];

foreach ($thin as $t) {
    // Count body paragraphs (>100 chars) to confirm it is a boilerplate shell.
    preg_match_all('~<p[^>]*>(.*?)</p>~s', $t->post_content, $m);
    $long = 0;
    foreach ($m[1] as $para) {
        if (strlen(trim(wp_strip_all_tags($para))) > 100) $long++;
    }

    // Find the fattest published sibling with the same title.
    $sib = $w->get_row($w->prepare(
        "SELECT ID, post_name, LENGTH(post_content) AS len
         FROM {$w->posts}
         WHERE post_status = 'publish' AND post_type = 'post'
           AND post_title = %s AND ID <> %d
         ORDER BY LENGTH(post_content) DESC LIMIT 1",
        $t->post_title, $t->ID
    ));

    echo "  #{$t->ID} ({$t->len}B, {$long} body paras) {$t->post_name}\n";
    if ($long > 0) {
        echo "    has real body text — leaving published\n";
        continue;
    }
    if (!$sib) {
        echo "    no sibling found — leaving as-is (needs content generation)\n";
        continue;
    }

    // Register redirect + unpublish the shell.
    $map['/' . $t->post_name] = '/' . $sib->post_name;
    $w->update($w->posts, ['post_status' => 'draft'], ['ID' => $t->ID]);
    echo "    -> draft, 301 to /{$sib->post_name} ({$sib->len}B)\n";
}

update_option('aimm_301_redirects', $map);
echo "\nRedirect map now has " . count($map) . " entries:\n";
foreach ($map as $from => $to) {
    echo "  $from => $to\n";
}

echo "\nDone. Flush cache after this script.\n";

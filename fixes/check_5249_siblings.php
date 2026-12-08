<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== POST 5249 SIBLINGS / CONTENT GAPS ===\n\n";

// The slug ends in -3 which means WordPress appended a suffix due to
// collisions. Check for sibling posts on the same topic and whether 5249
// is a redundant shell (body text missing entirely).

$topic = 'legal research';
$rows = $w->get_results($w->prepare(
    "SELECT ID, post_name, post_title, post_status, LENGTH(post_content) AS len,
            (LENGTH(post_content) - LENGTH(REPLACE(post_content, '<p>', ''))) / 3 AS para_count
     FROM {$w->posts}
     WHERE post_type = 'post' AND post_title LIKE %s
     ORDER BY ID",
    '%' . $w->esc_like($topic) . '%'
));

foreach ($rows as $r) {
    echo "  #{$r->ID} [{$r->post_status}] ({$r->len}B, ~{$r->para_count} paras)\n";
    echo "    slug: {$r->post_name}\n";
    echo "    title: {$r->post_title}\n";
}

// Check the boilerplate-only hypothesis: does 5249 have ANY <p> with >100 chars?
echo "\n=== 5249 BODY TEXT CHECK ===\n";
$p = $w->get_var("SELECT post_content FROM {$w->posts} WHERE ID = 5249");
preg_match_all('~<p[^>]*>(.*?)</p>~s', $p, $m);
$long_paras = 0;
foreach ($m[1] as $para) {
    $text = trim(wp_strip_all_tags($para));
    if (strlen($text) > 100) $long_paras++;
}
echo "  <p> tags: " . count($m[1]) . "\n";
echo "  paragraphs with >100 chars of text: $long_paras\n";
echo "  verdict: " . ($long_paras === 0 ? 'BODY CONTENT MISSING (boilerplate only)' : 'has some body text') . "\n";

// How many posts total are boilerplate-only shells? (should be rare)
echo "\n=== OTHER CONTENT-SHELL POSTS (<500 bytes) ===\n";
$shells = $w->get_results(
    "SELECT ID, post_name, post_title, LENGTH(post_content) AS len
     FROM {$w->posts}
     WHERE post_status = 'publish' AND post_type = 'post' AND LENGTH(post_content) < 500
     ORDER BY LENGTH(post_content) LIMIT 10"
);
echo "  count: " . count($shells) . "\n";
foreach ($shells as $s) {
    echo "    #{$s->ID} ({$s->len}B) {$s->post_name}\n";
}

// Also check: posts with boilerplate but tiny unique text (between 500-2500B
// that only contain the standard wrappers).
echo "\n=== POSTS 500-2500B (possible thin shells) ===\n";
$thin = $w->get_var(
    "SELECT COUNT(*) FROM {$w->posts}
     WHERE post_status = 'publish' AND post_type = 'post'
       AND LENGTH(post_content) BETWEEN 500 AND 2500"
);
echo "  count: $thin\n";

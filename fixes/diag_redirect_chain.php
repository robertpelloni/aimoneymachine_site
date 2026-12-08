<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== REDIRECT CHAIN DIAGNOSTIC ===\n\n";

// 1) The complete redirect map (earlier output was accidentally filtered).
echo "--- aimm_301_redirects map ---\n";
$map = get_option('aimm_301_redirects');
if (is_array($map)) {
    foreach ($map as $from => $to) {
        echo "  [$from] -> [$to]\n";
    }
} else {
    echo "  (not an array: " . gettype($map) . ")\n";
}

// 2) Every row (any status/type) whose slug touches the two problem topics.
echo "\n--- all rows matching problem topics ---\n";
foreach (['%legal-research-and-document-analysis%', '%email-personalization-and-segmentation%'] as $pat) {
    $rows = $w->get_results($w->prepare(
        "SELECT ID, post_type, post_status, post_name, post_parent
         FROM {$w->posts} WHERE post_name LIKE %s ORDER BY ID", $pat));
    foreach ($rows as $r) {
        echo "  #{$r->ID} {$r->post_type}/{$r->post_status} parent={$r->post_parent} slug=[{$r->post_name}]\n";
    }
}

// 3) _wp_old_slug rows on any of those posts — wp_old_slug_redirect() fires on
//    template_redirect at priority 10; my map hook runs at 0. An old-slug row
//    pointing at a slug that is now another post's CURRENT slug creates the
//    reverse hop of the loop.
echo "\n--- _wp_old_slug rows on problem-topic posts ---\n";
$olds = $w->get_results(
    "SELECT pm.post_id, pm.meta_value AS old_slug, p.post_name AS current_slug, p.post_status
     FROM {$w->postmeta} pm
     JOIN {$w->posts} p ON p.ID = pm.post_id
     WHERE pm.meta_key = '_wp_old_slug'
       AND (p.post_name LIKE '%legal-research-and-document-analysis%'
            OR p.post_name LIKE '%email-personalization-and-segmentation%'
            OR pm.meta_value LIKE '%legal-research-and-document-analysis%'
            OR pm.meta_value LIKE '%email-personalization-and-segmentation%')
     ORDER BY pm.post_id"
);
foreach ($olds as $o) {
    echo "  post #{$o->post_id} ({$o->post_status}, now [{$o->current_slug}]) has old slug [{$o->old_slug}]\n";
}

// 4) Site-wide: old-slug rows whose value equals a DIFFERENT post's current
//    published slug (the exact loop pattern).
echo "\n--- loop-pattern old-slug rows (site-wide) ---\n";
$loops = $w->get_results(
    "SELECT pm.meta_id, pm.post_id, pm.meta_value AS old_slug,
            p.post_name AS current_slug, p.post_status,
            live.ID AS live_id, live.post_name AS live_slug
     FROM {$w->postmeta} pm
     JOIN {$w->posts} p ON p.ID = pm.post_id
     JOIN {$w->posts} live ON live.post_name = pm.meta_value
        AND live.post_status = 'publish' AND live.post_type IN ('post','page')
        AND live.ID <> pm.post_id
     WHERE pm.meta_key = '_wp_old_slug'"
);
echo "  count: " . count($loops) . "\n";
foreach ($loops as $l) {
    echo "  post #{$l->post_id} [{$l->current_slug}/{$l->post_status}]: old [{$l->old_slug}] == live #{$l->live_id} [{$l->live_slug}]\n";
    echo "    => /{$l->old_slug} would 301 to /{$l->current_slug}, fighting any map entry to /{$l->old_slug}\n";
}

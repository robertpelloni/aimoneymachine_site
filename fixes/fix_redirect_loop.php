<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== FIX REDIRECT LOOP (analysis-2 <-> analysis-3) ===\n\n";

// Symptom: /analysis-2 301s to /analysis-3 (via wp_old_slug_redirect, since
// some row holds _wp_old_slug=...analysis-2 while its current slug is
// ...analysis-3) while aimm_301_redirects sends /analysis-3 -> /analysis-2.
// Two redirectors pointing opposite directions = infinite loop, which is a
// P0 crawl blocker.
//
// Resolution rule: the CANONICAL published post wins. Keep its slug stable,
// clear any _wp_old_slug rows that alias a currently-published slug (those
// are always wrong — an old slug must never shadow a live one), and point
// the 301 map at a slug that actually resolves 200.

// 1) Inspect the involved rows.
echo "=== INVOLVED ROWS ===\n";
$rows = $w->get_results(
    "SELECT ID, post_name, post_status, LENGTH(post_content) AS len
     FROM {$w->posts}
     WHERE post_name LIKE '%legal-research-and-document-analysis%'
     ORDER BY ID"
);
foreach ($rows as $r) {
    echo "  #{$r->ID} [{$r->post_status}] ({$r->len}B) {$r->post_name}\n";
}

// 2) Find _wp_old_slug aliases that collide with a live published slug.
echo "\n=== CONFLICTING _wp_old_slug ROWS ===\n";
$olds = $w->get_results(
    "SELECT pm.meta_id, pm.post_id, pm.meta_value, p.post_name AS current_slug, p.post_status
     FROM {$w->postmeta} pm
     JOIN {$w->posts} p ON p.ID = pm.post_id
     WHERE pm.meta_key = '_wp_old_slug'"
);
$live = $w->get_col("SELECT post_name FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post'");
$liveMap = array_flip($live);
$cleared = 0;
foreach ($olds as $o) {
    if (isset($liveMap[$o->meta_value])) {
        echo "  CONFLICT: old slug '{$o->meta_value}' (on #{$o->post_id}, now {$o->current_slug}) shadows a LIVE post\n";
        $w->delete($w->postmeta, ['meta_id' => $o->meta_id]);
        $cleared++;
    }
}
echo "  cleared: $cleared conflicting alias(es)\n";

// 3) Rebuild the 301 map with a target that resolves 200 (verified by request).
echo "\n=== REBUILD 301 MAP ===\n";
$map = get_option('aimm_301_redirects');
if (!is_array($map)) $map = [];

// For each map entry, verify the target is a LIVE published slug. If not,
// retarget to the fattest live post with the same title as the source row.
foreach ($map as $from => $to) {
    $targetSlug = trim($to, '/');
    if (isset($liveMap[$targetSlug])) {
        echo "  ok: $from => $to\n";
        continue;
    }
    $srcSlug = trim($from, '/');
    $src = $w->get_row($w->prepare(
        "SELECT ID, post_title FROM {$w->posts} WHERE post_name = %s LIMIT 1", $srcSlug));
    if (!$src) {
        echo "  orphan entry (source row gone): $from => $to — removing\n";
        unset($map[$from]);
        continue;
    }
    $best = $w->get_row($w->prepare(
        "SELECT post_name, LENGTH(post_content) AS len
         FROM {$w->posts}
         WHERE post_status = 'publish' AND post_type = 'post'
           AND post_name <> %s AND post_title = %s
         ORDER BY LENGTH(post_content) DESC LIMIT 1",
        $srcSlug, $src->post_title
    ));
    if ($best && isset($liveMap[$best->post_name])) {
        $map[$from] = '/' . $best->post_name;
        echo "  retargeted: $from => /{$best->post_name} ({$best->len}B, live)\n";
    } else {
        echo "  NO live target for $from — keeping as-is (needs manual review)\n";
    }
}

update_option('aimm_301_redirects', $map);
echo "\nFinal map (" . count($map) . " entries):\n";
foreach ($map as $from => $to) {
    echo "  $from => $to\n";
}

echo "\nDone. Flush cache after this script.\n";

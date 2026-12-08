<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== INSPECT SLUG-COLLIDING INHERIT ROWS ===\n\n";

// The redirect loop's true source: rows with post_status='inherit' (0B)
// share post_name values with published posts. WordPress slug resolution
// can hit the inherit row first and canonical-redirect toward its parent,
// fighting the aimm_301_redirects map.
$rows = $w->get_results(
    "SELECT ID, post_type, post_status, post_name, post_parent, post_title, LENGTH(post_content) AS len
     FROM {$w->posts}
     WHERE post_name LIKE '%legal-research-and-document-analysis%'
     ORDER BY ID"
);
foreach ($rows as $r) {
    echo "  #{$r->ID} type={$r->post_type} status={$r->post_status} parent={$r->post_parent} ({$r->len}B)\n";
    echo "    slug: {$r->post_name}\n";
}

// Find ALL such collisions site-wide: non-published rows whose slug matches
// a published row's slug. These always break WP slug resolution.
echo "\n=== SITE-WIDE SLUG COLLISIONS (non-published shadowing published) ===\n";
$collisions = $w->get_results(
    "SELECT np.ID, np.post_type, np.post_status, np.post_name, np.post_parent,
            pub.ID AS live_id
     FROM {$w->posts} np
     JOIN {$w->posts} pub ON pub.post_name = np.post_name
        AND pub.post_status = 'publish' AND pub.post_type IN ('post','page')
        AND pub.ID <> np.ID
     WHERE np.post_status <> 'publish'
     ORDER BY np.post_name"
);
echo "  count: " . count($collisions) . "\n";
foreach ($collisions as $c) {
    echo "    shadow #{$c->ID} ({$c->post_type}/{$c->post_status}, parent={$c->post_parent}) "
       . "'{$c->post_name}' shadows live #{$c->live_id}\n";
}

// Fix: move each shadow's slug aside (append -shadow<ID>), keeping the row
// intact (non-destructive — nothing is deleted). WP's slug lookup then finds
// only the live post, and redirects stop fighting each other.
echo "\n=== MOVE SHADOW SLUGS ASIDE ===\n";
$moved = 0;
foreach ($collisions as $c) {
    $newSlug = $c->post_name . '-shadow' . $c->ID;
    $w->update($w->posts, ['post_name' => $newSlug], ['ID' => $c->ID]);
    echo "    #{$c->ID}: {$c->post_name} -> $newSlug\n";
    $moved++;
}
echo "  moved: $moved\n";

// Verify the two problem slugs now resolve to single rows.
echo "\n=== VERIFY SLUG UNIQUENESS ===\n";
foreach ([
    'best-ai-tools-for-legal-research-and-document-analysis-2',
    'best-ai-tools-for-legal-research-and-document-analysis-3',
    'how-to-use-ai-for-email-personalization-and-segmentation-3',
    'how-to-use-ai-for-email-personalization-and-segmentation-4',
] as $slug) {
    $n = $w->get_var($w->prepare(
        "SELECT COUNT(*) FROM {$w->posts} WHERE post_name = %s", $slug));
    $status = $w->get_var($w->prepare(
        "SELECT post_status FROM {$w->posts} WHERE post_name = %s LIMIT 1", $slug));
    echo "  $slug: $n row(s), status=" . ($status ?: 'none') . "\n";
}

echo "\nDone. Flush cache after this script.\n";

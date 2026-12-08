<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== PUBLISHED DUPLICATE-TITLE FAMILY SWEEP ===\n\n";

// The redirect map only fixed slugs that were ALREADY in it. Published posts
// sharing an exact title that were never mapped still compete with each other
// in search (duplicate-content risk for the Google reconsideration). Find
// every title family with 2+ published posts and extend the map so all
// variants 301 to the fattest member.

$dups = $w->get_results(
    "SELECT post_title, COUNT(*) AS n
     FROM {$w->posts}
     WHERE post_status = 'publish' AND post_type = 'post'
     GROUP BY post_title HAVING n > 1
     ORDER BY n DESC"
);
echo "Titles with multiple published posts: " . count($dups) . "\n";

// Load the current map (single source of truth).
$file = WP_CONTENT_DIR . '/aimm-redirects.json';
$map = json_decode(file_get_contents($file), true);
if (!is_array($map)) $map = [];
$before = count($map);

$added = 0;
$kept = 0;
foreach ($dups as $d) {
    $members = $w->get_results($w->prepare(
        "SELECT ID, post_name, LENGTH(post_content) AS len
         FROM {$w->posts}
         WHERE post_status = 'publish' AND post_type = 'post' AND post_title = %s
         ORDER BY LENGTH(post_content) DESC, ID ASC",
        $d->post_title
    ));
    $keeper = $members[0];
    echo "\n  family: \"{$d->post_title}\" ({$d->n} published)\n";
    echo "    keeper: /{$keeper->post_name} (#{$keeper->ID}, {$keeper->len}B)\n";
    foreach ($members as $m) {
        if ($m->ID === $keeper->ID) {
            // The keeper must never appear as a map source.
            if (isset($map[$m->post_name])) {
                unset($map[$m->post_name]);
                echo "    removed stale self-entry for keeper /{$m->post_name}\n";
            }
            $kept++;
            continue;
        }
        if (!isset($map[$m->post_name]) || $map[$m->post_name] !== $keeper->post_name) {
            $map[$m->post_name] = $keeper->post_name;
            echo "    map: /{$m->post_name} (#{$m->ID}, {$m->len}B) -> /{$keeper->post_name}\n";
            $added++;
        }
    }
}

// Re-run cycle safety after the extension.
$loops = 0;
foreach ($map as $from => $to) {
    $seen = [$from => true];
    $cur = $to;
    while (isset($map[$cur])) {
        if (isset($seen[$cur])) { unset($map[$cur]); $loops++; break; }
        $seen[$cur] = true;
        $cur = $map[$cur];
    }
}

file_put_contents($file, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "\n=== SUMMARY ===\n";
echo "  map size: $before -> " . count($map) . "\n";
echo "  entries added/retargeted: $added\n";
echo "  keepers confirmed: $kept\n";
echo "  cycles broken during sweep: $loops\n";

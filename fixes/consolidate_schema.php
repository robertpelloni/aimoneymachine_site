<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== CONSOLIDATE JSON-LD: SINGLE SOURCE OF TRUTH (Yoast) ===\n\n";

// Finding: a post renders FOUR Article nodes (Yoast graph, eeat-schema.php,
// and my functions.php injection registered TWICE -> blocks 3 & 8 identical).
// Duplicate + conflicting structured data confuses Google and can suppress
// rich results. Yoast's graph node is the most complete (has @id, isPartOf,
// author @id refs, image @id, wordCount) so it becomes the single emitter.

// 1) Remove the functions.php Article + Breadcrumb injection entirely.
//    Keep the INFINITE WEALTH theme styling that follows the marker.
$fp = ABSPATH . 'wp-content/themes/twentytwentyfive/functions.php';
$src = file_get_contents($fp);

$start = strpos($src, '// AI Money Machine — Article Schema');
$end   = strpos($src, '// AI Money Machine - INFINITE WEALTH');
if ($start !== false && $end !== false && $end > $start) {
    $src = substr_replace($src, '', $start, $end - $start);
    file_put_contents($fp, $src);
    echo "  functions.php: removed duplicate Article + Breadcrumb injection\n";
} else {
    echo "  functions.php: injection markers not found (already clean?)\n";
}

// 2) Disable eeat-schema.php (duplicate Article emitter). Rename to .disabled
//    so it is inert but recoverable — non-destructive.
$eeat = ABSPATH . 'wp-content/mu-plugins/eeat-schema.php';
if (is_file($eeat)) {
    rename($eeat, $eeat . '.disabled');
    echo "  mu-plugins/eeat-schema.php -> eeat-schema.php.disabled\n";
} elseif (is_file($eeat . '.disabled')) {
    echo "  mu-plugins/eeat-schema.php already disabled\n";
}

// 3) Syntax check the edited theme file
exec('php -l ' . escapeshellarg($fp) . ' 2>&1', $out, $rc);
echo '  syntax: ' . implode("\n", $out) . "\n";

// 4) Fix the featured image whose URL resolves to a leaked /tmp/ path.
//    Yoast emits thumbnailUrl from the attachment; if the attachment guid
//    still points at /tmp/wp_img_*.jpg the URL is broken. Repoint it at the
//    real uploads path when the file exists there.
echo "\n=== FIX BROKEN THUMBNAIL URLS ===\n";
$bad = $w->get_results("SELECT ID, guid FROM {$w->posts} WHERE post_type = 'attachment' AND guid LIKE '%/tmp/wp_%'");
echo "  attachments with /tmp/ guid: " . count($bad) . "\n";
$fixed = 0;
foreach ($bad as $a) {
    $basename = basename(parse_url($a->guid, PHP_URL_PATH));
    // Search uploads for a matching file (it was moved there by the image pipeline).
    $found = $w->get_var($w->prepare(
        "SELECT guid FROM {$w->posts} WHERE post_type='attachment' AND guid LIKE %s AND guid NOT LIKE '%/tmp/%' LIMIT 1",
        '%' . $w->esc_like($basename)
    ));
    if ($found) {
        $w->update($w->posts, ['guid' => $found], ['ID' => $a->ID]);
        echo "  #$a->ID: " . basename($a->guid) . " -> $found\n";
        $fixed++;
    } else {
        // Fallback: point at the standard uploads URL if the file exists on disk.
        $guess = 'https://aimoneymachine.site/wp-content/uploads/2026/07/' . $basename;
        $local = ABSPATH . 'wp-content/uploads/2026/07/' . $basename;
        if (is_file($local)) {
            $w->update($w->posts, ['guid' => $guess], ['ID' => $a->ID]);
            echo "  #$a->ID: -> $guess (verified on disk)\n";
            $fixed++;
        } else {
            echo "  #$a->ID: no target found for $basename (left as-is)\n";
        }
    }
}
echo "  fixed: $fixed\n";

echo "\nDone. Flush cache + restart php-fpm after this script.\n";

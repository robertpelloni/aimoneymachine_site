<?php
/**
 * fix_5453.php — repair post #5453's swallowed heading (defect 1) + surface duplicate H2 (defect 2).
 *
 * Defect 1 (FIXED here): the outer <h2> "Future Trends: The Next Evolution of AI in Networking" never
 * closed after its heading text, so it swallowed the body <p>s, <h3>s and an inner <h2>Conclusion up to
 * the single shared </h2>. Two <h2> opens, one close. Fix = close the outer <h2> right after its heading
 * text (one insertion). Everything after is already well-formed. Count-guarded: only acts if the exact
 * anchor appears exactly once.
 *
 * Defect 2 (REVIEW only): h2#0 and h2#1 are a duplicate title ("Stop Firefighting Your Network...").
 * Prints their surrounding context so a human/LLM can decide which (if either) to drop — not auto-cut.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }

$apply = in_array('--apply', $argv);
echo "MODE: " . ($apply ? "APPLY" : "DRY-RUN (no writes)") . "\n\n";

$ID = 5453;
$c = get_post($ID)->post_content;

// --- Defect 1: close the swallowed outer <h2> after its heading text ---
$anchor   = 'Future Trends: The Next Evolution of AI in Networking';
$cnt = substr_count($c, $anchor);
echo "anchor '$anchor' occurrences: $cnt\n";
if ($cnt === 1) {
    $pos = strpos($c, $anchor);
    echo "BEFORE: ... " . substr($c, $pos - 20, 90) . " ...\n";
    // insert </h2> between the heading text and the first <p> that follows it
    $new = preg_replace(
        '!' . preg_quote($anchor, '!') . '(\s*)<p>!',
        $anchor . '</h2>$1<p>',
        $c,
        1
    );
    if ($new === null) { echo "!! PCRE null — aborting (no change)\n"; exit(1); }
    echo "AFTER : ... " . substr($new, strpos($new, $anchor) - 20, 95) . " ...\n";
    // quick balance check on h2 in the region
    $region = substr($new, strpos($new, $anchor), 4200);
    printf("region h2 open/close after fix: %d / %d\n",
        preg_match_all('!<h2\b!i', $region), preg_match_all('!</h2>!i', $region));
    if ($apply) {
        wp_update_post(['ID' => $ID, 'post_content' => $new]);
        update_post_meta($ID, '_yoast_wpseo_metadesc', get_post_meta($ID, '_yoast_wpseo_metadesc', true));
        echo "APPLIED defect-1 fix.\n";
    }
} else {
    echo "!! anchor count != 1, not touching (safety).\n";
}

// --- Defect 2: duplicate H2 context (REVIEW only) ---
echo "\n=== duplicate H2 review (no auto-cut) ===\n";
preg_match_all('!<h2[^>]*>(.*?)</h2>!is', $c, $m, PREG_OFFSET_CAPTURE);
if (count($m[1]) >= 2) {
    echo "h2#0 @{$m[0][0][1]}: " . substr(trim(strip_tags($m[1][0][0])), 0, 70) . "\n";
    echo "  +120 chars after: " . trim(preg_replace('!\s+!', ' ', substr($c, $m[0][0][1] + strlen($m[0][0][0]), 120))) . "\n";
    echo "h2#1 @{$m[0][1][1]}: " . substr(trim(strip_tags($m[1][1][0])), 0, 70) . "\n";
    echo "  +120 chars after: " . trim(preg_replace('!\s+!', ' ', substr($c, $m[0][1][1] + strlen($m[0][1][0]), 120))) . "\n";
}

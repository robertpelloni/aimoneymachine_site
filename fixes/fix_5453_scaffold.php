<?php
/**
 * fix_5453_scaffold.php — excise post #5453's leaked AI WRITING-SCAFFOLD (cleanly bounded).
 *
 * Structure of #5453: real intro -> author-bio div -> [LEAKED SCAFFOLD] -> real article (h2#1).
 * The scaffold is the AI's writing-process leakage: "SEO Optimization Considerations", "Keywords…",
 * "Meta Description", "Readability", "Engaging Hook", "Drafting the content", the Title:/Hook:/
 * Section 1-5: outline (which contains a duplicate <h2>Stop Firefighting…), and the tell-tale
 * transition note "Here is the complete blog post, expanded from the outline…". None of it is article
 * content. Removing it fixes BOTH defects: the duplicate H2 and the leaked scaffold.
 *
 * SAFETY: count-guarded anchors (exactly 1 each); dry-run prints both boundaries for review; verify
 * checks that the author-bio (before) and the real h2#1 article (after) survive intact and that the
 * scaffold labels are gone.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }

$apply = in_array('--apply', $argv);
echo "MODE: " . ($apply ? "APPLY" : "DRY-RUN (no writes)") . "\n\n";

$ID = 5453;
$c = get_post($ID)->post_content;

// START: first scaffold label right after the author-bio. END: end of the transition note.
$startAnchor = '<p>    <em>   <strong>SEO Optimization Considerations:</strong>';
$endFragment = 'optimized for SEO and reader value.</p>';

$cs = substr_count($c, $startAnchor);
$ce = substr_count($c, $endFragment);
echo "start-anchor count: $cs   end-fragment count: $ce\n";
if ($cs !== 1 || $ce !== 1) { echo "!! anchors not unique — aborting (no change).\n"; exit(1); }

$s = strpos($c, $startAnchor);
$e = strpos($c, $endFragment) + strlen($endFragment);
echo "scaffold span: [$s .. $e] = " . ($e - $s) . " chars\n\n";

echo "BOUNDARY BEFORE (last 60 of real author-bio): ..." . substr($c, $s - 60, 60) . "\n";
echo "BOUNDARY START   (scaffold begins): " . substr($c, $s, 75) . "\n";
echo "BOUNDARY END     (scaffold ends): ..." . substr($c, $e - 75, 75) . "\n";
echo "BOUNDARY AFTER   (real article): " . substr($c, $e, 85) . "\n\n";

$new = substr($c, 0, $s) . substr($c, $e);

// VERIFY invariants on the result
$checks = [
    'author-bio div preserved'   => (strpos($new, 'AI Money Machine Research Team') !== false),
    'real article h2 preserved'  => (strpos($new, '<h2>Stop Firefighting Your Network') !== false),
    'SEO scaffold gone'          => (strpos($new, 'SEO Optimization Considerations') === false),
    'outline "Title:" gone'      => (strpos($new, '</em>Title:<em>') === false),
    'transition note gone'       => (strpos($new, 'Here is the complete blog post') === false),
];
foreach ($checks as $label => $ok) printf("  [%s] %s\n", $ok ? 'OK' : 'FAIL', $label);

if ($apply && !in_array('FAIL', $checks, true)) {
    wp_update_post(['ID' => $ID, 'post_content' => $new]);
    update_post_meta($ID, '_yoast_wpseo_metadesc', get_post_meta($ID, '_yoast_wpseo_metadesc', true));
    echo "\nAPPLIED. len " . strlen($c) . " -> " . strlen($new) . " (removed " . (strlen($c) - strlen($new)) . " chars)\n";
} elseif ($apply) {
    echo "\n!! a check FAILED — NOT writing.\n";
}

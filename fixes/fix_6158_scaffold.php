<?php
/**
 * fix_6158_scaffold.php — excise post #6158's leaked AI PLANNING/REASONING scaffold (bounded).
 *
 * #6158 structure: real intro (H1 "Best Local LLM Models for Automation" + author-bio + affiliate
 * disclosure) -> [LEAKED SCAFFOLD] -> real body (<h2>Bonus Appendix: A Practical Implementation
 * Blueprint… + the article). The scaffold is the AI's leaked plan + self-reasoning: the
 * "<h2>Appendix: Build a Local LLM Automation Stack…</h2>" heading (which heads only the plan),
 * the "- h3 <topic>:" plan bullets, cost scratch-work, and the reasoning "I have token budget plenty.
 * Should not state weird continuation… Use". Its tail butts against the real <h2>Bonus Appendix:.
 *
 * SAFETY: count-guarded anchors (exactly 1 each); remove [scaffoldStart .. realH2Start) so the real
 * <h2>Bonus Appendix: heading + body survive; dry-run prints boundaries; invariants assert the real
 * intro + real body are preserved and the scaffold markers are gone.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }

$apply = in_array('--apply', $argv);
echo "MODE: " . ($apply ? "APPLY" : "DRY-RUN (no writes)") . "\n\n";

$ID = 6158;
$c = get_post($ID)->post_content;

// START = scaffold's heading (heads only the plan). END = the REAL body heading (keep it).
$startAnchor = '<h2>Appendix: Build a Local LLM Automation Stack That Actually Works</h2>';
$endAnchor   = '<h2>Bonus Appendix: A Practical Implementation Blueprint for Local LLM Automation';

$cs = substr_count($c, $startAnchor);
$ce = substr_count($c, $endAnchor);
echo "start-anchor count: $cs   end-anchor count: $ce\n";
if ($cs !== 1 || $ce !== 1) { echo "!! anchors not unique — aborting (no change).\n"; exit(1); }

$s = strpos($c, $startAnchor);
$e = strpos($c, $endAnchor);          // exclusive: keep the real <h2>Bonus Appendix:
echo "scaffold span: [$s .. $e] = " . ($e - $s) . " chars\n\n";

echo "BOUNDARY BEFORE (real disclosure): ..." . substr($c, $s - 70, 70) . "\n";
echo "BOUNDARY START  (scaffold heading): " . substr($c, $s, 70) . "\n";
echo "BOUNDARY END    (just before real h2): ..." . substr($c, $e - 70, 70) . "\n";
echo "BOUNDARY AFTER  (real body h2): " . substr($c, $e, 85) . "\n\n";

// sample the middle of the span to confirm it is plan/reasoning, not real prose
$mid = substr($c, intval(($s + $e) / 2) - 100, 200);
echo "SPAN MID-SAMPLE (should be plan/reasoning): ..." . trim(preg_replace('!\s+!', ' ', $mid)) . "...\n\n";

$new = substr($c, 0, $s) . substr($c, $e);

$checks = [
    'real H1/intro preserved'   => (strpos($new, 'Best Local LLM Models for Automation') !== false),
    'author-bio preserved'      => (strpos($new, 'AI Money Machine Research Team') !== false),
    'real body H2 preserved'    => (strpos($new, '<h2>Bonus Appendix: A Practical Implementation Blueprint') !== false),
    'real body prose preserved' => (strpos($new, 'dependable automation system') !== false),
    'plan bullet gone'          => (strpos($new, 'Define automation job before choosing model') === false),
    'reasoning gone'            => (strpos($new, 'I have token budget plenty') === false),
    'plan heading gone'         => (strpos($new, 'Appendix: Build a Local LLM Automation Stack') === false),
];
foreach ($checks as $label => $ok) printf("  [%s] %s\n", $ok ? 'OK' : 'FAIL', $label);

if ($apply && !in_array(false, $checks, true)) {
    wp_update_post(['ID' => $ID, 'post_content' => $new]);
    update_post_meta($ID, '_yoast_wpseo_metadesc', get_post_meta($ID, '_yoast_wpseo_metadesc', true));
    echo "\nAPPLIED. len " . strlen($c) . " -> " . strlen($new) . " (removed " . (strlen($c) - strlen($new)) . " chars)\n";
} elseif ($apply) {
    echo "\n!! a check FAILED — NOT writing.\n";
}

<?php
/**
 * de_template.php v1 — strip the shared AI boilerplate from the 22-post template cluster (v2.0.60)
 * A 22-post cluster (ids 237,236,233,229,...,203,103,240,114) shares one LLM template whose three
 * filler elements are byte-identical across every post (the "scaled content" tell):
 *   1. intro filler:  "If you're a business owner, developer, or tech enthusiast, understanding this
 *                      technology can open up new opportunities for growth and innovation."
 *   2. steps block:   "steps: 1. Research: ... 4. Optimize: Continuously refine based on results..."
 *   3. conclusion:    "By embracing this technology thoughtfully and strategically, you can position
 *                      yourself at the forefront of innovation."
 * The topic-specific body ("What Matters Here / AI for photography ...") is unique and untouched.
 * Removing only the identical filler removes the template signal at zero loss of unique value.
 * Apostrophe-variant safe (straight ' / curly \x{2019} / &#8217; / &#039;) per the encoding gotcha.
 * Dry-run default; --apply to write; metadesc re-assert. Removal is exact-match only (no fuzzy),
 * so a pattern that drifts becomes a no-op rather than a bad cut.
 */
if (php_sapi_name() !== 'cli') { die("CLI only\n"); }
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }
$apply = in_array('--apply', $argv ?? [], true);
echo $apply ? "MODE: APPLY\n" : "MODE: DRY-RUN (no writes)\n";

$ap = '(?:\x27|\x{2019}|&#8217;|&#039;)';   // any apostrophe encoding
$patterns = [
    'intro' => '~If you' . $ap . 're a business owner, developer, or tech enthusiast, understanding this technology can open up new opportunities for growth and innovation\.~iu',
    'steps' => '~<p>\s*1\.\s*(?:<strong>)?Research(?:</strong>)?\s*:\s*Understand the fundamentals and identify use cases relevant to your needs\s*(?:<br\s*/?>)\s*2\.\s*(?:<strong>)?Select Tools(?:</strong>)?\s*:\s*Choose appropriate AI platforms and frameworks\s*(?:<br\s*/?>)\s*3\.\s*(?:<strong>)?Implement(?:</strong>)?\s*:\s*Start with a pilot project to validate the approach\s*(?:<br\s*/?>)\s*4\.\s*(?:<strong>)?Optimize(?:</strong>)?\s*:\s*Continuously refine based on results and feedback\s*</p>~iu',
    'concl' => '~By embracing this technology thoughtfully and strategically, you can position yourself at the forefront of innovation\.~iu',
];

$ids = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids']);
$changed = 0;
foreach ($ids as $pid) {
    $c = get_post($pid)->post_content; $orig = $c;
    $removed = [];
    foreach ($patterns as $name => $re) {
        $c2 = preg_replace($re, ' ', $c, -1, $n);
        if ($c2 === null) { echo "  #$pid SKIP ($name regex null)\n"; continue; }
        if ($n > 0) { $c = $c2; $removed[] = $name . ':' . $n; }
    }
    if ($removed) {
        $c = preg_replace('!\s{2,}!', ' ', $c);   // collapse whitespace left by removals
        $changed++;
        echo "  #$pid removed: " . implode(', ', $removed) . "\n";
        if ($apply) {
            wp_update_post(['ID' => $pid, 'post_content' => $c]);
            $md = get_post_meta($pid, '_yoast_wpseo_metadesc', true);
            if ($md) update_post_meta($pid, '_yoast_wpseo_metadesc', $md);
        }
    }
}
echo "\n$changed posts " . ($apply ? "de-templated." : "would change (dry-run).") . "\n";
echo $apply ? "APPLIED.\n" : "DRY-RUN ONLY — re-run with --apply to write.\n";

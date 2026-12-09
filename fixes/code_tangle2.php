<?php
/**
 * code_tangle2.php v1 — targeted finish for the 2 narration-in-code posts (v2.0.58)
 * #5133: unclosed <pre><code> swallows a real article section ("Beyond the Village… Rook's
 *        Rest was a controlled burn…"). The writer-narration debris is INTERLEAVED with real
 *        stats/code, so we cannot safely cut it here — instead additively close the <pre>
 *        right before the real section heading (non-lossy) to un-swallow the article.
 * #4565: the <pre> opens with a clear writer musing ("let's just use lists for simplicity…
 *        Actually, a structured breakdown is better here") followed by a real backtick-wrapped
 *        <ul> agent-cost list. Delete ONLY the musing line + the swallow-culprit <pre> open +
 *        the markdown-backtick residue around the pure-HTML blocks (list/paragraphs). Real
 *        content (agent costs) preserved verbatim.
 * Dry-run default; --apply to write; metadesc re-assert.
 */
if (php_sapi_name() !== 'cli') { die("CLI only\n"); }
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }
$apply = in_array('--apply', $argv ?? [], true);
echo $apply ? "MODE: APPLY\n" : "MODE: DRY-RUN (no writes)\n";

function save($pid, $c) {
    global $apply;
    if ($apply) {
        wp_update_post(['ID' => $pid, 'post_content' => $c]);
        $md = get_post_meta($pid, '_yoast_wpseo_metadesc', true);
        if ($md) update_post_meta($pid, '_yoast_wpseo_metadesc', $md);
    }
}

// ---- #5133: additive close before the real section heading (un-swallows article) ----
$c = get_post(5133)->post_content; $orig = $c;
$anchor = 'Beyond the Village: Scaling';
$ap = strpos($c, $anchor);
if ($ap !== false) {
    $c = substr_replace($c, '</code></pre>', $ap, 0);
    echo "  #5133 inserted </code></pre> before 'Beyond the Village' (un-swallows real section)\n";
} else {
    echo "  #5133 anchor NOT found — SKIP (no change)\n";
}
if ($c !== $orig) save(5133, $c);

// ---- #4565: delete writer-musing + <pre> open, expose real <ul>, strip backtick residue ----
$c = get_post(4565)->post_content; $orig = $c;
$start = strpos($c, '<pre>`, let\'s just use lists');   // <pre> open + musing start
$ul = ($start !== false) ? strpos($c, '<ul>', $start) : false;
if ($start !== false && $ul !== false) {
    $c = substr_replace($c, '', $start, $ul - $start);   // remove <pre>+musing+backtick, keep <ul>
    echo "  #4565 deleted musing span (" . ($ul - $start) . " b) exposing real <ul> cost list\n";
    // strip markdown-backtick residue wrapping the pure-HTML blocks (list + <p> + heading)
    $h = strpos($c, 'The Multi-Agent Server', $start);
    if ($h !== false) {
        $bt = strpos($c, '`', $h);                        // trailing backtick after the heading
        $regionEnd = ($bt !== false) ? $bt + 1 : $h + 30;
        $seg = substr($c, $start, $regionEnd - $start);
        $c = substr_replace($c, str_replace('`', '', $seg), $start, $regionEnd - $start);
        echo "  #4565 stripped backtick residue in HTML region (" . substr_count($seg, '`') . " b)\n";
    }
} else {
    echo "  #4565 anchor NOT found — SKIP (no change)\n";
}
if ($c !== $orig) save(4565, $c);

echo $apply ? "\nAPPLIED.\n" : "\nDRY-RUN ONLY — re-run with --apply to write.\n";

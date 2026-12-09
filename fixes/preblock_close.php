<?php
/**
 * preblock_close.php v1 — ADDITIVE code-block un-swallow (v2.0.57)
 * Problem: an unclosed <pre> swallows the rest of the page into monospace, hiding real
 * article content (e.g. #5374 hid ~8.8k chars). These blocks have prose/narration bled
 * into truncated code, so the code/prose seam is not always clean.
 *
 * Fix is PURELY ADDITIVE and therefore non-lossy: for each UNCLOSED <pre> open, insert
 * </code></pre> (or </pre>) immediately before the first real article block tag that
 * follows it. Rationale: code samples here are PHP/Python/Go/prompt-text and never
 * contain a literal <p>/<h>/<ul>/<div>/<table> as code, so the first such opening tag
 * after the open reliably marks where the real article HTML resumes. We only INSERT a
 * close — never delete or rewrite content — so nothing can be lost. The code portion
 * stays intact (rendered as code); everything after renders as article.
 *
 * Boundary tags deliberately EXCLUDE inline tags (<strong>, <em>, <code>) since those
 * legitimately appear inside code. Dry-run default; --apply to write. Metadesc re-assert.
 */
if (php_sapi_name() !== 'cli') { die("CLI only\n"); }
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) {
    function get_posts(...$query) { return []; }
}
$apply = in_array('--apply', $argv ?? [], true);
echo $apply ? "MODE: APPLY\n" : "MODE: DRY-RUN (no writes)\n";

$ids = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids']);
$boundary = '~<(?:p|h[1-6]|ul|ol|div|blockquote|table|hr)[\s>/]~i';
// #5133/#4565: their "code" content is genuinely LLM writer narration wrapped in <pre><code>
// + backticks (e.g. "let's just use lists for simplicity... Actually, a structured breakdown
// is better here"). A close tag would leave the narration visible; these need the narration
// span DELETED (careful pass), so they are deliberately excluded from the additive close.
$NARRATION_IN_CODE = [5133, 4565];
foreach ($ids as $pid) {
    if (in_array((int)$pid, $NARRATION_IN_CODE, true)) { echo "  #$pid SKIP (narration-in-code: needs span deletion, not close)\n"; continue; }
    $c = get_post($pid)->post_content;
    $orig = $c;

    // Simulate the open/close stack to find UNCLOSED opens (same walk as preblock_safe).
    preg_match_all('~(<pre\b[^>]*>|</pre>)~i', $c, $m, PREG_OFFSET_CAPTURE);
    $stack = [];
    $unclosed = [];
    foreach ($m[0] as $ev) {
        $tok = $ev[0]; $pos = $ev[1];
        if (stripos($tok, '</pre') === 0) {
            if ($stack) array_pop($stack);
        } else {
            $stack[] = $pos;
        }
    }
    $unclosed = $stack; // positions of opens that never closed
    if (!$unclosed) continue;

    // For each unclosed open (right-to-left so offsets stay valid), insert a close
    // before the first real article block tag after it.
    $inserts = [];
    foreach (array_reverse($unclosed) as $openPos) {
        $openTagLen = stripos(substr($c, $openPos, 20), '<pre') === 0
            ? (stripos(substr($c, $openPos), '>') + 1) : 6;
        $searchFrom = $openPos + $openTagLen;
        if (preg_match($boundary, $c, $bm, PREG_OFFSET_CAPTURE, $searchFrom)) {
            $bPos = $bm[0][1];
        } else {
            $bPos = strlen($c); // no article block after: close at very end
        }
        // Decide close tag: if the region has an open <code> without </code>, close both.
        $region = substr($c, $openPos, $bPos - $openPos);
        $hasCodeOpen = preg_match('~<code\b~i', $region) && !preg_match('~</code>~i', $region);
        $close = $hasCodeOpen ? '</code></pre>' : '</pre>';
        $inserts[] = [$bPos, $close];
    }
    // Apply inserts back-to-front.
    foreach ($inserts as $ins) {
        $c = substr_replace($c, $ins[1], $ins[0], 0);
    }

    if ($c !== $orig) {
        $unswallowed = strlen($c) - strlen($orig);
        echo "  #$pid closed " . count($inserts) . " unclosed <pre> (boundary-inserted, +" . $unswallowed . " b tags)\n";
        if ($apply) {
            wp_update_post(['ID' => $pid, 'post_content' => $c]);
            $md = get_post_meta($pid, '_yoast_wpseo_metadesc', true);
            if ($md) update_post_meta($pid, '_yoast_wpseo_metadesc', $md);
        }
    }
}
echo $apply ? "\nAPPLIED.\n" : "\nDRY-RUN ONLY — re-run with --apply to write.\n";

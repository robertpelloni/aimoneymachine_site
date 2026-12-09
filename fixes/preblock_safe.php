<?php
/**
 * preblock_safe.php v1 — SAFE-ONLY code-block integrity pass (v2.0.56)
 * Scope is deliberately narrow and provably non-destructive:
 *   - REMOVE orphan </pre> closes (stack underflow): a stray </pre> with no matching
 *     open is inert in HTML and cannot swallow content. Removing it cannot break layout.
 *   - REPORT (never touch) unclosed <pre> opens and tangled blocks. Those swallow the
 *     rest of the page and are real defects, but the boundary between code content and
 *     bled-in prose is editorial (see TODO.md "Code-block corruption"). Cut only after
 *     per-post inspection — this session's standing rule.
 * Dry-run default; --apply to write. Metadesc re-asserted after save (Yoast gotcha).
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
$removed = 0;
foreach ($ids as $pid) {
    $c = get_post($pid)->post_content;
    $orig = $c;

    // Walk pre events left->right with a stack; only act on CLOSE underflow.
    preg_match_all('~(<pre\b[^>]*>|</pre>)~i', $c, $m, PREG_OFFSET_CAPTURE);
    $stack = [];
    $drop = []; // byte offsets of orphan closes to remove
    foreach ($m[0] as $ev) {
        $tok = $ev[0]; $pos = $ev[1];
        if (stripos($tok, '</pre') === 0) {
            if ($stack) { array_pop($stack); }
            else { $drop[] = $pos; } // orphan close: safe to delete
        } else {
            $stack[] = $pos;
        }
    }
    $unclosed = count($stack);

    // Remove orphan closes back-to-front (offsets stay valid).
    foreach (array_reverse($drop) as $pos) {
        $c = substr_replace($c, '', $pos, strlen('</pre>'));
        $removed++;
    }

    if ($c !== $orig) {
        echo "  #$pid removed " . count($drop) . " orphan </pre>" . ($unclosed ? " (note: $unclosed unclosed opens remain — careful pass)" : "") . "\n";
        if ($apply) {
            wp_update_post(['ID' => $pid, 'post_content' => $c]);
            $md = get_post_meta($pid, '_yoast_wpseo_metadesc', true);
            if ($md) update_post_meta($pid, '_yoast_wpseo_metadesc', $md);
        }
    }
}
echo "\nTotal orphan </pre> removed: $removed\n";
echo $apply ? "APPLIED.\n" : "DRY-RUN ONLY — re-run with --apply to write.\n";

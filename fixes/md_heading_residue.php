<?php
/**
 * md_heading_residue.php v2 — remove/converge leading markdown-heading residue (v2.0.59)
 * Problem: posts open with an LLM-emitted markdown `# <Title>` (sometimes `<p># **Title**</p>`,
 * sometimes bare `# Title</p>` with an orphan close) that duplicates the theme H1. A raw `#` in
 * rendered output is an AI-generation tell ("scaled content") + broken markup. #5357 even carries
 * 6 near-duplicate title variants.
 *
 * v2 safety: code comments (`# Initialize Solver Bot`, `# df must contain columns: rsi, macd…`)
 * are NOT headings. Earlier v1 over-matched them. So we only act where it is provably safe:
 *   A) LEADING residue at content start (offset 0, before any <div>/<p>): always the title
 *      re-emission -> REMOVE (theme H1 already carries the title; non-lossy).
 *   B) MID-CONTENT `#` only if it looks like a TITLE/heading (title-case, long, no code tokens
 *      like `_ ( ) = ->`) -> demote to <h2>. Code comments fail this guard and are skipped.
 * Code regions (<pre>/<code>) are masked first regardless. Dry-run default; --apply; metadesc re-assert.
 */
if (php_sapi_name() !== 'cli') { die("CLI only\n"); }
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }
$apply = in_array('--apply', $argv ?? [], true);
$preview = in_array('--preview', $argv ?? [], true);
echo $apply ? "MODE: APPLY\n" : "MODE: DRY-RUN (no writes)\n";

// title-ish: mostly Title Case, reasonably long, no code syntax, no emoji/step markers.
function isTitleLike($t) {
    $t = trim($t);
    if (strlen($t) < 25) return false;
    $probe = preg_replace('!&#?\w+;!', '', $t);   // strip HTML entities so &#8217;/&#38; don't trip the `;` code-token guard
    if (preg_match('![(){}=<>_`]|--|->|=>|;|/!', $probe)) return false;   // code tokens
    if (preg_match('![\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{20E3}]!u', $t)) return false; // emoji/step markers
    if (preg_match('!^\d|\d\s*[.)\-]\s+!', $t)) return false;       // leading digit / numbered steps
    $words = preg_split('!\s+!', $t);
    $caps = 0; $tot = 0;
    foreach ($words as $w) { if (preg_match('![A-Za-z]!', $w)) { $tot++; if (preg_match('!^[A-Z]!', $w)) $caps++; } }
    return $tot > 0 && ($caps / $tot) >= 0.6;
}

$ids = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids']);
$changed = 0;
foreach ($ids as $pid) {
    $c = get_post($pid)->post_content; $orig = $c;

    // mask code regions
    $masked = [];
    $c = preg_replace_callback('!(<pre\b[^>]*>.*?</pre>|<code\b[^>]*>.*?</code>)!is', function ($m) use (&$masked) {
        $key = "\x00C" . count($masked) . "\x00"; $masked[$key] = $m[0]; return $key;
    }, $c);
    if ($c === null) { continue; }

    // A) LEADING residue at content start: remove (theme H1 has the title).
    $c2 = preg_replace('!^\s*(?:<p>\s*)?\#{1,6}\s+[^\n<]*(?:</p>)?\s*!i', '', $c, 1, $nLead);
    if ($c2 !== null) { $c = $c2; }

    // B) MID-CONTENT `#` heading lines that are title-like -> demote to <h2..h6>.
    $c = preg_replace_callback('!(?:^|\n)[ \t]*(\#{1,6})[ \t]+([^<\n]{1,300}?)[ \t]*(?:</p>)?\s*(?=\n|$)!m', function ($m) {
        $text = trim($m[2]);
        $text = preg_replace('![*_`]{1,3}!', '', $text);
        $text = trim($text);
        if (!isTitleLike($text)) return $m[0];        // leave code comments alone
        $level = min(strlen($m[1]) + 1, 6);
        return "\n<h$level>$text</h$level>";
    }, $c);
    if ($c === null) { continue; }

    $c = strtr($c, $masked);

    if ($c !== $orig) {
        $changed++;
        echo "  #$pid" . ($preview ? "  [leading removed: " . ($nLead ?? 0) . "]" : "") . "\n";
        if ($preview) {
            // show a short diff-ish preview of the removed/changed head
            echo "      BEFORE: " . substr(preg_replace('!\s+!', ' ', $orig), 0, 90) . "\n";
            echo "      AFTER : " . substr(preg_replace('!\s+!', ' ', $c), 0, 90) . "\n";
        }
        if ($apply) {
            wp_update_post(['ID' => $pid, 'post_content' => $c]);
            $md = get_post_meta($pid, '_yoast_wpseo_metadesc', true);
            if ($md) update_post_meta($pid, '_yoast_wpseo_metadesc', $md);
        }
    }
}
echo "\n$changed posts " . ($apply ? "updated." : "would change (dry-run).") . "\n";
echo $apply ? "APPLIED.\n" : "DRY-RUN ONLY — re-run with --apply to write.\n";

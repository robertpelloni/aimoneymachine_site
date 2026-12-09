<?php
/**
 * heading_markers.php v1 — v2.0.56 close-out
 * H1: strip bold/code/hash edge markers left inside h1-h6 tags (pipeline output).
 * H2: anchored writer-narration deletes ("First, I need to structure...", "start with an h2...").
 * Dry-run default; --apply to write. Save block guarded by $apply (verified).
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
echo "posts: " . count($ids) . "\n";
$log = [];
$touched = 0;

foreach ($ids as $pid) {
    $c = get_post($pid)->post_content;
    $orig = $c;

    // ---- H1: strip edge markers inside heading tags (s-flag, allows nested tags) ----
    $c = preg_replace_callback('~(<h([1-6])(?:\s[^>]*)?>)(.*?)(</h\2>)~is', function ($m) use (&$log, $pid) {
        $inner = $m[3];
        $clean = preg_replace('~^[\*_`#]+|[\*_`#]+$~u', '', trim($inner));
        if (!is_string($clean)) return $m[0];
        // orphan paragraph/block closers absorbed into heading text
        $clean = preg_replace('~</(?:p|div|li|ul|ol|table|tr|td|blockquote|h[1-6])>~i', '', $clean);
        $clean = preg_replace('~\s+~', ' ', $clean);
        if ($clean === '' || $clean === trim($inner)) return $m[0];
        $log[] = sprintf('H1 #%d: <h%s> "%s" -> "%s"', $pid, $m[2], substr(trim(strip_tags($inner)), 0, 40), substr($clean, 0, 44));
        return $m[1] . $clean . $m[4];
    }, $c);

    // ---- H2: anchored writer-narration deletes (text runs up to next markup edge) ----
    $H2 = [
        '~\bFirst,?\s+I need to structure[^<]{0,700}?(?=</p>|</div>|<h[1-6]|<ul|<ol|$)~iu',
        '~\bFirst,?\s+start with an h2[^<]{0,700}?(?=</p>|</div>|<h[1-6]|<ul|<ol|$)~iu',
        '~\bI need to structure it logically[^<]{0,700}?(?=</p>|</div>|<h[1-6]|<ul|<ol|$)~iu',
    ];
    foreach ($H2 as $pat) {
        $c = preg_replace_callback($pat, function ($m) use (&$log, $pid) {
            $log[] = sprintf('H2 #%d: del "%s"', $pid, preg_replace('~\s+~', ' ', $m[0]));
            return '';
        }, $c);
    }

    // ---- H3: headings that are pure writer narration -> delete element ----
    $c = preg_replace_callback('~<h([1-6])(?:\s[^>]*)?>(.*?)</h\1>~is', function ($m) use (&$log, $pid) {
        $t = trim(strip_tags($m[2]));
        if (preg_match('~^\.|Character length target|I have no tools|I can approximate after drafting~i', $t)) {
            $log[] = sprintf('H3 #%d: del heading <%s> "%s"', $pid, $m[1], substr(preg_replace('~\s+~', ' ', $t), 0, 90));
            return '';
        }
        return $m[0];
    }, $c);

    if ($c !== $orig) {
        $touched++;
        echo "  #$pid " . ($apply ? "SAVED" : "would save") . " (" . (strlen($orig) - strlen($c)) . " chars removed)\n";
        if ($apply) {
            wp_update_post(['ID' => $pid, 'post_content' => $c]);
            // re-assert metadesc (known wipe gotcha)
            $md = get_post_meta($pid, '_yoast_wpseo_metadesc', true);
            if ($md) update_post_meta($pid, '_yoast_wpseo_metadesc', $md);
        }
    }
}
echo "--- edits (" . count($log) . ") ---\n" . implode("\n", $log) . "\n";

echo "\n--- verification (live state) ---\n";
foreach ($ids as $pid) {
    $c = get_post($pid)->post_content;
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $c);
    if (preg_match('~(<h[1-6][^>]*>)\s*[\*_`#]~i', $prose)) echo "  #$pid heading-marker residue\n";
    if (preg_match('~\bFirst,?\s+(?:I need to structure|start with an h2)~iu', $prose)) echo "  #$pid narration residue\n";
}
echo "\n--- narration-shaped headings left as headings (review) ---\n";
foreach ($ids as $pid) {
    $c = get_post($pid)->post_content;
    if (preg_match_all('~<h([1-6])(?:\s[^>]*)?>(.*?)</h\1>~is', $c, $m)) {
        foreach ($m[2] as $inner) {
            $t = trim(strip_tags($inner));
            if (preg_match('~^\.|I can (?:approx|make|add)|length target|Let\W{0,3}s (?:make|add|use)~i', $t)) {
                echo "  #$pid <h" . $m[1][0] . "> " . substr(preg_replace('~\s+~', ' ', $t), 0, 90) . "\n";
            }
        }
    }
}
echo $apply ? "\nAPPLIED.\n" : "\nDRY-RUN ONLY — re-run with --apply to write.\n";

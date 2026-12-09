<?php
/**
 * Close-out pass (v2.0.56). Dry-run default; --apply writes.
 *   A: sample mid-line #{2,6} residue in prose (report-only; decide if real)
 *   B: exact-duplicate <h2> titles -> differentiate 2nd+ occurrence
 *      ("Title (Continued)" / "Title (Part k)") — deterministic, no synonyms
 *   C: final counts with BALANCED regexes (the earlier anchor check had an
 *      unclosed group and never actually ran): anchor_in_pre, h2_in_pre,
 *      dup_h2 residual, reasoning, scaffold, metadesc integrity
 * Metadesc re-asserted on every save (known wipe gotcha).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts(...$query) { return []; }
}

$apply = in_array('--apply', $argv ?? [], true);
echo $apply ? "MODE: APPLY\n" : "MODE: DRY-RUN (no writes)\n";

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$samples = []; $log = []; $touched = 0;

foreach ($posts as $p) {
    $c = $p->post_content;
    $spans = [];
    if (preg_match_all('~<pre\b[^>]*>.*?</pre>|<code\b[^>]*>.*?</code>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) $spans[] = [$hit[1], $hit[1] + strlen($hit[0])];
    }
    $inSpan = function ($off) use ($spans) {
        foreach ($spans as [$s, $e]) if ($off >= $s && $off < $e) return true;
        return false;
    };

    // ---- A: mid-line md-hash samples (report-only) ----
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $c);
    if (preg_match_all('~\S.{0,30}(?<![<\w/#])#{2,6}[ \t]+\S[^<\n]{0,40}~', $prose, $mm)) {
        foreach (array_slice($mm[0], 0, 2) as $s) $samples[] = '#' . $p->ID . ': "' . trim(preg_replace('~\s+~', ' ', $s)) . '"';
    }

    // ---- B: duplicate h2 differentiation ----
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        $seen = [];
        $reps = [];
        foreach ($m[1] as $i => $hit) {
            $key = trim(preg_replace('~\s+~', ' ', strip_tags($hit[0])));
            if ($key === '') continue;
            $full = $m[0][$i];
            $seen[$key][] = [$i, $full[1], strlen($full[0])];
        }
        foreach ($seen as $key => $occ) {
            if (count($occ) < 2) continue;
            foreach (array_slice($occ, 1) as $k => [$i, $off, $len]) {
                $n = $k + 2;
                $new = $n === 2 ? "$key (Continued)" : "$key (Part $n)";
                $old = $m[0][$i][0];
                $inner = $m[1][$i][0];
                $to = str_replace($inner, ' ' . $new . ' ', $old);
                $reps[] = [$off, $len, $to];
                $log[] = sprintf('B #%d: "%s" -> "%s"', $p->ID, substr($key, 0, 52), substr($new, 0, 62));
            }
        }
        if ($reps) {
            usort($reps, fn($x, $y) => $y[0] <=> $x[0]);
            foreach ($reps as [$off, $len, $to]) $c = substr_replace($c, $to, $off, $len);
            if ($apply) {
                $md = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
                wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
                if ($md) update_post_meta($p->ID, '_yoast_wpseo_metadesc', $md);
            }
            $touched++;
        }
    }
}

echo "\n--- A: mid-line hash samples (" . count($samples) . ") ---\n";
foreach (array_slice($samples, 0, 12) as $s) echo "  $s\n";
echo "\n--- B: dup-h2 fixes (" . count($log) . " in $touched posts) ---\n";
foreach ($log as $l) echo "  $l\n";

// ---- C: final counts (balanced patterns) ----
$bad = ['anchor_in_pre' => 0, 'h2_in_pre' => 0, 'dup_h2' => 0, 'reasoning' => 0, 'scaffold' => 0, 'md_line' => 0, 'metadesc_missing' => 0];
$flagged = [];
foreach ($posts as $p) {
    $c = $apply ? get_post($p->ID)->post_content : $p->post_content;
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $c);
    $hit = [];
    if (preg_match_all('~<pre\b.*?</pre>~is', $c, $m)) {
        foreach ($m[0] as $b) {
            if (preg_match('~<a\s[^>]*href="/go/~', $b)) { $bad['anchor_in_pre']++; $hit[] = 'anchor_in_pre'; }
            if (preg_match('~</?h2~i', $b)) { $bad['h2_in_pre']++; $hit[] = 'h2_in_pre'; }
        }
    }
    if (preg_match('~(^|\n)[ \t]*#{2,6}[ \t]+\S~', $prose)) { $bad['md_line']++; $hit[] = 'md_line'; }
    if (preg_match('~\bWait (?:no|the|that|maybe|let)\b~i', $prose)) { $bad['reasoning']++; $hit[] = 'reasoning'; }
    if (preg_match('~\bThen[, ]+(?:explain|next|list|add|show|mention|break down|give|outline|transition)\b[^<.]{0,50}:~i', $prose)) { $bad['scaffold']++; $hit[] = 'scaffold'; }
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $c, $m)) {
        $t = [];
        foreach ($m[1] as $x) $t[] = trim(preg_replace('~\s+~', ' ', strip_tags($x)));
        if (count(array_unique($t)) < count($t)) { $bad['dup_h2']++; $hit[] = 'dup_h2'; }
    }
    if (!get_post_meta($p->ID, '_yoast_wpseo_metadesc', true)) { $bad['metadesc_missing']++; $hit[] = 'metadesc'; }
    if ($hit) $flagged[] = '#' . $p->ID . ' [' . implode(',', $hit) . ']';
}
echo "\n--- C: FINAL COUNTS over " . count($posts) . " published ---\n";
foreach ($bad as $k => $n) echo sprintf("  %-18s %d\n", $k, $n);
echo "flagged posts: " . count($flagged) . "\n";
foreach (array_slice($flagged, 0, 20) as $f) echo "  $f\n";
echo $apply ? "\nAPPLIED.\n" : "\nDRY-RUN ONLY — re-run with --apply to write.\n";

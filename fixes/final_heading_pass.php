<?php
/**
 * Final heading pass (v2.0.56 close-out). Dry-run default; --apply writes.
 *   F1: LINE-START markdown headings in prose -> real <hN> tags. Anchored at
 *       line start (true markdown form) — far safer than the bounded
 *       meta-terminator regex; handles long titles and '#' inside titles.
 *       Skips <pre>/<code> spans and lines already carrying block tags.
 *   F2: report (no write) precise leftovers: reasoning lines, scaffolds,
 *       duplicate H2s — for the next cycle's review list.
 * Metadesc re-asserted on every save (known wipe gotcha).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts() { return []; }
}

$apply = in_array('--apply', $argv ?? [], true);
echo $apply ? "MODE: APPLY\n" : "MODE: DRY-RUN (no writes)\n";

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$log = []; $leftover = []; $touched = 0;

foreach ($posts as $p) {
    $c = $p->post_content;
    $spans = [];
    if (preg_match_all('~<pre\b[^>]*>.*?</pre>|<code\b.*?</code>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) $spans[] = [$hit[1], $hit[1] + strlen($hit[0])];
    }
    $inSpan = function ($off) use ($spans) {
        foreach ($spans as [$s, $e]) if ($off >= $s && $off < $e) return true;
        return false;
    };

    // ---- F1: line-start markdown headings ----
    $reps = [];
    if (preg_match_all('~(^|\n)([ \t]*)(#{2,6})[ \t]+([^\n<]{2,160}?)\s*(?=\n|<|$)~', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $i => $hit) {
            if ($inSpan($hit[1] + 1)) continue;
            $lvl = min(6, max(2, strlen($m[3][$i][0])));
            $title = rtrim(trim(html_entity_decode($m[4][$i][0], ENT_QUOTES | ENT_HTML5, 'UTF-8')), '.,;');
            if ($title === '' || str_contains($title, '<')) continue;
            $nl = $m[1][$i][0]; $indent = $m[2][$i][0];
            $reps[] = [$hit[1] + strlen($nl), strlen($hit[0]) - strlen($nl), $indent . "<h$lvl>$title</h$lvl>"];
            $log[] = sprintf('F1 #%d: -> <h%d>%s</h%d>', $p->ID, $lvl, substr($title, 0, 58), $lvl);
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

    // ---- F2: leftover report (on current content) ----
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $c);
    $flags = [];
    if (preg_match_all('~\bWait (?:no|the|that|maybe|let)\b[^<.]{0,80}~i', $prose, $mm)) {
        $flags[] = 'reasoning: ' . count($mm[0]) . ' e.g. "' . trim(preg_replace('~\s+~', ' ', substr($mm[0][0], 0, 70))) . '"';
    }
    if (preg_match_all('~\bThen[, ]+(?:explain|next|list|add|show|mention|break down|give|outline|transition)\b[^<.]{0,50}:~i', $prose, $mm)) {
        $flags[] = 'scaffold: ' . count($mm[0]) . ' e.g. "' . trim($mm[0][0]) . '"';
    }
    if (preg_match('~(^|\n)[ \t]*#{2,6}[ \t]+\S~', $prose)) $flags[] = 'md_heading residual';
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $c, $mm)) {
        $t = [];
        foreach ($mm[1] as $x) $t[] = trim(preg_replace('~\s+~', ' ', strip_tags($x)));
        $d = array_diff_assoc($t, array_unique($t));
        if ($d) $flags[] = 'dup_h2: "' . substr(implode('", "', array_unique($d)), 0, 70) . '"';
    }
    if ($flags) $leftover[] = '#' . $p->ID . ' :: ' . implode(' || ', $flags);
}

echo "\n--- F1 (" . count($log) . " conversions, $touched posts) ---\n";
foreach (array_slice($log, 0, 40) as $l) echo "  $l\n";
if (count($log) > 40) echo '  ... +' . (count($log) - 40) . " more\n";
echo "\n--- F2 LEFTOVERS (" . count($leftover) . " posts) ---\n";
foreach ($leftover as $l) echo "  $l\n";
echo $apply ? "\nAPPLIED.\n" : "\nDRY-RUN ONLY — re-run with --apply to write.\n";

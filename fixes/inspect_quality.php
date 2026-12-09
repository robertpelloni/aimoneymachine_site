<?php
/**
 * Deep inspection (pre-repair) for two suspected content defects that the
 * v2.0.55 heading census surfaced but nested shell quoting made ambiguous:
 *   (1) code-in-h2 in #2265 — Python lines rendering as giant gold headings?
 *   (2) shell-escape quote runs (the 5-char '"'"' sequence) baked into prose —
 *       same pipeline-leak family as the earlier /tmp/*.html artifacts.
 * Piped over SSH stdin so NO shell quoting touches the output.
 * Also: strict code-heading census (real code signals only — the earlier
 * loose heuristic matched plain parens in legitimate headings).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
}

// The 5-char bash-escape artifact: '"'"'  (single, double, single, double,
// single). Built via chr() so no nested quote-escaping can confuse lint or
// future readers — the artifact ITSELF is made of mixed quote characters.
$ESCAPE = chr(39) . chr(34) . chr(39) . chr(34) . chr(39);

// ---- (1) #2265 raw structure ----
$c2265 = get_post(2265)->post_content;
echo "=== #2265 STRUCTURE ===\n";
echo '  h2 open: ' . substr_count($c2265, '<h2') . ' | h2 close: ' . substr_count($c2265, '</h2>') . "\n";
echo '  pre open: ' . substr_count($c2265, '<pre') . ' | pre close: ' . substr_count($c2265, '</pre>') . "\n";
echo '  escape-run artifacts (5-char): ' . substr_count($c2265, $ESCAPE) . "\n";
if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $c2265, $m)) {
    echo "  --- all h2 inners ---\n";
    foreach ($m[1] as $i => $h) {
        $t = trim(wp_strip_all_tags($h));
        printf("    [%02d] %s\n", $i, substr($t, 0, 90));
    }
}
$pos = strpos($c2265, 'MidiSequencer("input_track.mid")');
if ($pos !== false) {
    echo "  --- raw 400 chars around the USAGE snippet (input_track.mid) ---\n";
    echo '  ...' . str_replace("\n", '\n', substr($c2265, max(0, $pos - 200), 400)) . "...\n";
}

// ---- (2) escape-run artifact census (prose only, excluding pre/code where
//          shell-escaping examples are legitimate instructional content) ----
echo "\n=== ESCAPE-RUN ARTIFACT CENSUS ===\n";
$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$escHits = [];
foreach ($posts as $p) {
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $p->post_content);
    $n = substr_count($prose, $ESCAPE);
    if ($n > 0) $escHits[$p->ID] = $n;
}
arsort($escHits);
echo '  posts with escape-runs in prose: ' . count($escHits) . "\n";
foreach (array_slice($escHits, 0, 12, true) as $id => $n) echo "    #$id: $n occurrences\n";

// ---- (3) strict code-heading census ----
echo "\n=== STRICT CODE-IN-H2 CENSUS ===\n";
// Real code signals: assignment, function defs/calls with parens+args, imports,
// f-strings, member calls. NOT plain parenthetical prose like "(Part 2)".
$codeSig = '~\w\s*=\s*[\w\("\x27\[]|\bdef\s+\w+\s*\(|\bimport\s+\w|\bprint\s*\(|\.\w+\(|\bf["\x27]|</?\w+>~';
$codeHits = [];
foreach ($posts as $p) {
    if (!preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $p->post_content, $m)) continue;
    $bad = [];
    foreach ($m[1] as $h) {
        $t = trim(wp_strip_all_tags($h));
        if (strlen($t) < 120 && preg_match($codeSig, $t)) $bad[] = substr($t, 0, 70);
    }
    if ($bad) $codeHits[$p->ID] = $bad;
}
echo '  posts with code-looking h2s: ' . count($codeHits) . "\n";
foreach (array_slice($codeHits, 0, 15, true) as $id => $ts) {
    echo "  #$id (" . count($ts) . "): " . implode(' || ', array_slice($ts, 0, 3)) . "\n";
}

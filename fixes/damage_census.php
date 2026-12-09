<?php
/**
 * Damage census for the repair_quality.php over-broad pass (v2.0.55).
 * Three suspected damage classes from A/B/D rules applied too widely:
 *   (1) LITERAL-HTML-SAMPLES: <pre> blocks that contain other raw HTML tags
 *       (<p>, <div>, <span>, <a ) — HTML tutorials store literal <h2> samples;
 *       my A-rule unwrapped those too. Signature: orphaned title-ish line
 *       among raw HTML tags in the same pre block.
 *   (2) BASH-IDIOM DAMAGE: B-rule collapsed legitimate '"'"' quoting idioms
 *       in shell tutorials -> broken 'It's' inside single-quoted strings.
 *   (3) TUTORIAL-ENTITY DAMAGE: D-rule decoded &lt; -> < so tutorial
 *       text explaining HTML entities now shows rendered chars instead.
 * Piped over SSH stdin (no shell quoting in output).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);

// ---- sample storage convention: escaped vs literal tags inside <pre> ----
echo "=== PRE-BLOCK HTML SAMPLE CONVENTION ===\n";
$esc = 0; $lit = 0; $litPre = [];
foreach ($posts as $p) {
    if (!preg_match_all('~<pre\b.*?</pre>~is', $p->post_content, $m)) continue;
    foreach ($m[0] as $b) {
        if (strpos($b, '<') !== false) $esc++;
        // literal HTML tags other than the code-ish h2 residue we know about
        if (preg_match('~<(p|div|span|a|body|html|head|title|ul|li|h1|h3|h4|button|form|input)\b~i', $b)) {
            $lit++;
            $litPre[] = [$p->ID, $b];
        }
    }
}
echo "  pre blocks with ESCAPED samples (<): $esc\n";
echo "  pre blocks with LITERAL html tags:      $lit\n";

// orphaned title-ish lines in those literal blocks = h2 casualties
echo "\n=== (1) ORPHANED SAMPLE-TITLE LINES (A-rule casualties) ===\n";
$hits1 = [];
foreach ($litPre as [$id, $b]) {
    $text = html_entity_decode(strip_tags($b), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    foreach (preg_split('~\n~', $text) as $line) {
        $t = trim($line);
        // a heading-looking orphan: 2-6 title-case words, no code punctuation
        if (preg_match('~^[A-Z][A-Za-z0-9 ,\-&\']{3,50}$~', $t) && !preg_match('~[=(){};<>]|\.\w~', $t)
            && count(preg_split('~\s+~', $t)) >= 2 && count(preg_split('~\s+~', $t)) <= 6) {
            $hits1[] = [$id, $t];
        }
    }
}
echo '  candidate orphan heading lines: ' . count($hits1) . "\n";
foreach (array_slice($hits1, 0, 15, true) as [$id, $t]) echo "    #$id: \"$t\"\n";

// ---- (2) bash-idiom damage: unbalanced quote patterns in pre ----
echo "\n=== (2) BASH-IDIOM DAMAGE (collapsed quoting) ===\n";
$hits2 = [];
foreach ($posts as $p) {
    if (!preg_match_all('~<pre\b.*?</pre>~is', $p->post_content, $m)) continue;
    foreach ($m[0] as $b) {
        // 'It's ...' — apostrophe INSIDE what should be a single-quoted string,
        // or echo/print lines with 3+ bare apostrophes = former '"'"' sites
        if (preg_match("~'[^'\\n]{0,30}\\w+(?:n't|'s|'re|'ll|'ve|'d)[^'\\n]{0,30}'~", $b)
            || preg_match('~\b(?:echo|printf)\b[^\n]*\'[^\n]*\'[^\n]*\'~', $b)) {
            $hits2[] = [$p->ID, trim(strip_tags($b))];
            break;
        }
    }
}
echo '  posts with suspicious collapsed quoting in pre: ' . count($hits2) . "\n";
foreach (array_slice($hits2, 0, 10, true) as [$id, $b]) echo "    #$id: " . substr(preg_replace('~\s+~', ' ', $b), 0, 110) . "\n";

// ---- (3) tutorial-entity mentions in prose ----
echo "\n=== (3) TUTORIAL-ENTITY MENTIONS IN PROSE ===\n";
$hits3 = [];
foreach ($posts as $p) {
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $p->post_content);
    $prose = html_entity_decode(strip_tags($prose), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (preg_match_all('~&(?:lt|gt|amp|quot|nbsp);~', $prose, $m)) {
        // only flag when the surrounding sentence teaches entity usage
        if (preg_match('~\b(entity|entities|encode|escape|character reference|html entit)\w*~i', $prose)) {
            $hits3[] = [$p->ID, count($m[0])];
        }
    }
}
echo '  posts with entity mentions near entity-teaching words: ' . count($hits3) . "\n";
foreach (array_slice($hits3, 0, 10, true) as [$id, $n]) echo "    #$id: $n entity mentions\n";

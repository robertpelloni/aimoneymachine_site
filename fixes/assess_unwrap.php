<?php
/**
 * Precise structural assessment of the A-rule (pre-h2 unwrap) aftermath.
 * For every post with heading-ish bare lines, classify WHERE each line sits:
 *   (a) INSIDE a <pre> span -> code-comment casualty: restore "# " prefix
 *       (validates the sample as Python/bash again) OR destroyed html-sample
 *       markup (block already contains other literal tags -> escaped restore).
 *   (b) IN PROSE between block tags -> heading casualty of a pre-regex
 *       over-match: restore heading wrapper at neighbor level.
 * Also flags pre spans containing LITERAL html tags — those render broken in
 * browsers (<pre> parses tags; samples must be escaped) — pre-existing or not,
 * they need escaping.
 * Output is offset-precise so restoration can be scripted exactly.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
}

$HEADINGISH = '~^[A-Z][A-Za-z0-9 ,\-&\'’:;]{3,60}$~';
$CODEPUNCT = '~[=(){};<>]|\.\w|/\w|["\x27]{2}~';

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$inPre = []; $inProse = []; $litPre = [];

foreach ($posts as $p) {
    $c = $p->post_content;
    // map pre spans by offset
    $spans = [];
    if (preg_match_all('~<pre\b[^>]*>.*?</pre>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) $spans[] = [$hit[1], $hit[1] + strlen($hit[0])];
    }
    $inSpan = function ($off) use ($spans) {
        foreach ($spans as [$s, $e]) if ($off >= $s && $off < $e) return true;
        return false;
    };

    // literal (unescaped) html tags inside pre spans -> broken-sample blocks
    foreach ($spans as [$s, $e]) {
        $block = substr($c, $s, $e - $s);
        if (preg_match('~<(p|div|span|a|h1|h2|h3|h4|ul|li|body|html|button|form)\b~i', $block, $mm, PREG_OFFSET_CAPTURE)) {
            $litPre[] = [$p->ID, $s + $mm[0][1], substr($mm[0][0], 0, 14), trim(preg_replace('~\s+~', ' ', substr($block, max(0, $mm[0][1] - 60), 140)))];
        }
    }

    // bare heading-ish lines: split content into lines with offsets
    $off = 0;
    foreach (explode("\n", $c) as $line) {
        $t = trim(html_entity_decode(strip_tags($line), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (strlen($t) >= 4 && preg_match($HEADINGISH, $t) && !preg_match($CODEPUNCT, $t)) {
            $w = count(preg_split('~\s+~', $t));
            if ($w >= 2 && $w <= 7) {
                if ($inSpan($off)) {
                    $inPre[] = [$p->ID, $off, $t, trim(preg_replace('~\s+~', ' ', substr($c, max(0, $off - 70), 170)))];
                } elseif (preg_match('~</(p|ul|li|h\d|pre|div|blockquote)>\s*$~', rtrim(substr($c, 0, $off))) ) {
                    $inProse[] = [$p->ID, $off, $t];
                }
            }
        }
        $off += strlen($line) + 1;
    }
}

echo "=== (a) HEADING-ISH BARE LINES INSIDE PRE (comment or sample restore) ===\n";
echo '  count: ' . count($inPre) . "\n";
foreach (array_slice($inPre, 0, 25, true) as [$id, $off, $t, $ctx]) {
    echo "  #$id @ $off \"$t\"\n      ctx: $ctx\n";
}
echo "\n=== (b) BARE HEADING-ISH LINES IN PROSE AFTER BLOCK TAGS (heading restore) ===\n";
echo '  count: ' . count($inProse) . "\n";
foreach (array_slice($inProse, 0, 25, true) as [$id, $off, $t]) {
    echo "  #$id @ $off \"$t\"\n";
}
echo "\n=== (c) PRE SPANS WITH LITERAL HTML TAGS (render-broken samples) ===\n";
echo '  count: ' . count($litPre) . "\n";
foreach (array_slice($litPre, 0, 25, true) as [$id, $off, $tag, $ctx]) {
    echo "  #$id @ $off tag=$tag\n      ctx: $ctx\n";
}

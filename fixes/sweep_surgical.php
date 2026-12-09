<?php
/**
 * Precise sweep for the surgical repair (R1-R4). Raw-line analysis, no
 * strip_tags masking:
 *   R1: <a href="/go/... INSIDE <pre> spans  -> affiliate-inserter corrupted
 *        code samples; unwrap anchor to its text.
 *   R2: <h2> or </h2> REMAINING inside <pre> spans (A-rule only handled
 *        closed pairs) -> strip the tags, keep the code line.
 *   R3: bare code-comment casualties inside <pre>: lines that read as
 *        comments but lost their "# " prefix -> candidate list with contexts.
 *   R4: TRUE bare heading lines in PROSE (raw line has no tags, sits between
 *        block-level tags) -> heading-restore candidates, with neighbor level.
 * Output is offset-precise for scripted repair.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$r1 = []; $r2 = []; $r3 = []; $r4 = [];

foreach ($posts as $p) {
    $c = $p->post_content;
    $spans = [];
    if (preg_match_all('~<pre\b[^>]*>.*?</pre>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) $spans[] = [$hit[1], $hit[1] + strlen($hit[0])];
    }
    $inSpan = function ($off) use ($spans) {
        foreach ($spans as [$s, $e]) if ($off >= $s && $off < $e) return true;
        return false;
    };

    foreach ($spans as [$s, $e]) {
        $block = substr($c, $s, $e - $s);
        // R1: affiliate anchors inside code samples
        if (preg_match_all('~<a\s[^>]*href="(/go/[^"]*)"[^>]*>(.*?)</a>~is', $block, $mm, PREG_OFFSET_CAPTURE)) {
            foreach ($mm[0] as $i => $hit) {
                $r1[] = [$p->ID, $s + $hit[1], $hit[0], trim($mm[2][$i][0])];
            }
        }
        // R2: h2 open/close tags remaining inside pre spans
        if (preg_match_all('~</?h2[^>]*>~i', $block, $mm, PREG_OFFSET_CAPTURE)) {
            foreach ($mm[0] as $hit) $r2[] = [$p->ID, $s + $hit[1], $hit[0]];
        }
        // R3: bare comment-like lines (imperative/gerund phrase, no code punct)
        foreach (explode("\n", $block) as $line) {
            $t = trim(html_entity_decode(strip_tags($line), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (preg_match('~^[A-Z][a-z]+(?:\s+\w+){1,6}$~', $t) && !preg_match('~[=(){};<>:\[\]]|\.\w|/\w~', $t)) {
                $abs = $s + (strlen($block) - strlen($line) - 1);
                $r3[] = [$p->ID, $abs, $t];
            }
        }
    }

    // R4: raw bare lines in prose between block tags
    $off = 0; $lines = explode("\n", $c); $n = count($lines);
    foreach ($lines as $i => $line) {
        $t = trim(html_entity_decode($line, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $plain = trim(strip_tags($t));
        if ($t !== '' && $t === $plain && preg_match('~^[A-Z][A-Za-z0-9 ,\-&\'’:;]{3,60}$~', $t)
            && !preg_match('~[=(){};<>]|\.\w|/\w~', $t) && !$inSpan($off)) {
            $w = count(preg_split('~\s+~', $t));
            if ($w >= 2 && $w <= 7) {
                $before = ''; for ($j = $i - 1; $j >= 0 && $j >= $i - 3; $j--) { $before = trim($lines[$j]) . ' ' . $before; }
                if (preg_match('~</(p|ul|li|h\d|pre|div|blockquote|tr|td)>$~', rtrim($before))) {
                    $after = ''; for ($j = $i + 1; $j < $n && $j <= $i + 3; $j++) { $after .= ' ' . trim($lines[$j]); }
                    $after = trim($after);
                    $lvl = (preg_match('~^\s*<h(\d)~i', $after, $mm)) ? 'next=h' . $mm[1] : 'next=' . substr(strip_tags($after), 0, 40);
                    $r4[] = [$p->ID, $off, $t, $lvl];
                }
            }
        }
        $off += strlen($line) + 1;
    }
}

echo "=== R1: AFFILIATE ANCHORS INSIDE PRE (unwrap to text) ===\n  count: " . count($r1) . "\n";
foreach ($r1 as [$id, $off, $raw, $txt]) echo "  #$id @ $off text=\"$txt\"\n      raw: " . substr(preg_replace('~\s+~', ' ', $raw), 0, 150) . "\n";
echo "\n=== R2: REMAINING H2 TAGS INSIDE PRE (strip) ===\n  count: " . count($r2) . "\n";
foreach ($r2 as [$id, $off, $tag]) echo "  #$id @ $off $tag\n";
echo "\n=== R3: CANDIDATE COMMENT LINES INSIDE PRE (maybe restore '# ') ===\n  count: " . count($r3) . "\n";
foreach ($r3 as [$id, $off, $t]) echo "  #$id @ $off \"$t\"\n";
echo "\n=== R4: TRUE BARE HEADING LINES IN PROSE (heading restore) ===\n  count: " . count($r4) . "\n";
foreach ($r4 as [$id, $off, $t, $lvl]) echo "  #$id @ $off \"$t\"  [$lvl]\n";

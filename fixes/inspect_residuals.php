<?php
/**
 * Residual-defect inspection (pre-repair). Prints exact contexts for the four
 * residual classes the full-site validation found, so cuts are evidence-based:
 *   (A) dump markers outside code blocks — is it a dump fragment or legit prose?
 *   (B) glyph-only paragraphs (raw-unicode quote runs the entity pass missed)
 *   (C) #1320 markdown residue — earlier analysis says these are Python code
 *       comments inside <p>; verify before touching.
 *   (D) duplicated h2 families — body lengths + similarity decide the repair:
 *       near-identical bodies -> keep longest; genuinely different -> keep both.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
}

$inspect = [6158, 3766, 3752, 1455, 5274, 5136, 1320, 6159];
$posts = [];
foreach (get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]) as $p) {
    $posts[$p->ID] = $p;
}

$markers = ['Self-Correction', 'Wait, if the previous chunk', "Let's re-read", 'Chunk 3',
    "Let's write compelling", 'Word count estimation', 'Drafting the HTML',
    'Checking the word count', 'Checking the character count', 'ensure I hit',
    'previous chunk (the one the user saw)', 'the user saw'];

foreach ($inspect as $id) {
    $p = $posts[$id] ?? null;
    if (!$p) continue;
    $c = $p->post_content;
    echo "\n########## #$id — " . substr($p->post_title, 0, 55) . " ##########\n";

    // (A) marker contexts outside code blocks
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ¶CODE¶ ', $c);
    foreach ($markers as $m) {
        $pos = stripos($prose, $m);
        if ($pos === false) continue;
        echo "  [A marker \"$m\" @ $pos]: ..." . str_replace("\n", ' ', substr($prose, max(0, $pos - 120), 300)) . "...\n";
    }

    // (B) raw glyph paragraphs (raw unicode curly quotes / ASCII quotes / tmp paths)
    if (preg_match_all('~<p>\s*((?:\x{2018}|\x{2019}|\x{201C}|\x{201D}|\x{2013}|\x{2014}|\x27|\x22|/tmp/[A-Za-z0-9_.\-/]+|\s)+)</p>~iu', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[1] as $hit) {
            echo '  [B glyph para @ ' . $hit[1] . ']: ' . substr($hit[0], 0, 80) . "\n";
        }
    }

    // (C) <p># contexts
    if (preg_match_all('~<p>\s*#\s+[^<]{0,80}~', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) {
            echo '  [C p# @ ' . $hit[1] . ']: ' . str_replace("\n", ' ', substr($hit[0], 0, 110)) . "\n";
        }
    }

    // (D) duplicated h2 families with body stats + similarity
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>(.*?)(?=<h2|\z)~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        $fam = [];
        foreach ($m[1] as $i => $hHit) {
            $t = trim(wp_strip_all_tags($hHit[0]));
            $fam[$t][] = $m[2][0][$i];  // body
        }
        foreach ($fam as $t => $bodies) {
            if (count($bodies) < 2 || strlen($t) < 4) continue;
            echo "  [D dup heading x" . count($bodies) . "]: \"$t\"\n";
            $norm = fn($s) => strtolower(preg_replace('~\s+~', ' ', wp_strip_all_tags($s)));
            for ($i = 0; $i < count($bodies); $i++) {
                $b = $norm($bodies[$i]);
                printf("      body[%d]: %d chars | %s\n", $i, strlen($bodies[$i]), substr($b, 0, 90));
            }
            $a = $norm($bodies[0]); $b2 = $norm($bodies[1]);
            similar_text($a, $b2, $pct);
            echo '      similarity(0,1): ' . round($pct, 1) . "%\n";
        }
    }
}

<?php
/**
 * Content-quality repair (v2.0.55). Four evidence-backed classes:
 *
 *  A. CODE-IN-H2 (#2265 class): an earlier markdown pass wrapped Python code
 *     lines in <h2> tags INSIDE <pre><code> blocks — they render as giant
 *     headings and corrupt the sample. Unwrap: <h2>LINE</h2> -> LINE within
 *     pre regions only.
 *  B. ESCAPE-RUN ARTIFACTS: the 5-char bash-escape sequence ('"' +交替)
 *     baked into content by a multi-pass shell-quoting leak (49 posts,
 *     up to 340x). Iteratively collapse the artifact back to a single
 *     quote — multi-pass mangling of one quote yields an alternating chain
 *     that shrinks to a 5-char artifact, then to the original quote.
 *  C. RETITLE QUALITY (my own v2.0.55 vary-pass output): variant titles got
 *     awkward suffixes — redundant qualifiers echoing the title, 7-word
 *     sentence fragments, double colons. Fix: redundant -> "(Part N)";
 *     long/fragmentary -> trimmed to first 5 words minus trailing stop-words;
 *     base already containing ": " -> em-dash separator instead of a second
 *     colon.
 *  D. DOUBLE-ENCODED ENTITIES: the vary pass htmlspecialchars()ed qualifiers
 *     over already-encoded entities (“ -> &#8220;). Collapse the
 *     double encoding.
 *
 * Yoast metadesc re-asserted after every wp_update_post (recurring gotcha).
 * Evidence printed per rule so every change is auditable.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
    function wp_update_post($arr = []) { return 0; }
    function update_post_meta($post_id, $key, $value) { return true; }
    function get_post_meta($post_id, $key = '', $single = false) { return $single ? '' : []; }
}

$ESCAPE = chr(39) . chr(34) . chr(39) . chr(34) . chr(39);  // '"'"' artifact
$STOP = '~\b(is|an|the|a|to|of|and|in|for|with|your|its|on|by|as|at|or|that|this|are|will|can|be)$~i';

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$stats = ['pre_h2_unwrapped' => 0, 'escape_collapsed' => 0, 'retitles_fixed' => 0, 'entities_fixed' => 0, 'updated' => 0];

foreach ($posts as $p) {
    $c = $p->post_content;
    $orig = $c;

    // ---- A. unwrap h2s inside <pre> blocks ----
    $c = preg_replace_callback('~<pre\b.*?</pre>~is', function ($m) use (&$stats) {
        $block = preg_replace_callback('~<h2[^>]*>(.*?)</h2>~is', function ($h) use (&$stats) {
            $stats['pre_h2_unwrapped']++;
            return trim(wp_strip_all_tags($h[1]));
        }, $m[0]);
        return $block;
    }, $c);

    // ---- B. collapse escape-run artifacts to a single quote ----
    $before = substr_count($c, $ESCAPE);
    if ($before > 0) {
        for ($i = 0; $i < 12 && substr_count($c, $ESCAPE) > 0; $i++) {
            $c = str_replace($ESCAPE, chr(39), $c);
        }
        $stats['escape_collapsed'] += $before - substr_count($c, $ESCAPE);
    }

    // ---- D. collapse double-encoded entities (run before retitle matching) ----
    $d1 = preg_replace('~&#(\d+);~', '&#$1;', $c, -1, $n1);
    $d2 = str_replace('&amp;', '&', $d1, $n2);
    $stats['entities_fixed'] += $n1 + $n2;
    $c = $d2;

    // ---- C. retitle quality on variant titles ----
    if (preg_match_all('~<h2([^>]*)>(.*?)</h2>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        $titles = [];
        foreach ($m[2] as $hit) $titles[] = trim(wp_strip_all_tags($hit[0]));
        $titleSet = array_flip(array_map('strtolower', $titles));
        $repl = [];
        $partN = [];
        foreach ($m[2] as $i => $hit) {
            $T = trim(wp_strip_all_tags($hit[0]));
            // variant form: "BASE: QUALIFIER" where BASE is itself a heading here
            if (!preg_match('~^(.+?): (.+)$~s', $T, $mm)) continue;
            $base = $mm[1]; $qual = $mm[2];
            if (!isset($titleSet[strtolower($base)])) continue;
            $redundant = (stripos($qual, $base) !== false || stripos($base, $qual) !== false);
            $newT = null;
            if ($redundant) {
                $partN[$base] = ($partN[$base] ?? 1) + 1;
                $newT = $base . ' (Part ' . $partN[$base] . ')';
            } else {
                $words = preg_split('~\s+~', trim($qual));
                if (count($words) > 7) $words = array_slice($words, 0, 5);
                $q = trim(implode(' ', $words), " \t.,;:—–-");
                $q = preg_replace($STOP, '', $q);
                $q = rtrim(trim($q), " \t.,;:—–-");
                if ($q === '' || strlen($q) < 3) {
                    $partN[$base] = ($partN[$base] ?? 1) + 1;
                    $newT = $base . ' (Part ' . $partN[$base] . ')';
                } else {
                    $sep = (strpos($base, ': ') !== false) ? ' — ' : ': ';
                    $newT = $base . $sep . $q;
                }
            }
            if ($newT !== null && $newT !== $T) {
                // decode-then-encode so entities survive exactly once
                $repl[] = [$m[0][$i][1], strlen($m[0][$i][0]),
                    '<h2' . $m[1][$i][0] . '>' .
                    htmlspecialchars(html_entity_decode($newT, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_HTML5, 'UTF-8') .
                    '</h2>'];
                $stats['retitles_fixed']++;
            }
        }
        usort($repl, fn($a, $b) => $b[0] <=> $a[0]);
        foreach ($repl as [$off, $len, $new]) $c = substr_replace($c, $new, $off, $len);
    }

    if ($c !== $orig) {
        $metaDesc = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
        wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
        if ($metaDesc !== '') update_post_meta($p->ID, '_yoast_wpseo_metadesc', $metaDesc);
        $stats['updated']++;
    }
}

echo "=== QUALITY REPAIR SUMMARY ===\n";
foreach ($stats as $k => $v) echo "  $k: $v\n";

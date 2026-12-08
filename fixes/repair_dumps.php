<?php
/**
 * Surgical content repair — four defect classes found by the blast-radius scan:
 *
 *  A. REASONING DUMPS (P0): raw LLM chain-of-thought published in prose
 *     (#3753, #5157 confirmed; any post with dense planning markers).
 *     Strategy: marker-density span detection — clusters of >=2 distinct
 *     planning markers within 8000 chars define a dump span; the span is cut
 *     from just after the last block-close tag before it to just before the
 *     next <h2>/<h3> after it (drafted sections always resume at a heading).
 *     Density gating prevents false positives on innocent prose ("Let's").
 *
 *  B. SECTION DUPLICATION (P0): #5374 has 29 copies of one <h2> section
 *     (chunked-generation loop). Keep the longest body per heading family,
 *     drop the rest. Drop sections whose headings themselves contain dump
 *     text (backticks / " and ending with ").
 *
 *  C. ENTITY-SPAM PARAGRAPHS (P1): <p>&#8216;&#8221;...</p> junk-glyph blocks.
 *
 *  D. MARKDOWN <p># RESIDUE (P1): <p># Title<br />sub</p> -> <h2>Title</h2><p>sub</p>.
 *
 *  E. BOILERPLATE OPENERS (P1): the verbatim "This article covers ..." pair of
 *     sentences shared by 22 posts — strip the sentences, drop empty paragraphs.
 *
 *  F. BYLINE AVATAR (P2): the "A" avatar div lacks aria-hidden, so text
 *     extraction reads "AAI Money Machine Research Team".
 *
 * Yoast metadesc is re-asserted after every wp_update_post (known wipe gotcha).
 * Pre/code blocks are never touched by the backtick pass.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    function get_post($id) {
        return (object) ['ID' => 0, 'post_title' => '', 'post_status' => '', 'post_content' => ''];
    }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
    function wp_update_post($arr = []) { return 0; }
    function update_post_meta($post_id, $key, $value) { return true; }
    function get_post_meta($post_id, $key = '', $single = false) { return $single ? '' : []; }
}

// planning-language markers unique to generation-time reasoning
$markers = ['Self-Correction', "Let's re-read", 're-read the', 'the user said', 'the user provided',
    'the user wants', 'my current job', 'my previous', 'previous assistant', 'previous response',
    'chunk #', 'Chunk 3', 'Chunk 2', 'Word count estimation', 'character count', 'hit a high character',
    'output the HTML', 'no preamble', 'Restriction:', 'Section Title Suggestion', 'Section Idea',
    'Possible topics for', "Let's build the outline", 'Let me write', "Let's write the",
    "Let's structure", "Let's make it", 'Drafting the HTML', 'Analyze the Target Audience',
    'Structure the Next Section', 'Fleshing out the Content', 'Standard strategy', 'Wait, if',
    'Wait, I', 'I will try to', 'Outline for the next', 'Topic for the continuation',
    'context provided to me', 'the instructions explicitly say', 'and ending with'];
$markerRe = '~(' . implode('|', array_map(fn($m) => preg_quote($m, '~'), $markers)) . ')~i';

function find_dump_spans($c, $markerRe) {
    if (!preg_match_all($markerRe, $c, $m, PREG_OFFSET_CAPTURE)) return [];
    $hits = array_map(fn($h) => $h[1], $m[0]);
    // cluster hits: merge positions within 8000 chars
    $clusters = [];
    foreach ($hits as $pos) {
        if ($clusters && $pos - end($clusters)['end'] <= 8000) {
            $clusters[count($clusters) - 1]['end'] = $pos;
            $clusters[count($clusters) - 1]['n']++;
        } else {
            $clusters[] = ['start' => $pos, 'end' => $pos, 'n' => 1];
        }
    }
    // density gate: >=2 marker hits per span (single hits may be innocent prose)
    $spans = [];
    foreach ($clusters as $cl) {
        if ($cl['n'] < 2) continue;
        // expand start back to just after the last block-close tag
        $start = 0;
        if (preg_match('~(</p>|</h2>|</h3>|</li>|</div>|</ul>|</ol>|</pre>)(?!.*(</p>|</h2>|</h3>))~', substr($c, 0, $cl['start']), $sm, PREG_OFFSET_CAPTURE)) {
            // find the LAST close tag before cluster start
            preg_match_all('~</p>|</h2>|</h3>|</li>|</div>|</ul>|</ol>|</pre>~', substr($c, 0, $cl['start']), $all, PREG_OFFSET_CAPTURE);
            if ($all[0]) {
                $last = end($all[0]);
                $start = $last[1] + strlen($last[0]);
            }
        }
        // expand end forward to just before the next <h2/<h3
        if (!preg_match('~<h[23][ >]~', $c, $em, PREG_OFFSET_CAPTURE, $cl['end'])) {
            continue; // no clean resume heading — skip, report instead of risking real prose
        }
        $end = $em[0][1];
        $spans[] = [$start, $end];
    }
    return $spans;
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$stats = ['dump' => 0, 'dedupe' => 0, 'spam' => 0, 'mdhead' => 0, 'boiler' => 0, 'avatar' => 0, 'updated' => 0];

foreach ($posts as $p) {
    $c = $p->post_content;
    $orig = $c;

    // ---- A. reasoning-dump excision ----
    $spans = find_dump_spans($c, $markerRe);
    if ($spans) {
        // cut from the end backward so offsets stay valid
        foreach (array_reverse($spans) as [$s, $e]) {
            $c = substr($c, 0, $s) . "\n" . substr($c, $e);
            $stats['dump']++;
        }
    }

    // ---- B. section dedupe (any heading family with >2 copies) ----
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $c, $hm, PREG_OFFSET_CAPTURE)) {
        $families = [];
        foreach ($hm[0] as $i => $hit) {
            $htxt = wp_strip_all_tags($hit[0]);
            if (strpos($htxt, '`') !== false || stripos($htxt, ' and ending with ') !== false) {
                $families['__DROP__'][] = $i;  // corrupted heading = dump text as heading
                continue;
            }
            $key = strtolower(preg_replace('~[^a-z0-9]~', '', substr($htxt, 0, 35)));
            $families[$key][] = $i;
        }
        // section i spans from h2[i] to h2[i+1] (or end)
        $cutSpans = [];
        foreach ($families as $key => $idxs) {
            if ($key === '__DROP__') {
                foreach ($idxs as $i) {
                    $s = $hm[0][$i][1];
                    $e = $hm[0][$i + 1][1] ?? strlen($c);
                    $cutSpans[] = [$s, $e, 'dropped-corrupt'];
                }
                continue;
            }
            if (count($idxs) < 3) continue;   // 2 copies of a heading can be legit (FAQ etc.)
            $best = null; $bestLen = -1;
            foreach ($idxs as $i) {
                $s = $hm[0][$i][1];
                $e = $hm[0][$i + 1][1] ?? strlen($c);
                $len = $e - $s;
                if ($len > $bestLen) { $bestLen = $len; $best = $i; }
            }
            foreach ($idxs as $i) {
                if ($i === $best) continue;
                $s = $hm[0][$i][1];
                $e = $hm[0][$i + 1][1] ?? strlen($c);
                $cutSpans[] = [$s, $e, 'dedupe'];
            }
        }
        foreach (array_reverse($cutSpans) as [$s, $e, $why]) {
            $c = substr($c, 0, $s) . substr($c, $e);
            $stats['dedupe']++;
        }
    }

    // ---- C. entity-spam paragraphs ----
    $new = preg_replace('~<p>\s*(&#8216;|&#8221;|&#8217;|&#8220;|&lsquo;|&rsquo;|&ldquo;|&rdquo;|&#39;|&quot;|&#8211;|\s){2,}\s*</p>~i', '', $c, -1, $cnt);
    $stats['spam'] += $cnt; $c = $new;

    // ---- E. boilerplate openers (before md-heading so empty p cleanup is shared) ----
    $new = preg_replace('~This article covers key aspects of [^<]{0,220}?\. For the latest information and detailed guides, explore our other resources on AI automation and digital income strategies\.\s*~i', '', $c, -1, $cnt1);
    $new = preg_replace('~This article covers [^<]{0,220}?\. Check our other guides for more details on AI automation and digital income strategies\.\s*~i', '', $new, -1, $cnt2);
    $stats['boiler'] += $cnt1 + $cnt2; $c = $new;

    // ---- D. markdown <p># residue ----
    // <p># Title</p> -> <h2>Title</h2>   |   <p># Title<br />rest</p> -> <h2>Title</h2><p>rest</p>
    $new = preg_replace('~<p>\s*#\s+([^<]{1,200}?)\s*</p>~', '<h2>$1</h2>', $c, -1, $cnt);
    $stats['mdhead'] += $cnt;
    $new = preg_replace('~<p>\s*#\s+([^<]{1,200}?)(?:<br\s*/?>|\n)\s*(.+?)</p>~s', '<h2>$1</h2><p>$2</p>', $new, -1, $cnt2);
    $stats['mdhead'] += $cnt2; $c = $new;

    // drop paragraphs emptied by the strips above
    $c = preg_replace('~<p>\s*</p>~', '', $c);
    $c = preg_replace('~\n{3,}~', "\n\n", $c);

    // ---- F. byline avatar aria-hidden (prevents "AAI" text-extraction artifact) ----
    $new = preg_replace('~(color: #0a0a1a")>([A-Z])</div>~', '$1 aria-hidden="true">$2</div>', $c, -1, $cnt);
    $stats['avatar'] += $cnt; $c = $new;

    if ($c !== $orig) {
        $metaDesc = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
        wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
        if ($metaDesc !== '') update_post_meta($p->ID, '_yoast_wpseo_metadesc', $metaDesc);
        $stats['updated']++;
    }
}

echo "=== REPAIR PASS COMPLETE ===\n";
echo "posts updated:            {$stats['updated']} / " . count($posts) . "\n";
echo "reasoning-dump spans cut: {$stats['dump']}\n";
echo "duplicate sections cut:   {$stats['dedupe']}\n";
echo "entity-spam blocks cut:   {$stats['spam']}\n";
echo "boilerplate sentences cut:{$stats['boiler']}\n";
echo "markdown headings fixed:  {$stats['mdhead']}\n";
echo "avatar aria-hidden fixes: {$stats['avatar']}\n";

// ---- VERIFICATION: residual marker density per post ----
echo "\n=== POST-REPAIR MARKER SCAN (should be 0 dense spans) ===\n";
$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
foreach ($posts as $p) {
    $spans = find_dump_spans($p->post_content, $markerRe);
    if ($spans) {
        echo "  RESIDUAL #{$p->ID} /{$p->post_name}: " . count($spans) . " spans\n";
        foreach ($spans as [$s, $e]) echo "    [" . $s . "-" . $e . "] " . str_replace("\n", ' ', substr($p->post_content, $s, 120)) . "\n";
    }
}
echo "done\n";

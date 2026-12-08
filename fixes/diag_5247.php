<?php
/**
 * Focused diagnostic for #5247: the generic repair counts dump-span cuts but
 * the content never changes on re-read. Trace the full pipeline for this one
 * post: detect -> cut -> save -> re-read, printing each step's evidence so we
 * see exactly which link breaks.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_post')) {
    function get_post($id) {
        return (object) ['ID' => 0, 'post_title' => '', 'post_status' => '', 'post_content' => ''];
    }
    function wp_update_post($arr = [], $wp_error = false): int|WP_Error { return 0; }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
    class WP_Error {
        public function get_error_message() { return 'stub'; }
    }
}

$ID = 5247;
$p = get_post($ID);
$c = $p->post_content;
echo "loaded #{$ID}: " . strlen($c) . "B, md5=" . md5($c) . "\n";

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

// --- detect (same logic as repair_dumps.php find_dump_spans) ---
if (!preg_match_all($markerRe, $c, $m, PREG_OFFSET_CAPTURE)) { echo "no markers at all\n"; exit; }
$hits = array_map(fn($h) => $h[1], $m[0]);
echo "marker hits: " . count($hits) . "\n";
$clusters = [];
foreach ($hits as $pos) {
    if ($clusters && $pos - end($clusters)['end'] <= 8000) {
        $clusters[count($clusters) - 1]['end'] = $pos;
        $clusters[count($clusters) - 1]['n']++;
    } else {
        $clusters[] = ['start' => $pos, 'end' => $pos, 'n' => 1];
    }
}
echo "clusters: " . count($clusters) . "\n";
foreach ($clusters as $i => $cl) {
    echo "  cluster $i: {$cl['start']}-{$cl['end']} n={$cl['n']}\n";
}

$spans = [];
foreach ($clusters as $cl) {
    if ($cl['n'] < 2) continue;
    $start = 0;
    preg_match_all('~</p>|</h2>|</h3>|</li>|</div>|</ul>|</ol>|</pre>~', substr($c, 0, $cl['start']), $all, PREG_OFFSET_CAPTURE);
    if ($all[0]) {
        $last = end($all[0]);
        $start = $last[1] + strlen($last[0]);
    }
    if (!preg_match('~<h[23][ >]~', $c, $em, PREG_OFFSET_CAPTURE, $cl['end'])) {
        echo "  cluster {$cl['start']}: NO resume heading after {$cl['end']} -> skipped\n";
        continue;
    }
    $end = $em[0][1];
    $spans[] = [$start, $end];
    echo "  span [$start-$end] (" . ($end - $start) . "B): " . str_replace("\n", ' ', substr($c, $start, 80)) . "\n";
}

// --- cut ---
foreach (array_reverse($spans) as [$s, $e]) {
    $c = substr($c, 0, $s) . "\n" . substr($c, $e);
}
echo "\nafter cut: " . strlen($c) . "B, md5=" . md5($c) . "\n";
$leftover = preg_match_all($markerRe, $c);
echo "marker hits remaining in memory: $leftover\n";

// --- save ---
$before = $GLOBALS['wpdb']->get_var("SELECT MD5(post_content) FROM {$GLOBALS['wpdb']->posts} WHERE ID = $ID");
echo "DB md5 before: " . ($before ?: '(query failed)') . "\n";
$r = wp_update_post(['ID' => $ID, 'post_content' => $c], true);   // true = return WP_Error on failure
if ($r instanceof WP_Error) {
    echo "SAVE FAILED: " . $r->get_error_message() . "\n";
} else {
    echo "save returned: " . (int) $r . "\n";
}

// --- re-read ---
$after = $GLOBALS['wpdb']->get_var("SELECT MD5(post_content) FROM {$GLOBALS['wpdb']->posts} WHERE ID = $ID");
echo "DB md5 after:  " . ($after ?: '(query failed)') . "\n";
echo "in-memory md5: " . md5($c) . "\n";
echo ($after === md5($c)) ? "PERSISTED OK\n" : "PERSISTENCE MISMATCH — content did not save as cut\n";

// if mismatch: did ANY save happen?
echo ($before === $after) ? "DB unchanged (save had no effect)\n" : "DB changed (but not to the cut version — something rewrote it)\n";

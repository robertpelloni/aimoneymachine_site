<?php
/**
 * Scaffolding-leak sweep + corrected raw context (no whitespace squash before
 * offset slicing — that misaligned the display in the first run).
 * Targets the LLM generation-scaffolding family leaked into prose:
 *   "Then h3: ...", "Then p: ...", "Then a list:", "Then explain ...:",
 *   "Then break down ...:", "Then, transition to the next tool:", etc.
 * Also captures the 5 known directive lines with accurate context so each
 * fix can be chosen: delete (scaffolding) vs rewrap (real heading lost).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
}

$targets = [
    1555 => 'Then a list of takeaways:',
    237  => 'Then break down each tech with examples:',
    7    => ['Then, transition to the next tool:', 'Then a list:', 'Then explain each use case with data:'],
];

// (1) site-wide scaffolding-family sweep (raw offsets, no squash)
echo "=== SCAFFOLDING-FAMILY SWEEP (site-wide) ===\n";
$rx = '~\bThen\s*(?:h[1-6]|p|ul|ol|li|list|table|code|image|quote|caption|strong|em)\s*:~i';
$rx2 = '~\bThen[, ]+\s*(?:explain|break down|transition|add|write|include|provide|give|make|create|start|end|conclude|wrap|move|shift|discuss|cover|mention|list|highlight|summarize|describe|show|outline|detail|expand|finish|continue|next|now|finally)[^<.]{0,60}:~i';
$all = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$fam = [];
foreach ($all as $p) {
    $c = $p->post_content;
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $c);
    foreach ([$rx, $rx2] as $r) {
        if (preg_match_all($r, $prose, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $hit) $fam[] = [$p->ID, $hit[1], trim($hit[0])];
        }
    }
}
echo '  hits: ' . count($fam) . "\n";
foreach ($fam as [$id, $off, $t]) echo "  #$id @ $off \"$t\"\n";

foreach ($targets as $id => $lines) {
    $c = get_post($id)->post_content;
    $title = get_post($id)->post_title;
    echo "\n########## #$id \"$title\" ##########\n";
    foreach ((array) $lines as $needle) {
        if (!str_contains($c, $needle)) { echo "  [NOT FOUND: \"$needle\"]\n"; continue; }
        $pos = strpos($c, $needle);
        echo "  --- \"$needle\" @ $pos ---\n";
        // raw slice, newlines escaped — offsets stay exact
        echo '  BEFORE: ' . str_replace("\n", '\\n', substr($c, max(0, $pos - 320), 320)) . "\n";
        echo '  AFTER:  ' . str_replace("\n", '\\n', substr($c, $pos + strlen($needle), 420)) . "\n";
    }
}

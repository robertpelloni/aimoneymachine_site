<?php
/**
 * Surgical repair pass (v2.0.56). Dry-run by default; `php script.php --apply`
 * performs the edits. Every class is offset-precise (splice back-to-front) and
 * every post keeps its Yoast metadesc re-asserted (known wipe gotcha).
 *
 * Classes:
 *   R1: affiliate <a href="/go/..."> inside <pre>  -> unwrap to plain text
 *       (contextual inserter corrupted code samples).
 *   R2: orphan <h2> open-tags inside <pre>          -> strip the tag
 *       (markdown-heading artifacts; A-rule only handled closed pairs).
 *   R3: bare code-comment lines in <pre>            -> restore "# " prefix
 *       (whitelist of imperative step-comment verbs; struct fields / SQL /
 *        Dockerfile instructions / labels are left untouched).
 *   S1: LLM scaffolding phrases in prose            -> delete the phrase
 *       ("Then h3:", "Then next section:", "Then explain...:", ...).
 *       Writer-instruction tells (here / a tip / a real-world example) delete
 *       unconditionally; reader-instruction phrases (contain "you/your") are
 *       REPORTED and skipped for manual review.
 *   S2: reasoning-dump blobs in prose               -> delete span
 *       ("Wait that's a good h2? Wait no, ..."), only when the span carries
 *       meta words or question runs; "Wait for the page to load." is kept.
 *   T1: bad vary-pass retitles (echo / dangling qualifiers) -> re-derive the
 *       qualifier from the section's own first <strong> or paragraph words.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
}

$apply = in_array('--apply', $argv ?? [], true);
echo $apply ? "MODE: APPLY\n" : "MODE: DRY-RUN (no writes)\n";

function splice(string $c, array $reps): string {
    usort($reps, fn($a, $b) => $b[0] <=> $a[0]);
    foreach ($reps as [$off, $len, $to]) $c = substr_replace($c, $to, $off, $len);
    return $c;
}

// step-comment verbs for R3 (Title-case first word, rest alphabetic)
$VERBS = ['Load','Define','Initialize','Train','Run','Evaluate','Compute','Split','Save','Make',
    'Prepare','Begin','Iterate','Extract','Verify','Add','Set','Start','Check','Register',
    'Configure','Update','Send','Log','Expose','Build','Draw','Determine','Normalize','Select',
    'Generate','Install','Copy','Create','Attach','Retrieve','Execute','Launch','Submit','Staple',
    'Provide','Use','Encode','Decode','Parse','Fetch','Query','Write','Read','Print','Show','Test',
    'Deploy','Monitor','Scale','Optimize','Tune','Format','Convert','Merge','Filter','Sort','Map',
    'Apply','Fit','Predict','Sample','Plot','Render','Connect','Enable','Disable','Verify','Store'];

// S1 scaffolding patterns (writer-instruction detection decides report-vs-delete)
$RX_SCAFFOLD = [
    '~\bThen\s*(?:h[1-6]|p|ul|ol|li|list|table|code|image|quote|caption|strong|em)\s*:~i',
    '~\bThen[, ]+\s*(?:explain|break down|transition|add|write|include|provide|give|make|create|start|end|conclude|wrap|move|shift|discuss|cover|mention|list|highlight|summarize|describe|show|outline|detail|expand|finish|continue|next|now|finally)[^<.]{0,60}:~i',
];
$RX_S1_SPECIAL = '~\bThen[^<\n]{0,60}\?\s*Wait\s*(?=<h[1-6])~i';   // "Then a conclusion section? Wait <h3>..."
$RX_S2 = '~\bWait\b[^<\n]{0,220}?\?(?:\s*\bWait\b[^<\n]{0,220}?\?)+~i'; // question runs
$RX_S2_META = '~(?<=[\.\?\!\n"])\s*\bWait\b[^<\n]{0,220}?(?:\bh[1-6]\b|previous section|next (?:h[1-6]|section)|good (?:h[1-6]|section|heading)|that\'?s a good)~i';
$RX_S2_METAEND = '~\s*\bThat adds (?:data|practical|credibility|detail)[^<\n]{0,40}\.~i';

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$touched = 0; $log = [];

foreach ($posts as $p) {
    $c = $p->post_content;
    $reps = [];
    $spans = [];
    if (preg_match_all('~<pre\b[^>]*>.*?</pre>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) $spans[] = [$hit[1], $hit[1] + strlen($hit[0])];
    }
    $inSpan = function ($off, $len = 1) use ($spans) {
        foreach ($spans as [$s, $e]) if ($off < $e && ($off + $len) > $s) return true;
        return false;
    };

    // ---- R1: affiliate anchors inside pre -> plain text ----
    foreach ($spans as [$s, $e]) {
        $block = substr($c, $s, $e - $s);
        if (preg_match_all('~<a\s[^>]*href="(/go/[^"]*)"[^>]*>(.*?)</a>~is', $block, $mm, PREG_OFFSET_CAPTURE)) {
            foreach ($mm[0] as $i => $hit) {
                $txt = trim(preg_replace('~<[^>]+>~', '', $mm[2][$i][0]));
                $reps[] = [$s + $hit[1], strlen($hit[0]), $txt];
                $log[] = sprintf('R1 #%d: anchor -> "%s"', $p->ID, $txt);
            }
        }
        // ---- R2: orphan h2 tags inside pre -> strip tag ----
        if (preg_match_all('~</?h2[^>]*>~i', $block, $mm, PREG_OFFSET_CAPTURE)) {
            foreach ($mm[0] as $hit) {
                $reps[] = [$s + $hit[1], strlen($hit[0]), ''];
                $log[] = sprintf('R2 #%d: strip %s', $p->ID, $hit[0]);
            }
        }
        // ---- R3: bare comment lines -> "# " prefix ----
        $off = 0;
        foreach (explode("\n", $block) as $line) {
            $t = trim(html_entity_decode(strip_tags($line), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (preg_match('~^([A-Z][a-z]+(?:\s+[A-Za-z]+){1,6})$~', $t, $mm)
                && in_array(explode(' ', $t)[0], $VERBS, true)
                && !preg_match('~\b(int|string|bool|float\d*|error)$~', $t)) {
                $lead = strlen($line) - strlen(ltrim($line));
                $reps[] = [$s + $off + $lead, 0, '# '];
                $log[] = sprintf('R3 #%d: "# %s"', $p->ID, $t);
            }
            $off += strlen($line) + 1;
        }
    }

    // ---- S1 + S2: prose scaffold / reasoning excision ----
    $proseReps = [];
    foreach (array_merge($RX_SCAFFOLD, [$RX_S1_SPECIAL]) as $rx) {
        if (!preg_match_all($rx, $c, $mm, PREG_OFFSET_CAPTURE)) continue;
        foreach ($mm[0] as $hit) {
            if ($inSpan($hit[1], strlen($hit[0]))) continue;
            $phrase = $hit[0];
            $isWriter = (bool) preg_match('~\b(here|a tip|real-world example|a section on|next section|next step|next h[1-6]|wrap up|quick|snapshot|contrast|hygiene|practical tip|specific tip|earnings snapshot|by risk profile|for each|list tools|give examples|outline the structure|desired changes)~i', $phrase);
            $isReader = (bool) preg_match('~\b(you|your)\b~i', $phrase);
            $a = $hit[1]; $b = $a + strlen($phrase);
            // extend trailing spaces (keep the newline)
            while ($b < strlen($c) && ($c[$b] === ' ' || $c[$b] === "\t")) $b++;
            if ($isReader && !$isWriter) {
                $log[] = sprintf('S1? #%d REVIEW (reader-instruction?): "%s"', $p->ID, trim($phrase));
                continue;
            }
            // own-line with only whitespace around -> drop the line incl. newline
            $ls = strrpos(substr($c, 0, $a), "\n"); $ls = $ls === false ? 0 : $ls + 1;
            $le = strpos($c, "\n", $b); $le = $le === false ? strlen($c) : $le;
            $lineTxt = substr($c, $ls, $le - $ls);
            if (trim(substr($c, $ls, $a - $ls)) === '' && trim(substr($c, $b, $le - $b)) === '') {
                $a = $ls; $b = min($le + 1, strlen($c));
            }
            $proseReps[] = [$a, $b - $a, ''];
            $log[] = sprintf('S1 #%d: del "%s"', $p->ID, trim($phrase));
        }
    }
    foreach ([$RX_S2, $RX_S2_META, $RX_S2_METAEND] as $rx) {
        if (!preg_match_all($rx, $c, $mm, PREG_OFFSET_CAPTURE)) continue;
        foreach ($mm[0] as $hit) {
            if ($inSpan($hit[1], strlen($hit[0]))) continue;
            $a = $hit[1]; $b = $a + strlen($hit[0]);
            while ($b < strlen($c) && ($c[$b] === ' ' || $c[$b] === "\t")) $b++;
            $proseReps[] = [$a, $b - $a, ''];
            $log[] = sprintf('S2 #%d: del "%s"', $p->ID, trim(preg_replace('~\s+~', ' ', $hit[0])));
        }
    }
    $reps = array_merge($reps, $proseReps);

    if (!$reps) continue;
    // reject overlapping edits within the post (safety)
    usort($reps, fn($x, $y) => $x[0] <=> $y[0]);
    for ($i = 1; $i < count($reps); $i++) {
        if ($reps[$i][0] < $reps[$i - 1][0] + max(0, $reps[$i - 1][1])) {
            echo "*** OVERLAP in #$p->ID — aborting post (manual follow-up) ***\n";
            $reps = []; break;
        }
    }
    if (!$reps) continue;

    $new = splice($c, $reps);
    if ($apply) {
        $md = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
        wp_update_post(['ID' => $p->ID, 'post_content' => $new]);
        if ($md) update_post_meta($p->ID, '_yoast_wpseo_metadesc', $md); // known wipe gotcha
    }
    $touched++;
}

echo "\n--- PLANNED / APPLIED EDITS (" . count($log) . " items, $touched posts) ---\n";
foreach ($log as $l) echo "  $l\n";
echo $apply ? "\nAPPLIED.\n" : "\nDRY-RUN ONLY — re-run with --apply to write.\n";

<?php
/**
 * Surgical repair v2.1 (v2.0.56). Dry-run by default; `php sr2.php --apply`.
 * Fixes over v2: consume_blob takes its regexes as parameters (PHP function
 * scope); S1R matches entity-encoded quotes (“/”); S1M markdown
 * titles are bounded by a meta-word terminator (raw form runs
 * "### Title. Here, actionable tips." on one line); self-assessment tails
 * ("That's practical.") removed; S1/S2 skip only on REWRITE overlap and pure
 * deletions are union-merged in the final pass. Metadesc re-asserted on save.
 *
 * Classes: R1 anchor-unwrap in <pre>; R2 orphan-h2 strip in <pre>;
 * R3 "# " comment restore; S1 "Then h3:" scaffolds; S1T calibrated rewrites;
 * S1R quoted-title scaffold -> real heading; S1M "Next H2:"/"###" residue;
 * S2 reasoning blobs via sentence consumer; S2T self-assessment tails;
 * T1 four bad retitles.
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
function overlapsRewrite(int $s, int $len, array $reps): bool {
    foreach ($reps as [$o, $l, $to]) {
        if ($to !== '' && $s < $o + $l && $o < $s + $len) return true;
    }
    return false;
}

$VERBS = ['Load','Define','Initialize','Train','Run','Evaluate','Compute','Split','Save','Make',
    'Prepare','Begin','Iterate','Extract','Verify','Add','Set','Start','Check','Register',
    'Configure','Update','Send','Log','Expose','Build','Draw','Determine','Normalize','Select',
    'Generate','Install','Copy','Create','Attach','Retrieve','Execute','Launch','Submit','Staple',
    'Provide','Use','Encode','Decode','Parse','Fetch','Query','Write','Read','Print','Show','Test',
    'Deploy','Monitor','Scale','Optimize','Tune','Format','Convert','Merge','Filter','Sort','Map',
    'Apply','Fit','Predict','Sample','Plot','Render','Connect','Enable','Disable','Store'];

$S1T = [
    237  => ['Then next, Generative Adversarial Networks (GANs):' => 'Next, Generative Adversarial Networks (GANs):'],
    172  => ['Then add more to the implementation roadmap: step 0:' => 'Step 0:'],
    1884 => ['Then show the sample output from the AI, right? Like day 1: morning:' => 'Day 1: Morning:'],
];
$T1 = [
    5247 => [
        'Conclusion: The Augmented Agency Model: three-stage loop' => 'Conclusion: Humans Using AI to Be Superhuman',
        'Advanced Tactics: Multi-Agent Workflows: multi-agent workflows' => 'Advanced Tactics: Your Virtual Marketing Department',
        'Training the AI: Building Your Proprietary Knowledge Base: proprietary knowledge bases' => 'Training the AI: Content That Sounds Like Your Brand',
    ],
    1766 => ['Wrapping Up: Creating an AI personal assistant is' => 'Wrapping Up: Creating an AI Personal Assistant Is Incredibly Rewarding'],
];

$P1 = '~\bThen\s*(?:a\s+)?(?:h[1-6]|p\b|ul|ol|li|list|table|code|image|quote|caption|strong|em)\b[^<]{0,40}:~i';
$P2 = '~\bThen[, ]+\s*(?:explain|break down|transition|add|write|include|provide|give|make|create|start|end|conclude|wrap|move|shift|discuss|cover|mention|list|highlight|summarize|describe|show|outline|detail|expand|finish|continue|next|now|finally)[^<.]{0,60}:~i';
$P_SPECIAL = '~\bThen[^<\n]{0,60}\?\s*Wait\s*(?=<h[1-6])~i';
$WRITER_TELLS = '~\b(here|a tip|real-world example|a section on|next section|next step|next h[1-6]|wrap up|quick|snapshot|contrast|hygiene|practical tip|specific tip|earnings snapshot|by risk profile|for each|list tools|give examples|outline the structure|mention that)~i';

// S1R: quoted-title scaffolding -> real heading; optional trailing instruction
// clause ("...”. Explain that generic AI models...") is consumed too.
$S1R = '~\bThen[, ]*(?:next\s+)?(?:section:?\s*)?(h[1-6]):?\s*(?:&#8220;|“|")([^<]{3,140}?)(?:&#8221;|”|")(?:\s*\.\s*(?:Explain|Mention|Note|Add|Include|Show|Cover|Describe|Give|Emphasize|Highlight|Discuss|Make sure)\b[^<.]{0,120}[,.]?)?~iu';
$S1M_PREFIX = '~\b(?:Next|Now)\s*(?:H|h)[1-6]\s*:\s*~';
$S1M_MD = '~#{2,6}\s+([^<\n#]{3,120}?)(?:\.(?=\s+(?:Here|First|Then|Next|Note|Explain|Add|Include|Make|Show|Mention|Cover|Describe|Give|Emphasize|Highlight|Discuss|Use|Try|Avoid|Keep|Remember|Tip\b|Pro\b))|(?=\n|<|$))~';

$S2_START = '~\b(?:Wait|Hmm)\b|\bOh (?:right|no|that|wait)\b|\bThis is a perfect segue\b|\bThat adds (?:data|credibility|practical|detail)\b~i';
$S2_START_OK = '~\b(h[1-6]|section|previous|next|maybe|probably|the user|instruction|chunk|let\'?s|right\?|no,|segue|adds (?:data|credibility)|show(?:s)? readers|that\'?s (?:practical|specific|perfect|a good)|is \d|was \d|has \d)~i';
$S2_TELL = '~\b(Wait|Hmm|h[1-6]|section|previous|next|maybe|probably|the user|instruction|chunk|let\'?s|segue|adds (?:data|credibility)|show(?:s)? readers|that\'?s (?:practical|specific|perfect|a good)|right\?|no,|Oh (?:right|no|that)|I (?:need|should|think|want)|make sure|is \d|was \d|has \d)~i';
$S2_TAIL = '~(?:Oh\s+)?(?:That|This)(?:’|\'|\x{2019})s (?:specific|practical|super relevant|a perfect segue|a good transition)(?:[^<.]{0,60})?\.|shows? readers exactly what to input\.~iu';

/**
 * Sentence consumer for reasoning blobs. Returns end offset (== start when the
 * first chunk is not reasoning-like). Regexes passed explicitly (PHP scope).
 */
function consume_blob(string $c, int $start, string $startOk, string $tell, int $max = 900): int {
    $len = strlen($c);
    $i = $start; $lastEnd = $start; $steps = 0; $first = true;
    while ($i < $len && $steps++ < 24 && ($lastEnd - $start) < $max) {
        $j = $i;
        while ($j < $len && strpos(" \t\r\n", $c[$j]) !== false) $j++;
        if ($j >= $len || $c[$j] === '<') break;
        $hasT = preg_match('~[.!?:"\x{201D}\x{2019}](?=\s|$)~u', $c, $tm, PREG_OFFSET_CAPTURE, $j) === 1;
        $hasLt = preg_match('~<~', $c, $lm, PREG_OFFSET_CAPTURE, $j) === 1;
        $tPos = $hasT ? $tm[0][1] + strlen($tm[0][0]) : $len;
        $ltPos = $hasLt ? $lm[0][1] : $len;
        if ($ltPos < $tPos) { $chunk = substr($c, $j, $ltPos - $j); $end = $ltPos; $ok = false; }
        else { $chunk = substr($c, $j, $tPos - $j); $end = $tPos; $ok = $hasT; }
        $t = trim($chunk);
        if ($t === '') break;
        if ($first) {
            if (preg_match($startOk, $t) !== 1) break;
            $first = false;
        } else {
            $words = count(preg_split('~\s+~', $t));
            if (preg_match($tell, $t) !== 1 && $words >= 8) break;
        }
        $lastEnd = $end;
        if (!$ok && $end >= $len) break;
        $i = $end;
    }
    return $lastEnd;
}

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

    // ---- T1 retitles ----
    if (isset($T1[$p->ID])) {
        foreach ($T1[$p->ID] as $old => $new) {
            $off = 0;
            while (str_contains(substr($c, $off), $old)) {
                $pos = strpos($c, $old, $off);
                $reps[] = [$pos, strlen($old), $new];
                $log[] = sprintf('T1 #%d: "%s" -> "%s"', $p->ID, $old, $new);
                $off = $pos + strlen($old);
            }
        }
    }

    // ---- R1/R2/R3 inside pre ----
    foreach ($spans as [$s, $e]) {
        $block = substr($c, $s, $e - $s);
        if (preg_match_all('~<a\s[^>]*href="(/go/[^"]*)"[^>]*>(.*?)</a>~is', $block, $mm, PREG_OFFSET_CAPTURE)) {
            foreach ($mm[0] as $i => $hit) {
                $txt = trim(preg_replace('~<[^>]+>~', '', $mm[2][$i][0]));
                $reps[] = [$s + $hit[1], strlen($hit[0]), $txt];
                $log[] = sprintf('R1 #%d: anchor -> "%s"', $p->ID, $txt);
            }
        }
        if (preg_match_all('~</?h2[^>]*>~i', $block, $mm, PREG_OFFSET_CAPTURE)) {
            foreach ($mm[0] as $hit) {
                $reps[] = [$s + $hit[1], strlen($hit[0]), ''];
                $log[] = sprintf('R2 #%d: strip %s', $p->ID, $hit[0]);
            }
        }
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

    // ---- S1T exact rewrites ----
    if (isset($S1T[$p->ID])) {
        foreach ($S1T[$p->ID] as $needle => $new) {
            $off = 0;
            while (str_contains(substr($c, $off), $needle)) {
                $pos = strpos($c, $needle, $off);
                $reps[] = [$pos, strlen($needle), $new];
                $log[] = sprintf('S1T #%d: "%s" -> "%s"', $p->ID, $needle, $new);
                $off = $pos + strlen($needle);
            }
        }
    }

    // ---- S1R quoted-title scaffolding -> headings ----
    if (preg_match_all($S1R, $c, $mm, PREG_OFFSET_CAPTURE)) {
        foreach ($mm[0] as $i => $hit) {
            if ($inSpan($hit[1], strlen($hit[0]))) continue;
            $lvl = $mm[1][$i][0]; $title = trim($mm[2][$i][0]);
            $reps[] = [$hit[1], strlen($hit[0]), "<$lvl>$title</$lvl>"];
            $log[] = sprintf('S1R #%d: -> <%s>%s</%s>', $p->ID, $lvl, substr($title, 0, 60), $lvl);
        }
    }

    // ---- S1M markdown-heading residue ----
    if (preg_match_all($S1M_MD, $c, $mm, PREG_OFFSET_CAPTURE)) {
        foreach ($mm[0] as $i => $hit) {
            if ($inSpan($hit[1], strlen($hit[0]))) continue;
            $lvl = 'h' . min(6, max(2, substr_count(ltrim($hit[0]), '#')));
            $title = rtrim(trim($mm[1][$i][0]), '.');
            $reps[] = [$hit[1], strlen($hit[0]), "<$lvl>$title</$lvl>"];
            $log[] = sprintf('S1M #%d: ### -> <%s>%s</%s>', $p->ID, $lvl, substr($title, 0, 60), $lvl);
        }
    }
    if (preg_match_all($S1M_PREFIX, $c, $mm, PREG_OFFSET_CAPTURE)) {
        foreach ($mm[0] as $hit) {
            if ($inSpan($hit[1], strlen($hit[0]))) continue;
            $reps[] = [$hit[1], strlen($hit[0]), ''];
            $log[] = sprintf('S1M #%d: del "%s"', $p->ID, trim($hit[0]));
        }
    }

    // ---- S1 scaffolding deletions ----
    foreach ([$P1, $P2, $P_SPECIAL] as $rx) {
        if (!preg_match_all($rx, $c, $mm, PREG_OFFSET_CAPTURE)) continue;
        foreach ($mm[0] as $hit) {
            $a = $hit[1]; $L = strlen($hit[0]);
            if ($inSpan($a, $L) || overlapsRewrite($a, $L, $reps)) {
                $log[] = sprintf('S1 #%d skip (span/rewrite): "%s"', $p->ID, trim($hit[0]));
                continue;
            }
            $phrase = $hit[0];
            $isWriter = preg_match($WRITER_TELLS, $phrase) === 1;
            $isReader = preg_match('~\b(you|your)\b~i', $phrase) === 1;
            $b = $a + $L;
            while ($b < strlen($c) && ($c[$b] === ' ' || $c[$b] === "\t")) $b++;
            if ($isReader && !$isWriter) {
                $log[] = sprintf('S1? #%d KEEP (reader-instruction): "%s"', $p->ID, trim($phrase));
                continue;
            }
            $ls = strrpos(substr($c, 0, $a), "\n"); $ls = $ls === false ? 0 : $ls + 1;
            $le = strpos($c, "\n", $b); $le = $le === false ? strlen($c) : $le;
            if (trim(substr($c, $ls, $a - $ls)) === '' && trim(substr($c, $b, $le - $b)) === '') {
                $a = $ls; $b = min($le + 1, strlen($c));
            }
            $reps[] = [$a, $b - $a, ''];
            $log[] = sprintf('S1 #%d: del "%s"', $p->ID, trim($phrase));
        }
    }

    // ---- S2 reasoning blobs ----
    if (preg_match_all($S2_START, $c, $mm, PREG_OFFSET_CAPTURE)) {
        $coveredTo = -1;
        foreach ($mm[0] as $hit) {
            $a = $hit[1];
            if ($a < $coveredTo) continue;
            if ($inSpan($a, 1) || overlapsRewrite($a, 1, $reps)) continue;
            $end = consume_blob($c, $a, $S2_START_OK, $S2_TELL);
            if ($end <= $a) continue;
            $reps[] = [$a, $end - $a, ''];
            $log[] = sprintf('S2 #%d: del "%s"', $p->ID, trim(preg_replace('~\s+~', ' ', substr($c, $a, $end - $a))));
            $coveredTo = $end;
        }
    }
    foreach ([$S2_TAIL] as $rx) {
        if (!preg_match_all($rx, $c, $mm, PREG_OFFSET_CAPTURE)) continue;
        foreach ($mm[0] as $hit) {
            if ($inSpan($hit[1], strlen($hit[0])) || overlapsRewrite($hit[1], strlen($hit[0]), $reps)) continue;
            $reps[] = [$hit[1], strlen($hit[0]), ''];
            $log[] = sprintf('S2T #%d: del "%s"', $p->ID, trim($hit[0]));
        }
    }

    if (!$reps) continue;
    usort($reps, fn($x, $y) => $x[0] <=> $y[0]);
    $merged = []; $abort = false;
    foreach ($reps as $r) {
        if (!$merged) { $merged[] = $r; continue; }
        $last = array_key_last($merged);
        if ($r[0] < $merged[$last][0] + max(0, $merged[$last][1])) {
            if ($r[2] === '' && $merged[$last][2] === '') {
                $end = max($merged[$last][0] + $merged[$last][1], $r[0] + $r[1]);
                $merged[$last][1] = $end - $merged[$last][0];
            } else { $abort = true; break; }
        } else { $merged[] = $r; }
    }
    if ($abort) { echo "*** REWRITE OVERLAP in #$p->ID — post skipped (manual follow-up) ***\n"; continue; }
    $reps = $merged;

    $new = splice($c, $reps);
    if ($apply) {
        $md = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
        wp_update_post(['ID' => $p->ID, 'post_content' => $new]);
        if ($md) update_post_meta($p->ID, '_yoast_wpseo_metadesc', $md);
    }
    $touched++;
}

echo "\n--- PLANNED / APPLIED (" . count($log) . " items, $touched posts) ---\n";
foreach ($log as $l) echo "  $l\n";
echo $apply ? "\nAPPLIED.\n" : "\nDRY-RUN ONLY — re-run with --apply to write.\n";

<?php
/**
 * Final close-out pass (v2.0.56). Dry-run default; --apply writes.
 *   N1: writer-narration sentences with ANCHORED starts ("Wait let's
 *       structure…", "Wait the title is…") — deleted only when the sentence
 *       ends right before markup/end-of-text (conservative boundary).
 *       Ambiguous cases (#5610 mixed reader asides) are left for the
 *       HANDOFF review list, never guessed.
 *   N2: line-start markdown headings in prose -> real <hN> (proven-safe
 *       bounded pattern from final_heading_pass F1) — covers newly published
 *       pipeline posts that arrive with md residue.
 *   N3: generate Yoast metadesc for posts missing one (first-paragraph
 *       excerpt, ~155 chars at word boundary).
 *   C : final counts.
 * Metadesc re-asserted on every save (known wipe gotcha).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts(...$query) { return []; }
}

$apply = in_array('--apply', $argv ?? [], true);
echo $apply ? "MODE: APPLY\n" : "MODE: DRY-RUN (no writes)\n";

// writer-narration sentences inside a prose tail — deleted, not published
const NARRATION = '~\b(?:Let\W{0,3}s (?:do|add|use)\s+H[1-6]s?|H[1-6]s for each|Let me (?:add|create|write|make|do|use|wrap|start)|requirements? (?:say|ask|mention)|instructions? (?:say|ask|mention)|which the (?:requirements|instructions)|Then break this down|this is chunk|the previous section ended|next section should)~i';

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$log = [];

foreach ($posts as $p) {
    $c = $p->post_content;
    $changed = false;
    $spans = [];
    if (preg_match_all('~<pre\b[^>]*>.*?</pre>|<code\b[^>]*>.*?</code>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) $spans[] = [$hit[1], $hit[1] + strlen($hit[0])];
    }
    $inSpan = function ($off) use ($spans) {
        foreach ($spans as [$s, $e]) if ($off >= $s && $off < $e) return true;
        return false;
    };

    // ---- N1: anchored writer-narration deletion (entity-apostrophe aware;
    // corpus stores &#8217; which \W{0,3}s cannot span) ----
    $reps = [];
    $N1 = [
        '~\bWait,?\s+(?:the title is|make that|let(?:&#8217;|&#x2019;|&#039;|[\x{2019}\x{2018}\x{0027}])?s\b|let me\b)\b[^<]{0,500}?[:.]\s*(?=<|$|for example\b|\d+\.\s)~iu',
    ];
    foreach ($N1 as $re) {
        if (preg_match_all($re, $c, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $hit) {
                if ($inSpan($hit[1] + 1)) continue;
                $reps[] = [$hit[1], strlen($hit[0]), ''];
                $log[] = sprintf('N1 #%d: del "%s"', $p->ID, substr(trim(preg_replace('~\s+~', ' ', $hit[0])), 0, 76));
            }
        }
    }

    // ---- N2: line-start markdown headings -> real headings ----
    if (preg_match_all('~(^|\n)([ \t]*)(#{2,6})[ \t]+([^\n<]{2,160}?)\s*(?=\n|<|$)~', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $i => $hit) {
            if ($inSpan($hit[1] + 1)) continue;
            $lvl = min(6, max(2, strlen($m[3][$i][0])));
            $title = html_entity_decode($m[4][$i][0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $title = preg_replace('~^[\*_`]+|[\*_`]+$~u', '', trim($title));   // strip **bold** markers
            $title = ucfirst(rtrim(trim($title), '.,;'));
            if (!preg_match('~[A-Za-z]{3}~', $title)) continue;
            $nl = $m[1][$i][0];
            $reps[] = [$hit[1] + strlen($nl), strlen($hit[0]) - strlen($nl), $m[2][$i][0] . "<h$lvl>$title</h$lvl>"];
            $log[] = sprintf('N2 #%d: -> <h%d>%s</h%d>', $p->ID, $lvl, substr($title, 0, 56), $lvl);
        }
    }

    // ---- N4: <p>-wrapped md-heading run-ons -> heading + prose paragraph.
    // Split at first ". <Capital>" boundary when the heading side is 20..120
    // chars; otherwise leave for the review list. ----
    if (preg_match_all('~<p>([ \t]*)(#{2,6})[ \t]+(.*?)</p>~s', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $i => $hit) {
            if ($inSpan($hit[1] + 1)) continue;
            $raw = $m[3][$i][0];
            if (preg_match('~</?(?:p|div|h[1-6]|ul|ol|table|pre|blockquote)\b~i', $raw)) continue;
            $lvl = min(6, max(2, strlen($m[2][$i][0])));
            $title = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $title = preg_replace('~^[\*_`]+|[\*_`]+$~u', '', trim($title));
            $title = ucfirst(rtrim(trim($title), '.,;'));
            if (!preg_match('~[A-Za-z]{3}~', $title)) continue;
            if (strlen($title) <= 150) continue;                  // plain conversions handled upstream
            $parts = preg_split('~\.\s+(?=[A-Z])~', $title, 2);
            if (count($parts) === 2 && strlen($parts[0]) >= 20 && strlen($parts[0]) <= 120) {
                $head = ucfirst(rtrim(trim($parts[0]), '.,;'));
                $rest = trim($parts[1]);
                $kept = [];
                foreach (preg_split('~(?<=[.!?])\s+~s', $rest) as $s) {
                    if (!preg_match(NARRATION, $s)) $kept[] = $s;
                }
                $rest = trim(implode(' ', $kept));
                $out = "<h$lvl>$head</h$lvl>" . ($rest !== '' ? "<p>$rest</p>" : '');
                $reps[] = [$hit[1], strlen($hit[0]), $out];
                $log[] = sprintf('N4 #%d: run-on split -> <h%d>%s</h%d> + prose', $p->ID, $lvl, substr($head, 0, 48), $lvl);
            } else {
                $log[] = sprintf('J4-REPORT #%d: run-on %d chars — manual split "%s"', $p->ID, strlen($title), substr($title, 0, 56));
            }
        }
    }
    // ---- N5: strip bold/code markers left inside heading tags ----
    if (preg_match_all('~(<h([1-6])[^>]*>)([^<]*)(</h\2>)~i', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $i => $hit) {
            if ($inSpan($hit[1] + 1)) continue;
            $inner = $m[3][$i][0];
            $clean = preg_replace('~^[\*_`#]+|[\*_`#]+$~u', '', trim($inner));
            $clean = preg_replace('~\s+~', ' ', $clean);
            if ($clean === trim($inner) || $clean === '') continue;
            $reps[] = [$hit[1], strlen($hit[0]), $m[1][$i][0] . $clean . $m[4][$i][0]];
            $log[] = sprintf('N5 #%d: <h%s> "%s" -> "%s"', $p->ID, $m[2][$i][0], substr(trim($inner), 0, 40), substr($clean, 0, 44));
        }
    }
    if ($reps) {
        usort($reps, fn($x, $y) => $y[0] <=> $x[0]);
        foreach ($reps as [$off, $len, $to]) $c = substr_replace($c, $to, $off, $len);
        $changed = true;
    }

    // ---- N3: metadesc generation if missing ----
    $md = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
    if (!$md) {
        $text = wp_strip_all_tags($c);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('~^[#\s\*_`]+~u', '', $text);          // leading md-heading/bold noise
        $text = str_replace(['**', '__'], '', $text);
        $text = trim(preg_replace('~\s+~', ' ', $text));
        $desc = mb_strlen($text) > 155 ? rtrim(mb_substr($text, 0, 155), ' ,;:-') . '…' : $text;
        if ($desc !== '') {
            $md = $desc;
            $log[] = sprintf('N3 #%d: metadesc generated "%s"', $p->ID, substr($desc, 0, 60));
        }
    }

    if ($apply && ($changed || ($md && $md !== get_post_meta($p->ID, '_yoast_wpseo_metadesc', true)))) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
        if ($md) update_post_meta($p->ID, '_yoast_wpseo_metadesc', $md);
    }
}

echo "\n--- EDITS (" . count($log) . ") ---\n";
foreach ($log as $l) echo "  $l\n";

// ---- C: final counts ----
$bad = ['anchor_in_pre' => 0, 'h2_in_pre' => 0, 'md_line' => 0, 'md_in_p' => 0, 'dup_h2' => 0, 'reasoning' => 0, 'narration' => 0, 'metadesc_missing' => 0];
$flagged = [];
foreach ($posts as $p) {
    $c = get_post($p->ID)->post_content;
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $c);
    $hit = [];
    if (preg_match_all('~<pre\b.*?</pre>~is', $c, $m)) {
        foreach ($m[0] as $b) {
            if (preg_match('~<a\s[^>]*href="/go/~', $b)) { $bad['anchor_in_pre']++; $hit[] = 'anchor_in_pre'; }
            if (preg_match('~</?h2~i', $b)) { $bad['h2_in_pre']++; $hit[] = 'h2_in_pre'; }
        }
    }
    if (preg_match('~(^|\n)[ \t]*#{2,6}[ \t]+\S~', $prose)) { $bad['md_line']++; $hit[] = 'md_line'; }
    if (preg_match('~<p>[ \t]*#{2,6}[ \t]+\S~', $prose)) { $bad['md_in_p']++; $hit[] = 'md_in_p'; }
    if (preg_match('~\bWait,?\s+(?:the title is|let\W{0,3}s\s+(?:structure|draft|expand))\b~iu', $prose)) { $bad['narration']++; $hit[] = 'narration'; }
    if (preg_match('~\bWait (?:no|the|that|maybe|let)\b~i', $prose)) { $bad['reasoning']++; $hit[] = 'reasoning'; }
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $c, $m)) {
        $t = [];
        foreach ($m[1] as $x) $t[] = trim(preg_replace('~\s+~', ' ', strip_tags($x)));
        if (count(array_unique($t)) < count($t)) { $bad['dup_h2']++; $hit[] = 'dup_h2'; }
    }
    if (!get_post_meta($p->ID, '_yoast_wpseo_metadesc', true)) { $bad['metadesc_missing']++; $hit[] = 'metadesc'; }
    if ($hit) $flagged[] = '#' . $p->ID . ' [' . implode(',', $hit) . ']';
}
echo "\n--- FINAL COUNTS over " . count($posts) . " published ---\n";
foreach ($bad as $k => $n) echo sprintf("  %-18s %d\n", $k, $n);
echo "flagged: " . count($flagged) . "\n";
foreach (array_slice($flagged, 0, 20) as $f) echo "  $f\n";

echo "\n--- raw md-residual contexts (for manual review) ---\n";
foreach ($posts as $p) {
    $c = get_post($p->ID)->post_content;
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $c);
    if (preg_match_all('~<p>[ \t]*#{2,6}[ \t]+\S[^<]{0,110}|(^|\n)[ \t]*#{2,6}[ \t]+\S[^\n<]{0,110}~m', $prose, $m)) {
        foreach ($m[0] as $x) echo '  #' . $p->ID . ': ' . trim(preg_replace('~\s+~', ' ', $x)) . "\n";
    }
}
echo $apply ? "\nAPPLIED.\n" : "\nDRY-RUN ONLY — re-run with --apply to write.\n";

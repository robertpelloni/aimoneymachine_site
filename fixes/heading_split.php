<?php
/**
 * heading_split.php v1 — v2.0.56 structural heading repairs
 * S4: unwrap narration outer headings that contain a nested real heading.
 * S0: extract disclosure <div> widgets from inside headings (move after heading).
 * S1: split run-on headings that swallowed <p> blocks.
 * S3: strip edge markdown markers from heading text.
 * S2: delete junk headings (empty / markers-only / bare numbering).
 * Dry-run default; --apply to write. Save block guarded by $apply.
 */
if (php_sapi_name() !== 'cli') { die("CLI only\n"); }
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) {
    function get_posts(...$query) { return []; }
}
$apply = in_array('--apply', $argv ?? [], true);
echo $apply ? "MODE: APPLY\n" : "MODE: DRY-RUN (no writes)\n";

$ids = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids']);
echo "posts: " . count($ids) . "\n";
$log = [];
$proj = [];
$openTag = '<h([1-6])(\s[^>]*)?>';

foreach ($ids as $pid) {
    $c = get_post($pid)->post_content;
    $orig = $c;

    // ---- S4: narration outer heading wrapping a nested real heading ----
    // Only drop the lead text when it is PROVABLY narration (marker or pure
    // punctuation); otherwise skip the edit and log it for review. ----
    $LEAD_NARR = '~Let\W{0,3}s (?:do|use|create|say|start|assume|write|draft|roughly)|Let me\b|^Tone:|Since the previous content|I (?:was|am) writing|Include a bullet|for (?:section|sub-section) titles|for paragraphs|Must be well-structured|\bchunk \d~iu';
    $LEAD_PUNCT = '~^[\s,`*#\x27"().:;!?\x{2013}\x{2014}-]*$~u';
    for ($i = 0; $i < 3; $i++) {
        $new = preg_replace_callback(
            '~(<h([1-6])(?:\s[^>]*)?>)((?:(?!</h\2>|<h[1-6]\b)[\s\S])*?)(<h([1-6])(?:\s[^>]*)?>[\s\S]*?</h\5>)((?:(?!</h\2>)[\s\S]*?))</h\2>~i',
            function ($m) use (&$log, $pid, $LEAD_NARR, $LEAD_PUNCT) {
                $lead = trim(strip_tags($m[3]));
                $droppable = ($lead === '') || preg_match($LEAD_NARR, $lead) || preg_match($LEAD_PUNCT, $lead);
                if (!$droppable) {
                    $log[] = sprintf('S4-REVIEW #%d: lead kept (real text?) "%s"', $pid, substr(preg_replace('~\s+~', ' ', $lead), 0, 60));
                    return $m[0];
                }
                $trail = trim(strip_tags($m[6] ?? ''));
                $out = $m[4];
                if ($trail !== '') $out .= '<p>' . trim($m[6]) . '</p>';
                $log[] = sprintf('S4 #%d: drop narr "%s" -> keep %s', $pid, substr(preg_replace('~\s+~', ' ', $lead), 0, 40), substr(trim(strip_tags($m[4])), 0, 40));
                return $out;
            }, $c);
        if ($new === $c) break;
        $c = $new;
    }

    // ---- S0: extract <div> widgets out of headings ----
    $c = preg_replace_callback('~' . $openTag . '(.*?)</h\1>~is', function ($m) use (&$log, $pid) {
        if (!preg_match('~<div\b~i', $m[3])) return $m[0];
        $divs = '';
        $rest = preg_replace_callback('~<div\b[^>]*>[\s\S]*?</div>~i', function ($d) use (&$divs) {
            $divs .= $d[0];
            return '';
        }, $m[3]);
        $rest = trim(preg_replace('~\s+~', ' ', $rest));
        $log[] = sprintf('S0 #%d: div out of <h%s>, heading -> "%s"', $pid, $m[1], substr(strip_tags($rest), 0, 44));
        return '<h' . $m[1] . ($m[2] ?? '') . '>' . $rest . '</h' . $m[1] . '>' . $divs;
    }, $c);

    // ---- S1: split run-on headings that swallowed <p> / </p> ----
    $c = preg_replace_callback('~' . $openTag . '(.*?)</h\1>~is', function ($m) use (&$log, $pid) {
        if (!preg_match('~<p\b[^>]*>|</p>~i', $m[3], $pm, PREG_OFFSET_CAPTURE)) return $m[0];
        $pos = $pm[0][1];
        $head = trim(substr($m[3], 0, $pos));
        $rest = trim(substr($m[3], $pos));
        if ($rest === '') return $m[0];
        $log[] = sprintf('S1 #%d: split run-on <h%s> head "%s" + %d chars rest', $pid, $m[1], substr(strip_tags($head), 0, 40), strlen($rest));
        return '<h' . $m[1] . ($m[2] ?? '') . '>' . $head . '</h' . $m[1] . '>' . $rest;
    }, $c);

    // ---- N2b: md headings at <br />/</p>/<p>/line boundaries -> <hN> ----
    // Only when the text is title-shaped: rejects code comments (# PPO loss...),
    // sentence-case prose, and micro fragments (# H2,). ----
    $titleOk = function (string $t): bool {
        if (preg_match('~[=(){};]|^\W*[a-z_]+\s*[=(]~', $t)) return false;           // code line
        if (mb_strlen($t) < 4 || preg_match('~[,.]$~u', $t)) return false;            // micro / sentence
        $words = preg_split('~[\s\x{2013}\x{2014}/:]+~u', $t);
        $words = array_values(array_filter($words, fn($w) => mb_strlen($w) > 2));
        if (count($words) === 0) return false;
        $cap = 0;
        foreach ($words as $w) if (preg_match('~^\p{Lu}~u', $w)) $cap++;
        return $cap / count($words) >= 0.6;
    };
    // standalone paragraph that is only a md heading
    $c = preg_replace_callback('~<p[^>]*>[ \t]*(#{2,6})[ \t]+([^<\n]{2,120}?)\s*</p>~', function ($m) use (&$log, $pid, $titleOk) {
        $t = html_entity_decode(trim($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (!$titleOk($t)) return $m[0];
        $lvl = min(6, max(2, strlen($m[1])));
        $log[] = sprintf('N2b #%d: p-form -> <h%d>%s</h%d>', $pid, $lvl, substr($t, 0, 44), $lvl);
        return "<h$lvl>" . htmlspecialchars($t, ENT_QUOTES | ENT_HTML5, 'UTF-8') . "</h$lvl>";
    }, $c);
    // heading at a line/block boundary (\n included so following prose terminates)
    $c = preg_replace_callback('~(<br\s*/?>|</p>|<p[^>]*>|\n|^)([ \t]*)(#{2,6})[ \t]+([^<\n]{2,120}?)(?=\s*(?:</p>|<br\s*/?>|<|\n|$))~', function ($m) use (&$log, $pid, $titleOk) {
        $t = html_entity_decode(trim($m[4]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (!$titleOk($t)) return $m[0];
        $lvl = min(6, max(2, strlen($m[3])));
        $log[] = sprintf('N2b #%d: -> <h%d>%s</h%d>', $pid, $lvl, substr($t, 0, 44), $lvl);
        return $m[1] . $m[2] . "<h$lvl>" . htmlspecialchars($t, ENT_QUOTES | ENT_HTML5, 'UTF-8') . "</h$lvl>";
    }, $c);

    // ---- S5: headings that are ENTIRELY writer narration -> delete element ----
    // Full-match only: any real content at the tail keeps the heading (the
    // verification NARR-HEADING check routes those to the manual review list) ----
    $NARR_UTT = '~^(?:(?:I (?:was|am) writing|Let\W{0,3}s (?:do|use|create|say|make|start|assume|write|draft|check|adjust|add)|Let me\b|or\s+``?\.?|for (?:section|sub-section) titles|roughly \d|Since the previous content|Tone:|Must be well-structured|Include a bullet\w*)[^.!?\n]{0,120}[.!?]?[\s`*_#]*)+$~iu';
    $c = preg_replace_callback('~' . $openTag . '(.*?)</h\1>~is', function ($m) use (&$log, $pid, $NARR_UTT) {
        $t = trim(strip_tags($m[3]));
        $t = trim($t, " \t\n\r\0\x0B`*_#");              // normalize edge markers for matching
        if ($t !== '' && preg_match($NARR_UTT, $t)) {
            $log[] = sprintf('S5 #%d: del narration heading "%s"', $pid, substr(preg_replace('~\s+~', ' ', $t), 0, 60));
            return '';
        }
        return $m[0];
    }, $c);

    // ---- S6: narration prefix before a numbered title inside a heading -> strip prefix ----
    $c = preg_replace_callback('~' . $openTag . '(.*?)</h\1>~is', function ($m) use (&$log, $pid) {
        $raw = html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (!preg_match('~Let\W{0,3}s|roughly \d|Tone:|Since the previous|I (?:was|am) writing~iu', $raw)) return $m[0];
        if (!preg_match('~^(.*?)(\d+\.\s+\p{Lu}[\s\S]{4,120})$~u', trim($raw), $sm)) return $m[0];
        $narr = trim(strip_tags($sm[1]));
        if (!preg_match('~Let\W{0,3}s|roughly \d|Tone:|Since the previous|I (?:was|am) writing~iu', $narr)) return $m[0];
        $title = trim(preg_replace('~\s+~', ' ', strip_tags($sm[2])));
        $log[] = sprintf('S6 #%d: strip narr "%s" -> "%s"', $pid, substr(preg_replace('~\s+~', ' ', $narr), 0, 36), substr($title, 0, 44));
        return '<h' . $m[1] . ($m[2] ?? '') . '>' . htmlspecialchars($title, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</h' . $m[1] . '>';
    }, $c);

    // ---- S8: unclosed heading open + narration lead before a real heading ----
    // (broken markup S4 can't pair: <h3>narration<h3>Real Title ...) ----
    $c = preg_replace_callback('~<h([1-6])(?:\s[^>]*)?>((?:(?!<h[1-6]\b|</h\1>)[\s\S]){0,200}?)(?=<h[1-6]\b)~i', function ($m) use (&$log, $pid, $LEAD_NARR, $LEAD_PUNCT) {
        $lead = trim(strip_tags($m[2]));
        if ($lead !== '' && !preg_match($LEAD_NARR, $lead) && !preg_match($LEAD_PUNCT, $lead)) return $m[0];
        if ($lead === '') return $m[0];
        $log[] = sprintf('S8 #%d: drop open+narr "%s"', $pid, substr(preg_replace('~\s+~', ' ', $lead), 0, 52));
        return '';
    }, $c);

    // ---- S2b: punctuation-only heading open-tag debris (broken close) ----
    $c = preg_replace('~<h([1-6])(?:\s[^>]*)?>[\s,`\x27"]+(?=</p>|<div|<br|$)~i', '', $c);

    // ---- S7: narration-only headings (lowercase "Let's ..." sentence + period).
    // Lowercase verb + required sentence period keeps Title Case headings safe ----
    $NARR7 = '~^(?:[\s\S]{0,40}\b)?Let\W{0,3}s (?:create|do|make|add|write|start|use|say)\s+[a-z][^.!?]*\.$~u';
    $c = preg_replace_callback('~' . $openTag . '(.*?)</h\1>~is', function ($m) use (&$log, $pid, $NARR7) {
        $t = trim(preg_replace('~\s+~', ' ', strip_tags($m[3])));
        $t = trim($t, " \t\n\r\0\x0B`*_#");              // normalize edge markers for matching
        if (mb_strlen($t) >= 12 && mb_strlen($t) <= 200 && preg_match($NARR7, $t)) {
            $log[] = sprintf('S7 #%d: del narration heading "%s"', $pid, substr($t, 0, 60));
            return '';
        }
        return $m[0];
    }, $c);

    // ---- S3: strip edge markdown markers ----
    $c = preg_replace_callback('~' . $openTag . '(.*?)</h\1>~is', function ($m) use (&$log, $pid) {
        $clean = preg_replace('~^[*_`#]+|[*_`#]+$~u', '', trim($m[3]));
        if (!is_string($clean)) return $m[0];
        $clean = preg_replace('~\s+~', ' ', $clean);
        if ($clean === '' || $clean === trim($m[3])) return $m[0];
        $log[] = sprintf('S3 #%d: <h%s> "%s" -> "%s"', $pid, $m[1], substr(trim(strip_tags($m[3])), 0, 36), substr(strip_tags($clean), 0, 40));
        return '<h' . $m[1] . ($m[2] ?? '') . '>' . $clean . '</h' . $m[1] . '>';
    }, $c);

    // ---- S2: delete junk headings ----
    $c = preg_replace_callback('~' . $openTag . '(.*?)</h\1>~is', function ($m) use (&$log, $pid) {
        $t = trim(strip_tags($m[3]));
        $t = trim($t, " \t\n\r\0\x0B`*_#");              // normalize edge markers for matching
        $wc = preg_match_all('~[\p{L}\p{N}]~u', $t);
        $junk = ($t === '')
            || ($wc < 3 && mb_strlen($t) <= 6 && !preg_match('~^\p{Lu}\p{L}+$~u', $t))
            || (preg_match('~^[\p{P}\s]*\d+\.?\d*\.?[\p{P}\s]*$~u', $t) && $wc <= 3);
        if (!$junk) return $m[0];
        $log[] = sprintf('S2 #%d: del junk heading "%s"', $pid, substr(preg_replace('~\s+~', ' ', $t), 0, 40));
        return '';
    }, $c);

    if ($c !== $orig) {
        $before = preg_match_all('~<p\b[^>]*>~i', preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $orig));
        $after = preg_match_all('~<p\b[^>]*>~i', preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $c));
        $b2 = preg_match_all('~</p>~i', preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $orig));
        $a2 = preg_match_all('~</p>~i', preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $c));
        if ($before !== $after || $b2 !== $a2) echo "  #$pid P-BALANCE CHANGED $before/$b2 -> $after/$a2\n";
        echo "  #$pid " . ($apply ? "SAVED" : "would save") . " (" . (strlen($orig) - strlen($c)) . " chars delta)\n";
        if ($apply) {
            wp_update_post(['ID' => $pid, 'post_content' => $c]);
            $md = get_post_meta($pid, '_yoast_wpseo_metadesc', true);
            if ($md) update_post_meta($pid, '_yoast_wpseo_metadesc', $md);
        }
    }
    $proj[$pid] = $c;
}
echo "--- edits (" . count($log) . ") ---\n" . implode("\n", $log) . "\n";

echo "\n--- verification (projected state) ---\n";
foreach ($ids as $pid) {
    $c = $proj[$pid] ?? get_post($pid)->post_content;
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $c);
    if (preg_match('~(<h[1-6][^>]*>)\s*[*_`]~u', $prose) || preg_match('~(?:<br\s*/?>|</p>|<p[^>]*>|^|\n)[ \t]*#{2,6}[ \t]+[A-Z0-9][^<\n]{2,80}~m', $prose)) {
        echo "  #$pid heading-marker residue\n";
        if (preg_match('~.{0,50}((?:<h[1-6][^>]*>\s*[*_`])|(?:<br\s*/?>|</p>|<p[^>]*>|^|\n)[ \t]*#{2,6}[ \t]+[A-Z0-9]).{0,30}~mu', $prose, $rm)) {
            echo "      sample: " . substr(preg_replace('~\s+~', ' ', $rm[0]), 0, 90) . "\n";
        }
    }
    if (preg_match_all('~' . $openTag . '(.*?)</h\1>~is', $c, $hm)) {
        foreach ($hm[2] as $inner) {
            $t = trim(strip_tags($inner));
            if (preg_match('~Let\W{0,3}s (?:do|use|create|say|make)|roughly \d|Character length target|I have no tools|I was writing|^\.[\s\w]|or\s+``?\.?\s|for (?:section|sub-section) titles~iu', $t)) {
                echo "  #$pid NARR-HEADING: " . substr(preg_replace('~\s+~', ' ', $inner), 0, 140) . "\n";
            }
        }
    }
}
echo $apply ? "\nAPPLIED.\n" : "\nDRY-RUN ONLY — re-run with --apply to write.\n";

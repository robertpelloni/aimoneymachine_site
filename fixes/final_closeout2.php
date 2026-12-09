<?php
/**
 * Close-out pass 2 (v2.0.56). Dry-run default; --apply writes.
 *   F1b: <p>-wrapped markdown headings ("<p>## 8. Title", "<p>## <strong>1. X")
 *        -> real <hN>. (F1 line-start form already handled; these sit AFTER
 *        a <p> prefix, invisible to ^-anchored matching.)
 *   J2 : junk heading elements judged on STRIPPED text (tag-tolerant):
 *        bare punctuation/ellipsis, "Tone:", writer-instruction fragments.
 *   B  : exact-duplicate <h2> -> "(Continued)"/"(Part k)" on 2nd+ occurrence.
 *        Runs AFTER J2 so junk pairs are gone before differentiation.
 *   R2 : delete "Wait ..." narration sentences ONLY when the sentence ends
 *        at . or : immediately before markup or end-of-text (conservative).
 *   C  : context dumps for any remaining reasoning leftovers (report-only).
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

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$log = []; $ctx = []; $touched = 0;

foreach ($posts as $p) {
    $c = $p->post_content;
    $spans = [];
    if (preg_match_all('~<pre\b[^>]*>.*?</pre>|<code\b[^>]*>.*?</code>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) $spans[] = [$hit[1], $hit[1] + strlen($hit[0])];
    }
    $inSpan = function ($off) use ($spans) {
        foreach ($spans as [$s, $e]) if ($off >= $s && $off < $e) return true;
        return false;
    };
    $reps = [];

    // ---- F1b: <p>-wrapped markdown headings ----
    if (preg_match_all('~<p>([ \t]*)(#{2,6})[ \t]+((?:[^<\n]|<(?:/?(?:strong|em|b|i|u|s|mark|span|sub|sup)\b[^>]*|br\s*/?)>){2,220}?)(?=</p>|<br|<|$)~', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $i => $hit) {
            if ($inSpan($hit[1] + 1)) continue;
            $lvl = min(6, max(2, strlen($m[2][$i][0])));
            $title = html_entity_decode(strip_tags($m[3][$i][0]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $title = preg_replace('~^(?:#{1,6}|h[1-6]:)\s*~i', '', trim($title));
            $title = rtrim(trim($title), '.,;');
            // junk-title guard: garbage in, deletion out (never convert glyph spam)
            if (!preg_match('~[A-Za-z]{3}~', $title) || strlen(preg_replace('~\W~u', '', $title)) < 3) {
                $reps[] = [$hit[1], strlen($hit[0]), ''];
                $log[] = sprintf('J3 #%d: del garbage md-heading line "%s"', $p->ID, substr(trim(strip_tags($hit[0])), 0, 50));
                continue;
            }
            $reps[] = [$hit[1], strlen($hit[0]), "<h$lvl>$title</h$lvl>"];
            $log[] = sprintf('F1b #%d: -> <h%d>%s</h%d>', $p->ID, $lvl, substr($title, 0, 56), $lvl);
        }
    }

    // ---- R3: anchored narration deletes ONLY (fixed tails, zero content risk).
    // Broad "Wait, the ..." matching false-positives on real prose ("wait, the
    // process dies..."), so only fixed-tail meta-narration is auto-deleted;
    // the rest is the HANDOFF review list. ----
    $R3 = [
        '~\bWait that.{0,8}s another good one for[^<.]{0,60}~iu',
        '~\bWait,\s*the previous section ended with[^<]{0,200}?My section:\s*~iu',
        '~\bWait,\s*the prompt says[^<]{0,180}?deep comparison\.\s*~iu',
    ];
    foreach ($R3 as $re) {
        if (preg_match_all($re, $c, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $hit) {
                if ($inSpan($hit[1] + 1)) continue;
                $reps[] = [$hit[1], strlen($hit[0]), ''];
                $log[] = sprintf('R3 #%d: del "%s"', $p->ID, substr(trim(preg_replace('~\s+~', ' ', $hit[0])), 0, 72));
            }
        }
    }

    // ---- apply F1b + R2 together ----
    if ($reps) {
        usort($reps, fn($x, $y) => $y[0] <=> $x[0]);
        foreach ($reps as [$off, $len, $to]) $c = substr_replace($c, $to, $off, $len);
        if ($apply) {
            $md = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
            wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
            if ($md) update_post_meta($p->ID, '_yoast_wpseo_metadesc', $md);
        }
        $touched++;
    }

    // ---- J2: junk heading elements on stripped text ----
    $jn = 0;
    if (preg_match_all('~<h([1-6])[^>]*>.*?</h\1>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        $jreps = [];
        foreach ($m[0] as $hit) {
            if ($inSpan($hit[1] + 1)) continue;
            $txt = trim(preg_replace('~\s+~', ' ', strip_tags($hit[0])));
            $inner = trim(preg_replace('~\s+~', ' ', strip_tags(preg_replace('~^<h[1-6][^>]*>|</h[1-6]>$~i', '', $hit[0]))));
            $isJunk = $inner === ''
                || preg_match('~^[.,\s]{2,}$|^\.{2,}$~', $inner)
                || preg_match('~\bTone:|\bContinuation of the previous (?:section|part)|\bInstructions?:|\bWrite (?:a|the|in)\b|\bas (?:an|a) (?:expert|seasoned)\b|\bfollowing (?:the )?instructions?\b~i', $inner);
            if ($isJunk && strlen($inner) > 300) {
                // broken heading SWALLOWED real content — deleting destroys it;
                // needs targeted heading-split repair, report only (J4)
                $log[] = sprintf('J4-REPORT #%d: broken heading swallowed %d chars — manual split repair needed "%s"', $p->ID, strlen($inner), substr($txt, 0, 70));
                continue;
            }
            if ($isJunk) {
                $jreps[] = [$hit[1], strlen($hit[0])];
                $log[] = sprintf('J2 #%d: del junk heading "%s"', $p->ID, substr($txt, 0, 110));
            }
        }
        if ($jreps) {
            usort($jreps, fn($x, $y) => $y[0] <=> $x[0]);
            foreach ($jreps as [$off, $len]) $c = substr_replace($c, '', $off, $len);
            $jn = count($jreps);
            if ($apply) {
                $md = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
                wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
                if ($md) update_post_meta($p->ID, '_yoast_wpseo_metadesc', $md);
            }
        }
    }

    // ---- B: dup-h2 differentiation (after J2) ----
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
        $seen = []; $breps = [];
        foreach ($m[1] as $i => $hit) {
            $key = trim(preg_replace('~\s+~', ' ', strip_tags($hit[0])));
            if ($key === '') continue;
            $full = $m[0][$i];
            $seen[$key][] = [$i, $full[1], strlen($full[0])];
        }
        foreach ($seen as $key => $occ) {
            if (count($occ) < 2) continue;
            foreach (array_slice($occ, 1) as $k => [$i, $off, $len]) {
                $n = $k + 2;
                $new = $n === 2 ? "$key (Continued)" : "$key (Part $n)";
                $to = str_replace($m[1][$i][0], ' ' . $new . ' ', $m[0][$i][0]);
                $breps[] = [$off, $len, $to];
                $log[] = sprintf('B #%d: "%s" -> "%s"', $p->ID, substr($key, 0, 50), substr($new, 0, 58));
            }
        }
        if ($breps) {
            usort($breps, fn($x, $y) => $y[0] <=> $x[0]);
            foreach ($breps as [$off, $len, $to]) $c = substr_replace($c, $to, $off, $len);
            if ($apply) {
                $md = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
                wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
                if ($md) update_post_meta($p->ID, '_yoast_wpseo_metadesc', $md);
            }
        }
    }

    // ---- C: reasoning context dumps (report-only, on current content) ----
    if (preg_match_all('~\bWait[, ]+(?:let[^\w]{0,2}s?\s+|let me\s+|no,?\s+|the\s+|that[^\w]{0,2}s\s+|maybe\s+)[^<]{0,200}~iu', $c, $m)) {
        foreach ($m[0] as $hit) $ctx[] = '#' . $p->ID . ': "' . trim(preg_replace('~\s+~', ' ', $hit)) . '"';
    }
}

echo "\n--- EDITS (" . count($log) . " in $touched+ posts) ---\n";
foreach ($log as $l) echo "  $l\n";
echo "\n--- C: remaining 'Wait' contexts (" . count($ctx) . ") ---\n";
foreach ($ctx as $x) echo "  $x\n";
echo $apply ? "\nAPPLIED.\n" : "\nDRY-RUN ONLY — re-run with --apply to write.\n";

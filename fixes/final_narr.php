<?php
/**
 * final_narr.php v3 — v2.0.56 last narration + structural pass
 * A (#5597): delete writer-musing blob incl. stray <pre> ("Example code snippet?
 *            <pre> block? ... Explain that this way, "), ucfirst surviving sentence.
 * B (#5597): "Also, mention that in 2026" -> "Also, in 2026" (keep fact).
 * C (site):  "Wait let me check, FACT, right?" -> "FACT." (keep fact).
 * D (site):  delete whole writer-musing <p> paragraphs (anchored both ends):
 *            D1 "Got it, let's tackle this... specific stock examples." (#5610)
 *            D2 "Wait let's check word count... headings are correct." (#838)
 *            D3 "Wait let's adjust the case study... full thing now," (#838)
 * E1 (#1555): "Wait they use AI to scrape" -> "They use AI to scrape".
 * E2 (site):  close dangling <pre>/<code> before widget divs or end of content
 *             (narrow boundaries only; loop to unstack nested dangling opens).
 * Dry-run default; --apply to write. Metadesc re-asserted after save (gotcha).
 */
if (php_sapi_name() !== 'cli') { die("CLI only\n"); }
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) {
    function get_posts(...$query) { return []; }
}
$apply = in_array('--apply', $argv ?? [], true);
$openTag = '<h([1-6])(\s[^>]*)?>';
echo $apply ? "MODE: APPLY\n" : "MODE: DRY-RUN (no writes)\n";

$ids = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids']);
$proj = [];
foreach ($ids as $pid) {
    $c = get_post($pid)->post_content;
    $orig = $c;

    // A: writer-musing blob with stray <pre> -> drop, ucfirst the surviving sentence
    $c = preg_replace_callback('~Example code snippet\?(?:(?!</p>)[\s\S]){0,700}?Explain that this way, (\w)~i', function ($m) use ($pid) {
        echo "  #$pid A: del musing blob (incl stray <pre>) -> keep sentence w/ \"" . $m[1] . "\"\n";
        return strtoupper($m[1]);
    }, $c);

    // B: narration phrasing around a kept fact
    $c = preg_replace('~Also, mention that in 2026~i', 'Also, in 2026', $c);

    // C: "Wait let me check, FACT, right?" -> "FACT."
    $c = preg_replace_callback('~\bWait let me check, ([^<]{5,140}?),? right\??~iu', function ($m) use ($pid) {
        echo "  #$pid C: \"Wait let me check...right\" -> \"" . substr($m[1], 0, 60) . ".\"\n";
        return rtrim(trim($m[1]), ',') . '.';
    }, $c);

    // D: whole writer-musing <p> paragraphs (tempered: never crosses </p>)
    $D = [
        '~<p>\s*Got it, let(?:&#8217;|\x{2019}|\x27)s tackle this\.(?:(?!</p>)[\s\S]){0,420}?specific stock examples\.\s*</p>~iu' => 'D1',
        '~<p>\s*Wait let(?:&#8217;|\x{2019}|\x27)s check word count(?:(?!</p>)[\s\S]){0,520}?headings are correct\.\s*</p>~iu' => 'D2',
        '~<p>\s*Wait let(?:&#8217;|\x{2019}|\x27)s adjust the case study(?:(?!</p>)[\s\S]){0,420}?full thing now,?\s*</p>~iu' => 'D3',
    ];
    foreach ($D as $pat => $tag) {
        $c = preg_replace_callback($pat, function ($m) use ($pid, $tag) {
            echo "  #$pid $tag: del musing paragraph \"" . substr(preg_replace('~\s+~', ' ', strip_tags($m[0])), 0, 80) . "...\"\n";
            return '';
        }, $c);
    }

    // E1: narration word before real fact
    $c = preg_replace('~\bWait they use AI to scrape~i', 'They use AI to scrape', $c);

    // E3: whole "Got it, let's ..." writer-musing paragraphs (prefix-anchored +
    // narration-marker condition so real prose can never match) ----
    $MUSE_MARK = '~the previous|the user wants|I need to|the H1|the topic is|the last (?:part|section)|(?:\d[\d,+]*)?\+? word (?:guide|article|piece|post|breakdown)|(?:&quot;|&#039;){4,}|First, the~iu';
    $c = preg_replace_callback('~<p>\s*[^<]{0,24}?Got it, let(?:(?!</p>)[\s\S])*?</p>~iu', function ($m) use ($pid, $MUSE_MARK) {
        $text = strip_tags($m[0]);
        if (!preg_match($MUSE_MARK, $text)) return $m[0];
        echo "  #$pid E3: del musing paragraph \"" . substr(preg_replace('~\s+~', ' ', $text), 0, 80) . "...\"\n";
        return '';
    }, $c);

    // E4: narration appended inside a heading -> truncate at "Got it, let" ----
    $c = preg_replace_callback('~' . $openTag . '(.*?)</h\1>~is', function ($m) use ($pid) {
        $pos = strpos($m[3], 'Got it, let');
        if ($pos === false) return $m[0];
        $head = trim(preg_replace('~\s+~', ' ', strip_tags(substr($m[3], 0, $pos))), " \t\n\r\0\x0B`*_#,;:");
        if ($head === '') {
            echo "  #$pid E4: del heading (all narration)\n";
            return '';
        }
        echo "  #$pid E4: heading -> \"" . substr($head, 0, 56) . "\" (narration tail dropped)\n";
        // NOTE: no htmlspecialchars — strip_tags leaves existing entities (’) intact;
        // encoding again would double-encode them.
        return '<h' . $m[1] . ($m[2] ?? '') . '>' . $head . '</h' . $m[1] . '>';
    }, $c);

    // E5: narration runs in LOOSE text ("Got it, let's ..." + following meta sentences),
    // pre/code masked first so code listings can never match; run bounded at block-tag
    // boundaries so it can never eat structure. ----
    if (preg_match('~\bGot it, let(?:&#039;|&#8217;|\x27|\x{2019})?s?\s+(?:tackle|start|write|draft)~iu', $c)) {
        $masked = [];
        $n = 0;
        $m2 = preg_replace_callback('~<pre\b.*?</pre>|<code\b.*?</code>~is', function ($mm) use (&$masked, &$n) {
            $k = "\x00" . $n++ . "\x00";
            $masked[$k] = $mm[0];
            return $k;
        }, $c);
        $META = '~(?:\bthe user\b|previous (?:content|section|part|paragraph|bit|chunk|guide|post|output|piece)|the last (?:part|section|chunk|bit|paragraph|guide|post|word)|cut off|\bthe prompt\b|word (?:count|limit|guide|article|piece|post|breakdown)|in markdown|as markdown|the topic|the tone|the title|the H1|the H2|I need to|I should (?:write|use|make|add|create|structure|draft|keep)|Let me (?:write|use|make|add|create|structure|draft|check|adjust|see|start)|Maybe (?:I|we|start|use|make|add|just|keep|say|mention|try)|\bthe draft\b|\bthe outline\b|So,? (?:the|I|we|let)|Now (?:the|I|we|let\b|user)|Okay,?\s+(?:the|I|we|let)|Let\W{0,3}s (?:write|do|draft|say|add|create|start|roughly))~iu';
        if (preg_match_all('~\bGot it, let(?:&#039;|&#8217;|\x27|\x{2019})?s?\s+(?:tackle|start|write|draft)~iu', $m2, $hits, PREG_OFFSET_CAPTURE)) {
            foreach (array_reverse($hits[0]) as $hit) {
                $pos = $hit[1];
                $tail = substr($m2, $pos, 2600);
                if (preg_match('~<(?:/?(?:p|div|table|tr|td|th|li|ul|ol|h[1-6]|blockquote|pre|br)\b)~i', $tail, $bm, PREG_OFFSET_CAPTURE) && $bm[0][1] > 0) {
                    $tail = substr($tail, 0, $bm[0][1]);
                }
                $capped = (strlen($tail) >= 2600);
                $parts = preg_split('~(?<=[.!?])\s+~u', $tail, -1, PREG_SPLIT_OFFSET_CAPTURE);
                $sig = preg_match($META, substr($parts[0][0], 24)) || (isset($parts[1]) && preg_match($META, $parts[1][0]));
                if (!$sig) continue;
                $delTo = 0;
                $last = count($parts) - 1;
                foreach ($parts as $i => $p) {
                    if ($capped && $i === $last) break;
                    if ($i === 0 || preg_match($META, $p[0])) {
                        $delTo = $p[1] + strlen($p[0]);
                    } else break;
                }
                if ($delTo <= 0) continue;
                $start = $pos;
                $len = $delTo;
                if ($start > 0 && $m2[$start - 1] === ' ') { $start--; $len++; }
                while ($start + $len < strlen($m2) && ($m2[$start + $len] === ' ' || $m2[$start + $len] === "\n")) $len++;
                echo "  #$pid E5: del narration run (" . $len . " b) \"" . substr(preg_replace('~\s+~', ' ', strip_tags(substr($m2, $start, min(90, $len)))), 0, 80) . "...\"\n";
                $m2 = substr_replace($m2, '', $start, $len);
            }
        }
        $c = strtr($m2, $masked);
    }

    // E2: close dangling <pre>/<code> before widget divs or content end
    for ($i = 0; $i < 4; $i++) {
        $new = preg_replace_callback('~(<pre\b[^>]*>(?:(?!</pre>)[\s\S])*?)(?=<div class="(?:related-articles|author-bio)|$)~i', function ($m) use ($pid) {
            $hasCode = preg_match('~<code\b~i', $m[1]) && !preg_match('~</code>~i', $m[1]);
            $close = $hasCode ? '</code></pre>' : '</pre>';
            echo "  #$pid E2: close dangling pre (code=" . ($hasCode ? 'y' : 'n') . ") after \"" . substr(preg_replace('~\s+~', ' ', strip_tags(substr($m[1], -60))), -40) . "\"\n";
            return $m[1] . $close;
        }, $c);
        if ($new === null || $new === $c) break; // compile-fail guard: never propagate null
        $c = $new;
    }

    if ($c !== $orig) {
        echo "  #$pid " . ($apply ? "SAVED" : "would save") . "\n";
        if ($apply) {
            wp_update_post(['ID' => $pid, 'post_content' => $c]);
            $md = get_post_meta($pid, '_yoast_wpseo_metadesc', true);
            if ($md) update_post_meta($pid, '_yoast_wpseo_metadesc', $md);
        }
    }
    $proj[$pid] = $c;
}

echo "\n--- verify (projected state) ---\n";
foreach ($ids as $pid) {
    $c = $proj[$pid] ?? get_post($pid)->post_content;
    $po = preg_match_all('~<pre\b[^>]*>~i', $c);
    $pc = preg_match_all('~</pre>~i', $c);
    if ($po !== $pc) echo "  #$pid pre-balance $po/$pc\n";
    if (preg_match('~<pre\b[^>]*>(?:(?!</pre>).)*?<h2\b~is', $c)) echo "  #$pid h2_in_pre FLAG\n";
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $c);
    if (preg_match('~.{0,50}\b(?:Wait (?:no|the|that|maybe|let)|I need to structure|Let\W{0,3}s do roughly|Got it, let).{0,80}~isu', $prose, $m)) {
        echo "  #$pid NARR: " . substr(preg_replace('~\s+~', ' ', $m[0]), 0, 140) . "\n";
    }
}
echo $apply ? "\nAPPLIED.\n" : "\nDRY-RUN ONLY — re-run with --apply to write.\n";

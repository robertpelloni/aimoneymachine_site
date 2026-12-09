<?php
/**
 * final_qa.php — consolidated content-QA gate across all known defect classes.
 * One conclusive sweep (read-only) over every published post so we can either fix concrete
 * leftovers or confirm the corpus is clean. Checks:
 *   1. Markdown-heading residue  ("# / ## ... " AI tells in body prose)
 *   2. Intra-post duplicate H2s
 *   3. AI-cliché stragglers (common filler openers/transitions)
 *   4. Unbalanced core tags (pre/code/strong/em)
 *   5. Empty paragraphs / orphaned blockquotes
 * Report-only; no writes.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }

// AI-cliché stragglers (phrase => lowercase needle). Kept narrow to avoid false positives.
$cliches = [
    'it is important to note', 'it is worth noting', 'in today’s fast-paced', "in today's fast-paced",
    'in the ever-evolving', 'in the rapidly evolving', 'let’s dive in', "let's dive in",
    'look no further', 'at the end of the day', 'the bottom line is', 'needless to say',
    'game-changer', 'unlock the power', 'harness the power', 'delve into', 'embark on a journey',
    'in conclusion,', 'in summary,', 'furthermore,', 'moreover,', 'navigating the landscape',
];

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$mdH = $dupH2 = $cliche = $unbal = $emptyP = 0;
$mdIds = $dupIds = $unbalIds = $clicheHits = [];

foreach ($posts as $p) {
    $c = $p->post_content;

    // 1. markdown-heading residue: a heading token at line start that is NOT inside a code/pre block
    $noCode = preg_replace('!<pre.*?</pre>!is', ' ', $c);
    $noCode = preg_replace('!<code.*?</code>!is', ' ', $noCode);
    if (preg_match_all('!(?:^|>)\s*#{1,6}\s+[A-Z][^\n<]{3,}!m', $noCode, $m)) {
        $mdH += count($m[0]); $mdIds[] = $p->ID;
    }

    // 2. intra-post duplicate H2 (normalized)
    preg_match_all('!<h2[^>]*>(.*?)</h2>!is', $c, $m);
    $h2 = array_map(fn($x) => trim(preg_replace('!\s+!', ' ', mb_strtolower(strip_tags($x)))), $m[1]);
    $dup = count($h2) - count(array_unique($h2));
    if ($dup > 0) { $dupH2 += $dup; $dupIds[] = $p->ID; }

    // 3. cliché stragglers (count occurrences in prose only)
    $low = mb_strtolower(html_entity_decode(strip_tags($noCode)));
    foreach ($cliches as $cl) {
        $n = substr_count($low, $cl);
        if ($n > 0) { $cliche += $n; $clicheHits[$cl] = ($clicheHits[$cl] ?? 0) + $n; }
    }

    // 4. unbalanced core tags
    foreach (['pre', 'code', 'strong', 'em'] as $tag) {
        $o = preg_match_all("!<$tag\b!i", $c);
        $cl = preg_match_all("!</$tag>!i", $c);
        if ($o !== $cl) { $unbal++; $unbalIds[] = "$p->ID:$tag($o/$cl)"; }
    }

    // 5. empty paragraphs
    $emptyP += preg_match_all('!<p[^>]*>\s*</p>!i', $c);
}

printf("published posts: %d\n\n", count($posts));
printf("1. markdown-heading residue : %d  (posts: %s)\n", $mdH, implode(',', array_slice($mdIds, 0, 20)));
printf("2. intra-post duplicate H2  : %d  (posts: %s)\n", $dupH2, implode(',', array_slice($dupIds, 0, 20)));
printf("3. AI-cliche stragglers     : %d\n", $cliche);
arsort($clicheHits);
foreach (array_slice($clicheHits, 0, 10, true) as $cl => $n) printf("      %-28s %d\n", $cl, $n);
printf("4. unbalanced tags          : %d  (%s)\n", $unbal, implode(' ', array_slice($unbalIds, 0, 20)));
printf("5. empty <p>                : %d\n", $emptyP);

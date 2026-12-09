<?php
/**
 * verify_stubs.php — RELIABLE thin-post check (fixes the buggy bodyWords() div-strip).
 * The earlier unpublish_stubs bodyWords() used a non-greedy div regex that over-matched nested
 * divs and swallowed real content (reported a 3000-word post as "14 words"). Here we count the
 * FULL strip_tags word count (no fragile div math) + show a content fingerprint so a "stub" is
 * confirmed as genuinely empty before any unpublish. Read-only; no writes.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }

foreach ([4563, 2811, 2787, 1853, 1455, 5329] as $pid) {
    $c = get_post($pid)->post_content;
    $full = str_word_count(html_entity_decode(strip_tags($c)));
    // rough "real prose" words: strip author-bio + disclosure using a LINE-based cut (safe: these
    // boilerplate blocks are contiguous), then count. Not the fragile nested-div regex.
    $lines = preg_split("!\n!", $c);
    $kept = [];
    foreach ($lines as $ln) {
        if (preg_match('!author-bio|background:\s*#1a1a2e|AI Money Machine Research Team|Disclosure:|affiliate links!', $ln)) continue;
        $kept[] = $ln;
    }
    $prose = str_word_count(html_entity_decode(strip_tags(implode("\n", $kept))));
    $fp = substr(preg_replace('!\s+!', ' ', html_entity_decode(strip_tags($c))), 0, 90);
    printf("#%-5d full=%-5d prose=%-5d  %s\n", $pid, $full, $prose, $fp);
}

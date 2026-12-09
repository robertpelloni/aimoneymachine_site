<?php
/**
 * unpublish_stubs.php — retire published posts that carry no real body content (v2.0.61).
 * A published page whose body is only empty headings + the author-bio/disclosure boilerplate
 * (no substantive paragraphs) is a thin-content / scaled-content negative for AdSense. Rather
 * than delete (policy: non-destructive), set post_status to 'draft' so it leaves the public
 * index + sitemap but remains restorable. Scans for body-word-count below a threshold first.
 * Dry-run default; --apply to write. Metadesc untouched (drafts aren't indexed).
 */
if (php_sapi_name() !== 'cli') { die("CLI only\n"); }
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }
$apply = in_array('--apply', $argv ?? [], true);
echo $apply ? "MODE: APPLY\n" : "MODE: DRY-RUN (no writes)\n";

// measure "real body" words. The prior nested-div regex over-matched and swallowed real content
// (reported a 13k-word post as "14 words"). Use a LINE-based cut instead: drop only the contiguous
// boilerplate lines (author-bio / disclosure), count the rest. Verified reliable (verify_stubs.php).
function bodyWords($c) {
    $lines = preg_split('!\n!', $c);
    $kept = [];
    foreach ($lines as $ln) {
        if (preg_match('!author-bio|background:\s*#1a1a2e|AI Money Machine Research Team|Disclosure:|affiliate links!', $ln)) continue;
        $kept[] = $ln;
    }
    return str_word_count(html_entity_decode(strip_tags(implode("\n", $kept))));
}

$ids = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids']);
echo "\npublished posts scanned: " . count($ids) . "\n";
$stubs = [];
foreach ($ids as $pid) {
    $c = get_post($pid)->post_content;
    $bw = bodyWords($c);
    if ($bw < 120) {
        $stubs[] = $pid;
        printf("  STUB #%-5d body-words=%-4d title=%s\n", $pid, $bw, (get_post($pid)->post_title ?? ''));
    }
}
echo "\nstubs (<120 body words): " . count($stubs) . "\n";
if ($apply) {
    foreach ($stubs as $pid) {
        wp_update_post(['ID' => $pid, 'post_status' => 'draft']);
        echo "  #$pid -> draft (unpublished)\n";
    }
    echo "\nAPPLIED: " . count($stubs) . " stub(s) unpublished to draft.\n";
} else {
    echo "DRY-RUN ONLY — re-run with --apply to unpublish these to draft.\n";
}

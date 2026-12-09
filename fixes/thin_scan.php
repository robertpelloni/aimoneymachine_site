<?php
/**
 * thin_scan.php — content-quality scan for the rewrite scope (v2.0.61 scoping).
 * Reports per-post word count + generic-AI-phrase load, and summarizes how many posts are
 * thin (<500w) or formulaic (>=4 generic filler phrases). Read-only analysis; feeds the
 * prioritized rewrite-target decision. No writes.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }

$generic = [
    'in today', 'it is important to note', 'it\'s important to note', "let's dive in", 'let us dive in',
    'the world of', 'game-changer', 'game changer', 'unlock the power', 'delve into', 'in the realm of',
    'navigate the landscape', 'cutting-edge', 'revolutioniz', 'seamless', 'robust solution', 'elevate your',
    'transform your', 'harness the power', 'leverage the power', 'look no further', 'the bottom line',
    'in conclusion', 'final thoughts', 'wrapping up', 'as we have seen', 'whether you re a', 'if you re a',
    'it\'s worth noting', 'it is worth noting', 'when it comes to', 'in the ever-evolving', 'ever-evolving landscape',
];
$ids = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids']);
$rows = [];
foreach ($ids as $pid) {
    $c = get_post($pid)->post_content;
    $txt = html_entity_decode(strip_tags($c));
    $w = str_word_count($txt);
    $gl = 0;
    foreach ($generic as $g) { $gl += preg_match_all('!' . preg_quote($g, '!') . '!i', $txt); }
    $rows[] = [$pid, $w, $gl];
}
echo '=== THINTEST posts (word count) ===' . "\n";
$byw = $rows; usort($byw, fn($a, $b) => $a[1] <=> $b[1]);
foreach (array_slice($byw, 0, 12) as $r) printf("  #%-5d %5d words  generic:%d\n", $r[0], $r[1], $r[2]);
echo "\n=== MOST generic-phrase-heavy (formulaic) ===\n";
$byg = $rows; usort($byg, fn($a, $b) => $b[2] <=> $a[2]);
foreach (array_slice($byg, 0, 12) as $r) printf("  #%-5d %5d words  generic:%d\n", $r[0], $r[1], $r[2]);
$thin = 0; $form = 0;
foreach ($rows as $r) { if ($r[1] < 500) $thin++; if ($r[2] >= 4) $form++; }
echo "\ntotal: " . count($rows) . "  thin(<500w): $thin  formulaic(>=4 generic): $form\n";
$wc = array_column($rows, 1); sort($wc);
echo 'word-count: min=' . $wc[0] . ' median=' . $wc[(int)(count($wc) / 2)] . ' max=' . $wc[count($wc) - 1] . "\n";

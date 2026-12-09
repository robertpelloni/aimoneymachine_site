<?php
/**
 * scaffold_scan.php — find posts still containing leaked AI WRITING-SCAFFOLD (planning outlines).
 * Signature: the LLM's planning notes embedded in published content — "h3 ..." section-plan bullets
 * plus internal directives like "Avoid unsupported claims", "Data illustrative", "Could use <p>".
 * These are not article prose. Read-only; reports post IDs + marker counts so we can triage the class.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }

// strong scaffold-only phrases (won't appear in real article prose)
$markers = [
    'avoid unsupported', 'data illustrative', 'use realistic small business',
    'could use <p>', 'better use <ul>', 'don’t use llm to parse', "don't use llm to parse",
    'keep general. model runtime', 'not universal. existing workstation',
    'e.g. 3,000 support', 'exact match, schema validity',
];
// the "- h3 " plan-bullet pattern is a strong structural tell too
$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$flag = [];
foreach ($posts as $p) {
    $c = $p->post_content;
    $hits = 0;
    foreach ($markers as $m) $hits += substr_count(mb_strtolower($c), $m);
    $h3plan = preg_match_all('!(?:^|>|\s)-\s*h3\s!i', $c);   // "- h3 " plan bullets
    if ($hits > 0 || $h3plan >= 3) {
        $flag[] = [$p->ID, $hits, $h3plan];
    }
}
usort($flag, fn($a, $b) => ($b[1] + $b[2]) - ($a[1] + $a[2]));
printf("published posts: %d  |  posts with leaked-scaffold signature: %d\n\n", count($posts), count($flag));
foreach ($flag as $f) printf("#%-5d marker-phrases=%d  h3-plan-bullets=%d\n", $f[0], $f[1], $f[2]);

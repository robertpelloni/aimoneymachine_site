<?php
/**
 * Final calibration contexts before surgical_repair v2:
 *   A) #1884 "Then next section: h2 “Step 2:" — does a closing ”
 *      + title follow? (rewrite to <h3> or plain delete)
 *   B) #1884 "Then, next section: h2 “Step 4:" — same.
 *   C) #7 blob tail after "Wait the previous section" — where does real
 *      content resume (a tag boundary?) so extension is safe.
 *   D) #5482 blob tail after '"In the previous section' — same.
 *   E) #5247 / #1766 section openers for the 4 bad retitles, so T1
 *      qualifiers can be derived from each section's own words.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
}

function show(string $c, string $needle, int $pre = 260, int $post = 560): void {
    if (!str_contains($c, $needle)) { echo "  [NOT FOUND: \"$needle\"]\n"; return; }
    $pos = strpos($c, $needle);
    echo "  --- @ $pos ---\n";
    echo '  BEFORE: ' . str_replace("\n", '\n', substr($c, max(0, $pos - $pre), $pre)) . "\n";
    echo '  AFTER:  ' . str_replace("\n", '\n', substr($c, $pos + strlen($needle), $post)) . "\n";
}

echo "=== A/B) #1884 STEP-2 / STEP-4 MARKUP FORMS ===\n";
$c = get_post(1884)->post_content;
show($c, 'Then next section: h2 “Step 2:');
show($c, 'Then, next section: h2 “Step 4:');
show($c, 'Then show the sample output from the AI, right? Like day 1: morning:');

echo "\n=== C) #7 BLOB TAIL ===\n";
$c = get_post(7)->post_content;
show($c, 'Wait the previous section');

echo "\n=== D) #5482 BLOB TAIL ===\n";
$c = get_post(5482)->post_content;
show($c, 'This is a perfect segue');

echo "\n=== E) RETITLE SECTION OPENERS ===\n";
foreach ([5247, 1766] as $id) {
    $c = get_post($id)->post_content;
    echo "  ## #$id ##\n";
    $needles = ($id === 5247)
        ? ['Conclusion: The Augmented Agency Model: three-stage loop',
           'Advanced Tactics: Multi-Agent Workflows: multi-agent workflows',
           'Training the AI: Building Your Proprietary Knowledge Base: proprietary knowledge bases']
        : ['Wrapping Up: Creating an AI personal assistant is'];
    foreach ($needles as $n) {
        echo "  TITLE: \"$n\"\n";
        show($c, $n, 60, 360);
    }
}

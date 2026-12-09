<?php
/**
 * Edge-case context for the 4 ambiguous S1 phrases before finalizing the
 * repair: each is either LLM scaffolding (delete) or a real reader-facing
 * instruction / topic label (keep or convert). Raw offsets, no squashing.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
}

$targets = [
    1884 => 'Then, mention that you can ask it to adjust:',
    5134 => 'Then add your desired changes:',
    237  => 'Then next, Generative Adversarial Networks (GANs):',
    172  => 'Then add more to the implementation roadmap: step 0:',
];

foreach ($targets as $id => $needle) {
    $c = get_post($id)->post_content;
    echo "\n########## #$id \"" . get_post($id)->post_title . "\" ##########\n";
    if (!str_contains($c, $needle)) { echo "  [NOT FOUND]\n"; continue; }
    $pos = strpos($c, $needle);
    echo "  --- @ $pos ---\n";
    echo '  BEFORE: ' . str_replace("\n", '\n', substr($c, max(0, $pos - 380), 380)) . "\n";
    echo '  AFTER:  ' . str_replace("\n", '\n', substr($c, $pos + strlen($needle), 520)) . "\n";
}

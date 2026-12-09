<?php
/**
 * Ground-truth context for the 12 candidate lines from damage_census (class 1).
 * For each candidate: print the surrounding raw pre-block region so the call
 * is evidence-based — code-comment line (restore "# " prefix) vs legitimate
 * HTML sample markup (restore escaped <h2>) vs article-outline text (leave).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
}

$cands = [
    5374 => ['Discovering Emerging Trends Before They Explode'],
    4564 => ['The Data Model'],
    2575 => ['Evaluate on test set', 'Memory-Based Collaborative Filtering'],
    2221 => ['Scaling Your AI Sentiment Analysis Architecture', 'Decoupling with Queues and Batch Processing',
             'The Challenge of Domain-Specific Jargon', 'Handling Multilingual Social Media Data'],
    1784 => ['Prepare text prompts', 'Encode text', 'Load an image and encode', 'Compute similarity'],
];

foreach ($cands as $id => $lines) {
    $c = get_post($id)->post_content;
    echo "\n########## #$id ##########\n";
    foreach ($lines as $needle) {
        // find the raw occurrence (post-unwrap it sits as bare text in pre);
        // str_contains gate keeps strpos safe against a 0-offset match.
        if (!str_contains($c, $needle)) { echo "  [NOT FOUND in raw: \"$needle\"]\n"; continue; }
        $pos = strpos($c, $needle);
        echo "  --- \"$needle\" (raw context, 260 chars) ---\n";
        echo '  ' . str_replace("\n", '\n', substr($c, max(0, $pos - 130), 260)) . "\n";
    }
}

<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== INSPECT POST 5249 CORRUPTION ===\n\n";

// Post 5249 is the one known exception the bulk markdown->HTML conversion
// couldn't fix. Diagnose the exact corruption pattern before rewriting.

$p = $w->get_row("SELECT ID, post_title, post_status, post_name, post_content FROM {$w->posts} WHERE ID = 5249");
if (!$p) {
    echo "Post 5249 not found.\n";
    exit;
}

echo "Title: {$p->post_title}\n";
echo "Status: {$p->post_status}\n";
echo "Slug: {$p->post_name}\n";
echo "Content length: " . strlen($p->post_content) . " bytes\n\n";

echo "=== FIRST 800 CHARS ===\n";
echo substr($p->post_content, 0, 800) . "\n\n";

echo "=== LAST 400 CHARS ===\n";
echo substr($p->post_content, -400) . "\n\n";

echo "=== CORRUPTION PATTERN COUNTS ===\n";
$patterns = [
    'raw markdown heading (line starts with # )' => '/^\s*#{1,6} /m',
    'markdown code fence' => '/```/',
    'unclosed <div> count vs </div>' => 'div',
    'LLM thinking leak (Thinking.)' => '/Thinking\.\s*\d*\./i',
    'model continuation marker' => '/\[Continued with Model/',
    'raw CSS (:root{)' => '/:root\{/',
    'HTML entity garbage (‘ etc)' => '/̵[67];/',
    'literal backslash-n' => '/\\\\n/',
    'unescaped < characters' => '/<[^a-zA-Z\/!]/',
];
foreach ($patterns as $name => $pat) {
    if ($pat === 'div') {
        $open = preg_match_all('/<div\b/i', $p->post_content);
        $close = preg_match_all('/<\/div>/i', $p->post_content);
        echo "  <div> balance: open=$open close=$close " . ($open !== $close ? 'UNBALANCED' : 'ok') . "\n";
        continue;
    }
    $n = preg_match_all($pat, $p->post_content);
    echo "  $name: $n\n";
}

// Check what other posts look like for comparison (a healthy post)
$sample = $w->get_var("SELECT post_content FROM {$w->posts} WHERE post_status='publish' AND post_type='post' AND ID <> 5249 AND LENGTH(post_content) > 3000 LIMIT 1");
echo "\n=== HEALTHY POST SAMPLE (first 300 chars) ===\n";
echo substr(strip_tags($sample), 0, 300) . "\n";

<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

echo "=== REMOVE DUPLICATE Article SCHEMA FROM advanced-optimizer.php ===\n\n";

// Why: a post rendered FOUR Article JSON-LD nodes (Yoast graph, eeat-schema,
// functions.php injection, and this add_article_schema() content filter).
// Conflicting duplicate structured data suppresses Google rich results.
// Yoast's graph node is the most complete, so it stays as the single emitter.
// This change removes ONLY the add_article_schema function + its hook; the
// reading-time and other optimizer features below it are preserved.

$fp = ABSPATH . 'wp-content/mu-plugins/advanced-optimizer.php';
$src = file_get_contents($fp);

// Remove the function block: from the comment banner above
// "function add_article_schema" through its add_filter line.
$start = strpos($src, '// Add schema markup for articles');
$end   = strpos($src, "add_filter('the_content', 'add_article_schema');");
if ($start === false || $end === false) {
    echo "  markers not found — file already clean or structure changed.\n";
    echo "  start=" . var_export($start, true) . " end=" . var_export($end, true) . "\n";
    exit(1);
}

// Cut through the end of the add_filter line (include trailing newline).
$end += strlen("add_filter('the_content', 'add_article_schema');");
while (isset($src[$end]) && ($src[$end] === "\n" || $src[$end] === "\r")) {
    $end++;
}

$replacement = "// [AI Money Machine] add_article_schema() removed 2026-12-08 — it\n"
             . "// duplicated Yoast's Article JSON-LD node (4x duplicate schema on\n"
             . "// every post suppressed rich results). Yoast is the single emitter now.\n";

$src = substr_replace($src, $replacement, $start, $end - $start);
file_put_contents($fp, $src);
echo "  add_article_schema() removed (reading-time and other features kept)\n";

// Fix the stale logo.png reference if it survives anywhere in mu-plugins.
$logo_bad = '/wp-content/uploads/logo.png';
$logo_good = '/wp-content/uploads/logo.svg';
foreach (glob(ABSPATH . 'wp-content/mu-plugins/*.php') as $m) {
    $c = file_get_contents($m);
    if (strpos($c, $logo_bad) !== false) {
        file_put_contents($m, str_replace($logo_bad, $logo_good, $c));
        echo "  logo ref fixed in " . basename($m) . "\n";
    }
}

exec('php -l ' . escapeshellarg($fp) . ' 2>&1', $out, $rc);
echo '  syntax: ' . implode("\n", $out) . "\n";

<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== NORMALIZE INTERNAL LINK TRAILING SLASHES ===\n\n";
echo "Permalink structure: " . get_option('permalink_structure') . " (no trailing slash)\n\n";

// Canonical form has NO trailing slash. Links ending in / cause a 301 hop.
// Only fix same-site internal post links (slug-like paths), not /go/,
// not external, not file URLs (.pdf/.png etc), not pure dirs like / or /blog/.
$posts = $w->get_results("SELECT ID, post_content FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post'");
$total = 0;

foreach ($posts as $p) {
    $orig = $p->post_content;
    $new = preg_replace_callback(
        '~href="(https?://aimoneymachine\.site)?(/[^"]*?)/"~',
        function ($m) {
            $path = $m[2];
            // Leave real directories & files alone
            if ($path === '' ) return $m[0];           // root "/"
            if (preg_match('~\.[a-z0-9]+$~i', $path)) return $m[0]; // files
            if (strpos($path, '/go/') === 0) return $m[0];
            if (strpos($path, '/wp-') === 0) return $m[0];
            if (strpos($path, '/feed') === 0) return $m[0];
            if (preg_match('~^/(blog|category|tag|page|author|about|contact|privacy-policy|terms|disclaimer|earnings-disclaimer|affiliate-disclosure|ai-tools|start-here|news|resources|shop|cart|checkout|my-account)$~', $path)) return $m[0];
            // Post-like path: strip trailing slash
            $prefix = isset($m[1]) ? $m[1] : '';
            return 'href="' . $prefix . $path . '"';
        },
        $orig
    );
    if ($new !== null && $new !== $orig) {
        $w->update($w->posts, ['post_content' => $new], ['ID' => $p->ID]);
        $total++;
    }
}

echo "Posts normalized: $total\n\n";

// Verify: count remaining trailing-slash post links
$posts = $w->get_results("SELECT ID, post_content FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post'");
$remaining = 0;
foreach ($posts as $p) {
    preg_match_all('~href="(/[^"]*?)/"~', $p->post_content, $m);
    if (empty($m[1])) continue;
    foreach ($m[1] as $path) {
        if ($path === '' || preg_match('~\.[a-z0-9]+$~i', $path)) continue;
        if (strpos($path, '/go/') === 0 || strpos($path, '/wp-') === 0 || strpos($path, '/feed') === 0) continue;
        if (preg_match('~^/(blog|category|tag|page|author|about|contact|privacy-policy|terms|disclaimer|earnings-disclaimer|affiliate-disclosure|ai-tools|start-here|news|resources|shop|cart|checkout|my-account)$~', $path)) continue;
        $remaining++;
    }
}
echo "Remaining trailing-slash post links: $remaining\n";

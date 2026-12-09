<?php
/**
 * R4 provenance check + retitle verification.
 * (1) pre-tag balance in the R4 posts: if <pre and </pre> counts match, the
 *     A-rule could NOT have touched prose there (regex spans are bounded),
 *     so the "Then ..." lines were always bare -> rewrite as prose (directive
 *     leakage), not heading restore.
 * (2) verify the awkward v2.0.55 retitles (#5247, #1766) got class-C fixes.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
}

echo "=== (1) PRE-BALANCE IN R4 POSTS ===\n";
foreach ([1555, 237, 7] as $id) {
    $c = get_post($id)->post_content;
    $open = preg_match_all('~<pre\b~i', $c);
    $close = preg_match_all('~</pre>~i', $c);
    printf("  #%d: pre-open=%d pre-close=%d %s\n", $id, $open, $close,
        $open === $close ? 'BALANCED (A-rule bounded -> lines were always bare)' : '*** UNBALANCED (regex over-match possible!) ***');
}

echo "\n=== (2) RETITLE VERIFICATION (#5247, #1766) ===\n";
foreach ([5247, 1766] as $id) {
    $c = get_post($id)->post_content;
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $c, $m)) {
        echo "  #$id H2 titles:\n";
        foreach ($m[1] as $t) echo '      - ' . trim(preg_replace('~\s+~', ' ', html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) . "\n";
    }
    $md = get_post_meta($id, '_yoast_wpseo_metadesc', true);
    echo '      metadesc: ' . ($md ? 'OK (' . strlen($md) . ' chars)' : '*** MISSING ***') . "\n";
}

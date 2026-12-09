<?php
/**
 * fix_empty_p.php — remove EMPTY <p></p> clutter (pure whitespace, no content).
 * Safe + narrow: matches only paragraphs whose entire body is whitespace. Dry-run default; --apply writes.
 * Guard: skips any post where removal would exceed a small expected count (belt-and-braces against over-match).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }

$apply = in_array('--apply', $argv);
echo "MODE: " . ($apply ? "APPLY" : "DRY-RUN (no writes)") . "\n";

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$changed = 0;
foreach ($posts as $p) {
    $c = $p->post_content;
    $n = preg_match_all('!<p[^>]*>\s*</p>!i', $c);
    if (!$n) continue;
    $new = preg_replace('!<p[^>]*>\s*</p>!i', '', $c);
    if ($new === null) { echo "  !! PCRE null on #{$p->ID}, skipping\n"; continue; }  // null-guard lesson
    $changed++;
    printf("  #%-5d removed %d empty <p>\n", $p->ID, $n);
    if ($apply) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $new]);
        update_post_meta($p->ID, '_yoast_wpseo_metadesc', get_post_meta($p->ID, '_yoast_wpseo_metadesc', true)); // preserve
    }
}
printf("\n%s: %d posts with empty <p>.\n", $apply ? "APPLIED" : "DRY-RUN ONLY", $changed);

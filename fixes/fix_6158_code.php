<?php
/**
 * fix_6158_code.php — stop #6158's render swallow: the leaked writing-note contains a literal
 * unescaped "<code>" ("Avoid <code> since only listed tags") with no close, so everything after it
 * renders as inline code. Escape that one literal mention so it displays as text and the swallow ends.
 *
 * NOTE: this is the urgent render fix only. #6158 still has further leaked planning/reasoning blocks
 * (e.g. the "I'll outline in detail with char estimates…" outline near char 41350) that need thorough
 * careful excision — tracked in TODO. This script does NOT attempt those (boundary surgery, deferred).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }

$apply = in_array('--apply', $argv);
echo "MODE: " . ($apply ? "APPLY" : "DRY-RUN (no writes)") . "\n\n";

$ID = 6158;
$c = get_post($ID)->post_content;

$needle = 'Avoid <code> since';
$cnt = substr_count($c, $needle);
echo "needle 'Avoid <code> since' occurrences: $cnt\n";
if ($cnt !== 1) { echo "!! not exactly 1 — aborting (no change).\n"; exit(1); }

$new = str_replace('Avoid <code> since', 'Avoid &lt;code&gt; since', $c);
echo "before: ..." . substr($c, strpos($c, $needle) - 25, 80) . "...\n";
echo "after : ..." . substr($new, strpos($new, 'Avoid &lt;code&gt; since') - 25, 85) . "...\n";

$o = preg_match_all('!<code\b!i', $new); $cl = preg_match_all('!</code>!i', $new);
printf("code open/close after fix: %d / %d\n", $o, $cl);

if ($apply) {
    wp_update_post(['ID' => $ID, 'post_content' => $new]);
    update_post_meta($ID, '_yoast_wpseo_metadesc', get_post_meta($ID, '_yoast_wpseo_metadesc', true));
    echo "APPLIED (render swallow stopped).\n";
}

<?php
// Measure the "templated structure" problem: posts whose <h2> heading skeleton
// is identical across many posts (e.g. Intro -> Benefits -> How-To -> Conclusion).
// Verbatim structural boilerplate is the strongest "scaled content abuse" signal
// for the AdSense reconsideration. Report the exact heading patterns and counts
// so the de-templating pass knows what to vary.
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
echo "published posts scanned: " . count($posts) . "\n\n";

$skeletons = [];   // heading-skeleton => [post ids]
$openers = [];     // first 6 words of body => count
foreach ($posts as $p) {
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $p->post_content, $m)) {
        $heads = array_map(function ($h) {
            $h = trim(wp_strip_all_tags($h));
            // normalize topic-specific words to reveal structural repetition:
            // keep only the first 2 words of each heading
            $words = preg_split('~\s+~', $h);
            return strtolower(implode(' ', array_slice($words, 0, 2)));
        }, $m[1]);
        $key = implode(' | ', $heads);
        $skeletons[$key][] = $p->ID;
    }
    $text = trim(wp_strip_all_tags($p->post_content));
    $first = implode(' ', array_slice(preg_split('~\s+~', $text), 0, 6));
    $openers[strtolower($first)] = ($openers[strtolower($first)] ?? 0) + 1;
}

echo "=== TOP HEADING SKELETONS (2+ posts share them) ===\n";
uasort($skeletons, fn($a, $b) => count($b) - count($a));
$shown = 0;
foreach ($skeletons as $key => $ids) {
    if (count($ids) < 2) continue;
    echo "  [" . count($ids) . " posts] $key\n";
    if (++$shown >= 15) break;
}

echo "\n=== REPEATED OPENERS (3+ posts start with same 6 words) ===\n";
arsort($openers);
foreach (array_slice($openers, 0, 12, true) as $op => $n) {
    if ($n < 3) break;
    echo "  [$n posts] \"$op...\"\n";
}

// exact-match heading counts (verbatim heading text shared across posts)
$exact = [];
foreach ($posts as $p) {
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $p->post_content, $m)) {
        foreach ($m[1] as $h) {
            $h = trim(wp_strip_all_tags($h));
            $exact[$h] = ($exact[$h] ?? 0) + 1;
        }
    }
}
echo "\n=== VERBATIM SHARED HEADING TEXTS (5+ posts) ===\n";
arsort($exact);
foreach (array_slice($exact, 0, 15, true) as $h => $n) {
    if ($n < 5) break;
    echo "  [$n posts] \"$h\"\n";
}

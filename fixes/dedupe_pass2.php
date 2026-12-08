<?php
/**
 * Dedupe pass 2 — pairwise near-dup clustering (v2.0.54).
 *
 * Pass 1 (dedupe_h2_sections.php) made family-level all-or-nothing decisions:
 * it cut only when EVERY body pair was >=70% similar. Left behind: families
 * like #5247 "Conclusion: The Augmented Agency Model" x3 with pair sims
 * [71.2%, 60.6%] — a genuine near-dup pair PLUS one distinct body.
 *
 * Correct rule: cluster bodies where sim(base, other) >= 70% (or either is a
 * stub), keep the LONGEST body per cluster, cut the rest. Distinct bodies
 * survive regardless of how many near-dup siblings the family has.
 * Also re-asserts Yoast metadesc after every wp_update_post (known wipe gotcha).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
    function wp_update_post($arr = []) { return 0; }
    function update_post_meta($post_id, $key, $value) { return true; }
    function get_post_meta($post_id, $key = '', $single = false) { return $single ? '' : []; }
}

$norm = fn($s) => strtolower(preg_replace('~\s+~', ' ', trim(wp_strip_all_tags((string) $s))));

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$stats = ['families' => 0, 'cut' => 0, 'clusters_kept' => 0, 'updated' => 0];

foreach ($posts as $p) {
    $c = $p->post_content;
    $orig = $c;

    if (!preg_match_all('~<h2[^>]*>(.*?)</h2>(.*?)(?=<h2|\z)~is', $c, $m, PREG_OFFSET_CAPTURE)) continue;

    $fam = [];
    foreach ($m[0] as $i => $segHit) {
        $heading = trim(wp_strip_all_tags($m[1][$i][0]));
        if (strlen($heading) < 4) continue;
        $fam[$heading][] = ['seg' => $segHit[0], 'bodyLen' => strlen($m[2][$i][0]), 'body' => $m[2][$i][0]];
    }

    $cuts = [];
    foreach ($fam as $heading => $segs) {
        if (count($segs) < 2) continue;
        $stats['families']++;
        // cluster: scan bodies, assign each to the first cluster whose
        // representative is >=70% similar (or stub-paired); else new cluster.
        $clusters = [];  // each: ['rep' => normalized body, 'keep' => index, 'members' => [...]]
        foreach ($segs as $k => $s) {
            $b = $norm($s['body']);
            $placed = false;
            foreach ($clusters as $ci => $cl) {
                similar_text($cl['rep'], $b, $pct);
                $isStub = $s['bodyLen'] < 50 || $segs[$cl['keep']]['bodyLen'] < 50;
                if ($pct >= 70 || $isStub) {
                    $clusters[$ci]['members'][] = $k;
                    if ($s['bodyLen'] > $segs[$cl['keep']]['bodyLen']) $clusters[$ci]['keep'] = $k;
                    $placed = true;
                    break;
                }
            }
            if (!$placed) {
                $clusters[] = ['rep' => $b, 'keep' => $k, 'members' => [$k]];
            }
        }
        foreach ($clusters as $cl) {
            $stats['clusters_kept']++;
            foreach ($cl['members'] as $k) {
                if ($k !== $cl['keep']) { $cuts[] = $segs[$k]['seg']; $stats['cut']++; }
            }
        }
        if (count($clusters) < count($segs)) {
            printf("  #%d \"%s\" x%d -> %d cluster(s), cut %d\n",
                $p->ID, substr($heading, 0, 48), count($segs), count($clusters), count($segs) - count($clusters));
        }
    }

    if ($cuts) {
        foreach ($cuts as $seg) $c = str_replace($seg, '', $c);
        $c = preg_replace('~\n{3,}~', "\n\n", $c);
    }

    if ($c !== $orig) {
        $metaDesc = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
        wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
        if ($metaDesc !== '') update_post_meta($p->ID, '_yoast_wpseo_metadesc', $metaDesc);
        $stats['updated']++;
    }
}

echo "\n=== DEDUPE PASS 2 SUMMARY ===\n";
foreach ($stats as $k => $v) echo "  $k: $v\n";

<?php
/**
 * Duplicate-h2 repair (v2.0.54 work). Full-site validation flagged 66 posts
 * with repeated exact <h2> text — the residue of chunked generation. The
 * repair is evidence-based per family:
 *   - normalized body similarity >= 70%, OR either body is a stub (<50 chars):
 *     duplicate generation artifact -> keep the LONGEST body, drop the rest.
 *   - otherwise: genuinely distinct sections sharing a heading (recaps, part
 *     markers) -> KEEP BOTH, count as 'distinct'.
 * Also re-asserts Yoast metadesc after every wp_update_post (known wipe gotcha).
 * Prints a similarity histogram + per-post cuts so the judgment is auditable.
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
$stats = ['families' => 0, 'cut' => 0, 'distinct' => 0, 'updated' => 0];
$hist = ['90-100' => 0, '70-90' => 0, '<70-distinct' => 0];

foreach ($posts as $p) {
    $c = $p->post_content;
    $orig = $c;

    // Split into (heading, body-until-next-h2) segments with offsets so cuts
    // are exact string removals, not regex rewrites of the whole document.
    if (!preg_match_all('~<h2[^>]*>(.*?)</h2>(.*?)(?=<h2|\z)~is', $c, $m, PREG_OFFSET_CAPTURE)) continue;

    $fam = [];   // normalized heading -> list of [fullSegment, offset, bodyLen]
    foreach ($m[0] as $i => $segHit) {
        $heading = trim(wp_strip_all_tags($m[1][$i][0]));
        if (strlen($heading) < 4) continue;
        $full = $segHit[0];
        $bodyLen = strlen($m[2][$i][0]);
        $fam[$heading][] = ['seg' => $full, 'off' => $segHit[1], 'bodyLen' => $bodyLen, 'body' => $m[2][$i][0]];
    }

    $cuts = [];  // exact segment strings to delete
    foreach ($fam as $heading => $segs) {
        if (count($segs) < 2) continue;
        $stats['families']++;
        $base = $norm($segs[0]['body']);
        $simList = [];
        $allDup = true;
        foreach ($segs as $k => $s) {
            if ($k === 0) continue;
            $b = $norm($s['body']);
            similar_text($base, $b, $pct);
            $simList[] = round($pct, 1);
            $isStub = $s['bodyLen'] < 50 || $segs[0]['bodyLen'] < 50;
            if ($pct < 70 && !$isStub) $allDup = false;
        }
        if ($allDup) {
            // keep longest-body occurrence, cut the others
            $keepIdx = 0;
            foreach ($segs as $k => $s) if ($s['bodyLen'] > $segs[$keepIdx]['bodyLen']) $keepIdx = $k;
            foreach ($segs as $k => $s) {
                if ($k !== $keepIdx) { $cuts[] = $s['seg']; $stats['cut']++; }
            }
            $bucket = ($simList && min($simList) >= 90) ? '90-100' : '70-90';
            $hist[$bucket]++;
        } else {
            $stats['distinct']++;
            $hist['<70-distinct']++;
        }
        printf("  #%d \"%s\" x%d sims=[%s] -> %s\n",
            $p->ID, substr($heading, 0, 48), count($segs), implode(',', $simList),
            $allDup ? 'dedup (kept longest)' : 'kept both (distinct bodies)');
    }

    if ($cuts) {
        foreach ($cuts as $seg) $c = str_replace($seg, '', $c, $cnt);
        $c = preg_replace('~\n{3,}~', "\n\n", $c);
    }

    if ($c !== $orig) {
        $metaDesc = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
        wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
        if ($metaDesc !== '') update_post_meta($p->ID, '_yoast_wpseo_metadesc', $metaDesc);
        $stats['updated']++;
    }
}

echo "\n=== DEDUPE SUMMARY ===\n";
foreach ($stats as $k => $v) echo "  $k: $v\n";
echo "  similarity histogram: 90-100%: {$hist['90-100']} | 70-90%: {$hist['70-90']} | distinct: {$hist['<70-distinct']}\n";

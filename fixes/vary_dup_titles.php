<?php
/**
 * Duplicate-H2 title variation (v2.0.55 work).
 *
 * v2.0.54's dedupe kept 146 genuinely-distinct sections that share an exact
 * <h2> title within a post (e.g. two different code walkthroughs both titled
 * "Usage Example"). The bodies differ — legitimate content — but repeated
 * exact headings are a mild template signal (Google "scaled content" review)
 * and hurt scanability. This pass varies the 2nd..Nth occurrence's TITLE ONLY.
 *
 * Meaning preservation by construction: each variant title is derived from
 * that section's OWN content — the first <strong> phrase, else the first
 * meaningful words of its first paragraph — never invented wording. Bodies
 * are byte-identical before/after (asserted at the end of each post).
 *
 * Deterministic: same input -> same output. Re-asserts Yoast metadesc after
 * every wp_update_post (the recurring wipe gotcha).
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

/**
 * Derive a short qualifier from a section body: first bolded phrase (authors
 * bold key terms), else the first ~7 words of the first non-trivial paragraph.
 * Returns '' when nothing usable — caller then falls back to a part number.
 */
function derive_qualifier(string $body): string {
    if (preg_match('~<strong>([^<]{4,60})</strong>~i', $body, $m)) {
        return trim($m[1]);
    }
    if (preg_match('~<p>\s*([^<]{20,200})~', $body, $m)) {
        $words = preg_split('~\s+~', trim($m[1]));
        return trim(implode(' ', array_slice($words, 0, 7)));
    }
    return '';
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$stats = ['families' => 0, 'retitled' => 0, 'partnum' => 0, 'updated' => 0];

foreach ($posts as $p) {
    $c = $p->post_content;
    $orig = $c;
    $bodyMd5Before = md5(preg_replace('~<h2[^>]*>.*?</h2>~is', '', $c));  // bodies-only fingerprint

    if (!preg_match_all('~<h2([^>]*)>(.*?)</h2>(.*?)(?=<h2|\z)~is', $c, $m, PREG_OFFSET_CAPTURE)) continue;

    // Group occurrences by exact heading text (order preserved via offsets).
    $fam = [];
    foreach ($m[0] as $i => $segHit) {
        $title = trim(wp_strip_all_tags($m[2][$i][0]));
        if (strlen($title) < 4) continue;
        $fam[$title][] = [
            'attr'  => $m[1][$i][0],
            'inner' => $m[2][$i][0],   // raw heading inner HTML
            'body'  => $m[3][$i][0],
            'off'   => $segHit[1],
            'len'   => strlen($segHit[0]),
        ];
    }

    $replacements = [];  // [offset, length, newFullSegment]
    foreach ($fam as $title => $occs) {
        if (count($occs) < 2) continue;
        $stats['families']++;
        for ($k = 1; $k < count($occs); $k++) {
            $occ = $occs[$k];
            $q = derive_qualifier($occ['body']);
            if ($q !== '') {
                // "Title: qualifier" — keeps the original title as the stem so
                // the section stays findable; qualifier comes from its body.
                $newTitle = $title . ': ' . preg_replace('~[.:;,]+$~', '', $q);
                $stats['retitled']++;
            } else {
                $newTitle = $title . ' (Part ' . ($k + 1) . ')';
                $stats['partnum']++;
            }
            // Replace only the heading's inner text; keep tag attributes intact.
            $newSeg = '<h2' . $occ['attr'] . '>' . htmlspecialchars($newTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</h2>';
            // Splice by absolute offset against the ORIGINAL $c (applied
            // back-to-front later so earlier offsets stay valid).
            $origHeading = '<h2' . $occ['attr'] . '>' . $occ['inner'] . '</h2>';
            $replacements[] = [$occ['off'], strlen($origHeading), $newSeg];
        }
    }

    // Apply replacements back-to-front so earlier offsets stay valid.
    usort($replacements, fn($a, $b) => $b[0] <=> $a[0]);
    foreach ($replacements as [$off, $len, $new]) {
        $c = substr_replace($c, $new, $off, $len);
    }

    if ($c !== $orig) {
        $bodyMd5After = md5(preg_replace('~<h2[^>]*>.*?</h2>~is', '', $c));
        if ($bodyMd5Before !== $bodyMd5After) {
            echo "  SKIP #$p->ID — body fingerprint changed unexpectedly (no save)\n";
            continue;
        }
        $metaDesc = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
        wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
        if ($metaDesc !== '') update_post_meta($p->ID, '_yoast_wpseo_metadesc', $metaDesc);
        $stats['updated']++;
    }
}

echo "=== TITLE VARIATION SUMMARY ===\n";
foreach ($stats as $k => $v) echo "  $k: $v\n";

<?php
/**
 * Final de-templating + residue cleanup pass. Five targeted rules, each with
 * exact-match guards so genuine prose/code is never touched:
 *
 *  1. GLYPH-ONLY PARAGRAPHS — <p> containing nothing but quote entities and/or
 *     leaked /tmp/*.html build paths (pipeline artifacts) -> delete. Prose that
 *     merely contains quotes ("return &#8220;&#8221;") is NOT matched because
 *     the whole paragraph must consist of tokens.
 *  2. <p># <strong>TITLE</strong>... residue -> <h2>TITLE</h2> (markdown H1
 *     wrapped in bold). Requires the <strong> so Python code comments that
 *     merely start with "# " inside <p> (e.g. #1320's code blocks) survive.
 *  3. <strong>## TITLE</strong> -> <h2>TITLE</h2> (markdown heading bold-wrapped).
 *  4. EMPTY "About This Topic" headings (their stub sentence was stripped in
 *     the previous pass) -> remove when directly followed by another heading.
 *  5. DE-TEMPLATING ROTATION — verbatim shared section headings rotated across
 *     conservative synonym sets, deterministic by (post ID + occurrence) so the
 *     same post always renders the same way. Variant[0] is the original text.
 *     Also fixes the truncated "...Design Weapo" heading.
 *
 * Yoast metadesc re-asserted after every wp_update_post (known wipe gotcha).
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

$rotate = [
    'Introduction' => ['Introduction', 'Getting Oriented', 'The Big Picture', 'Setting the Scene', 'Overview', 'Why This Matters'],
    'Conclusion' => ['Conclusion', 'Final Thoughts', 'Wrapping Up', 'Bringing It Together', 'The Last Word', 'Closing Thoughts'],
    'About This Topic' => ['About This Topic', 'What This Covers', 'The Scope', 'Setting the Context', 'What We Cover Here', 'Context'],
    'What You Need to Know' => ['What You Need to Know', 'The Essentials', 'Key Things to Understand', 'What Matters Here', 'Before You Dive In', 'The Core Ideas'],
    'Getting Started' => ['Getting Started', 'Where to Begin', 'First Steps', 'Laying the Groundwork', 'How to Begin', 'Starting Out'],
    'Best Practices' => ['Best Practices', 'What Works Best', 'Proven Approaches', 'Recommended Practices', 'Doing It Right', 'Sound Principles'],
    'Common Pitfalls and How to Avoid Them' => ['Common Pitfalls and How to Avoid Them', 'Mistakes to Avoid', 'Pitfalls and How to Sidestep Them', 'Where Things Go Wrong', 'Watch Out For These'],
    'The Bottom Line' => ['The Bottom Line', 'The Takeaway', 'Final Verdict', 'Brass Tacks', 'What It All Means', 'The Short Version'],
    'What You Get' => ['What You Get', 'What\'s Included', 'What You Walk Away With', 'The Payoff', 'What\'s on Offer'],
    'The Advantages' => ['The Advantages', 'Why It Works', 'The Upside', 'Key Benefits', 'Where It Shines'],
    'The Tool Matrix: Selecting Your Design Weapons' => [
        'The Tool Matrix: Selecting Your Design Weapons', 'The Tool Matrix: Picking Your Design Arsenal',
        'Your Design Tool Matrix', 'Choosing Your Design Weapons',
        'The Design Tool Matrix: Making Your Picks', 'Tool Matrix: Your Design Arsenal'],
];

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$stats = ['glyph' => 0, 'mdstrong' => 0, 'strongmd' => 0, 'about' => 0, 'rotate' => 0, 'weapo' => 0, 'updated' => 0];

foreach ($posts as $p) {
    $c = $p->post_content;
    $orig = $c;

    // 1. glyph-only paragraphs (quote entities + leaked /tmp paths, nothing else)
    $glyphTok = '(?:&#8216;|&#8221;|&#8217;|&#8220;|&#8211;|&#8212;|&lsquo;|&rsquo;|&ldquo;|&rdquo;|&#39;|&quot;|/tmp/[A-Za-z0-9_.\-/]+|\s)';
    $c = preg_replace('~<p>\s*' . $glyphTok . '+</p>~i', '', $c, -1, $n);
    $stats['glyph'] += $n;

    // 2. <p># <strong>TITLE</strong><br />sub</p> -> <h2>TITLE</h2><p>sub</p>
    $c = preg_replace('~<p>\s*#\s*<strong>(.+?)</strong>\s*(?:<br\s*/?>|\n)?\s*(.*?)</p>~s',
        '<h2>$1</h2>' . "\n" . '<p>$2</p>', $c, -1, $n);
    $stats['mdstrong'] += $n;

    // 3. <strong>## TITLE</strong> -> <h2>TITLE</h2>
    $c = preg_replace('~<strong>\s*##\s*([^<]+?)\s*</strong>~', '<h2>$1</h2>', $c, -1, $n);
    $stats['strongmd'] += $n;

    // 4. empty "About This Topic" heading directly followed by another heading
    $c = preg_replace('~<h2[^>]*>\s*About This Topic\s*</h2>\s*(?=<h[1-6])~i', '', $c, -1, $n);
    $stats['about'] += $n;

    // 5a. truncated heading fix
    $c = preg_replace('~(<h2[^>]*>[^<]*?)Design Weapo(</h2>)~', '$1Design Weapons$2', $c, -1, $n);
    $stats['weapo'] += $n;

    // 5b. rotation: exact <h2> matches only (": " variants and longer titles safe)
    foreach ($rotate as $text => $variants) {
        $occ = 0;
        $c = preg_replace_callback(
            '~<h2([^>]*)>\s*' . preg_quote($text, '~') . '\s*</h2>~',
            function ($m) use (&$occ, $p, $variants) {
                $idx = ((int) $p->ID + $occ) % count($variants);
                $occ++;
                return '<h2' . $m[1] . '>' . $variants[$idx] . '</h2>';
            },
            $c, -1, $n
        );
        $stats['rotate'] += $n;
    }

    // housekeeping: empty paragraphs and blank runs
    $c = preg_replace('~<p>\s*</p>~', '', $c);
    $c = preg_replace('~\n{3,}~', "\n\n", $c);

    if ($c !== $orig) {
        $metaDesc = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
        wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
        if ($metaDesc !== '') update_post_meta($p->ID, '_yoast_wpseo_metadesc', $metaDesc);
        $stats['updated']++;
    }
}

echo "=== FINAL CLEANUP PASS ===\n";
foreach ($stats as $k => $v) echo "  $k: $v\n";

// verification: shared-heading census + residual defects
echo "\n=== VERIFICATION: TOP SHARED HEADINGS (should be <= ~15 per phrase) ===\n";
$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$exact = []; $glyph = 0; $mdres = 0;
foreach ($posts as $p) {
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>~is', $p->post_content, $m)) {
        foreach ($m[1] as $h) {
            $t = trim(wp_strip_all_tags($h));
            $exact[$t] = ($exact[$t] ?? 0) + 1;
        }
    }
    if (preg_match('~<p>\s*' . $glyphTok . '+</p>~i', $p->post_content)) $glyph++;
    if (preg_match('~<p>\s*#\s+<strong>~', $p->post_content)) $mdres++;
}
arsort($exact);
foreach (array_slice($exact, 0, 12, true) as $t => $n) echo "  [$n] \"$t\"\n";
echo "posts with glyph paragraphs: $glyph (want 0)\n";
echo "posts with md-heading residue: $mdres (want 0)\n";

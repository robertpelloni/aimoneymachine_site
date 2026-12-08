<?php
// Sample the exact defect markup before repairing:
//   1. prompt-leak blocks (PERSONA / EPISTEMIC CONSTRAINTS / PEDAGOGICAL PROTOCOL)
//   2. byline artifact ("...Research TeamPublished june...")
//   3. markdown residue (backticks / leading #)
//   4. entity corruption (&#8221;&#8221;...)
// Print bounded context so the repair regexes can match reality.
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);

$needles = [
    'PERSONA'            => '~PERSONA~',
    'EPISTEMIC'          => '~EPISTEMIC CONSTRAINTS~',
    'PEDAGOGICAL'        => '~PEDAGOGICAL PROTOCOL~',
    'BYLINE-ARTIFACT'    => '~[A-Za-z]+Team\s*Published|Research TeamPublished|aai money machine~i',
    'MD-BACKTICK'        => '~`~',
    'MD-HEADING'         => '~(^|>)\s*#\s+[A-Z]~',
    'ENTITY-SPAM'        => '~(&#8221;|&#8216;){2,}~',
];

foreach ($needles as $label => $re) {
    echo "=== $label ===\n";
    $shown = 0;
    foreach ($posts as $p) {
        if (!preg_match($re, $p->post_content)) continue;
        preg_match($re, $p->post_content, $mm, PREG_OFFSET_CAPTURE);
        $pos = $mm[0][1];
        $ctx = substr($p->post_content, max(0, $pos - 80), 220);
        echo "  #{$p->ID} @ $pos: " . str_replace("\n", ' ', $ctx) . "\n";
        if (++$shown >= 3) break;
    }
    if ($shown === 0) echo "  (none)\n";
    echo "\n";
}

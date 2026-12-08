<?php
// Full blast-radius survey before the repair pass. Avoids false alarms by
// separating INTENTIONAL example prompts (inside <pre>/<code>) from LEAKED
// prompt structure (unescaped PERSONA/PEDAGOGICAL headings in prose).
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);

$leak = [];        // unescaped prompt-dump headings
$exampleOnly = []; // prompt text only inside pre/code
$junk = [];        // entity-spam + "This article covers" stubs
$mdhead = [];      // <p># markdown residue
$step1 = [];       // "Step 1: Leveraging AI to Map..." section copies
$step1Bodies = [];

foreach ($posts as $p) {
    $c = $p->post_content;

    // 1. prompt-dump headings OUTSIDE any <pre>/<code> block
    $stripped = preg_replace('~<(pre|code)[^>]*>.*?</\1>~is', '', $c);
    if (preg_match('~<h2[^>]*>\s*(PERSONA|EPISTEMIC CONSTRAINTS|PEDAGOGICAL PROTOCOL|TASK)\s*</h2>~i', $stripped, $m)) {
        $leak[] = "#{$p->ID} /{$p->post_name} ({$m[1]})";
    } elseif (preg_match('~PERSONA~', $c)) {
        $exampleOnly[] = "#{$p->ID}";
    }

    // 2. junk stubs: entity spam paragraph or "This article covers"
    if (preg_match('~<p>&#8216;&#8221;~', $c) || preg_match('~This article covers ~', $c)) {
        $junk[] = "#{$p->ID} \"{$p->post_title}\"";
    }

    // 3. markdown heading residue inside <p>
    if (preg_match('~<p>\s*#\s+\S~', $c, $m, PREG_OFFSET_CAPTURE)) {
        $mdhead[] = "#{$p->ID} @{$m[0][1]}";
    }

    // 4. duplicated "Step 1: Leveraging" section — capture the body after it
    if (preg_match('~Step 1: Leveraging AI to Map Your Competitive Landscape~', $c, $m, PREG_OFFSET_CAPTURE)) {
        $step1[] = "#{$p->ID}";
        $start = $m[0][1];
        $step1Bodies[$p->ID] = substr($c, $start, 400);
    }
}

echo "=== A. LEAKED PROMPT-DUMP HEADINGS (unescaped, in prose) ===\n";
echo "count: " . count($leak) . "\n";
foreach ($leak as $l) echo "  $l\n";

echo "\n=== B. PROMPT EXAMPLES INSIDE pre/code (intentional, keep) ===\n";
echo "count: " . count($exampleOnly) . " -> " . implode(', ', array_slice($exampleOnly, 0, 10)) . "\n";

echo "\n=== C. JUNK STUBS (entity-spam or 'This article covers') ===\n";
echo "count: " . count($junk) . "\n";
foreach ($junk as $j) echo "  $j\n";

echo "\n=== D. MARKDOWN <p># RESIDUE ===\n";
echo "count: " . count($mdhead) . "\n";
foreach ($mdhead as $m2) echo "  $m2\n";

echo "\n=== E. 'Step 1: Leveraging...' SECTION COPIES ===\n";
echo "count: " . count($step1) . "\n";
// are the bodies verbatim-identical across posts?
$hashes = [];
foreach ($step1Bodies as $id => $body) {
    $h = md5(preg_replace('~\s+~', ' ', trim(wp_strip_all_tags($body))));
    $hashes[$h][] = $id;
}
echo "distinct body variants: " . count($hashes) . "\n";
foreach ($hashes as $h => $ids) {
    echo "  variant x" . count($ids) . ": " . implode(',', array_slice($ids, 0, 8)) . "\n";
}

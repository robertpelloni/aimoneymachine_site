<?php
// Local analysis of the rendered post HTML: count JSON-LD blocks and identify
// which ones carry an Article node, so duplicates can be attributed to their
// emitter before consolidation.
$file = '/tmp/real.html';
if (!is_file($file)) {
    echo "Fetch the post HTML to $file first.\n";
    exit(1);
}
$html = file_get_contents($file);

preg_match_all('~<script[^>]*application/ld\+json[^>]*>(.*?)</script>~s', $html, $m);
$blocks = $m[1];
echo "Total JSON-LD blocks: " . count($blocks) . "\n\n";

foreach ($blocks as $i => $json) {
    $data = json_decode(trim($json), true);
    if ($data === null) {
        echo "Block " . ($i + 1) . ": PARSE ERROR (" . strlen($json) . " bytes)\n";
        continue;
    }
    $types = [];
    $collect = function ($node) use (&$collect, &$types) {
        if (!is_array($node)) return;
        if (isset($node['@type'])) $types[] = is_array($node['@type']) ? implode('|', $node['@type']) : $node['@type'];
        foreach ($node as $v) {
            if (is_array($v)) $collect($v);
        }
    };
    $collect($data);
    $types = array_count_values($types);
    $typeStr = implode(', ', array_map(fn($k, $v) => "$k×$v", array_keys($types), $types));
    // Attribute: Yoast uses a @graph array; my functions.php block has publisher.logo;
    // eeat-schema has wordCount.
    $attr = 'unknown';
    if (isset($data['@graph'])) $attr = 'Yoast SEO graph';
    elseif (isset($data['wordCount'])) $attr = 'eeat-schema.php';
    elseif (isset($data['image']) && is_string($data['image'])) $attr = 'functions.php (image string) / eeat';
    elseif (isset($data['@type']) && $data['@type'] === 'BreadcrumbList') $attr = 'functions.php breadcrumb';
    echo "Block " . ($i + 1) . " [$attr]: $typeStr (" . strlen($json) . " bytes)\n";
}

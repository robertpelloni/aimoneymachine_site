<?php
/**
 * Full-site post-repair validation (v2.0.53 follow-up). NOT a sample — every
 * published post is scanned for the defect classes repaired this session, so
 * the P0 cleanup can be closed with evidence:
 *   (A) reasoning-dump markers (planning/self-correction language)
 *   (B) glyph-only paragraphs (quote-entity spam + leaked /tmp/ paths)
 *   (C) markdown residue (<p># , <strong>##)
 *   (D) duplicated <h2> headings WITHIN a post (chunked-generation artifacts)
 *   (E) in-content <img> src 404s (the old featured-image class)
 *   (F) empty <p> runs / leaked build-filename strings in prose
 * Echoes per-class counts plus offending post IDs for anything nonzero.
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts($args = []) { return []; }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);

$markers = [
    // 'Self-Correction' bare is LEGIT prose (AI-agent articles use the term as
    // topic content — verified #6158/#3766/#3752/#1455). Real dump text says
    // "Self-Correction on context" / "Wait, if the previous chunk" — scoped.
    'Self-Correction on context', 'Wait, if the previous chunk', "Let's re-read", 'Chunk 3',
    "Let's write compelling", 'Word count estimation', 'Drafting the HTML',
    'Checking the word count', 'Checking the character count', 'ensure I hit',
    'previous chunk (the one the user saw)',
];
$f = ['dump' => [], 'glyph' => [], 'md' => [], 'dupH2' => [], 'imgfail' => [], 'leak' => []];

foreach ($posts as $p) {
    $c = $p->post_content;
    // (A) dump markers — must survive inside <pre>/<code> (intentional examples),
    // so only flag when a marker appears OUTSIDE any code block.
    $prose = preg_replace('~<pre\b.*?</pre>|<code\b.*?</code>~is', ' ', $c);
    foreach ($markers as $m) {
        if (stripos($prose, $m) !== false) { $f['dump'][] = $p->ID . " [$m]"; break; }
    }
    // (B) glyph paragraphs — a lone em/en dash is a legit section divider
    // (verified #5274/#5136: <p>—</p>), so require real glyph-run mass:
    // quote entities / raw curly quotes in runs of >=3, or a leaked /tmp/ path.
    if (preg_match('~<p>\s*(?:(?:‘|”|’|“|\x{2018}|\x{2019}|\x{201C}|\x{201D}){3,}|/tmp/[A-Za-z0-9_.\-/]+)(?:(?:‘|”|’|“|\x{2018}|\x{2019}|\x{201C}|\x{201D}|\x27|\x22|\s)*)</p>~iu', $c)) $f['glyph'][] = $p->ID;
    // (C) markdown residue — exclude #1320-class Python code comments inside
    // code-shaped paragraphs (line has assignment/def/import/print or is a
    // dash-rule comment); those never were heading residue.
    if (preg_match_all('~<p>\s*#\s+([^<]{0,80})~', $c, $cm)) {
        foreach ($cm[1] as $rest) {
            // decode entities first: #1320's divider comment is stored as
            // literal "—" entity text; decoding collapses both forms
            // into one raw-dash regex match below.
            $rest = html_entity_decode($rest, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (preg_match('~=|\bdef\b|\bimport\b|\bprint\s*\(|^\s*(?:(?:—|–|―|-)){3,}|np\.|sigma~u', $rest)) continue;
            $f['md'][] = $p->ID;
            break;
        }
    }
    if (preg_match('~<strong>\s*##\s*~', $c)) $f['md'][] = $p->ID;
    // (D) duplicated exact <h2> with NEAR-IDENTICAL bodies only (same 70%
    // similarity rule the dedupe used). Distinct-body repeats (recaps,
    // second examples) are legitimate and were kept by design.
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>(.*?)(?=<h2|\z)~is', $c, $m)) {
        $fam = [];
        foreach ($m[1] as $i => $hHit) {
            $t = trim(wp_strip_all_tags($hHit));
            $fam[$t][] = $m[2][$i];
        }
        foreach ($fam as $t => $bodies) {
            if (count($bodies) < 2 || strlen($t) < 4) continue;
            $norm = fn($s) => strtolower(preg_replace('~\s+~', ' ', wp_strip_all_tags($s)));
            $base = $norm($bodies[0]);
            foreach ($bodies as $k => $b) {
                if ($k === 0) continue;
                similar_text($base, $norm($b), $pct);
                $isStub = strlen($b) < 50 || strlen($bodies[0]) < 50;
                if ($pct >= 70 || $isStub) { $f['dupH2'][] = $p->ID . " [\"$t\" x" . count($bodies) . " ~" . round($pct) . "%]"; break; }
            }
        }
    }
    // (E) in-content img srcs (upload-URL class only)
    if (preg_match_all('~<img[^>]+src=["\']([^"\']+)["\']~i', $c, $m)) {
        foreach ($m[1] as $src) {
            if (strpos($src, '/wp-content/uploads/') === false) continue;
            $path = parse_url($src, PHP_URL_PATH);
            $real = ABSPATH . ltrim($path, '/');
            if (!file_exists($real)) { $f['imgfail'][] = $p->ID . " [$path]"; break; }
        }
    }
    // (F) leaked build filenames in prose
    if (preg_match('~post_content\.html|yt_content\.html|cat_content\.html~', $prose)) $f['leak'][] = $p->ID;
}

echo '=== FULL-SITE VALIDATION — ' . count($posts) . " published posts ===\n";
$labels = [
    'dump' => '(A) reasoning-dump markers outside code blocks',
    'glyph' => '(B) glyph-only paragraphs',
    'md' => '(C) markdown residue',
    'dupH2' => '(D) duplicated h2 within a post',
    'imgfail' => '(E) in-content img 404s (uploads)',
    'leak' => '(F) leaked build filenames',
];
foreach ($labels as $k => $label) {
    $n = count($f[$k]);
    printf("  %-52s %d %s\n", $label, $n, $n ? '<-- ' . implode(', ', array_slice($f[$k], 0, 6)) : '(clean)');
}

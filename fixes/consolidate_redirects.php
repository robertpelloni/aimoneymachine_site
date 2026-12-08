<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== CONSOLIDATE REDIRECT SYSTEMS ===\n\n";

// Situation: TWO redirect systems exist.
//   1. PRE-EXISTING: mu-plugin aimm-seo-fixes.php reads wp-content/aimm-redirects.json
//      (142 entries, "duplicate slug -> keeper slug"), fires on template_redirect
//      priority 1 but ONLY for is_singular('post') — misses draft-slug requests.
//   2. MINE (added earlier today): aimm-301-redirects.php reads the
//      aimm_301_redirects option, matches REQUEST_URI (covers drafts).
// They disagreed on direction for some pairs -> infinite 301 loops
// (e.g. legal-research-2 -> -3 via JSON while -3 -> -2 via my option).
//
// Also found: some JSON entries point the FATTEST published post at a smaller
// one (email-personalization-and-segmentation-4, 139KB -> -2), and some point
// at drafts. Any of these can chain into loops or waste link equity.
//
// Resolution: ONE map (aimm-redirects.json) with validated directions —
// every variant redirects to the FATTEST PUBLISHED post of its title family;
// chains collapsed to the final target; cycles broken at the fattest post.

// ---------- 1. Load both maps ----------
$jsonFile = WP_CONTENT_DIR . '/aimm-redirects.json';
$jsonMap = [];
if (is_readable($jsonFile)) {
    $decoded = json_decode(file_get_contents($jsonFile), true);
    if (is_array($decoded)) $jsonMap = $decoded;
}
$optMap = get_option('aimm_301_redirects');
if (!is_array($optMap)) $optMap = [];

echo "JSON map entries: " . count($jsonMap) . "\n";
echo "Option map entries: " . count($optMap) . "\n";

// ---------- 2. Merge: JSON is base, option entries override (mine were
//               direction-corrected against live content sizes) ----------
$map = $jsonMap;
foreach ($optMap as $from => $to) {
    $map[trim($from, '/')] = trim($to, '/');
}

// ---------- 3. Validate/fix every entry against ground truth ----------
// Ground truth: the keeper of a family is the published post with the most
// content among all rows sharing the family title.
function aimm_family_keeper($slug, $w) {
    static $cache = [];
    if (isset($cache[$slug])) return $cache[$slug];

    $row = $w->get_row($w->prepare(
        "SELECT post_title FROM {$w->posts} WHERE post_name = %s LIMIT 1", $slug));
    if (!$row) { $cache[$slug] = null; return null; }

    $keeper = $w->get_row($w->prepare(
        "SELECT post_name, ID, LENGTH(post_content) AS len
         FROM {$w->posts}
         WHERE post_status = 'publish' AND post_type = 'post' AND post_title = %s
         ORDER BY LENGTH(post_content) DESC, ID ASC LIMIT 1",
        $row->post_title
    ));
    $cache[$slug] = $keeper ? $keeper->post_name : null;
    return $cache[$slug];
}

$fixed = 0; $removed = 0; $flipped = 0;
foreach ($map as $from => $to) {
    $from = trim($from, '/');
    $to = trim($to, '/');
    if ($from === '' || $to === '' || $from === $to) {
        unset($map[$from]);
        $removed++;
        continue;
    }

    $keeper = aimm_family_keeper($from, $w);
    if ($keeper === null) {
        // Source row gone — the slug can't be resolved anyway; drop the entry.
        unset($map[$from]);
        $removed++;
        continue;
    }
    if ($keeper === $from) {
        // The "from" IS the fattest published post — it must NOT redirect.
        unset($map[$from]);
        $flipped++;
        continue;
    }
    if ($to !== $keeper) {
        $map[$from] = $keeper;  // retarget to the true keeper
        $fixed++;
    }
}

echo "\nAfter ground-truth validation:\n";
echo "  retargeted: $fixed\n";
echo "  removed (self/cross/dead): $removed\n";
echo "  unredirected (was redirecting the keeper away): $flipped\n";

// ---------- 4. Collapse chains & break cycles ----------
// Follow map links to the final target (max 8 hops). A cycle means two posts
// in one family pointed at each other; step 3 already normalized directions
// so a cycle here would be pathological — break it by unmapping the smallest
// hop (keep the fattest as terminal).
foreach ($map as $from => $to) {
    $seen = [$from => true];
    $cur = $to;
    $hops = 0;
    while (isset($map[$cur]) && $hops < 8) {
        if (isset($seen[$cur])) {
            // Cycle: unmap this link so the chain terminates at $cur.
            unset($map[$cur]);
            $removed++;
            break;
        }
        $seen[$cur] = true;
        $cur = $map[$cur];
        $hops++;
    }
    if ($cur !== $to && !isset($map[$cur])) {
        $map[$from] = $cur;  // collapse: point directly at the terminal
    }
}

// ---------- 5. Persist ----------
file_put_contents($jsonFile, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "\naimm-redirects.json rewritten: " . count($map) . " entries\n";

// Clear my option map so only one source of truth remains.
delete_option('aimm_301_redirects');
echo "aimm_301_redirects option cleared\n";

// ---------- 6. Report the two problem families ----------
echo "\n=== PROBLEM FAMILIES (final) ===\n";
foreach ($map as $from => $to) {
    if (strpos($from, 'legal-research-and-document-analysis') !== false
        || strpos($from, 'email-personalization-and-segmentation') !== false) {
        echo "  /$from => /$to\n";
    }
}

// ---------- 7. Global loop check ----------
echo "\n=== LOOP CHECK (site-wide) ===\n";
$loops = 0;
foreach ($map as $from => $to) {
    $seen = [$from => true];
    $cur = $to;
    while (isset($map[$cur])) {
        if (isset($seen[$cur])) { $loops++; break; }
        $seen[$cur] = true;
        $cur = $map[$cur];
    }
}
echo "  loops remaining: $loops\n";

echo "\nDone. The enforcer plugin (aimm-301-redirects.php) must be updated to\n";
echo "read aimm-redirects.json instead of the option — see fix step 2.\n";

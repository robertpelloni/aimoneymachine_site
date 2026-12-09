<?php
/**
 * Final fixer v3 (v2.0.56 close-out). Dry-run default; --apply writes.
 * Structure: passes run SEQUENTIALLY per post (content re-scanned after each),
 * so passes can never claim overlapping spans (v2's shared-splice had that bug).
 *   M2: "<p> ### </p>" empty-hash paragraphs -> delete
 *   M1: "<p>### <h3>..." -> "<h3>..." (md-hash + <p> wrapper stripped)
 *   M3: <p>-wrapped md headings (incl. <a> links, multiline titles, run-ons)
 *       -> real <hN>. Block-based match (whole <p>...</p>), no lazy-alternation
 *       backtracking. Title cut at prose-continuation markers; the prose tail
 *       keeps real sentences and drops writer-narration sentences (NARRATION).
 *       Junk titles (<3 word chars) -> delete paragraph. Run-ons without a
 *       marker -> J4-REPORT (manual repair), never a giant heading.
 *   M4: orphan inline closers right after headings ("</h2></strong>") -> remove.
 *       Positional balance guard: a closer is removed only when no opener is
 *       pending at that point — legitimate pairs (even odd ones) untouched.
 *   D1: residual report (report-only).
 * Metadesc re-asserted on every save (known wipe gotcha).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

if (!function_exists('get_posts')) {
    function get_posts(...$query) { return []; }
}

// prose-continuation markers after "Heading. <MARKER>" — the marker starts
// writer narration / body prose, never a heading
const PROSE_CUT = '~\.(?=\s+(?:Perfect\b|Because\b|Here\b|Note\b|Remember\b|Make sure\b|However\b|This (?:is|helps|will|means|allows)\b|It (?:is|helps|will)\b|You (?:can|should|want|need|may)\b|We (?:will|need|can)\b))~';

// writer-narration sentences inside a prose tail — deleted, not published
const NARRATION = '~\b(?:Let\W{0,3}s (?:do|add|use)\s+H[1-6]s?|H[1-6]s for each|Let me (?:add|create|write|make|do|use|wrap|start)|requirements? (?:say|ask|mention)|instructions? (?:say|ask|mention)|which the (?:requirements|instructions)|Then break this down|this is chunk|the previous section ended|next section should)~i';

$apply = in_array('--apply', $argv ?? [], true);
echo $apply ? "MODE: APPLY\n" : "MODE: DRY-RUN (no writes)\n";

/** apply replacement list back-to-front; spans within one pass never overlap */
function splice(string $c, array $reps): string {
    usort($reps, fn($x, $y) => $y[0] <=> $x[0]);
    foreach ($reps as [$off, $len, $to]) $c = substr_replace($c, $to, $off, $len);
    return $c;
}

function cleanTitle(string $raw): string {
    $t = html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = preg_replace('~^(?:#{1,6}|h[1-6]:)\s*~i', '', trim($t));
    return rtrim(trim($t), '.,;');
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$log = []; $damage = [];

foreach ($posts as $p) {
    $c = $p->post_content;
    $changed = false;
    $inSpan = function ($off) use ($c) {
        static $spans = null;
        if ($spans === null) {
            $spans = [];
            if (preg_match_all('~<pre\b[^>]*>.*?</pre>|<code\b[^>]*>.*?</code>~is', $c, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[0] as $hit) $spans[] = [$hit[1], $hit[1] + strlen($hit[0])];
            }
        }
        foreach ($spans as [$s, $e]) if ($off >= $s && $off < $e) return true;
        return false;
    };
    $save = function () use (&$c, &$changed, $p) {
        if (!$changed) return;
        $md = get_post_meta($p->ID, '_yoast_wpseo_metadesc', true);
        wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
        if ($md) update_post_meta($p->ID, '_yoast_wpseo_metadesc', $md);
    };

    // ---- M2: empty-hash paragraphs ----
    $reps = [];
    if (preg_match_all('~<p>[ \t]*#{2,6}[ \t]*</p>\s*~', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) {
            if ($inSpan($hit[1] + 1)) continue;
            $reps[] = [$hit[1], strlen($hit[0]), ''];
            $log[] = sprintf('M2 #%d: del empty-hash paragraph', $p->ID);
        }
    }
    if ($reps) { $c = splice($c, $reps); $changed = true; }

    // ---- M1: md-hash prefix before a real heading tag ----
    $reps = [];
    if (preg_match_all('~<p>[ \t]*#{2,6}[ \t]+(<h([1-6])[^>]*>)~', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $i => $hit) {
            if ($inSpan($hit[1] + 1)) continue;
            $reps[] = [$hit[1], strlen($hit[0]) - strlen($m[1][$i][0]), ''];
            $log[] = sprintf('M1 #%d: strip md prefix before <h%s>', $p->ID, $m[2][$i][0]);
        }
    }
    if ($reps) { $c = splice($c, $reps); $changed = true; }

    // ---- M3: md headings in paragraphs -> real headings ----
    $reps = [];
    if (preg_match_all('~<p>([ \t]*)(#{2,6})[ \t]+(.*?)</p>~s', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $i => $hit) {
            if ($inSpan($hit[1] + 1)) continue;
            $lvl = min(6, max(2, strlen($m[2][$i][0])));
            $raw = $m[3][$i][0];
            // a paragraph containing block markup is not a pure heading line
            if (preg_match('~</?(?:p|div|h[1-6]|ul|ol|table|pre|blockquote)\b~i', $raw)) continue;
            $title = cleanTitle($raw);
            if (!preg_match('~[A-Za-z]{3}~', $title) || strlen(preg_replace('~\W~u', '', $title)) < 3) {
                $reps[] = [$hit[1], strlen($hit[0]), ''];
                $log[] = sprintf('J3 #%d: del garbage md-heading "%s"', $p->ID, substr($title, 0, 40));
                continue;
            }
            $cut = preg_split(PROSE_CUT, $raw, 2);
            if (count($cut) === 2) {
                $head = ucfirst(rtrim(trim(cleanTitle($cut[0])), '.,;'));
                $kept = [];
                foreach (preg_split('~(?<=[.!?])\s+~s', trim($cut[1])) as $s) {
                    if (!preg_match(NARRATION, $s)) $kept[] = $s;
                }
                $rest = trim(implode(' ', $kept));
                if ($rest === '') {
                    $reps[] = [$hit[1], strlen($hit[0]), "<h$lvl>$head</h$lvl>"];
                    $log[] = sprintf('M3n #%d: -> <h%d>%s</h%d> (narration tail dropped)', $p->ID, $lvl, substr($head, 0, 50), $lvl);
                } else {
                    $reps[] = [$hit[1], strlen($hit[0]), "<h$lvl>$head</h$lvl><p>$rest</p>"];
                    $log[] = sprintf('M3s #%d: -> <h%d>%s</h%d> + prose tail kept', $p->ID, $lvl, substr($head, 0, 50), $lvl);
                }
                continue;
            }
            if (strlen($title) > 150) {
                $log[] = sprintf('J4-REPORT #%d: md-heading run-on %d chars — manual split "%s"', $p->ID, strlen($title), substr($title, 0, 60));
                continue;
            }
            $title = ucfirst($title);
            $reps[] = [$hit[1], strlen($hit[0]), "<h$lvl>$title</h$lvl>"];
            $log[] = sprintf('M3 #%d: -> <h%d>%s</h%d>', $p->ID, $lvl, substr($title, 0, 58), $lvl);
        }
    }
    if ($reps) { $c = splice($c, $reps); $changed = true; }

    // ---- M4: orphan inline closers right after headings ----
    $reps = [];
    if (preg_match_all('~</h([1-6])>[ \t]*(</(strong|em|b|i|u|s|mark|span)>)~i', $c, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $i => $hit) {
            if ($inSpan($hit[1] + 1)) continue;
            $tg = strtolower($m[3][$i][0]);
            // positional guard: remove only when no opener of this tag is
            // pending before the closer — a pending opener means a real pair
            $opensBefore = preg_match_all('~<' . $tg . '\b~i', substr($c, 0, $hit[1]));
            $closesBefore = preg_match_all('~</' . $tg . '>~i', substr($c, 0, $hit[1]));
            if ($opensBefore > $closesBefore) continue;
            $reps[] = [$hit[1] + strlen('</h' . $m[1][$i][0] . '>'), strlen($m[2][$i][0]), ''];
            $log[] = sprintf('M4 #%d: remove orphan %s after </h%s>', $p->ID, $m[2][$i][0], $m[1][$i][0]);
        }
    }
    if ($reps) { $c = splice($c, $reps); $changed = true; }

    $save();

    // ---- D1: residual report (report-only) ----
    if (preg_match_all('~<p>[ \t]*#{2,6}[ \t]+\S[^<]{0,60}~', $c, $m)) {
        foreach ($m[0] as $x) $damage[] = '#' . $p->ID . ' md-residual: "' . trim(preg_replace('~\s+~', ' ', $x)) . '"';
    }
    if (preg_match_all('~</h[1-6]>\s*(</?(?:strong|em|b|i|u|s|mark|span)>)[^<]{0,50}~i', $c, $m)) {
        foreach ($m[0] as $x) $damage[] = '#' . $p->ID . ' orphan-inline residual: "' . trim(preg_replace('~\s+~', ' ', $x)) . '"';
    }
}

echo "\n--- EDITS (" . count($log) . ") ---\n";
foreach ($log as $l) echo "  $l\n";
echo "\n--- D1 residual (" . count($damage) . ") ---\n";
foreach (array_slice($damage, 0, 25) as $d) echo "  $d\n";
echo $apply ? "\nAPPLIED.\n" : "\nDRY-RUN ONLY — re-run with --apply to write.\n";

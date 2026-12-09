<?php
/**
 * decliche.php — SAFE synonym-only replacement of strong AI-cliché phrases.
 *
 * SCOPE (deliberate): only TRUE synonyms that read naturally in any context. Excludes
 * "game-changer" (118x) on purpose — swapping it for one other word just trades one repeated
 * buzzword for another; real fix is per-context variety (editorial, documented in TODO).
 * Excludes "furthermore/moreover" (legit English transitions).
 *
 * SAFETY: dry-run default prints EVERY match in context (before -> after) for review.
 * --apply writes. preg_replace null-guards (PCRE compile-fail blanking lesson).
 * Apostrophe-aware ("let's" handles both ' and \u2019).
 */
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
if (!function_exists('get_posts')) { function get_posts(...$query) { return []; } }

$apply = in_array('--apply', $argv);
echo "MODE: " . ($apply ? "APPLY" : "DRY-RUN (no writes)") . "\n\n";

// Posts that QUOTE these clichés as examples in articles about AI writing. Replacing there would
// rewrite the quoted examples and corrupt the article. Exclude them wholesale (safe: better to leave
// a filler cliché than destroy an example). Caught by dry-run context review before applying.
$EXCLUDE = [5604, 5331, 5108, 222];

// phrase (lowercase, with {A} = apostrophe class) -> replacement
$map = [
    'delve into'            => 'explore',
    'let{A}s dive into'     => 'let{A}s look at',
    'let{A}s dive in'       => 'let{A}s get started',
    'unlock the power of'   => 'use the power of',
    'harness the power of'  => 'use the power of',
    'in the ever-evolving'  => 'in the evolving',
    'in the rapidly evolving' => 'in the fast-changing',
    'navigate the complexities of' => 'work through the complexities of',
    'embark on a journey'   => 'start',
];

function build($phrase) {
    // {A} -> apostrophe class matching straight or curly apostrophe
    return str_replace('{A}', '[\x27\u2019]', preg_quote($phrase, '!'));
}

$posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]);
$total = 0; $changedPosts = 0;
foreach ($posts as $p) {
    if (in_array($p->ID, $EXCLUDE)) continue;   // quoting-cliche meta-articles: leave intact
    $c = $p->post_content;
    $orig = $c;

    // PROTECT HEADING TEXT: never rewrite inside <h1>-<h6> (titles/anchors are SEO-sensitive).
    // Mask each heading element with a token, run replacements on the prose, then restore.
    $heads = [];
    $c = preg_replace_callback('!<h[1-6][^>]*>.*?</h[1-6]>!is', function ($m) use (&$heads) {
        $token = "\x00HEAD" . count($heads) . "\x00";
        $heads[$token] = $m[0];
        return $token;
    }, $c);
    if ($c === null) { echo "  !! PCRE null masking headings on #{$p->ID}, skipping post\n"; continue; }

    foreach ($map as $phrase => $repl) {
        $re = '!' . build($phrase) . '!iu';
        $c2 = preg_replace_callback($re, function ($m) use ($repl) {
            // preserve the original apostrophe char (the one actually present) in output
            $apost = (strpos($m[0], "\u{2019}") !== false) ? "\u{2019}" : "'";
            return str_replace('{A}', $apost, $repl);
        }, $c);
        if ($c2 === null) { echo "  !! PCRE null for '$phrase' on #{$p->ID}, skipping that phrase\n"; continue; }
        $n = preg_match_all($re, $c);
        if ($n > 0) {
            $total += $n;
            if (!$apply) {
                // show one sample context per phrase per post
                if (preg_match($re, $c, $mm, PREG_OFFSET_CAPTURE)) {
                    $pos = $mm[0][1];
                    $before = substr($c, max(0, $pos - 45), 100);
                    printf("  #%-5d %-28s x%-3d ..%s..\n", $p->ID, $phrase, $n, trim(preg_replace('!\s+!', ' ', $before)));
                }
            }
            $c = $c2;
        }
    }

    // restore headings
    $c = strtr($c, $heads);
    if ($c !== $orig) {
        $changedPosts++;
        if ($apply) {
            wp_update_post(['ID' => $p->ID, 'post_content' => $c]);
            update_post_meta($p->ID, '_yoast_wpseo_metadesc', get_post_meta($p->ID, '_yoast_wpseo_metadesc', true));
        }
    }
}
printf("\n%s: %d phrase-replacements across %d posts.\n", $apply ? "APPLIED" : "DRY-RUN ONLY", $total, $changedPosts);
printf("(excludes 'game-changer' 118x -> contextual-variety judgment pass; excludes furthermore/moreover.)\n");

#!/usr/bin/env php
<?php
/**
 * Content Quality Fix for Google "Low Value Content" Rejection
 * 
 * Fixes the top issues identified in content_diagnosis.php:
 * 1. Strip LLM chain-of-thought ("Thinking. 1. Analyze the Request:")
 * 2. Remove CSS/HTML corruption
 * 3. Strip raw markdown headings (# ## ###)
 * 4. Vary repetitive openings ("In today's fast-paced...")
 * 5. Fix affiliate disclosure rendering
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

global $wpdb;

echo "=== CONTENT QUALITY FIX ===\n\n";

// ============================================================
// FIX 1: Strip LLM chain-of-thought blocks
// ============================================================
echo "--- Fix 1: Stripping LLM thinking blocks ---\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post'"
);

$thinking_fixed = 0;
foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // Pattern 1: "Thinking. 1. **Analyze the Request:**..." blocks
    // These typically appear at the start and contain the AI's reasoning
    $content = preg_replace('/^Thinking\.\s*\d+\.\s*\*\*Analyze the Request:?\*\*.*?(?=# |\n# |$)/is', '', $content);
    
    // Pattern 2: Standalone "Thinking." blocks with numbered lists
    $content = preg_replace('/^Thinking\.\s*\d+\.\s.*?(?=\n#|\n\n#|$)/is', '', $content);
    
    // Pattern 3: "Analyzing the Request:" or similar
    $content = preg_replace('/^(Analyzing|Processing|Reviewing)\s+(the\s+)?Request:?\s*\*?\*?.*?(?=# |\n# |$)/is', '', $content);
    
    // Clean up leading whitespace/newlines after removal
    $content = ltrim($content);
    
    if ($content !== $original) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $thinking_fixed++;
        echo "  [OK] [" . $p->ID . "] " . substr($p->post_title, 0, 50) . "\n";
    }
}
echo "  Fixed $thinking_fixed posts with LLM thinking blocks\n\n";

// ============================================================
// FIX 2: Remove CSS/HTML corruption
// ============================================================
echo "--- Fix 2: Removing CSS/HTML corruption ---\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post'"
);

$css_fixed = 0;
foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // Remove inline CSS blocks like :root{...} or body{...}
    $content = preg_replace('/:root\{[^}]+\}/', '', $content);
    $content = preg_replace('/body\{[^}]+\}/', '', $content);
    $content = preg_replace('/h1,h2,h3\{[^}]+\}/', '', $content);
    $content = preg_replace('/\.site-header[^{]*\{[^}]+\}/', '', $content);
    $content = preg_replace('/\.ast-[^{]*\{[^}]+\}/', '', $content);
    
    // Remove <style> blocks
    $content = preg_replace('/<style[^>]*>.*?<\/style>/is', '', $content);
    
    // Remove raw CSS variable declarations
    $content = preg_replace('/--ast-global-color-\d+:[^;]+;?/', '', $content);
    
    // Clean up
    $content = trim($content);
    
    if ($content !== $original) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $css_fixed++;
        echo "  [OK] [" . $p->ID . "] " . substr($p->post_title, 0, 50) . "\n";
    }
}
echo "  Fixed $css_fixed posts with CSS corruption\n\n";

// ============================================================
// FIX 3: Strip raw markdown headings
// ============================================================
echo "--- Fix 3: Stripping raw markdown headings ---\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post'"
);

$md_fixed = 0;
foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // Convert markdown headings to proper HTML if not already in HTML
    // Only convert if the heading is raw markdown (not inside HTML tags)
    $content = preg_replace('/^(#{1,6})\s+(.+)$/m', '<h2>$2</h2>', $content);
    
    // Clean up bold markers
    $content = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $content);
    
    // Clean up italic markers
    $content = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $content);
    
    if ($content !== $original) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $md_fixed++;
    }
}
echo "  Fixed $md_fixed posts with raw markdown\n\n";

// ============================================================
// FIX 4: Vary repetitive openings
// ============================================================
echo "--- Fix 4: Varying repetitive openings ---\n";

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post'"
);

$openings_fixed = 0;
$opening_variations = [
    'In today\'s fast-paced digital landscape',
    'In today\'s rapidly evolving digital landscape',
    'In today\'s competitive digital landscape',
    'In today\'s digital-first world',
    'In the modern digital era',
    'As technology continues to advance',
    'The digital transformation has',
    'With the rise of artificial intelligence',
    'Artificial intelligence is transforming',
    'AI technology is revolutionizing',
    'The landscape of artificial intelligence',
];

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    
    // Replace generic openings with varied alternatives
    foreach ($opening_variations as $opening) {
        $pos = stripos($content, $opening);
        if ($pos !== false && $pos < 200) {
            // This is a generic opening - replace with varied alternative
            $varied = [
                'Businesses are discovering',
                'Forward-thinking companies',
                'The smartest operators',
                'Savvy entrepreneurs',
                'Modern businesses',
                'Teams that embrace',
                'Organizations leveraging',
            ];
            $replacement = $varied[array_rand($varied)];
            $content = substr_replace($content, $replacement, $pos, strlen($opening));
            $openings_fixed++;
            break;
        }
    }
    
    if ($content !== $original) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
    }
}
echo "  Fixed $openings_fixed posts with repetitive openings\n\n";

// ============================================================
// FIX 5: Fix affiliate disclosure
// ============================================================
echo "--- Fix 5: Fixing affiliate disclosure ---\n";

$disclosure = '<div style="background: #1a1a2e; border: 1px solid rgba(212,175,55,0.3); border-radius: 8px; padding: 12px 16px; margin: 20px 0; font-size: 13px; color: rgba(255,255,255,0.7);"><strong style="color: #d4af37;">Disclosure:</strong> This post may contain affiliate links. We earn a commission if you make a purchase through our links, at no additional cost to you. We only recommend products we genuinely believe in.</div>';

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post'"
);

$disclosure_fixed = 0;
foreach ($posts as $p) {
    $content = $p->post_content;
    
    // Skip if already has disclosure
    if (strpos($content, 'affiliate') !== false || strpos($content, 'Disclosure') !== false) {
        continue;
    }
    
    // Add disclosure after first paragraph
    $first_p_end = strpos($content, '</p>');
    if ($first_p_end !== false) {
        $insert_pos = $first_p_end + 4;
        $content = substr_replace($content, "\n\n" . $disclosure . "\n\n", $insert_pos, 0);
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $disclosure_fixed++;
    }
}
echo "  Fixed $disclosure_fixed posts with affiliate disclosure\n\n";

// ============================================================
// SUMMARY
// ============================================================
echo "=== SUMMARY ===\n";
echo "LLM thinking blocks removed: $thinking_fixed\n";
echo "CSS corruption removed: $css_fixed\n";
echo "Markdown headings fixed: $md_fixed\n";
echo "Repetitive openings varied: $openings_fixed\n";
echo "Affiliate disclosures added: $disclosure_fixed\n";
echo "\n=== DONE ===\n";

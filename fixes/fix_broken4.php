<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== FIX BROKEN POSTS ===\n\n";

$ids = [37, 5154, 5249, 5611];
$disclosure = '<div style="background: #1a1a2e; border: 1px solid rgba(212,175,55,0.3); border-radius: 8px; padding: 12px 16px; margin: 20px 0; font-size: 13px; color: rgba(255,255,255,0.7);"><strong style="color: #d4af37;">Disclosure:</strong> This post may contain affiliate links. We earn a commission if you make a purchase through our links, at no additional cost to you. We only recommend products we genuinely believe in.</div>';

foreach ($ids as $id) {
    $content = get_post_field('post_content', $id);
    $title = get_the_title($id);
    echo "[$id] " . substr($title, 0, 50) . " (len: " . strlen($content) . ")\n";
    
    $thinking_indicators = ["Let's", "Let\u{2019}s", 'The user', 'Content Requirements', 'Constraints', 'Previous content', 'Determine Starting', 'Self-Correction', 'I need to', 'The best way', 'Let\u{2019}s imagine', 'must flow naturally', 'the previous section'];
    
    $pos = false;
    $offset = 0;
    
    while (($p_pos = strpos($content, '<p>', $offset)) !== false) {
        $p_end = strpos($content, '</p>', $p_pos);
        if ($p_end === false) break;
        
        $p_inner = strip_tags(substr($content, $p_pos, $p_end - $p_pos + 4));
        
        $is_thinking = false;
        foreach ($thinking_indicators as $ind) {
            if (stripos($p_inner, $ind) !== false) {
                $is_thinking = true;
                break;
            }
        }
        
        if (!$is_thinking && strlen($p_inner) > 80 && preg_match('/^[A-Z0-9]/', trim($p_inner))) {
            $pos = $p_pos;
            break;
        }
        
        $offset = $p_end + 4;
    }
    
    if ($pos === false) {
        $fig = strpos($content, '<figure');
        if ($fig !== false) $pos = $fig;
    }
    
    if ($pos === false) {
        if (preg_match('/<h2>[A-Z][a-z]{3,}[^<]{10,}/', $content, $m, PREG_OFFSET_CAPTURE)) {
            $pos = $m[0][1];
        }
    }
    
    if ($pos !== false) {
        $content = substr($content, $pos);
        $fig_end = strpos($content, '</figure>');
        if ($fig_end !== false) {
            $content = substr_replace($content, "\n\n" . $disclosure . "\n\n", $fig_end + 9, 0);
        } else {
            $first_p = strpos($content, '</p>');
            if ($first_p !== false) {
                $content = substr_replace($content, "\n\n" . $disclosure . "\n\n", $first_p + 4, 0);
            }
        }
        wp_update_post(['ID' => $id, 'post_content' => $content]);
        echo "  FIXED (extracted from pos $pos, new len: " . strlen($content) . ")\n";
    } else {
        $content = $content . "\n\n" . $disclosure;
        wp_update_post(['ID' => $id, 'post_content' => $content]);
        echo "  FIXED (appended disclosure to end)\n";
    }
}

$remaining = $wpdb->get_var("SELECT COUNT(*) FROM wp_posts WHERE post_status = 'publish' AND post_type = 'post' AND post_content NOT LIKE '%Disclosure%'");
echo "\nRemaining without disclosure: $remaining\n";

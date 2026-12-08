<?php
/**
 * Purge LLM thinking from 4 broken posts. These posts are almost entirely
 * AI chain-of-thought with little/no real article content. Strategy:
 * extract real parts (figure, headings, related-articles) and rebuild.
 *
 * NOTE: WordPress runtime functions and $wpdb are defined by wp-load.php.
 * We use $GLOBALS['wpdb'] to satisfy static analysis.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

// WordPress global wpdb defined by wp-load.php
// phpcs:ignore WordPress.DB
$wpdb = $GLOBALS['wpdb'];

echo "=== PURGE THINKING FROM BROKEN POSTS ===\n\n";

$ids = [37, 5154, 5249, 5611];
$disclosure = '<div style="background: #1a1a2e; border: 1px solid rgba(212,175,55,0.3); border-radius: 8px; padding: 12px 16px; margin: 20px 0; font-size: 13px; color: rgba(255,255,255,0.7);"><strong style="color: #d4af37;">Disclosure:</strong> This post may contain affiliate links. We earn a commission if you make a purchase through our links, at no additional cost to you. We only recommend products we genuinely believe in.</div>';

foreach ($ids as $id) {
    $row = $wpdb->get_row($wpdb->prepare("SELECT post_title, post_content FROM {$wpdb->posts} WHERE ID = %d", $id));
    if (!$row) {
        echo "[$id] NOT FOUND\n";
        continue;
    }
    $content = $row->post_content;
    $title = $row->post_title;
    echo "[$id] " . substr($title, 0, 60) . "\n";

    // Extract real parts: <figure>, real <h1>/<h2>, related-articles div
    $keep = '';

    if (preg_match('/<figure[\s\S]*?<\/figure>/i', $content, $m)) {
        $keep .= $m[0] . "\n\n";
    }

    if (preg_match('/<h[12]>[A-Z][a-z]{3,}[^<`]{10,}<\/h[12]>/i', $content, $m)) {
        $keep .= $m[0] . "\n\n";
    }

    if (preg_match('/<div class="related-articles"[\s\S]*?<\/div>/i', $content, $m)) {
        $keep .= $m[0];
    }

    // Insert disclosure after figure or heading
    $insert_pos = strlen($keep);
    $fig_end = strpos($keep, '</figure>');
    if ($fig_end !== false) {
        $insert_pos = $fig_end + 9;
    } else {
        $h1_end = strpos($keep, '</h1>');
        if ($h1_end !== false) $insert_pos = $h1_end + 5;
        $h2_end = strpos($keep, '</h2>');
        if ($h2_end !== false && ($h2_end + 5) > $insert_pos) $insert_pos = $h2_end + 5;
    }

    $keep = substr_replace($keep, "\n\n" . $disclosure . "\n\n", $insert_pos, 0);

    if (strlen(strip_tags($keep)) > 20) {
        $wpdb->update($wpdb->posts, ['post_content' => $keep], ['ID' => $id]);
        echo "  PURGED (new len: " . strlen($keep) . ", was " . strlen($content) . ")\n";
    } else {
        echo "  SKIPPED (no salvageable content)\n";
    }
}

echo "\nDone\n";

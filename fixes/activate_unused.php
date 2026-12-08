<?php
/**
 * Activate unused affiliate programs: chatgpt (now points to Notion) and claude.
 * Finds relevant posts and inserts contextual links.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

$w = $GLOBALS['wpdb'];

echo "=== ACTIVATE UNUSED AFFILIATE PROGRAMS ===\n\n";

// Keyword -> slug mapping for the unused programs
$keyword_map = [
    'claude' => 'claude',
    'anthropic' => 'claude',
    'chatgpt' => 'chatgpt',
    'gpt-4' => 'chatgpt',
    'gpt-5' => 'chatgpt',
    'openai' => 'chatgpt',
];

$posts = $w->get_results(
    "SELECT ID, post_title, post_content 
     FROM {$w->posts} 
     WHERE post_status = 'publish' AND post_type = 'post'"
);

$inserted = 0;
$total_links = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    $post_links = [];

    foreach ($keyword_map as $keyword => $slug) {
        if (in_array($slug, $post_links)) continue;

        $pos = stripos($content, $keyword);
        if ($pos === false) continue;

        // Don't insert inside HTML tags
        $before = substr($content, 0, $pos);
        $last_lt = strrpos($before, '<');
        $last_gt = strrpos($before, '>');
        if ($last_lt !== false && $last_gt !== false && $last_lt > $last_gt) continue;
        if ($last_lt !== false && $last_gt === false) continue;

        // Word boundary after
        $after_pos = $pos + strlen($keyword);
        if ($after_pos < strlen($content) && ctype_alpha($content[$after_pos])) continue;

        // Don't insert if already linked
        $check = substr($content, max(0, $pos - 100), strlen($keyword) + 200);
        if (strpos($check, '/go/') !== false && strpos($check, $keyword) !== false) continue;

        $link = '<a href="/go/' . $slug . '/" style="color: #d4af37; text-decoration: underline; text-decoration-color: rgba(212,175,55,0.3);" target="_blank" rel="nofollow sponsored">' . $keyword . '</a>';
        $content = substr_replace($content, $link, $pos, strlen($keyword));

        $post_links[] = $slug;
        $total_links++;
    }

    if ($content !== $original) {
        $w->update($w->posts, ['post_content' => $content], ['ID' => $p->ID]);
        $inserted++;
    }
}

echo "Posts modified: $inserted\n";
echo "Links inserted: $total_links\n\n";

// Verify
foreach (['chatgpt', 'claude'] as $slug) {
    $count = $w->get_var($w->prepare(
        "SELECT COUNT(*) FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post' AND post_content LIKE %s",
        '%' . $w->esc_like("/go/$slug/") . '%'
    ));
    echo "  /go/$slug/: $count posts\n";
}

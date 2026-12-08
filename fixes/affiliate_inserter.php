<?php
/**
 * Affiliate Link Inserter.
 * 
 * Inserts contextual /go/ affiliate links into post content
 * where relevant keywords appear. Only inserts once per post
 * per program to avoid spam.
 * 
 * Also fixes the dead /go/chatgpt/ redirect (OpenAI has no
 * affiliate program) by pointing it to a working program.
 */

$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
global $wpdb;

echo "=== AFFILIATE LINK INSERTER ===\n\n";

// Fix dead /go/chatgpt/ - OpenAI has no affiliate program
// Redirect to Notion (AI-powered workspace, has affiliate program)
$redirects = get_option('affiliate_redirects', []);
$redirects['chatgpt'] = 'https://www.notion.so/?ref=aimoneymachine';
update_option('affiliate_redirects', $redirects);
echo "Fixed /go/chatgpt/ -> Notion affiliate link\n\n";

// Keyword -> slug mapping for contextual insertion
$keyword_map = [
    'grammarly' => 'grammarly',
    'writing assistant' => 'grammarly',
    'proofread' => 'grammarly',
    'notion' => 'notion',
    'project management' => 'notion',
    'workspace' => 'notion',
    'zapier' => 'zapier',
    'automation platform' => 'zapier',
    'workflow automation' => 'zapier',
    'digitalocean' => 'digitalocean',
    'cloud hosting' => 'digitalocean',
    'vps' => 'digitalocean',
    'hetzner' => 'hetzner',
    'dedicated server' => 'hetzner',
    'coinbase' => 'coinbase',
    'crypto exchange' => 'coinbase',
    'buy bitcoin' => 'coinbase',
    'binance' => 'binance',
    'kraken' => 'kraken',
    'udemy' => 'udemy',
    'online course' => 'udemy',
    'learn online' => 'udemy',
    'coursera' => 'coursera',
    'skillshare' => 'skillshare',
    'midjourney' => 'midjourney',
    'ai image' => 'midjourney',
    'jasper' => 'jasper',
    'ai writing' => 'jasper',
    'surfer' => 'surfer',
    'seo tool' => 'surfer',
];

$posts = $wpdb->get_results(
    "SELECT ID, post_title, post_content 
     FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post'"
);

echo "Posts to process: " . count($posts) . "\n\n";

$inserted = 0;
$total_links = 0;

foreach ($posts as $p) {
    $content = $p->post_content;
    $original = $content;
    $post_links = [];
    
    foreach ($keyword_map as $keyword => $slug) {
        // Don't insert same slug twice per post
        if (in_array($slug, $post_links)) continue;
        
        // Find first occurrence of keyword (case-insensitive)
        $pos = stripos($content, $keyword);
        if ($pos === false) continue;
        
        // Don't insert inside HTML tags
        $before = substr($content, 0, $pos);
        $last_lt = strrpos($before, '<');
        $last_gt = strrpos($before, '>');
        if ($last_lt !== false && $last_gt !== false && $last_lt > $last_gt) continue;
        if ($last_lt !== false && $last_gt === false) continue;
        
        // Find word boundary after keyword
        $after_pos = $pos + strlen($keyword);
        if ($after_pos < strlen($content) && ctype_alpha($content[$after_pos])) continue;
        
        // Insert link around the keyword
        $link = '<a href="/go/' . $slug . '/" style="color: #d4af37; text-decoration: underline; text-decoration-color: rgba(212,175,55,0.3);" target="_blank" rel="nofollow sponsored">' . $keyword . '</a>';
        $content = substr_replace($content, $link, $pos, strlen($keyword));
        
        $post_links[] = $slug;
        $total_links++;
    }
    
    if ($content !== $original) {
        wp_update_post(['ID' => $p->ID, 'post_content' => $content]);
        $inserted++;
    }
}

echo "=== RESULTS ===\n";
echo "Posts modified: $inserted\n";
echo "Links inserted: $total_links\n\n";

// Verify
echo "=== VERIFICATION ===\n";
$with_go = $wpdb->get_var(
    "SELECT COUNT(*) FROM wp_posts 
     WHERE post_status = 'publish' AND post_type = 'post' 
     AND post_content LIKE '%/go/%'"
);
echo "Posts with /go/ links: $with_go / 403\n";

foreach ($redirects as $slug => $url) {
    $count = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM wp_posts 
         WHERE post_status = 'publish' AND post_type = 'post' 
         AND post_content LIKE %s",
        '%' . $wpdb->esc_like("/go/$slug/") . '%'
    ));
    if ($count > 0) {
        echo "  /go/$slug/: $count posts\n";
    }
}

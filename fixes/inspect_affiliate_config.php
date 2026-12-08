<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

echo "=== AFFILIATE REDIRECT CONFIG INSPECTION ===\n\n";

$cfg = get_option('affiliate_redirects');
if (!is_array($cfg)) {
    echo "affiliate_redirects is not an array: " . gettype($cfg) . "\n";
    exit;
}

foreach ($cfg as $slug => $url) {
    echo "  $slug => $url\n";
}

echo "\n=== MISMATCH CHECK ===\n";
// Each slug should map to its own product domain. Flag obvious misroutes.
$expected = [
    'chatgpt'     => 'openai.com',
    'claude'      => 'claude.ai',
    'notion'      => 'notion.so',
    'midjourney'  => 'midjourney.com',
    'zapier'      => 'zapier.com',
    'jasper'      => 'jasper.ai',
    'grammarly'   => 'grammarly.com',
    'surfer'      => 'surferseo.com',
    'digitalocean'=> 'digitalocean.com',
    'udemy'       => 'udemy.com',
    'coursera'    => 'coursera.org',
    'binance'     => 'binance',
    'coinbase'    => 'coinbase.com',
    'kraken'      => 'kraken.com',
    'hetzner'     => 'hetzner.com',
    'skillshare'  => 'skillshare.com',
    'hostinger'   => 'hostinger.com',
];

foreach ($expected as $slug => $domain) {
    if (!isset($cfg[$slug])) {
        echo "  MISSING: /go/$slug (expected domain: $domain)\n";
        continue;
    }
    if (stripos($cfg[$slug], $domain) === false) {
        echo "  MISROUTED: /go/$slug -> {$cfg[$slug]} (expected domain containing '$domain')\n";
    }
}

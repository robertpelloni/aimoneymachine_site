<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';

echo "=== FIX MISROUTED /go/chatgpt REDIRECT ===\n\n";

$cfg = get_option('affiliate_redirects');
if (!is_array($cfg)) {
    echo "affiliate_redirects not an array — aborting\n";
    exit(1);
}

$before = $cfg['chatgpt'] ?? '(unset)';

// /go/chatgpt was pointing at notion.so (copy-paste error). Point it at the
// real ChatGPT product. No affiliate program is approved for OpenAI yet, so
// this is a clean destination link without a fabricated ref parameter —
// only add ?ref= once OpenAI actually issues an affiliate ID.
$cfg['chatgpt'] = 'https://chatgpt.com/';

update_option('affiliate_redirects', $cfg);

echo "  /go/chatgpt: $before\n";
echo "        -> now: {$cfg['chatgpt']}\n";

// Verify all other routes still point at their expected domains.
echo "\n=== VERIFY ALL ROUTES ===\n";
$expected = [
    'claude'       => 'claude.ai',
    'notion'       => 'notion.so',
    'midjourney'   => 'midjourney.com',
    'zapier'       => 'zapier.com',
    'jasper'       => 'jasper.ai',
    'grammarly'    => 'grammarly.com',
    'surfer'       => 'surferseo.com',
    'digitalocean' => 'digitalocean.com',
    'udemy'        => 'udemy.com',
    'coursera'     => 'coursera.org',
    'binance'      => 'binance',
    'coinbase'     => 'coinbase.com',
    'kraken'       => 'kraken.com',
    'hetzner'      => 'hetzner.com',
    'skillshare'   => 'skillshare.com',
    'chatgpt'      => 'chatgpt.com',
];

$ok = 0;
$bad = 0;
foreach ($expected as $slug => $domain) {
    if (!isset($cfg[$slug])) {
        echo "  MISSING: /go/$slug\n";
        $bad++;
        continue;
    }
    if (stripos($cfg[$slug], $domain) === false) {
        echo "  MISROUTED: /go/$slug -> {$cfg[$slug]}\n";
        $bad++;
    } else {
        $ok++;
    }
}
echo "\n  $ok routes correct, $bad need attention\n";

// hostinger genuinely has no URL yet — needs the user's affiliate link.
if (!isset($cfg['hostinger']) || $cfg['hostinger'] === '' || stripos($cfg['hostinger'], 'hostinger.com') === false) {
    echo "\n  PENDING USER INPUT: /go/hostinger needs a real Hostinger affiliate URL.\n";
}

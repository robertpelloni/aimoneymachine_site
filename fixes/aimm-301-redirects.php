<?php
/**
 * Plugin Name: AIMM 301 Redirects (path-based enforcer)
 * Description: Option-free 301 redirects reading wp-content/aimm-redirects.json.
 *
 * Why this exists alongside aimm-seo-fixes.php:
 *   aimm-seo-fixes.php fires on template_redirect only for is_singular('post').
 *   A DRAFT-slug request 404s before that (no queried object), so its map never
 *   applies — e.g. retired duplicate shells we unpublished (post_status=draft)
 *   would serve soft-404s instead of consolidating to their keeper.
 *   This plugin matches REQUEST_URI directly, so it covers published AND
 *   draft/retired slugs. It runs at priority 0, before aimm-seo-fixes at 1;
 *   both read the SAME map (aimm-redirects.json), so behavior is consistent
 *   and the JSON file is the single source of truth.
 *
 * Map format: {"from-slug": "keeper-slug"} (no leading slashes).
 */
add_action('template_redirect', function () {
    $file = WP_CONTENT_DIR . '/aimm-redirects.json';
    if (!is_readable($file)) {
        return;
    }
    $map = json_decode(file_get_contents($file), true);
    if (!is_array($map) || !$map) {
        return;
    }

    // Normalize the request path to a bare slug: strip query/fragment,
    // decode percent-escapes, drop leading/trailing slashes.
    $uri  = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    $path = (string) parse_url($uri, PHP_URL_PATH);
    $slug = trim(rawurldecode($path), '/');
    if ($slug === '') {
        return;
    }

    // Never interfere with admin, feeds, robots, or real files.
    if (is_admin() || is_feed() || is_robots() || is_favicon()) {
        return;
    }
    if (preg_match('~^(wp-|go/|feed|xmlrpc)~', $slug)) {
        return;
    }

    if (isset($map[$slug])) {
        $target = trim((string) $map[$slug], '/');
        // Guard against self-reference and empty targets.
        if ($target === '' || $target === $slug) {
            return;
        }
        // Preserve query strings (UTM params etc.) on the redirect.
        $qs = isset($_SERVER['QUERY_STRING']) ? (string) $_SERVER['QUERY_STRING'] : '';
        $dest = home_url('/' . $target);
        if ($qs !== '') {
            $dest .= '?' . $qs;
        }
        wp_safe_redirect($dest, 301, 'aimm-redirect-map');
        exit;
    }
}, 0);

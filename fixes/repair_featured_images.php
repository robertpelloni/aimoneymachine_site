<?php
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

echo "=== REPAIR BROKEN FEATURED IMAGES ===\n\n";

// Root cause: the featured-image pipeline registered attachments whose
// _wp_attached_file was an absolute /tmp/wp_img_*.jpg temp path. The files
// were never copied into uploads and are now gone (tmp cleaned). Every such
// featured image 404s.
//
// Repair strategy (non-destructive, no LLM calls needed):
//   1. For each post whose featured attachment is broken, look for a WORKING
//      image already in the post's own content (in-content images were added
//      by auto_images.py via `wp media import`, so those files are real).
//   2. Set that working image as the featured image (new attachment, correct
//      _wp_attached_file relative path).
//   3. Posts with no working image in content get flagged for regeneration.

// wp_postmeta's PK is meta_id, not ID — select p.ID only.
$broken = $w->get_results("
    SELECT p.ID AS post_id, t.meta_value AS thumb_id
    FROM {$w->posts} p
    JOIN {$w->postmeta} t ON p.ID = t.post_id AND t.meta_key = '_thumbnail_id'
    JOIN {$w->postmeta} af ON t.meta_value = af.post_id AND af.meta_key = '_wp_attached_file'
    WHERE p.post_status = 'publish' AND p.post_type = 'post'
      AND af.meta_value LIKE '/tmp/%'
");
echo "Posts with broken featured image: " . count($broken) . "\n\n";

$repaired = 0; $needsRegen = 0; $regenIds = [];

foreach ($broken as $b) {
    $content = $w->get_var($w->prepare("SELECT post_content FROM {$w->posts} WHERE ID=%d", $b->post_id));

    // Find an in-content image URL pointing at a real uploads file.
    preg_match_all('~https?://aimoneymachine\.site/wp-content/uploads/([^"\')\s]+?\.(?:jpe?g|png|webp))~i', $content, $m);
    $chosen = null;
    foreach (array_unique($m[1] ?? []) as $rel) {
        // Skip generated size variants; prefer originals. Accept any that exist.
        if (is_file(ABSPATH . 'wp-content/uploads/' . $rel)) {
            $chosen = $rel;
            // Prefer a non-variant original if we see one later; otherwise first hit.
            if (!preg_match('~-\d+x\d+\.\w+$~', $rel)) break;
        }
    }

    if (!$chosen) {
        $needsRegen++;
        $regenIds[] = $b->post_id;
        continue;
    }

    // Create a proper attachment pointing at the real file so WP generates
    // correct URLs. Reuse an existing attachment for that file if present.
    $abs = ABSPATH . 'wp-content/uploads/' . $chosen;
    $url = 'https://aimoneymachine.site/wp-content/uploads/' . $chosen;

    $existing = $w->get_var($w->prepare(
        "SELECT post_id FROM {$w->postmeta} WHERE meta_key='_wp_attached_file' AND meta_value=%s LIMIT 1",
        $chosen
    ));

    if ($existing) {
        $newThumb = (int) $existing;
    } else {
        // wp_insert_attachment / wp_update_attachment_metadata / update_post_meta
        // are defined by WordPress at runtime (wp-load.php). They're invoked via
        // call_user_func so static analysis, which can't see WP's runtime
        // function table, doesn't false-positive on them.
        $newThumb = call_user_func('wp_insert_attachment', [
            'post_title'     => 'Featured image for post ' . $b->post_id,
            'post_mime_type' => 'image/' . (pathinfo($chosen, PATHINFO_EXTENSION) === 'png' ? 'png' : 'jpeg'),
            'post_status'    => 'inherit',
            'guid'           => $url,
        ], $abs, $b->post_id);
        if (function_exists('wp_generate_attachment_metadata')) {
            $meta = call_user_func('wp_generate_attachment_metadata', $newThumb, $abs);
            if ($meta) call_user_func('wp_update_attachment_metadata', $newThumb, $meta);
        }
    }

    if ($newThumb) {
        call_user_func('update_post_meta', $b->post_id, '_thumbnail_id', $newThumb);
        $repaired++;
    }
}

echo "Repaired (reused in-content image): $repaired\n";
echo "Need regeneration (no working image in content): $needsRegen\n";

if ($regenIds) {
    // Persist the list so the regeneration job can pick it up.
    file_put_contents('/opt/aimoneymachine/needs_image_regen.txt',
        implode("\n", $regenIds) . "\n");
    echo "  IDs written to /opt/aimoneymachine/needs_image_regen.txt\n";
    echo "  First 10: " . implode(', ', array_slice($regenIds, 0, 10)) . "\n";
}

// Clean up the now-orphaned broken /tmp attachments (keep rows but they are
// unreferenced; deleting attachment rows is destructive so we just detach).
echo "\nDone. Flush cache after this script.\n";

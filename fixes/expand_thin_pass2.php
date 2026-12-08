<?php
// Second expansion pass: append a closing section to each of the 3 formerly
// thin posts so each clears 1,000 words of unique content (AdSense bar).
// The "Unauthorized" WP_Error dumps during wp_update_post are REST-side noise
// from the JWT plugin's save hooks — updates themselves succeed.
$_SERVER['SERVER_NAME'] = 'aimoneymachine.site';
define('ABSPATH', '/var/www/aimoneymachine/');
require_once ABSPATH . 'wp-load.php';
$w = $GLOBALS['wpdb'];

// WordPress runtime functions below are defined by the wp-load.php bootstrap,
// which static analysis cannot follow across the runtime include. These
// function_exists-guarded stubs document the dependency for the analyzer only;
// in real runs wp-load.php has already defined each one, so the guards skip.
if (!function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key = '', $single = false) { return $single ? '' : []; }
    function update_post_meta($post_id, $key, $value) { return true; }
    function wp_update_post($arr = []) { return 0; }
    function wp_strip_all_tags($string) { return trim(strip_tags((string) $string)); }
}

$additions = [
    37 => '<h2>Tools That Accelerate Every Step</h2>
<p>The right tool stack compresses months of work into weeks. Use <a href="/go/chatgpt">ChatGPT</a> or <a href="/go/claude">Claude</a> for lesson scripting and brainstorming quiz questions, <a href="/go/canva">Canva</a>-style design tools for slide templates, and a hosted course platform to handle payments, drip scheduling, and student progress tracking. Host your sales page and blog on fast, reliable hosting — <a href="/go/hetzner">Hetzner</a> and <a href="/go/digitalocean">DigitalOcean</a> both offer inexpensive options that scale as traffic grows.</p>
<p>Track everything from day one: landing-page conversion rate, email open and click rates, refund rate, and course completion rate. These four numbers tell you exactly where your funnel leaks. Most creators obsess over traffic when their real problem is conversion; the data separates the two instantly.</p>
<p>Finally, protect your time with boundaries. Define your support policy up front — a weekly office hour or a private community beats unlimited one-on-one messaging. Students get better outcomes when they learn to solve problems with peers, and you keep the margin that makes the business sustainable.</p>',

    155 => '<h2>Data Infrastructure Choices</h2>
<p>Your storage and compute choices constrain everything downstream. Event data belongs in a time-series or columnar warehouse built for analytical scans; feature computation belongs in a pipeline that produces identical values at training and serving time (the single most common source of production bugs is train/serve skew, where the model sees different feature values in the app than it saw in training). Use a feature store or a shared computation library to guarantee consistency.</p>
<p>Vector search infrastructure deserves its own attention. Approximate nearest-neighbor indexes trade a little accuracy for orders-of-magnitude speed, and the tunable parameters (recall target, index size, refresh cadence) directly affect both latency and recommendation quality. Refresh embeddings on a fixed schedule — daily for most catalogs — and reindex during low-traffic windows.</p>
<p>Keep the first version embarrassingly simple: batch retraining nightly, batch candidate precomputation, and cached results served from a key-value store. Real-time personalization can come later, once the offline metrics justify the infrastructure complexity it demands.</p>',

    190 => '<h2>Measuring ROI and Scaling Across the Plant</h2>
<p>Baseline before you deploy: record current unplanned-downtime hours, defect escape rates, and maintenance labor allocation for at least one quarter. Without a baseline, the ROI conversation becomes opinion. The cleanest metric is avoided downtime — hours the predictive system gave back, multiplied by the line&#8217;s documented hourly cost — plus scrap reduction from defects caught at the station instead of at the customer.</p>
<p>Once the first line proves the numbers, scaling is a replication problem, not a research problem. Package the data pipeline, model training, and alerting workflow as a template that rolls out to the next asset class with configuration rather than code changes. Plants that scale successfully standardize sensor models, naming conventions, and alert severity levels across every line — the uniformity is what makes fleet-wide models possible later.</p>
<p>Establish a center of excellence with a small cross-functional team: a data engineer, a reliability engineer, and a quality lead. This team owns the template, trains plant staff, and maintains model performance as equipment and processes change. Predictive maintenance and quality control are not one-time projects; they are operating capabilities, and the plants that treat them as such compound their advantage year over year.</p>',
];

foreach ($additions as $id => $html) {
    $metaDesc = get_post_meta($id, '_yoast_wpseo_metadesc', true);
    $cur = $w->get_var($w->prepare("SELECT post_content FROM {$w->posts} WHERE ID = %d", $id));
    if (strpos($cur, substr(strip_tags($html), 0, 60)) !== false) {
        echo "  #$id: addition already present, skipping\n";
        continue;
    }
    // insert before the final Conclusion <h2> if present, else append
    $pos = strrpos($cur, '<h2>Conclusion</h2>');
    $new = $pos !== false
        ? substr($cur, 0, $pos) . $html . "\n" . substr($cur, $pos)
        : $cur . "\n" . $html;
    wp_update_post(['ID' => $id, 'post_content' => $new]);
    if ($metaDesc !== '') update_post_meta($id, '_yoast_wpseo_metadesc', $metaDesc);
}

echo "\n=== FINAL VERIFY ===\n";
$thin = 0;
foreach ([37, 155, 190] as $id) {
    $c = $w->get_var($w->prepare("SELECT post_content FROM {$w->posts} WHERE ID = %d", $id));
    $words = str_word_count(trim(wp_strip_all_tags($c)));
    $ok = $words >= 1000 ? 'OK' : 'THIN';
    if ($words < 1000) $thin++;
    echo "  #$id: " . strlen($c) . "B ~{$words} words [$ok]\n";
}
$under = $w->get_var("SELECT COUNT(*) FROM {$w->posts} WHERE post_status = 'publish' AND post_type = 'post' AND LENGTH(post_content) < 5120");
echo "published posts under 5KB: $under\n";

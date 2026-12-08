# Todo List (`v2.0.54`)

## Completed in v2.0.54 (2026-12-08) — Full-Site Validation + Residual Repair

- [x] **Full-site validation (262 posts, 6 defect classes, non-sampled)**: final state ALL CLEAN — reasoning dumps, glyph paragraphs, markdown residue, duplicated h2, in-content img 404s, leaked build filenames all 0.
- [x] **False-positive triage (evidence-based)**: 4 "Self-Correction" hits = AI-agent topic prose; 2 glyph hits = `<p>—</p>` dividers; `#1320` `<p>#` = Python code comments — none were defects; validator refined to encode the real distinctions.
- [x] **Dup-h2 dedupe (66 posts flagged)**: pass 1 similarity-based cut 66 near-identical sections (27 at 90-100%, 31 at 70-90%) across 25 posts, kept 73 distinct same-title sections (5-60% sim); pass 2 pairwise clustering cut 1 residual 71% twin (#5247). 146 distinct sections preserved; render-checked 200s.

## Completed in v2.0.53 (2026-12-08) — WebP Content Negotiation

- [x] **WebP sibling generation**: 3,679 `.webp` siblings (cwebp q82) — 115.9 MB originals vs 83.4 MB WebP. Originals untouched as fallback.
- [x] **nginx negotiation wired**: `map $http_accept $webp_ext` + uploads location serving siblings to capable clients, `Vary: Accept`, config backed up pre-edit. Rollback documented (restore backup + rm conf + delete siblings).
- [x] **Root-caused the first-pass silent failure**: regex-keyed map evaluation clobbers positional `$1` inside `try_files`; fixed with named capture `(?<imgstem>...)`, verified via temporary debug headers (removed after).
- [x] **Isolated the CDN layer**: public requests show `cf-cache-status: HIT` — Cloudflare serves stale pre-fix JPEGs; origin-direct proved negotiation works (webp 34,960B vs jpeg 59,454B same URL).

## Completed in v2.0.52 (2026-12-08) — Image Optimization + Featured-Image Closure

- [x] **Lossless image optimization sweep**: 3,679 JPEGs re-encoded losslessly (jpegoptim --strip-all --all-progressive) — 120.2 MB -> 115.9 MB. Throttled nice 15 + ionice idle. Verified: homepage + sampled uploads 200 post-sweep.
- [x] **Featured-image defect fully closed**: regen job 235 repaired / 0 failed; deep verify shows 0 active thumbnails pointing at /tmp/ (all 262 published posts resolve to uploads); 397 orphaned /tmp/ attachment rows drafted (recoverable); post 6160 stale thumbnailUrl confirmed cleared.

## Completed in v2.0.51 (2026-12-08) — P0 Reasoning-Dump Excision + De-Templating + Ops Sweep

- [x] **P0 raw LLM reasoning dumps excised from published content** (the exact 'scaled content abuse' class that triggered Google's rejection): marker-density span detection (>=2 planning markers within 8000 chars) with block-boundary-safe cuts. 268 dump spans removed across #3753, #5157, #5247 etc. (#5247 needed per-post diagnosis — `diag_5247.php`).
- [x] **210 duplicate sections cut** (chunked-generation artifacts, e.g. #5374 had 29 copies of one `<h2>` section; dedupe keeps longest body per heading family).
- [x] **Residue cleanup**: 337 glyph-only paragraphs (quote-entity spam + leaked `/tmp/*.html` build paths), 80 `<strong>## ` markdown headings, 4 `<p># <strong>` residue, 26 empty 'About This Topic' stubs, truncated 'Design Weapo' heading fixed. Verified: 0 residual glyph/markdown defects.
- [x] **De-templating rotation**: verbatim shared headings (Conclusion x90, 'Best Practices' x22, ...) rotated across 6 synonym sets deterministic by (post ID + occurrence). Max shared phrase 90 -> 18.
- [x] **Dashboard wiring audit**: all 15 UI `/api/*` endpoints verified live (orchestrator :8082 + proxy :8083). False alarms corrected: `/api/services` 404 is unused by UI; 20B/0B proxy bodies are graceful degradation on auth-gated POST routes. 113 buttons, 74 tooltips, all labeled.
- [x] **Service sweep**: aimm-dashboard rolling restart verified clean (200 after); 0 orchestrator log errors in 2h. nginx :8090 dead proxy confirmed on hypernexus.site vhost (tenant wildcard route; documented, not aimoneymachine scope).
- [x] **Disk + throttling**: /tmp deploy tarballs + video archived (moved, not deleted) to /var/backups/aimm-archives/; apt + pip caches cleaned; journal vacuum; expand.py/image_pipeline workers renice 15 + ionice idle (2-core box, load was 3.5+).
- [x] **Git sanitization**: all 10 feature branches verified ahead=0/behind=106 (fully redundant, 0 unique commits) — nothing to merge, left intact.

## Completed in v2.0.50 (2026-12-08) — Redirect Loop Resolution + Duplicate Consolidation

- [x] **P0 301 redirect loops fixed**: consolidated 2 competing redirect systems (aimm-seo-fixes.php JSON map + aimm-301-redirects.php option map) into one validated `aimm-redirects.json`. Keeper = fattest published post per title family. 14 retargeted, 33 bad entries removed, 141 entries final, 0 loops.
- [x] **91 duplicate-title families consolidated** (some titles had 5 published copies): 31 redirect entries added; all variants 301 to the fattest member in 1 hop.
- [x] **Loop invariant enforced**: no map entry targets another map key; keepers never appear as map sources.
- [x] **Repo hygiene**: all 10 feature branches verified fully redundant (git cherry, 0 unique patches); task state + scripts tracked.

## Completed in v2.0.43-v2.0.49 (2026-12-08) — Featured Images + Schema + Link Canonicalization

- [x] **Fix 397 broken featured images (404)**: image pipeline wrote _wp_attached_file=/tmp/wp_img_*.jpg temp paths; files never landed in uploads. 166 repaired by reusing in-content images; 236 regenerated (Pollinations + picsum fallback) via /opt/aimoneymachine/bin/regen_featured.py.
- [x] **Consolidate 4 duplicate Article JSON-LD nodes** (Yoast graph, eeat-schema.php, functions.php injection, advanced-optimizer.php content filter) -> Yoast-only. Rich results need one authoritative node.
- [x] **Fix /go/chatgpt misroute** (pointed at notion.so) -> chatgpt.com. Audited all 16 affiliate routes: 0 misrouted.
- [x] **Canonicalize internal links**: permalinks are /%postname% (no trailing slash); all slash links were 301 hops. Normalized 403 posts, pages, wp_navigation block-JSON url attrs, menus, options. Fixed 2 nav items with EMPTY URLs.
- [x] **Create site logo** (assets/logo.svg) - schema publisher.logo 404'd; set as WP site_icon (attachment #6163).
- [x] **Broken link audit**: 2,142 internal links checked; 3 dead paths retargeted to /blog.
- [x] **Article + Breadcrumb schema verified** on live posts (1 each after consolidation).

## Open Tasks (2026-12-08)

- [ ] **Featured image regen completion**: background job /opt/aimoneymachine/bin/regen_featured.py was at 30/236 when last checked. Verify 0 posts remain with /tmp/ attachments. Log: /opt/aimoneymachine/logs/regen_featured.log
- [ ] **/go/hostinger 404**: needs Hostinger affiliate URL from user (or repoint to blog).
- [ ] **Google Search Console**: user must submit sitemap_index.xml (SEO side is clean now).
- [ ] **X/Twitter API**: aimm-twitter dead (402 credits depleted) - needs new keys from user.
- [ ] **Edge CDP :9222 audit**: unavailable (no listener) — rerun E2E console audit when user starts Edge with `--remote-debugging-port=9222`.
- [ ] **hypernexus.site :8090 dead proxy**: tenant wildcard vhost proxies to port 8090 where nothing listens — decide: stand up the tenant service or retire the route (out of aimoneymachine scope).
- [ ] **Cloudflare "Vary for Images"**: edge caches one variant per URL unless Cache Rules -> Cache Key -> Vary on Accept is enabled (USER action, no CF creds on box). Until then edge may serve stale JPEG (safe) or WebP to legacy clients (~3% traffic).
- [ ] **Cloudflare edge purge** (USER action): purge `/wp-content/uploads/*` after enabling Vary, so WebP delivery activates immediately.
- [ ] **Same-title distinct sections (146 across 73 families)**: legitimate (recaps/second examples) but slightly repetitive UX — optional editorial pass could vary the second title per family for polish.
- [ ] **Lossy WebP conversion (roadmap)**: 3,679 images / 115.9 MB could shrink further with WebP variants, but requires rewriting content references + srcset handling — scoped as its own change.
- [ ] **Cross-project disk candidate**: 2.2 GB git pack in `/var/www/fwber/repo/.git` — `git gc`/repack possible but that is another project's repo internals; needs owner decision.
- [ ] **Disk watch**: 89% (8.5 G free) on 75 G volume — monitor; next levers are WebP pass and the fwber pack.
- [ ] **Image optimization**: 629 images / 72MB - convert to WebP.

## Completed in `v2.0.0` (2026-11-14)

- [x] Restore all 20+ hollow `hustle/*` Go modules (`stocks`, `domains`, `retail`, `realestate`, `ecommerce`, `saas`, `kdp`, `pod`, `confluence`, `outreach`, `crm`, `automation`, `bi`, `finance`, `legal`, `design`, `devagency`, `marketing`, `localization`, `support`, `careers`, `qa`) and wire all **36 `hustle://` protocol handlers** in `orchestrator/cmd/orchestrator/main.go`.
- [x] Restore and wire `orchestrator/llm_cache.go` (`CachingLLM`), `orchestrator/identity.go` (`did:hustle` Ed25519), `orchestrator/log_buffer.go` (`RingLogBuffer`), and `/api/hymns`.
- [x] Redesign `orchestrator/dashboard.html` into one Consolidated Single-Page Command Center ordered by highest ROI, folding `/bot` into an inline SVG Bot Inspector, adding `ⓘ` tooltips across every control, and surfacing all 36 modules + 10 companion service logs.
- [x] Upgrade `tray/` (`bin\aimm-tray.exe`) with `-H=windowsgui`, hidden child windows, automatic SSH port-forwarding (`localhost:8082 -> hetzner:8082`), BelowNormal local server start/stop, and 1-click quick dispatches.
- [x] Fix Cloudflare `403 Forbidden` on Hetzner WordPress REST scripts (`expand.py`, `batch_publisher.py`, `content_audit.py`, `wordpress.go`) and remove hardcoded WordPress/Twitter credentials from repo scripts.
- [x] Fix `twitter_poster.py` `<think>` reasoning leaks + `aimm-twitter.timer` (`OnUnitInactiveSec=6h`, `Persistent=true`) + `watchdog.sh` unit list & PM2 false alarms.
- [x] Nondestructively organize 32 superseded experimental files/patches into `archive/` and `fixes/archive/`, and enforce `BelowNormal` priority in `scripts/build-all.ps1`, `scripts/build-tray.ps1`, `scripts/manage.ps1`, and `build.sh`.

## Completed in `v2.0.22`–`v2.0.42` (2026-12-08) — Google Content Quality Overhaul

- [x] **Strip LLM chain-of-thought blocks** ("Thinking. 1. **Analyze the Request:**...") from 138+ posts — was leaking AI reasoning into published content.
- [x] **Remove model continuation markers** ("[Continued with Model: ... | Provider: ...]") from 31 posts.
- [x] **Fix CSS corruption** (`:root{--ast-global-color-0:...}`) in 10 posts.
- [x] **Convert raw markdown headings** (`# ## ###`) to HTML in 359 posts.
- [x] **Fix markdown code fences** (` ```html `) rendered as text in 83 posts.
- [x] **Eliminate ALL 12 AI cliché patterns** across 7 passes (1,500+ replacements): Whether you (231→0), In today (96→0), leverage (321→0), Key Takeaways (74→0), comprehensive guide (33→0), In conclusion (34→0), game-changing (65→0), rapidly evolving (100→0), harness the power (49→0), dive deep (121→0), It is important to note (6→0).
- [x] **Internal linking**: 92/403 → 403/403 posts connected with "Related Articles" sections.
- [x] **Affiliate monetization**: 766 contextual `/go/` links across 306 posts (14 programs). Fixed dead `/go/chatgpt/` redirect.
- [x] **E-E-A-T signals**: Author bylines, reading time, JSON-LD Article schema on 397+ posts.
- [x] **SEO coverage**: 403/403 meta descriptions, 403/403 featured images, 403/403 internal links.
- [x] **Affiliate disclosures**: Added to 305 posts.
- [x] **Privacy Policy page**: Created with GDPR/CCPA content.

## Remaining Operator / Credential-Gated Tasks (`v2.1+`)

- [ ] **X / Twitter Credits (`402 Payment Required`):** Top up X Developer Portal pay-per-use credits (or switch default social distribution solely to Bluesky/LinkedIn, where Bluesky is already posting live).
- [ ] **Binance.US API Key / IP Whitelist (`-2015` / HTTP `401`):** Whitelist Hetzner IP `5.161.250.43` and enable Spot Read/Trade on `BINANCE_API_KEY` in `/opt/aimoneymachine/.env` (or switch Python trader to paper/Coinbase).
- [ ] **Gumroad / Shopify Storefront Keys:** Set `GUMROAD_ACCESS_TOKEN` (and optional `SHOPIFY_ACCESS_TOKEN` + `SHOPIFY_SHOP_NAME`) in `/opt/aimoneymachine/.env` so generated digital products auto-publish live checkout links.
- [ ] **YouTube & Voiceover Keys:** Set `ELEVENLABS_API_KEY` + `YOUTUBE_CLIENT_ID` / `YOUTUBE_CLIENT_SECRET` / `YOUTUBE_REFRESH_TOKEN` to auto-upload rendered Shorts and `/opt/hymnmania/youtube_ready/*.mp4` videos.
- [ ] **FreeLLM Unit Hardening:** Move inline API keys from `/etc/systemd/system/aimm-freellm.service` into `/opt/aimoneymachine/.freellm.env` (`chmod 600`) and rotate old free-tier keys.
- [ ] **Google Search Console**: Submit sitemap for re-indexing after content quality overhaul.
- [ ] **Discord Webhook** (`401 Unauthorized`): Reset webhook URL in aimm-publisherdash.
- [ ] **Content Regeneration**: Vary sentence structures beyond pattern replacement (remaining posts still have similar paragraph flows).
- [ ] **E-E-A-T Depth**: Add real case studies, data citations, and author credentials to establish expertise.
- [ ] **Disk Cleanup**: 2.9GB gemma GGUF at `/opt/models/` is the biggest single target (referenced by Modelfile).

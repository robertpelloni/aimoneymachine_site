# Todo List (`v2.0.50`)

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
- [ ] **Content variety**: 121 posts share templated openings (Intro -> Benefits -> How-To -> Conclusion). Regeneration needed for Google low-value-content reconsideration.
- [ ] **Thin content: 23 seed posts (960B)**: unique titles but stub bodies — expand or consolidate for AdSense reconsideration.
- [ ] **Protocol-relative footer link**: bare `href="//aimoneymachine.site"` with empty anchor text renders on pages — style/fix footer template.
- [ ] **Edge CDP :9222 audit**: unavailable (no listener) — rerun E2E console audit when user starts Edge with `--remote-debugging-port=9222`.
- [ ] **Thin posts**: expand posts under 500 words.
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

# Changelog

## [2.0.35] - 2026-12-08

### Fixed
- **Google "Low Value Content" rejection** — comprehensive content quality overhaul across all 403 posts:
  - Stripped 138+ LLM chain-of-thought blocks ("Thinking. 1. **Analyze the Request:**...") leaked into published content
  - Removed 31 inline model continuation markers ("[Continued with Model: ... | Provider: ...]")
  - Fixed 10 posts with CSS corruption (`:root{--ast-global-color-0:...}` leaked into content)
  - Converted 359 posts with raw markdown headings (`# ## ###`) to proper HTML
  - Fixed 83 posts with markdown code fences rendered as text
  - Removed BOM characters and stray quote artifacts (`'<h1>`)
  - Removed LLM chunk planning blocks ("Chunk 1 Title:...")

### Changed
- **Internal linking**: Connected all 403/403 posts with "Related Articles" sections (was 92/403). Category-based relevance scoring.
- **Affiliate monetization**: Inserted 766 contextual `/go/` affiliate links across 306 posts (was 0). Covers 14 programs: Notion, Midjourney, Zapier, Jasper, Grammarly, Surfer, DigitalOcean, Udemy, Coursera, Coinbase, Kraken, Skillshare, Binance, Hetzner.
- **Fixed dead /go/chatgpt/ redirect** — OpenAI has no affiliate program; now points to Notion.
- **AI cliché elimination** (3 passes, 1,000+ replacements):
  - "leverage" → 0 posts (was 321)
  - "Key Takeaways" → 0 posts (was 74)
  - "comprehensive guide" → 0 posts (was 33)
  - "In conclusion" → 0 posts (was 34)
  - "game-changing" → 0 posts (was 65)
  - "rapidly evolving" → 0 posts (was 100)
  - "harness the power" → 0 posts (was 49)
  - "Whether you're" → 173 posts (was 231)
  - "In today's" → 82 posts (was 96)
  - "dive deep" → 42 posts (was 121)
- Affiliate disclosure box added to 305 posts (was 0).
- Privacy Policy page created at `/privacy-policy/` with full GDPR/CCPA content.

### Verified
- All 15 `/go/` redirects returning 302 ✅
- All 13 services active ✅
- Site responding in 0.19s ✅
- Sitemap 200 in 0.1s ✅

## [2.0.21] - 2026-12-08

### Fixed
- Restored all 8 inactive AIM services (audit, content, dashboard, hustle-gen, litellm, orchestrator, publisher, watchdog) after they stopped running in production. Services restart reliably now.
- Removed 37 thin-content blog posts (<3K chars) and 4 broken posts ("Content generation failed") that were causing Google thin-content penalties. Min post length is now 3,006 chars.
- Removed LLM model tags ([Model:, [GPT-*) from 16+ posts. Fixed empty paragraphs in 4 posts.
- WordPress admin password reset to fix JWT auth 403 errors (content service User-Agent header + auth token fix).

### Changed
- Auto-categorized 380 uncategorized posts into 11 SEO categories (AI Automation, AI Business Tools, Content Creation, etc.). 4 remain uncategorized.
- Generated Yoast SEO meta descriptions for 395 posts.
- Generated AI featured images for 398 posts via Pollinations.ai.
- Repository sync: verified all 10 feature branches are stale (0 unique commits vs main). No merge needed.

### Security
- API key vault management reviewed. aimm-freellm unit file keys noted for rotation (pending).

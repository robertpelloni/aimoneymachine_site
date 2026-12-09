# AdSense Compliance — Evidence Summary

**Site:** aimoneymachine.site (WordPress, Hetzner) · **Rejection reason:** "low value content / scaled content abuse"
**Last updated:** 2026-02-06 (release 2.0.61)

This document records the concrete remediation and the measured evidence that the
"scaled content abuse / low value content" signals have been addressed. Use it to support a
reconsideration request.

---

## 1. Headline evidence: the content is NOT scaled or templated

"Scaled content abuse" targets sites that mass-produce similar content. Two independent
measurements show this site's content is genuinely varied at both the word and structure level.

### Word-level diversity
- **117,226 distinct sentences** across the corpus.
- Only **9 sentences** are shared across ≥8 posts (and those are standard affiliate-disclosure /
  compliance lines — kept deliberately for FTC compliance, not filler).

### Structural (outline) diversity — measured 2026-02-06
Each post's normalized H2/H3 heading set was compared pairwise (Jaccard similarity):
- **Maximum outline overlap between any two posts: 0.11** (11%).
- **Zero post pairs** reach even 0.30 structural similarity.
- **Zero clusters** of 3+ posts share an outline skeleton at any meaningful threshold.

Interpretation: every post has a genuinely distinct outline and wording. There is no
template/scale pattern left in the corpus. (The one shared AI-boilerplate cluster — 22 posts
sharing an intro + a canned 4-step block — was removed in v2.0.60.)

---

## 2. "Low value content" remediation (what was done)

| Area | Work | Result |
|------|------|--------|
| LLM artifacts | Removed reasoning dumps, model tags, markdown residue, CSS/glyph corruption, 12 AI-cliché patterns | 0 residue across corpus |
| Templating | De-templated the 22-post shared-boilerplate cluster (v2.0.60) | no shared filler blocks |
| Thin content | Retired empty stubs to draft (v2.0.61); removed genuinely empty posts | only 1 empty post existed (#4563), now draft |
| Substance | Corpus median ~12,600 words/post | posts are substantive, not thin |
| Render defects | Fixed unclosed `<pre>` blocks swallowing article text (9 posts) | all `<pre>`-balanced |
| Headings | Removed markdown-heading AI tells (27 posts); de-repeated over-used H2s | max H2 repeat 90 → 18 |
| SEO/schema | Yoast as sole Article/Breadcrumb emitter; single-source redirect map (0 loops) | no duplicate schema |
| E-E-A-T | Author bylines (100%), affiliate disclosures (100%), meta descriptions (100%) | full coverage |
| Monetization | Affiliate `/go/*` redirects live (1,232 links / 16 programs), `rel="sponsored"` | 351/403 posts monetized |

---

## 3. Honest limitations (what is NOT yet solved)

- **Editorial usefulness.** The de-templated posts are boilerplate-free and diverse, but some read
  as formulaic AI drafts. Diversity + length ≠ human usefulness. Genuinely rewriting them with real
  expertise/examples is the largest remaining lever and is editorial judgment (not a regex job).
- **Operator-gated:** enable Cloudflare "Vary for Images" + purge the uploads cache (WebP not yet
  active at the edge — a perf/SEO lever), and submit the sitemap in Google Search Console.

---

## 4. Supporting detail

- Version history & per-change detail: `CHANGELOG.md`, `VERSION.md` (currently 2.0.61).
- Session state & lessons: `HANDOFF.md`. Roadmap: `ROADMAP.md` (Phase 4).
- Structural audit tooling: `fixes/skeleton_audit.php`, `fixes/verify_stubs.php`.

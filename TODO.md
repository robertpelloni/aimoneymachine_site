# TODO — aimoneymachine.site

Granular, short-term work. Long-horizon structure lives in `ROADMAP.md`.
Evidence-based items only; each carries its verification method.

## P0 — Code-block corruption (careful per-post pass)
**Found** 2026-02-06 during pre-balance triage (v2.0.56). 9 posts have tangled `<pre>`
blocks. These render as broken/swallowed content (a dangling `<pre>` pulls the rest of
the page into a monospace block) and hide real prose inside code. **Do NOT blind-regex
these** — inspection showed prose bleed + LLM narration interwoven with code, so the
code/prose boundary is editorial. Cut only after per-post read (session standing rule).

**STATUS v2.0.58 (COMPLETE):** **8 of 9 fully resolved.** #4562 orphan `</pre>` removed (v2.0.56).
**6 un-swallowed by additive close** (v2.0.57): **#5374, #5144, #4564, #3755, #2575, #2221**.
**2 finished (v2.0.58):** #5133 un-swallowed (real "Beyond the Village" section restored);
#4565 de-mused + `<ul>` cost list unwrapped. **Remaining residuals (cosmetic/low, see below):**
#5133 interleaved narration debris (needs human call on embedded stats), #4565 tiny musing tail.

Per-post classification (evidence: `/tmp/praw.php` dumps):
- **#5374** — `<pre><code>` prompt template; real prose bleeds in at the tail ("…filtration
  and AI analysis"). Close at the `</code></pre>` boundary, lift the bled prose out.
- **#5144** — 2 unclosed `MATH_TUTOR_SYSTEM = """` blocks; a full `<p>Welcome to the nerve
  center…` narrative paragraph is stuck INSIDE the first block. Restore `</pre>`, lift the
  narrative out. (Orphan `</pre>` already removed v2.0.56.)
- **#5133** — raw `<pre><code>` wrapping LLM writing-process narration ("Let's write the case
  study…Wait, the previous section ended with…") INTERLEAVED with real stats/code. **v2.0.58:
  un-swallowed** (additive close before "Beyond the Village" — real article section restored).
  **RESIDUAL:** the narration debris stays (it wraps real stats like "98.7% quest compliance",
  "14 unique relationship connections") — needs human judgment whether those stats are real
  before deleting the span.
- **#4565** — raw `<pre>` around authoring meta-notes ("let's just use lists for simplicity…")
  + a real backtick-wrapped `<ul>` cost list. **v2.0.58: FIXED** — deleted the musing + `<pre>`
  open + backtick residue, unwrapped the `<ul>` cost list (verified intact). **RESIDUAL:** tiny
  "if implied by `<p>` or" musing tail before the list (cosmetic).
- **#4564** — `sheep_shearer.js` quest code with "Part 3: The Living Server…" prose bleed at the
  tail. Close at code end, lift the section intro out.
- **#3755** — Go `package main` snippet, mostly intact; verify `func NewAgent` truncation is
  intentional (excerpt) and close cleanly.
- **#2575** — 2 Python blocks (`from surprise…`, `HybridRecommender`) with prose bleed ("Compute
  Precision@K…Step 4: Implementing…"). Close at code end, lift prose.
- **#2221** — `lambda_handler` block; `</code>` at 65077 but `</pre>` at 69947 (misaligned).
  Re-pair the tags.
- **#4562** — orphan `</pre>` removed v2.0.56; remainder clean (`score_event` block well-formed).

Method: for each, read the raw region, identify where code ends / prose resumes, place the
matching close, lift bled prose to a real `<p>`. Dry-run → eyeball diff → apply → re-verify
pre-balance == 0 AND rendered page reads correctly.

## P0 — Second-order narration inside code blocks
The v2.0.55 E5 pass deliberately masked `<pre>/<code>` (to avoid breaking code), which left
LLM narration that lives INSIDE broken code spans (#5133, #4565 above). Extend the narration
sweeper to run on code-span interiors ONLY where the span is already broken/tangled, or handle
in the per-post pass above.

## P1 — Repo hygiene (see HANDOFF v2.0.56)
The remote carries **10 stale feature branches, all `ahead:0 behind:112`** (0 unique commits —
twitter/linkedin/social-provider/go-module work already in main). Nothing to merge. **Do NOT
blind-merge**: AGENTS.md "Protocol Sync Guardrail" records two repo wipes from force-merging
stale/empty marker branches. Optional: delete the 10 redundant branches (safe — 0 unique work),
or leave as inert residue.

## P1 — Cloudflare image delivery (USER ACTION, blocked)
Enable "Vary for Images" + purge the `uploads` cache. WebP siblings + nginx negotiation are live
origin-side (v2.0.53) but the edge still serves stale JPEG. No CF API creds on the box.

## P2 — Growth / polish
- Thin posts (<500 words) expansion.
- Dead `/go/chatgpt/` affiliate redirect.
- 14 S4-REVIEW items + ~14 F2 judgment-case duplicate H2s (earlier passes) await editorial call.

## Content-quality status (v2.0.60 — the AdSense "scaled content" surface)
The feared "121 templated posts" was a bad estimate. Cross-post sentence analysis: **117,226 distinct
sentences** (content largely unique); heavy boilerplate was only a **22-post AI-template cluster**
(intro + canned 4-step block + conclusion), now de-templated (`fixes/de_template.php`). The 198-post
affiliate disclosure is standard compliance boilerplate (keep). Remaining content-quality work is
judgment/editorial, not structural:
- #5133 interleaved narration wraps real stats ("98.7% quest compliance") — human call before cutting.
- #5610 arithmetic musing; #4565 musing tail; #2663 mid-title affiliate div.
- These22 posts, even de-templated, remain formulaic AI drafts; genuine value-add would need
  human/LLM rewrite (the real remaining AdSense lever if reconsideration still fails).

## Content-QA Gate — findings (2026-02-06, release 2.0.61)
Consolidated multi-class QA (`fixes/final_qa.php`, `fixes/scaffold_scan.php`) over 263 posts.

### Needs careful human/LLM repair (do NOT blind-regex — session has been burned by content cuts)
- **#6158** — leaked AI planning + self-reasoning scaffold (~chars 7600-13100, interleaved with real
  article). Contains "- h3 <topic>:" plan bullets + internal monologue ("I have token budget plenty.
  Should not state weird continuation…") + unescaped `<code>`/`<p>` tag mentions that SWALLOW content.
  Isolated: the only post with this artifact (`scaffold_scan` = 1). Excise the leaked block by hand,
  preserving the real H1 intro + the article body after char ~13100.
- **#5453** — swallowed heading: the H2 "Future Trends: The Next Evolution of AI in Networking…"
  absorbed body text + several subheadings into one giant heading. Needs a heading-split repair
  (restore proper H2/H3 structure).

### Candidates for careful rephrase (context-sensitive, not blind replace)
- **AI-cliché stragglers** (`final_qa`): ~200 strong tells — "game-changer" (118), "let's dive in"
  (50), "delve into" (30), "unlock the power", "in the ever-evolving". Rephrase in context.
- **NOT actionable:** "furthermore," (689) / "moreover," (34) are legitimate English transitions — leave.

### False positives / benign (no action)
- **43 "markdown-heading residue"** flagged by `final_qa` are mostly **Python code comments** inside
  code blocks (`# Initialize Solver Bot`, `# PPO surrogate loss` in #5133/#5609). These are real code;
  correctly left intact (the v2.0.59 pass's code-token guard excludes them). `final_qa`'s markdown
  regex lacks that guard — its count is inflated.
- **125 unbalanced strong/em tags** are off-by-one orphans; browsers auto-close them. Benign.

### Fixed this release
- 23 empty `<p>` removed across 9 posts (`fixes/fix_empty_p.php`).

## #6158 — PERVASIVE leaked AI planning/reasoning (needs thorough careful cleanup)
Main scaffold (5,754 chars) removed in v2.0.64 + render swallow fixed. BUT #6158 has MULTIPLE
scattered leaked planning/reasoning blocks (this post is heavily AI-scaffold-contaminated):
- ~char 41350+: the "I'll outline in detail with char estimates: 1 Intro 600, 2 Day 1-3 2000 …
  12 Selection scorecard 1800, Total ~25k" outline + "I'll start drafting mentally with quality"
  + "Opening: …" / "Day 1-3: …" drafting notes + markup self-instructions.
- Possibly others further in (scan for self-referential markers: "I can have multiple h2",
  "to be safe", "char estimates", "I'll outline", "drafting mentally", "avoid unsupported",
  "don't invent", planning-notes about structure).
These are NOT article prose. Full cleanup = find each block's real-content boundaries and excise
(same discipline as fix_5453_scaffold.php), or hand to an editor. Do NOT blind-regex — blocks are
interleaved with real article text.

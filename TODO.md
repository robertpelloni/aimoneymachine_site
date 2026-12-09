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

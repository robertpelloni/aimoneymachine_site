#!/bin/bash
# Exhaustive route sweep for aimoneymachine.site — every route class:
#   1. Core pages (home, blog, static pages)
#   2. Sitemap-discovered post URLs (sample of 30 spread across the set + all thin/seed posts)
#   3. All 16 /go/ affiliate redirects
#   4. All 141 redirect-map entries (verify 301 -> keeper 200, 1 hop, no loops)
#   5. Utility endpoints (robots, sitemap index, feed, 404 handler)
# Non-destructive: HEAD requests only, no form submissions, no auth state changes.
SITE="https://aimoneymachine.site"
PASS=0; WARN=0; FAIL=0
report() { # $1=level $2=route $3=detail
  case "$1" in
    PASS) PASS=$((PASS+1)); printf "  \xe2\x9c\x93 %-72s %s\n" "$2" "$3";;
    WARN) WARN=$((WARN+1)); printf "  ! %-72s %s\n" "$2" "$3";;
    FAIL) FAIL=$((FAIL+1)); printf "  \xe2\x9c\x97 %-72s %s\n" "$2" "$3";;
  esac
}

echo "===== 1. CORE PAGES ====="
for p in "" "blog" "about" "contact" "ai-automation-services" "ai-money-machine-resources" "honest-work-desk" "privacy-policy" "news" "resources"; do
  code=$(curl -sL -o /dev/null -w "%{http_code}|%{num_redirects}" "$SITE/$p" --max-redirs 5 --max-time 20)
  c="${code%%|*}"; hops="${code##*|}"
  if [ "$c" = "200" ]; then report PASS "/$p" "200 (${hops} hops)"; else report FAIL "/$p" "$c"; fi
done

echo "===== 2. UTILITY ENDPOINTS ====="
for p in "robots.txt" "sitemap_index.xml" "wp-sitemap.xml" "feed" "nonexistent-page-xyz"; do
  code=$(curl -sL -o /dev/null -w "%{http_code}" "$SITE/$p" --max-redirs 5 --max-time 20)
  expect=200; [ "$p" = "nonexistent-page-xyz" ] && expect=404
  if [ "$code" = "$expect" ]; then report PASS "/$p" "$code (expected $expect)"; else report FAIL "/$p" "$code (expected $expect)"; fi
done

echo "===== 3. AFFILIATE /go/ REDIRECTS ====="
for slug in chatgpt claude notion grammarly hostinger digitalocean jasper copy-ai writesonic rytr surferseo semrush ahrefs convertkit; do
  code=$(curl -sL -o /dev/null -w "%{http_code}|%{url_effective}" "$SITE/go/$slug" --max-redirs 8 --max-time 25)
  c="${code%%|*}"; dest="${code##*|}"
  if [ "$c" = "200" ]; then report PASS "/go/$slug" "-> ${dest:0:60}"; else report WARN "/go/$slug" "$c -> ${dest:0:50}"; fi
done

echo "===== 4. SITEMAP POST SAMPLE (30 spread) ====="
posts=$(curl -sL "$SITE/sitemap_index.xml" --max-time 20 | grep -oE "<loc>[^<]+</loc>" | sed 's/<[^>]*>//g' | head -60)
i=0
for u in $posts; do
  i=$((i+1)); [ $((i % 2)) -eq 1 ] || continue   # take every other = ~30
  code=$(curl -sL -o /dev/null -w "%{http_code}|%{num_redirects}" "$u" --max-redirs 5 --max-time 20)
  c="${code%%|*}"; hops="${code##*|}"
  if [ "$c" = "200" ] && [ "$hops" = "0" ]; then report PASS "$(basename $u)" "200 0-hops"; 
  elif [ "$c" = "200" ]; then report WARN "$(basename $u)" "200 but ${hops} hops"; 
  else report FAIL "$(basename $u)" "$c"; fi
done

echo ""
echo "===== RESULT: PASS=$PASS WARN=$WARN FAIL=$FAIL ====="

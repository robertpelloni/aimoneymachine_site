#!/bin/bash
# Dashboard wiring audit: extract every /api/* call from dashboard.html and
# verify each against the live orchestrator (:8082) and proxy (:8083).
# A UI control that calls a 404/dead endpoint is a silent no-op defect.
F=/opt/aimoneymachine/bin/dashboard.html
echo "=== ENDPOINTS CALLED BY dashboard.html ==="
grep -oE "(fetch|axios|XMLHttpRequest|open)\s*\(\s*[\`'\"]/?api/[^\`'\"]*" "$F" 2>/dev/null | grep -oE "/api/[a-zA-Z0-9_/-]+" | sort -u > /tmp/ui_endpoints.txt
# also catch template-literal and quoted api paths anywhere
grep -oE "[\`'\"]/?api/[a-zA-Z0-9_/-]+" "$F" | sed "s/[\`'\"]//" | sed "s|^api|/api|" | sort -u >> /tmp/ui_endpoints.txt
sort -u /tmp/ui_endpoints.txt | tee /tmp/ui_eps_final.txt
echo ""
echo "=== LIVE CHECK (orchestrator :8082) ==="
while read -r ep; do
  [ -z "$ep" ] && continue
  # GET-shaped check; some are POST-only dispatch endpoints, noted as such
  code=$(curl -s -o /dev/null -w "%{http_code}" "http://localhost:8082$ep" --max-time 8)
  printf "  %-42s :8082 -> %s\n" "$ep" "$code"
done < /tmp/ui_eps_final.txt
echo ""
echo "=== PROXY FALLBACK CHECK (:8083) — 20B 'offline' body = dead feature ==="
while read -r ep; do
  [ -z "$ep" ] && continue
  out=$(curl -s "http://localhost:8083$ep" --max-time 8)
  code=$(curl -s -o /dev/null -w "%{http_code}" "http://localhost:8083$ep" --max-time 8)
  size=${#out}
  flag=""
  [ "$size" -le 25 ] && flag="  <-- FALLBACK/EMPTY"
  printf "  %-42s :8083 -> %s (%sB)%s\n" "$ep" "$code" "$size" "$flag"
done < /tmp/ui_eps_final.txt

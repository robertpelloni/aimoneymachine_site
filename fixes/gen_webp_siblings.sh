#!/bin/bash
# WebP sibling generation (v2.0.53 work). NON-DESTRUCTIVE by design:
# every original .jpg/.png stays in place; we only ADD <name>.webp siblings.
# Serving strategy is nginx content-negotiation (separate step), so a rollback
# is just "delete siblings + revert one nginx snippet" — no content rewrites,
# no WP metadata changes, no srcset surgery.
# cwebp quality 82: visually near-indistinguishable at web sizes; typically
# 25-35% smaller than even an optimized JPEG.
set -u
cd /var/www/aimoneymachine/wp-content/uploads || exit 1

made=0; skipped=0; failed=0
while IFS= read -r -d "" f; do
  out="${f%.*}.webp"
  if [ -f "$out" ]; then skipped=$((skipped+1)); continue; fi
  if nice -n 15 ionice -c 3 cwebp -quiet -q 82 "$f" -o "$out" 2>/dev/null; then
    made=$((made+1))
  else
    failed=$((failed+1))
  fi
done < <(find . -type f \( -iname "*.jpg" -o -iname "*.jpeg" -o -iname "*.png" \) -print0)

echo "=== WEBP GENERATION RESULT ==="
echo "  created:  $made"
echo "  skipped (already exists): $skipped"
echo "  failed:   $failed"
jpg_bytes=$(find . -type f \( -iname "*.jpg" -o -iname "*.jpeg" -o -iname "*.png" \) -printf "%s\n" | awk '{s+=$1} END {print s+0}')
webp_bytes=$(find . -type f -iname "*.webp" -printf "%s\n" | awk '{s+=$1} END {print s+0}')
printf "  originals: %.1f MB | webp siblings: %.1f MB\n" "$(echo "$jpg_bytes/1048576" | bc -l)" "$(echo "$webp_bytes/1048576" | bc -l)"
df -h / | tail -1

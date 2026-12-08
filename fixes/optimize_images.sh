#!/bin/bash
# Lossless image optimization sweep (v2.0.52 work).
# WHY lossless only: these are live production assets — pixel output must not
# change. jpegoptim --strip-all removes metadata only (Huffman re-encode stays
# lossless); optipng -o2 is lossless PNG recompression. A lossy pass (WebP
# conversion / quality caps) needs content-reference rewrites and is scoped
# as a later roadmap item.
# Throttled: nice 15 + ionice idle class so the 2-core box stays responsive.
set -u
cd /var/www/aimoneymachine/wp-content/uploads || exit 1
before=$(du -sb . | cut -f1)

echo "=== JPEG sweep (lossless, metadata stripped) ==="
find . -type f \( -iname "*.jpg" -o -iname "*.jpeg" \) -print0 |
  xargs -0 -n 50 nice -n 15 ionice -c 3 jpegoptim --strip-all --quiet --all-progressive 2>/dev/null | tail -1
jpg_done=$(find . -type f \( -iname "*.jpg" -o -iname "*.jpeg" \) | wc -l)

echo "=== PNG sweep (optipng -o2, lossless) ==="
find . -type f -iname "*.png" -print0 |
  xargs -0 -n 25 nice -n 15 ionice -c 3 optipng -o2 -quiet 2>/dev/null
png_done=$(find . -type f -iname "*.png" | wc -l)

after=$(du -sb . | cut -f1)
echo "=== RESULT ==="
echo "  jpg/jpeg processed: $jpg_done"
echo "  png processed:      $png_done"
printf "  before: %.1f MB\n" "$(echo "$before/1048576" | bc -l)"
printf "  after:  %.1f MB\n" "$(echo "$after/1048576" | bc -l)"
printf "  saved:  %.1f MB\n" "$(echo "($before-$after)/1048576" | bc -l)"
df -h / | tail -1

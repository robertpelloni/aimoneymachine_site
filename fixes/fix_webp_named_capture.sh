#!/bin/bash
# WebP negotiation FIX (v2.0.53): named capture instead of positional $1.
#
# ROOT CAUSE of the first-pass failure: the sibling lookup used the positional
# capture ($1) in the SAME try_files argument list where $webp_ext is expanded.
# $webp_ext comes from a regex-keyed map (map $http_accept $webp_ext), and map
# evaluation executes its own regex match — which overwrites the positional
# capture slots ($1..$9) as a side effect. So $1 was empty/garbage at lookup
# time, the .webp stem never resolved, and nginx fell back to the original.
# Named captures survive unrelated regex evaluation — the documented fix.
#
# Also adds `Vary: Accept` so shared caches never serve a WebP to a client
# that can't decode it (cache-correctness for the negotiation).
set -eu
SITE=/etc/nginx/sites-enabled/aimoneymachine

python3 - "$SITE" <<'PYEOF'
import sys
path = sys.argv[1]
src = open(path).read()
old = '''    location ~* ^/wp-content/uploads/(.+)\\.(jpe?g|png)$ {
        try_files /wp-content/uploads/$1$webp_ext $uri =404;'''
new = '''    location ~* ^/wp-content/uploads/(?<imgstem>.+)\\.(jpe?g|png)$ {
        # named capture: positional $1 is clobbered by the regex-keyed map's
        # own evaluation when both appear in try_files (see header comment).
        try_files /wp-content/uploads/$imgstem$webp_ext $uri =404;
        add_header Vary Accept always;'''
assert old in src, "first-pass block not found; aborting (idempotent guard)"
src = src.replace(old, new, 1)
open(path, "w").write(src)
print("  patched: named capture + Vary Accept")
PYEOF

echo "=== nginx -t ==="
nginx -t 2>&1 | tail -2
systemctl reload nginx && echo "  reloaded"

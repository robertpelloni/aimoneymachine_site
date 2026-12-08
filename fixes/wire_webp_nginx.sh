#!/bin/bash
# WebP content negotiation wiring (v2.0.53). NON-DESTRUCTIVE:
#  - site config backed up to sites-available before any edit
#  - originals stay the fallback for every request (clients w/o webp support)
#  - rollback = restore backup + rm webp-map.conf + reload
#
# Design notes (the WHY):
#  - The map lives in http context (conf.d/*.conf) because nginx maps cannot
#    live inside a server block.
#  - Sibling layout is <name>.webp (extension REPLACED, e.g. foo.jpg -> foo.webp),
#    so try_files needs the extensionless stem: capture $1 = uploads subpath
#    without extension, try /wp-content/uploads/$1$webp_ext, fall back to $uri.
#  - This is a regex location matching ONLY image extensions under uploads,
#    placed BEFORE the generic static regex so it wins for those files. It does
#    NOT shadow the earlier deny rules (those match .php paths).
#  - Direct .webp requests are added to the generic static block so they get
#    the same expires/cache headers as other static assets.
set -eu

STAMP=$(date +%Y%m%d-%H%M%S)
SITE=/etc/nginx/sites-enabled/aimoneymachine

cp "$SITE" "/etc/nginx/sites-available/aimoneymachine.bak-webp-$STAMP"
echo "  backup: /etc/nginx/sites-available/aimoneymachine.bak-webp-$STAMP"

cat > /etc/nginx/conf.d/webp-map.conf <<'EOF'
# WebP content negotiation (added v2.0.53).
# $webp_ext is ".webp" when the client advertises WebP support, empty otherwise.
# Used by the uploads image location in the aimoneymachine site config to try
# a .webp sibling first and fall back to the original asset.
map $http_accept $webp_ext {
    default "";
    "~*image/webp" ".webp";
}
EOF
echo "  wrote /etc/nginx/conf.d/webp-map.conf"

python3 - "$SITE" <<'PYEOF'
import re, sys
path = sys.argv[1]
src = open(path).read()

# 1. Insert the uploads image location BEFORE the generic static-assets regex
#    (regex locations are first-match in order of appearance).
negotiation = '''    # WebP negotiation (v2.0.53): serve <name>.webp sibling to capable clients,
    # fall back to the original asset otherwise. Sibling stem = $1 (no extension).
    location ~* ^/wp-content/uploads/(.+)\.(jpe?g|png)$ {
        try_files /wp-content/uploads/$1$webp_ext $uri =404;
        expires 30d;
        access_log off;
    }

'''
marker = "    location ~* \\.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {"
if "webp_ext" in src:
    print("  negotiation block already present - idempotent skip")
else:
    assert marker in src, "static-assets marker not found; aborting"
    src = src.replace(marker, negotiation + marker, 1)
    print("  inserted uploads webp negotiation location")

# 2. Add webp to the generic static extension list so direct .webp gets headers.
src2 = src.replace(
    "location ~* \\.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {",
    "location ~* \\.(js|css|png|jpg|jpeg|gif|ico|svg|webp|woff|woff2|ttf|eot)$ {",
)
if src2 != src:
    print("  added webp to generic static extension list")
    src = src2

open(path, "w").write(src)
print("  site config updated")
PYEOF

echo "=== nginx -t ==="
nginx -t
echo "=== reload ==="
systemctl reload nginx && echo "  reloaded"

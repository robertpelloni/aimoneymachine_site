#!/usr/bin/env python3
"""Edge CDP E2E Audit for aimoneymachine.site."""
import json
import sys
import time
import urllib.error
import urllib.request

CDP_BASE = "http://127.0.0.1:9222"
TARGET_URL = "https://aimoneymachine.site"
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64)"

ROUTES = [
    "/", "/blog", "/feed", "/sitemap_index.xml", "/robots.txt",
    "/best-free-ai-tools-for-passive-income-in-2025/",
    "/how-to-build-a-money-making-ai-agent-at-zero-cost/",
    "/category/ai-automation/", "/category/ai-business-tools/",
    "/category/content-creation/", "/category/crypto-trading/",
    "/category/e-commerce/", "/category/investing/",
    "/category/money-making/", "/category/seo-marketing/",
    "/category/side-hustles/", "/category/digital-products/",
    "/category/lead-generation/", "/author/admin/",
    "/wp-json/wp/v2/posts?per_page=1", "/wp-json/",
    "/ai-money-machine-resources/",
    "/go/digitalocean/", "/go/grammarly/", "/go/hostinger/",
    "/about/", "/contact/", "/privacy-policy/",
    "/2026/", "/2026/06/", "/2026/07/", "/2026/08/",
    "/2026/11/",
]


def cdp_http(path):
    req = urllib.request.Request(f"{CDP_BASE}{path}", method="GET")
    with urllib.request.urlopen(req, timeout=10) as r:
        return json.loads(r.read())


def audit_routes():
    print("=== HTTP ROUTE SWEEP ===")
    results = []
    for route in ROUTES:
        url = TARGET_URL + route
        try:
            req = urllib.request.Request(
                url, headers={"User-Agent": UA})
            start = time.time()
            with urllib.request.urlopen(req, timeout=15) as r:
                elapsed = time.time() - start
                body = r.read(50000).decode(
                    "utf-8", errors="replace")
                issues = []
                if r.status >= 400:
                    issues.append(f"HTTP {r.status}")
                if ("Content generation failed"
                        in body):
                    issues.append("BROKEN_CONTENT")
                if ("Fatal error" in body
                        or "Parse error" in body):
                    issues.append("PHP_ERROR")
                if elapsed > 3.0:
                    issues.append(f"SLOW {elapsed:.1f}s")
                icon = "OK" if not issues else "WARN"
                label = " | ".join(issues) if issues else "clean"
                results.append({
                    "route": route, "status": r.status,
                    "time": round(elapsed, 2), "issues": issues,
                })
                print(f"  [{icon}] {route:55s} "
                      f"{r.status} ({elapsed:.2f}s) {label}")
        except urllib.error.HTTPError as e:
            results.append({"route": route, "status": e.code,
                            "time": 0, "issues": [f"HTTP {e.code}"]})
            print(f"  [ERR] {route:55s} {e.code}")
        except Exception as e:
            msg = str(e)[:50]
            results.append({"route": route, "status": 0,
                            "time": 0, "issues": [msg]})
            print(f"  [ERR] {route:55s} {msg}")
    return results


def audit_content():
    print("\n=== CONTENT QUALITY SPOT CHECK ===")
    api = (f"{TARGET_URL}/wp-json/wp/v2/posts"
           "?per_page=5&_fields=id,title,content")
    req = urllib.request.Request(api, headers={"User-Agent": UA})
    with urllib.request.urlopen(req, timeout=15) as r:
        posts = json.loads(r.read())
    for post in posts:
        title = post.get("title", {}).get("rendered", "?")
        content = post.get("content", {}).get("rendered", "")
        issues = []
        if "**" in content and "<strong>" not in content:
            issues.append("RAW_BOLD")
        if "##" in content and "<h2>" not in content:
            issues.append("RAW_HEADING")
        if "```" in content:
            issues.append("RAW_CODEBLOCK")
        if "[Model:" in content or "[GPT-" in content:
            issues.append("MODEL_TAGS")
        if len(content) < 3000:
            issues.append(f"THIN ({len(content)} chars)")
        icon = "OK" if not issues else "WARN"
        label = " | ".join(issues) if issues else "CLEAN"
        print(f"  [{icon}] [{post['id']}] {title[:55]}: {label}")


def audit_interactive():
    print("\n=== INTERACTIVE ENDPOINTS ===")
    for path in ["/go/digitalocean/", "/go/grammarly/",
                 "/go/hostinger/"]:
        url = TARGET_URL + path
        try:
            req = urllib.request.Request(
                url, headers={"User-Agent": UA})
            with urllib.request.urlopen(req, timeout=15) as r:
                print(f"  [OK] {path} -> {r.url[:60]}")
        except urllib.error.HTTPError as e:
            loc = ""
            if e.code in (301, 302):
                loc = e.headers.get(
                    "Location", "?")[:60]
            if e.code in (301, 302):
                print(f"  [OK] {path} -> {loc}")
            else:
                print(f"  [ERR] {path} -> HTTP {e.code}")
        except Exception as e:
            print(f"  [ERR] {path} -> {str(e)[:60]}")

    endpoints = ["/wp-json/wp/v2/posts?per_page=1",
                 "/wp-json/wp/v2/categories",
                 "/wp-json/wp/v2/pages?per_page=1"]
    for endpoint in endpoints:
        url = TARGET_URL + endpoint
        try:
            req = urllib.request.Request(
                url, headers={"User-Agent": UA})
            with urllib.request.urlopen(req, timeout=15) as r:
                data = json.loads(r.read())
                count = len(data) if isinstance(data, list) else 1
                print(f"  [OK] {endpoint} -> {r.status} ({count} items)")
        except Exception as e:
            print(f"  [ERR] {endpoint} -> {str(e)[:60]}")


if __name__ == "__main__":
    print("=" * 70)
    print("EDGE CDP E2E AUDIT - aimoneymachine.site")
    print("=" * 70)
    try:
        version = cdp_http("/json/version")
        print(f"\n  Browser: {version.get('Browser', '?')}")
    except Exception as e:
        print(f"  CDP unavailable: {e}")
        sys.exit(1)

    route_results = audit_routes()
    audit_content()
    audit_interactive()

    print("\n" + "=" * 70)
    print("AUDIT SUMMARY")
    print("=" * 70)
    passed = sum(1 for r in route_results if not r["issues"])
    warned = sum(1 for r in route_results
                 if r["issues"] and 0 < r["status"] < 400)
    failed = sum(1 for r in route_results
                 if r["status"] >= 400 or r["status"] == 0)
    print(f"  Routes tested: {len(route_results)}")
    print(f"  PASS: {passed}")
    print(f"  WARN: {warned}")
    print(f"  FAIL: {failed}")
    if warned or failed:
        print("\n  Issues:")
        for r in route_results:
            if r["issues"]:
                print(f"    {r['route']}: {' | '.join(r['issues'])}")

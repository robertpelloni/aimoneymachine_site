#!/usr/bin/env python3
"""
Edge CDP E2E Audit for aimoneymachine.site
Attaches telemetry listeners and sweeps all routes.
"""
import json, time, urllib.request, urllib.error, sys

CDP_BASE = "http://127.0.0.1:9222"
TARGET_URL = "https://aimoneymachine.site"

# Sitemap-based route manifest (from prior discovery)
ROUTES = [
    "/",
    "/blog",
    "/feed",
    "/sitemap_index.xml",
    "/robots.txt",
    "/best-free-ai-tools-for-passive-income-in-2025/",
    "/how-to-build-a-money-making-ai-agent-at-zero-cost/",
    "/category/ai-automation/",
    "/category/ai-business-tools/",
    "/category/content-creation/",
    "/category/crypto-trading/",
    "/category/e-commerce/",
    "/category/investing/",
    "/category/money-making/",
    "/category/seo-marketing/",
    "/category/side-hustles/",
    "/category/digital-products/",
    "/category/lead-generation/",
    "/author/admin/",
    "/wp-json/wp/v2/posts?per_page=1",
    "/wp-json/",
    "/ai-money-machine-resources/",
    "/go/digitalocean/",
    "/go/grammarly/",
    "/about/",
    "/contact/",
    "/privacy-policy/",
    "/2026/",
    "/2026/06/",
    "/2026/07/",
    "/2026/08/",
    "/2026/09/",
    "/2026/10/",
    "/2026/11/",
    "/2026/12/",
]

def cdp_http(method, path):
    """HTTP-based CDP calls (for /json/* endpoints)"""
    url = f"{CDP_BASE}{path}"
    req = urllib.request.Request(url, method=method)
    with urllib.request.urlopen(req, timeout=10) as r:
        return json.loads(r.read())

def cdp_ws_send(ws_url, method, params=None, session_id=None):
    """Send a CDP command via WebSocket"""
    try:
        import websocket
    except ImportError:
        return None
    
    ws = websocket.create_connection(ws_url, timeout=10)
    msg_id = 1
    cmd = {"id": msg_id, "method": method}
    if params:
        cmd["params"] = params
    if session_id:
        cmd["sessionId"] = session_id
    ws.send(json.dumps(cmd))
    
    # Collect responses for a short window
    events = []
    start = time.time()
    while time.time() - start < 3:
        try:
            ws.settimeout(1)
            resp = json.loads(ws.recv())
            if resp.get("id") == msg_id:
                ws.close()
                return resp
            events.append(resp)
        except:
            break
    ws.close()
    return {"events": events}

def audit_routes_http():
    """Quick HTTP-based route audit (status codes, response times)"""
    results = []
    print("=== HTTP ROUTE SWEEP ===")
    for route in ROUTES:
        url = TARGET_URL + route
        try:
            req = urllib.request.Request(url, headers={
                "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36"
            })
            start = time.time()
            with urllib.request.urlopen(req, timeout=15) as r:
                elapsed = time.time() - start
                body = r.read(50000)  # Read up to 50KB for error checking
                content = body.decode('utf-8', errors='replace')
                
                # Check for common issues
                issues = []
                if r.status >= 400:
                    issues.append(f"HTTP {r.status}")
                if "Content generation failed" in content:
                    issues.append("BROKEN_CONTENT")
                if "Fatal error" in content or "Parse error" in content:
                    issues.append("PHP_ERROR")
                if "Database Error" in content:
                    issues.append("DB_ERROR")
                if "404" in content[:500] and "not found" in content[:500].lower():
                    issues.append("NOT_FOUND_PAGE")
                if elapsed > 3.0:
                    issues.append(f"SLOW {elapsed:.1f}s")
                
                status_icon = "✅" if not issues else "⚠️"
                results.append({
                    "route": route,
                    "status": r.status,
                    "time": round(elapsed, 2),
                    "issues": issues,
                    "size": len(body)
                })
                issues_str = " | ".join(issues) if issues else "OK"
                print(f"  {status_icon} {route:55s} {r.status} ({elapsed:.2f}s) {issues_str}")
                
        except urllib.error.HTTPError as e:
            results.append({"route": route, "status": e.code, "time": 0, "issues": [f"HTTP {e.code}"], "size": 0})
            print(f"  ❌ {route:55s} {e.code}")
        except Exception as e:
            results.append({"route": route, "status": 0, "time": 0, "issues": [str(e)[:50]], "size": 0})
            print(f"  ❌ {route:55s} ERROR: {str(e)[:60]}")
    
    return results

def audit_content_quality():
    """Check specific posts for quality issues"""
    print("\n=== CONTENT QUALITY SPOT CHECK ===")
    
    # Get a sample of posts via WP API
    try:
        req = urllib.request.Request(
            f"{TARGET_URL}/wp-json/wp/v2/posts?per_page=5&_fields=id,title,content",
            headers={"User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36"}
        )
        with urllib.request.urlopen(req, timeout=15) as r:
            posts = json.loads(r.read())
        
        for post in posts:
            title = post.get("title", {}).get("rendered", "?")
            content = post.get("content", {}).get("rendered", "")
            issues = []
            
            # Check for raw markdown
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
            
            status = "✅" if not issues else "⚠️"
            issues_str = " | ".join(issues) if issues else "CLEAN"
            print(f"  {status} [{post['id']}] {title[:55]}: {issues_str}")
            
    except Exception as e:
        print(f"  ❌ API error: {str(e)[:80]}")

def audit_interactive():
    """Test interactive endpoints"""
    print("\n=== INTERACTIVE ENDPOINTS ===")
    
    # Test affiliate redirects
    for path in ["/go/digitalocean/", "/go/grammarly/", "/go/hostinger/"]:
        url = TARGET_URL + path
        try:
            req = urllib.request.Request(url, headers={
                "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36"
            })
            with urllib.request.urlopen(req, timeout=15) as r:
                final_url = r.url
                print(f"  ✅ {path} → {final_url[:60]}")
        except urllib.error.HTTPError as e:
            if e.code in [301, 302]:
                print(f"  ✅ {path} → {e.headers.get('Location','?')[:60]}")
            else:
                print(f"  ❌ {path} → HTTP {e.code}")
        except Exception as e:
            print(f"  ❌ {path} → {str(e)[:60]}")
    
    # Test WP REST API
    for endpoint in ["/wp-json/wp/v2/posts?per_page=1", "/wp-json/wp/v2/categories", "/wp-json/wp/v2/pages?per_page=1"]:
        url = TARGET_URL + endpoint
        try:
            req = urllib.request.Request(url, headers={
                "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36"
            })
            with urllib.request.urlopen(req, timeout=15) as r:
                data = json.loads(r.read())
                count = len(data) if isinstance(data, list) else 1
                print(f"  ✅ {endpoint} → {r.status} ({count} items)")
        except Exception as e:
            print(f"  ❌ {endpoint} → {str(e)[:60]}")

if __name__ == "__main__":
    print("=" * 70)
    print("EDGE CDP E2E AUDIT — aimoneymachine.site")
    print("=" * 70)
    
    # Check CDP availability
    try:
        version = cdp_http("GET", "/json/version")
        print(f"\n  Browser: {version.get('Browser', '?')}")
        print(f"  Protocol: {version.get('Protocol-Version', '?')}")
    except Exception as e:
        print(f"  ❌ CDP unavailable: {e}")
        sys.exit(1)
    
    # Run HTTP-based audits
    route_results = audit_routes_http()
    audit_content_quality()
    audit_interactive()
    
    # Summary
    print("\n" + "=" * 70)
    print("AUDIT SUMMARY")
    print("=" * 70)
    passed = sum(1 for r in route_results if not r["issues"])
    warned = sum(1 for r in route_results if r["issues"] and r["status"] < 400)
    failed = sum(1 for r in route_results if r["status"] >= 400 or r["status"] == 0)
    total = len(route_results)
    
    print(f"  Routes tested: {total}")
    print(f"  ✅ PASS: {passed}")
    print(f"  ⚠️ WARN: {warned}")
    print(f"  ❌ FAIL: {failed}")
    
    if warned > 0 or failed > 0:
        print(f"\n  Issues found:")
        for r in route_results:
            if r["issues"]:
                print(f"    {r['route']}: {' | '.join(r['issues'])}")

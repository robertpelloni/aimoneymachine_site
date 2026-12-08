#!/usr/bin/env python3
"""Regenerate featured images for posts whose featured attachment was a
broken /tmp/wp_img_*.jpg path (files never landed in uploads and are gone).

Why this exists: the original featured-image pipeline registered attachments
with an absolute /tmp path as _wp_attached_file. WP derives image URLs from
that meta, so all 397 featured images 404'd. 166 posts were repaired by
reusing in-content images (repair_featured_images.php); this script handles
the remaining posts that have no usable image.

Method (same proven approach as auto_images.py):
  1. Build a prompt from the post title.
  2. Download from Pollinations (with retries + rate-limit backoff).
  3. `wp media import` — this copies the file into uploads properly and
     returns a real attachment ID.
  4. Set that attachment as the post's featured image (_thumbnail_id).
  5. Delete the temp file only AFTER a successful import.

Throttled to stay below normal priority (nice + inter-request sleep).
"""
import json
import os
import subprocess
import sys
import time
import urllib.parse

WP = ['wp', '--allow-root', '--path=/var/www/aimoneymachine']
POLLINATIONS = 'https://image.pollinations.ai/prompt'
IMAGE_DIR = '/tmp'
REGEN_LIST = '/opt/aimoneymachine/needs_image_regen.txt'
LOG = '/opt/aimoneymachine/logs/regen_featured.log'
SITE = 'https://aimoneymachine.site'


def log(msg):
    # Logging must never crash the job — swallow I/O errors here so a full
    # disk or missing log dir can't abort the regeneration loop.
    try:
        os.makedirs(os.path.dirname(LOG), exist_ok=True)
        line = '[%s] %s' % (time.strftime('%Y-%m-%d %H:%M:%S'), msg)
        print(line, flush=True)
        with open(LOG, 'a') as f:
            f.write(line + '\n')
    except Exception as e:
        print('log write failed: %s' % e, flush=True)


def wp(args, timeout=60):
    """Run a wp-cli command and return (returncode, stdout).

    subprocess.run throws on spawn failure or timeout; return a sentinel
    (-1, '') instead of letting that kill the batch.
    """
    try:
        r = subprocess.run(WP + args, capture_output=True, text=True, timeout=timeout)
        return r.returncode, r.stdout.strip()
    except Exception as e:
        log('    wp(%s) failed: %s' % (args[0], e))
        return -1, ''


def get_post(pid):
    rc, out = wp(['post', 'get', str(pid), '--fields=ID,post_title', '--format=json'])
    if rc != 0 or not out:
        return None
    try:
        return json.loads(out)
    except Exception:
        return None


def download_image(prompt, filename):
    """Fetch a hero image into IMAGE_DIR. Returns local path or None.

    Pollinations intermittently returns 503/402 under load (transient, not a
    hard paywall — a plain retry succeeded), so back off generously between
    attempts and fall back to picsum.photos (needs -L: it 302s to the image)
    before giving up.
    """
    encoded = urllib.parse.quote(prompt)
    # time.time() always returns a float; guard the cast anyway so a bad value
    # can't abort the download loop.
    try:
        seed = int(time.time()) % 100000
    except (TypeError, ValueError):
        seed = 0
    url = '%s/%s?width=1200&height=675&nologo=true&seed=%d' % (
        POLLINATIONS, encoded, seed)
    fp = os.path.join(IMAGE_DIR, filename)
    for attempt in range(4):
        try:
            r = subprocess.run(
                ['curl', '-s', '-o', fp, '-w', '%{http_code}', url, '--max-time', '90'],
                capture_output=True, text=True, timeout=100)
            code = r.stdout.strip()
            if code == '200' and os.path.exists(fp) and os.path.getsize(fp) > 1000:
                return fp
            if code in ('429', '503', '402'):
                wait = 30 * (attempt + 1)
                log('    HTTP %s (transient), waiting %ds' % (code, wait))
                time.sleep(wait)
            else:
                log('    HTTP %s, retry in 15s (attempt %d)' % (code, attempt + 1))
                time.sleep(15)
        except Exception as e:
            log('    download error: %s' % e)
            time.sleep(15)

    # Fallback: picsum.photos serves real photography and 302-redirects to
    # the image, so -L is required. Deterministic per post via its seed URL.
    try:
        # filename looks like regen_feat_<pid>.jpg; use its bare name as the
        # picsum seed so each post keeps a stable fallback image.
        seed_name = os.path.splitext(os.path.basename(filename))[0]
        fb = 'https://picsum.photos/seed/{}/1200/675'.format(seed_name)
        r = subprocess.run(
            ['curl', '-sL', '-o', fp, '-w', '%{http_code}', fb, '--max-time', '60'],
            capture_output=True, text=True, timeout=70)
        if r.stdout.strip() == '200' and os.path.exists(fp) and os.path.getsize(fp) > 1000:
            log('    used picsum fallback')
            return fp
        log('    picsum fallback failed (HTTP {})'.format(r.stdout.strip()))
    except Exception as e:
        log('    picsum fallback error: {}'.format(e))
    return None


def main():
    # Optional argv[1] overrides the regen list (used for smoke tests on a
    # single post without touching the real list).
    regen_list = sys.argv[1] if len(sys.argv) > 1 else REGEN_LIST
    if not os.path.isfile(regen_list):
        log('No regen list at %s — nothing to do' % regen_list)
        return

    try:
        with open(regen_list) as f:
            ids = [l.strip() for l in f if l.strip().isdigit()]
    except Exception as e:
        log('Cannot read regen list: %s' % e)
        return

    log('=' * 60)
    log('REGENERATE FEATURED IMAGES: %d posts' % len(ids))
    log('=' * 60)

    ok = 0
    fail = 0
    for i, pid in enumerate(ids):
        post = get_post(pid)
        if not post:
            log('[%d/%d] #%s: post not found, skipping' % (i + 1, len(ids), pid))
            fail += 1
            continue

        title = (post.get('post_title') or '').strip() or ('Post ' + pid)
        prompt = ('Professional blog hero image for: %s. '
                  'Modern clean tech design, minimalist, high quality, '
                  'no text, no words, no letters.' % title)

        log('[%d/%d] #%s %s' % (i + 1, len(ids), pid, title[:55]))
        fn = 'regen_feat_%s.jpg' % pid
        fp = download_image(prompt, fn)
        if not fp:
            log('    FAILED to download image')
            fail += 1
            continue

        # wp media import copies the file into uploads and returns the new
        # attachment ID on stdout. This is the step the old pipeline skipped.
        rc, out = wp(['media', 'import', fp,
                      '--title=Featured: ' + title[:60],
                      '--porcelain'], timeout=90)
        if rc != 0 or not out.strip().isdigit():
            log('    media import failed (rc=%s out=%r)' % (rc, out[:80]))
            fail += 1
            try:
                os.unlink(fp)
            except OSError:
                pass
            continue

        att_id = out.strip()
        rc2, _ = wp(['post', 'meta', 'update', str(pid), '_thumbnail_id', att_id])
        if rc2 == 0:
            ok += 1
            log('    OK: featured image -> attachment #%s' % att_id)
        else:
            fail += 1
            log('    FAILED to set _thumbnail_id')

        try:
            os.unlink(fp)
        except OSError:
            pass

        # Be gentle on the free image API and the box.
        time.sleep(6)

    log('DONE: %d repaired, %d failed' % (ok, fail))


if __name__ == '__main__':
    # Run below normal priority so the server stays responsive. os.nice is
    # Unix-only and absent from the type stubs on other platforms, so reach
    # it via getattr instead of a direct attribute reference.
    nice_fn = getattr(os, 'nice', None)
    if callable(nice_fn):
        try:
            nice_fn(10)
        except Exception:
            pass
    main()

"""
Capture the screenshots used in the README and docs from a running install
that has the demo profiles (php bin/ovilink demo).

    E2E_BASE=http://127.0.0.1:8090 E2E_USER=admin@example.com E2E_PASS=... python tests/e2e/screenshots.py
"""
import os
from playwright.sync_api import sync_playwright

BASE = os.environ.get('E2E_BASE', 'http://127.0.0.1:8090')
OUT = os.environ.get('E2E_SHOTS', 'docs/screenshots')
USER = os.environ.get('E2E_USER', 'admin@example.com')
PASS = os.environ.get('E2E_PASS', 'supersecret123')
CHROME = os.environ.get('E2E_CHROME')
os.makedirs(OUT + '/themes', exist_ok=True)

with sync_playwright() as p:
    kw = {'args': ['--no-sandbox']}
    if CHROME:
        kw['executable_path'] = CHROME
    b = p.chromium.launch(**kw)
    ctx = b.new_context(viewport={'width': 1440, 'height': 900}, device_scale_factor=2, color_scheme='light')
    page = ctx.new_page()
    page.goto(BASE + '/login')
    page.fill('#email', USER); page.fill('#password', PASS); page.click('button[type=submit]')
    page.wait_for_url('**/dashboard**')

    profiles = page.evaluate("fetch('/api/v1/profiles').then(r=>r.json()).then(d=>d.data)")
    maya = next(x for x in profiles if x['slug'] == 'maya-quinn')
    page.goto(f"{BASE}/dashboard/p/{maya['id']}")
    csrf = page.evaluate("JSON.parse(document.getElementById('bld-data').textContent).csrf")
    themes = page.evaluate("fetch('/api/v1/themes').then(r=>r.json()).then(d=>d.data.map(t=>t.key))")
    patch = "([id, body, t]) => fetch('/api/v1/profiles/' + id, {method:'PATCH', headers:{'Content-Type':'application/json','X-CSRF-Token':t}, body: JSON.stringify(body)}).then(r=>r.status)"

    phone = b.new_context(viewport={'width': 390, 'height': 844}, device_scale_factor=2)
    pp = phone.new_page()
    original = maya['theme']
    for key in themes:
        page.evaluate(patch, [maya['id'], {'theme': key, 'design': {'bg_type': 'theme'}}, csrf])
        pp.goto(f"{BASE}/maya-quinn")
        pp.wait_for_timeout(1300)
        pp.screenshot(path=f'{OUT}/themes/{key}.png')
        print('theme', key)
    page.evaluate(patch, [maya['id'], {'theme': original}, csrf])

    for slug in ['maya-quinn', 'north-street-coffee', 'the-velvet-hours', 'dr-ada-okafor']:
        pp.goto(f'{BASE}/{slug}')
        pp.wait_for_timeout(1300)
        pp.screenshot(path=f'{OUT}/profile-{slug}.png', full_page=True)
        print('profile', slug)

    page.goto(f"{BASE}/dashboard/p/{maya['id']}")
    page.wait_for_timeout(1800)
    page.screenshot(path=f'{OUT}/builder.png')
    page.click('[data-tab-btn=design]')
    page.wait_for_timeout(1200)
    page.screenshot(path=f'{OUT}/builder-design.png')
    page.evaluate("document.documentElement.dataset.theme='dark'")
    page.click('[data-tab-btn=blocks]')
    page.click('.bitem__main >> nth=1')
    page.wait_for_timeout(1200)
    page.screenshot(path=f'{OUT}/builder-dark.png')
    page.evaluate("document.documentElement.dataset.theme='light'")
    page.goto(BASE + '/dashboard'); page.wait_for_timeout(500)
    page.screenshot(path=f'{OUT}/dashboard.png')
    page.goto(f"{BASE}/dashboard/p/{maya['id']}/analytics?days=30"); page.wait_for_timeout(600)
    page.screenshot(path=f'{OUT}/analytics.png', full_page=True)
    page.goto(BASE + '/admin'); page.wait_for_timeout(400)
    page.screenshot(path=f'{OUT}/admin.png', full_page=True)
    b.close()
print('done')

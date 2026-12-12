"""
OviLink end-to-end journey (Playwright, Python).

Starts from a *fresh, uninstalled* copy served at E2E_BASE (default
http://127.0.0.1:8091) and walks the full product: web installer, profile
creation, builder (add/edit/reorder blocks, upload, design, publish, QR),
the public page as an anonymous visitor (click + signup), analytics,
tenant isolation and the mobile builder. Screenshots go to E2E_SHOTS.

    pip install playwright && python -m playwright install chromium
    php -S 127.0.0.1:8091 -t public public/index.php   # in a clean checkout
    python tests/e2e/journey.py
"""
import io, json, os, struct, sys, zlib
from playwright.sync_api import sync_playwright, expect

BASE = os.environ.get('E2E_BASE', 'http://127.0.0.1:8091')
SHOTS = os.environ.get('E2E_SHOTS', 'tests/e2e/output')
CHROME = os.environ.get('E2E_CHROME')  # optional path to a Chrome binary
os.makedirs(SHOTS, exist_ok=True)
ADMIN = ('owner@example.com', 'a-very-good-passphrase')
problems = []


def png_bytes(w=320, h=320, rgb=(124, 92, 255)):
    raw = b''.join(b'\x00' + bytes(rgb) * w for _ in range(h))
    def chunk(t, d):
        c = struct.pack('>I', len(d)) + t + d
        return c + struct.pack('>I', zlib.crc32(t + d) & 0xffffffff)
    return b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', w, h, 8, 2, 0, 0, 0)) + chunk(b'IDAT', zlib.compress(raw)) + chunk(b'IEND', b'')


def shot(page, name, full=False):
    page.screenshot(path=f'{SHOTS}/{name}.png', full_page=full)
    print('  📸', name)


def watch(page, label):
    page.on('pageerror', lambda e: problems.append(f'[{label}] JS error: {e}'))
    # 404/422 responses are expected where the journey deliberately probes validation and isolation.
    page.on('console', lambda m: problems.append(f'[{label}] console {m.type}: {m.text}') if m.type == 'error' and not ('Failed to load resource' in m.text and ('404' in m.text or '422' in m.text)) else None)


def step(msg):
    print('•', msg)


with sync_playwright() as p:
    launch = {'args': ['--no-sandbox']}
    if CHROME:
        launch['executable_path'] = CHROME
    browser = p.chromium.launch(**launch)
    ctx = browser.new_context(viewport={'width': 1440, 'height': 900}, color_scheme='light')
    page = ctx.new_page()
    watch(page, 'owner')

    step('Installer')
    page.goto(BASE + '/')
    expect(page).to_have_url(BASE + '/install')
    shot(page, '01-installer', full=True)
    page.check('input[name=mode][value=multi]')
    page.fill('#name', 'Olivia Owner')
    page.fill('#email', ADMIN[0])
    page.fill('#password', ADMIN[1])
    page.fill('#app_url', BASE)
    page.click('button[type=submit]')
    page.wait_for_url('**/dashboard/new**')
    shot(page, '02-new-profile', full=True)

    step('Create a profile with a starter and theme')
    page.fill('#title', 'Olivia Makes')
    page.fill('#slug', 'olivia')
    page.check('input[name=starter][value=creator]')
    page.click('label.theme-card:has(input[value=ovi])')
    page.click('button:has-text("Create profile")')
    page.wait_for_url('**/dashboard/p/**')
    pid = page.url.rstrip('/').split('/')[-1].split('?')[0]
    frame = page.frame_locator('iframe[data-frame]')
    expect(frame.locator('.ovl-name')).to_have_text('Olivia Makes', timeout=10000)
    expect(page.locator('.bitem[data-id]')).to_have_count(4)
    shot(page, '03-builder')

    step('Add a link block through the add sheet')
    page.click('button:has-text("Add block")')
    expect(page.locator('#add-dialog')).to_be_visible()
    shot(page, '04-add-block')
    page.click('#add-dialog .add-type:has-text("Link")')
    page.get_by_label('Title', exact=True).fill('Book a portrait session')
    page.get_by_label('Link', exact=True).fill('example.com/book')
    page.get_by_label('Subtitle', exact=True).fill('Weekends in Leeds')
    page.click('button:has-text("Add to page")')
    expect(page.locator('.bitem[data-id]')).to_have_count(5)
    expect(frame.locator('text=Book a portrait session')).to_be_visible(timeout=10000)

    step('Edit the block: feature it and schedule it')
    page.click('.bitem__main:has-text("Book a portrait session")')
    page.check('text=Feature this block')
    page.wait_for_timeout(900)
    expect(page.locator('[data-save]')).to_have_text('All changes saved', timeout=8000)
    expect(frame.locator('.is-featured')).to_have_count(1, timeout=8000)
    shot(page, '05-inspector')
    page.click('button[aria-label="Back to blocks"]')

    step('Validation: unsafe links are refused')
    page.click('button:has-text("Add block")')
    page.click('#add-dialog .add-type:has-text("Link")')
    page.get_by_label('Title', exact=True).fill('Evil')
    page.get_by_label('Link', exact=True).fill('javascript:alert(1)')
    page.click('button:has-text("Add to page")')
    expect(page.locator('.error, [role=alert] .pill--danger').first).to_be_visible()
    page.click('button[aria-label="Back to blocks"]')
    expect(page.locator('.bitem[data-id]')).to_have_count(5)

    step('Profile photo upload and bio')
    page.click('.bitem:has-text("Olivia Makes")')
    with page.expect_file_chooser() as fc:
        page.click('button:has-text("Upload")')
    fc.value.set_files(files=[{'name': 'me.png', 'mimeType': 'image/png', 'buffer': png_bytes()}])
    expect(page.locator('.img-field__thumb img')).to_be_visible(timeout=8000)
    page.get_by_label('Bio', exact=True).fill('Portrait photographer and zine maker. Based in Yorkshire.')
    page.wait_for_timeout(1200)
    expect(frame.locator('.ovl-bio')).to_contain_text('Yorkshire', timeout=8000)
    page.click('button[aria-label="Back"]')

    step('Drag to reorder')
    items = page.locator('.bitem[data-id]')
    first_title = items.nth(0).locator('strong').inner_text()
    last = items.nth(4).locator('.bitem__grip')
    target = items.nth(0)
    lb = last.bounding_box(); tb = target.bounding_box()
    page.mouse.move(lb['x'] + lb['width'] / 2, lb['y'] + lb['height'] / 2)
    page.mouse.down()
    for i in range(1, 16):
        page.mouse.move(lb['x'] + lb['width'] / 2, lb['y'] + (tb['y'] - lb['y']) * i / 15 + 4)
        page.wait_for_timeout(25)
    page.mouse.up()
    page.wait_for_timeout(1200)
    new_first = page.locator('.bitem[data-id]').nth(0).locator('strong').inner_text()
    if new_first == first_title:
        problems.append('Drag-and-drop did not change order')
    order = page.evaluate(f"fetch('/api/v1/profiles/{pid}/blocks',{{credentials:'same-origin'}}).then(r=>r.json()).then(d=>d.data.map(b=>b.data.title||b.type))")
    print('  order now:', order)

    step('Design: switch theme and customise')
    page.click('[data-tab-btn=design]')
    shot(page, '06-design')
    page.click('.theme-card:has-text("Signal")')
    expect(frame.locator('html.t-signal')).to_have_count(1, timeout=8000)
    page.click('.seg[aria-label="Corners"] button:has-text("Pill")')
    page.wait_for_timeout(1000)
    shot(page, '07-design-signal')

    step('Page settings: publish, SEO, QR')
    page.click('[data-tab-btn=page]')
    page.get_by_label('Page title', exact=True).fill('Olivia Makes — portraits & zines')
    page.wait_for_timeout(900)
    page.click('button:has-text("QR code")')
    expect(page.locator('#qr-dialog .qr-box svg')).to_be_visible()
    shot(page, '08-qr')
    page.click('#qr-dialog [data-close]')

    step('Dark mode dashboard')
    page.click('[data-ui-theme]')
    page.click('[data-tab-btn=blocks]')
    page.wait_for_timeout(500)
    shot(page, '09-builder-dark')
    page.click('[data-ui-theme]')

    step('Visitor: public page, click tracking and signup')
    visitor_ctx = browser.new_context(viewport={'width': 390, 'height': 844}, device_scale_factor=2, user_agent='Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Version/17.0 Mobile/15E148 Safari/604.1')
    v = visitor_ctx.new_page()
    watch(v, 'visitor')
    v.goto(BASE + '/olivia', referer='https://t.co/xyz')
    expect(v.locator('.ovl-name')).to_have_text('Olivia Makes')
    v.wait_for_timeout(1500)  # let entrance animations finish
    if v.context.cookies():
        problems.append('Public profile set cookies: ' + str([c['name'] for c in v.context.cookies()]))
    shot(v, '10-public-mobile', full=True)
    with v.expect_popup() as pop:
        v.click('text=Book a portrait session')
    pop.value.close()
    v.wait_for_timeout(500)
    v.fill('.ovl-signup input[type=email]', 'fan@example.com')
    v.click('.ovl-signup button[type=submit]')
    expect(v.locator('.ovl-signup__done')).to_be_visible(timeout=8000)
    v.goto(BASE + '/report/olivia')
    expect(v.locator('h1')).to_contain_text('Report')

    step('Analytics reflect the visit')
    page.goto(BASE + f'/dashboard/p/{pid}/analytics?days=7')
    views = page.locator('.stat__value').nth(0).inner_text()
    clicks = page.locator('.stat__value').nth(2).inner_text()
    print('  views', views, 'clicks', clicks)
    if views.strip() != '1' or clicks.strip() != '1':
        problems.append(f'Analytics mismatch: views={views} clicks={clicks}')
    shot(page, '11-analytics', full=True)
    page.goto(BASE + f'/dashboard/p/{pid}/audience')
    expect(page.locator('td:has-text("fan@example.com")')).to_be_visible()

    step('Second account cannot reach the first account’s builder')
    other = browser.new_context().new_page()
    watch(other, 'other')
    other.goto(BASE + '/register')
    other.fill('#name', 'Mallory')
    other.fill('#slug', 'mallory')
    other.fill('#email', 'mallory@example.com')
    other.fill('#password', 'mallory-password-1')
    other.click('button[type=submit]')
    other.wait_for_url('**/dashboard/p/**')
    r = other.goto(BASE + f'/dashboard/p/{pid}')
    if r.status != 404:
        problems.append(f'Tenant isolation: got {r.status} for another user’s builder')
    api = other.evaluate(f"fetch('/api/v1/profiles/{pid}').then(r=>r.status)")
    if api != 404:
        problems.append(f'Tenant isolation (API): {api}')

    step('Admin area')
    page.goto(BASE + '/admin')
    expect(page.locator('h1')).to_have_text('Administration')
    shot(page, '12-admin', full=True)
    page.goto(BASE + '/dashboard')
    shot(page, '13-profiles')
    page.goto(BASE + f'/dashboard/p/{pid}/settings')
    shot(page, '14-settings', full=True)

    step('Mobile builder')
    m = browser.new_context(viewport={'width': 390, 'height': 844}, device_scale_factor=2, is_mobile=True, has_touch=True)
    mp = m.new_page()
    watch(mp, 'mobile')
    mp.goto(BASE + '/login')
    mp.fill('#email', ADMIN[0]); mp.fill('#password', ADMIN[1]); mp.click('button[type=submit]')
    mp.wait_for_url('**/dashboard')
    shot(mp, '15-mobile-dashboard')
    mp.goto(BASE + f'/dashboard/p/{pid}')
    expect(mp.locator('.bitem[data-id]').first).to_be_visible()
    shot(mp, '16-mobile-builder')
    mp.click('[data-mobile-view=preview]')
    mp.wait_for_timeout(1500)
    shot(mp, '17-mobile-preview')

    browser.close()

print()
if problems:
    print('PROBLEMS FOUND:')
    for pr in problems:
        print(' -', pr)
    sys.exit(1)
print('Journey completed with no problems.')

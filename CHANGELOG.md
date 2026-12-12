# Changelog

## 1.1.0-rc.2

- Shorter mobile hero and a prominent interactive demo.
- Paste up to 20 links from the builder, preview them, and skip existing URLs.
- Optional hosted example card, shown only for a published profile owned by an active user.

## 1.1.0-rc.1 — 2026-12-12

### Fixed
- **The root domain always shows the OviLink home page.** In "Just me" mode the first published profile used to take over `/`. Single-user mode now only closes sign-ups; profiles always live on their own path (`/your-name`) or on a verified custom domain. The installer now defaults to "Many people". Regression tests cover both modes, multiple accounts and custom domains.
- Mobile builder: URL field no longer clips, controls no longer overlap, save status is always visible, spacing and low-contrast helper text tightened.

### Added
- Premium marketing home page with live theme previews, an interactive demo, privacy and open-source sections, and in-app self-hosting docs (`/docs/self-hosting`).
- Builder: clear Draft/Live publish button, save-state indicator (unsaved / saving / saved at time / retry), leave-page warning, actions menu, mobile bottom navigation with a Preview tab.
- Design panel: live theme thumbnails rendered with your own content; stack/grid/bento layouts; spacing, width, border and corner options; custom colours; 17 bundled fonts plus your own `.woff2`; font size; button styles; animated, image and video backgrounds; link animations and entrance effects.
- Blocks: featured carousel; richer product cards (gallery, was-price, rating, details); per-block size (grid/bento) and animation.
- 86 social/brand icons (45 new).
- Template library and a 3-step new-profile wizard; profile duplication (dashboard, builder and API).
- PWA: web app manifest, service worker (static assets only — pages and the dashboard are never cached), generated icons, install prompt.
- Uploads: video (mp4/webm, 12 MB) and font (woff2, 1 MB) with content sniffing; media route supports HTTP Range requests.

### Tests
- New multi-account isolation tests (create/edit/unpublish/duplicate/delete never affect another user, the home page or custom domains), design validation, example renderer, PWA endpoints.

## 1.0.0-rc.1 — 2026-12-12

First public release candidate.

- Multi-profile accounts, unlimited links, custom URLs and custom domains with DNS verification
- Drag-and-drop builder with live phone/desktop preview, 12 built-in block types and a plugin system
- 14 hand-built themes with full colour, type, button, corner and background customisation
- Scheduled and featured blocks, QR export (SVG/PNG), SEO + Open Graph + JSON-LD
- Privacy-first analytics (no cookies, no stored IPs) with CSV export
- Email signup blocks with subscriber export; contact cards with vCard download
- Verification badges (automatic via custom domain, or admin-reviewed with rules)
- Admin area: users, profiles, abuse reports, verification queue, settings, audit log, health, backups
- REST API with personal tokens, OpenAPI 3.1 spec, signed webhooks
- SQLite, PostgreSQL and MySQL/MariaDB; web and CLI installers; backup/restore; optional Docker

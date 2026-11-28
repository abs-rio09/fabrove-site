# Changelog

## 2026-11-28 — Hero: "Silk & Stitch" animated background

- Homepage hero photo replaced by a light animated background: pearl → blush → lilac gradient, three
  translucent silk waves (24–38 s drift), soft glow orbs, a faint nakshi-kantha running-stitch pattern (~5%),
  twinkling gold dots, and a deep-gold stitch ring with a paisley line drawing on the right.
  Pure CSS + inline SVG (`template-parts/hero-silk.html`, injected by `inc/hero.php`); only transform and
  opacity animate; paused when the hero is off-screen; no animation with prefers-reduced-motion.
- Text recoloured for the light background: plum eyebrow/heading/body, bronze-gold italic accent (#6B5126 —
  #A8854F would be 3.1:1), solid plum + outline plum buttons, white chips with lilac border, plum focus ring.
  Worst-case contrast measured on the rendered background: 4.8:1.
- Phones: hero sized to its content (587 px at 390 wide instead of 624), drawing moves top-right behind the text
  at low strength; tablet: drawing in the bottom-right corner.
- Homepage preloads the Bangla font so the hero text no longer re-wraps on load (CLS at 390 px: 0.018 → 0).
- Page weight: mobile +1.2 KB, desktop −42 KB (photo no longer loaded).
- Database (not code): hero cover block on the Home page no longer uses the photo; the image stays in the
  media library (attachment 24).

## 2026-11-28 — "Stitch Seal" logo

- **Header (desktop + mobile):** seal mark (44 px desktop, 36 px mobile/tablet) + "Fab*R*ove" wordmark in
  Cormorant Garamond 600, plum with a deep-gold (#A8854F) italic R; links home (`aria-label="FabRove home"`).
  Mark centre aligned to the wordmark's x-height centre (measured within 0.8 px); gap = 0.3 × mark.
  Hover opacity .85 (200 ms, off with reduced motion), 2 px focus outline. Header does not shrink on scroll
  (Kadence sticky shrink is off), so the logo has no shrink animation.
- **Phones (< 720 px):** logo sits left next to the menu button instead of centred — a centred mark +
  wordmark would touch the search button at 360 px. Icons and menu are unchanged.
- **Footer:** stacked lockup (mark centred above the wordmark, pearl + gold on plum) replaces the text brand.
- **Favicon & app icons:** `favicon.svg` + exact PNGs (32, 180 opaque for iOS, 192, 512); 512 PNG is the
  WordPress Site Icon.
- **Share image:** new default `og:image` 1200×630 (plum, mark, wordmark, tagline); served as the original
  PNG instead of the WebP copy for share crawlers.
- Logo SVGs have text converted to paths (render without fonts); italic "R" self-hosted as a 792-byte subset
  under its own family name. Sources: `scripts/logo/build_logo.py` (SVGs), `scripts/logo/render-assets.js` (PNGs).

## 2026-11-28 — Fixes

- Hero "Follow on Facebook" button: Pearl text and border on a dark fill, Pearl fill with plum text on
  hover/focus (AA: ≥ 11.8:1 normal, 14.8:1 hover).
- Checkout: delivery charge updates as soon as the district is picked.
- Shop setting (database, not code): Outside Dhaka delivery charge set to 130 BDT to match the site text.

## 2026-11-28 (night 2) — UX, performance, security and SEO pass

- **UX audit fixes:** product gallery visible before JavaScript, 44 px tap targets, shorter page title bands,
  compact floating Messenger button, readable badge/meta sizes, one-line product tabs.
- **Empty states:** homepage hides product sections and shows "Coming soon" while no product is public;
  branded empty states for shop, category, search, filters, cart and wishlist; branded 404 page.
- **Design system:** spacing/type/motion tokens, unified button states (focus, active, disabled, loading),
  skeleton loaders, icon toasts.
- **Mobile & checkout:** bottom navigation bar on phones; cart and checkout switched to the classic
  WooCommerce templates; Bangladesh checkout (name, mobile, district, area, address, optional email/note)
  with `01XXXXXXXXX` phone validation and normalisation.
- **Accessibility:** AA contrast fixes, visible focus rings, focus trap + Esc for dialogs/drawers,
  pausable announcement bar.
- **Performance:** removed WooCommerce block checkout prefetch (~0.7 MB), self-hosted fonts (Bengali subset
  via `unicode-range`), minified theme assets (`scripts/build-theme.sh`), jQuery Migrate removed.
  Throttled mobile: home 86 → 30 requests, 1.15 MB → 0.38 MB, product LCP 4.3 s → 1.8 s.
- **Security:** `mu-plugins/fabrove-security.php` (XML-RPC off, versions hidden, user enumeration blocked,
  security headers, file editor disabled); nonce on quick view; WooCommerce, Kadence and plugins updated.
- **SEO:** titles, meta descriptions, Open Graph/Twitter cards, Organization/WebSite/Product JSON-LD,
  noindex for cart/checkout/account/search/filters, robots.txt rules, sitemap tidy-up, PNG favicon.

## 2026-11-28 — Redesign

- New Kadence child theme `fabrove-child` with brand colours, fonts, buttons and spacing.
- Sticky header with live product search, slide-out cart with count badge, wishlist icon,
  mobile menu drawer and an announcement bar (delivery charges, Cash on Delivery, mobile wallets).
- New homepage: animated hero, category cards, New Arrivals and Best Sellers sliders,
  promo banner, trust badges, reviews section, Messenger call-to-action.
- Shop: category, price, size and colour filters (mobile filter drawer), quick view,
  AJAX add to cart, 2-column mobile grid.
- Product page: size guide popup, sticky mobile add-to-cart bar, Messenger and WhatsApp
  order buttons, trust badges, wishlist button.
- Extras: floating Messenger button, browser-based wishlist with `/wishlist/` page, new footer.
- Performance: Cache Enabler page cache, automatic WebP image sizes, 3:4 product thumbnails.

## 2026-11-08 — Backups

- `scripts/backup.sh` and `scripts/restore.sh` with archive verification and rotation.
- Compose project name pinned to `clothing-shop`.

## 2026-11-04 — Initial setup

- WordPress + WooCommerce running in Docker (WordPress + MariaDB).
- Public access through Cloudflare Tunnel.
- Kadence theme, shop pages, categories, shipping zones (Inside / Outside Dhaka).
- Payments: Cash on Delivery and bKash / Nagad / Rocket Send Money.

# Changelog

## Unreleased (2026-11-28 evening) — Customer accounts + audit fixes (not committed yet)

- Customer accounts (Aarong-style flow, own code in `fabrove-child/inc/account/`):
  login 1/2 (email or mobile) → 2/2 password, or → sign-up 1/2 (name, mobile, email; at least one) → 2/2 password.
  Mobile login in any format (01…, +880…, 880…, Bangla digits). Duplicate checks, honeypot, rate limits
  (lookup 10/10 min, sign-up 5/h per IP), Limit Login Attempts still applies with a clear lockout message.
  Mobile-only accounts get an internal `.invalid` email that never receives mail and never shows anywhere.
- Permanent Customer IDs (FR-000001…), shown in My Account and wp-admin → Users (column + search).
- My Account: sidebar (Account Information, Address Book, Order History, Wishlist, Logout, Need help → Messenger),
  Account Information card, edit with mobile + date of birth, one "Delivery address", local greeting instead of Gravatar.
- Forgot / reset password pages use the same card. Login pages skip WooCommerce's select library.
- Fixes: one `<h1>` on account pages, default meta description ≤ 160 chars, wishlist layout shift on phones.
- Templates overridden: myaccount/form-login, dashboard, form-edit-account, form-lost-password,
  lost-password-confirmation, form-reset-password (versions match WooCommerce 11.3.1).
- New: `scripts/deploy-theme.sh` (build → copy → clear cache → verify with curl).

## 2026-11-28 — Homepage: tighter hero and category spacing; bolder menu

- Hero padding: 56 px top / 48 px bottom at 1440 (was 91 / 91), 32 / 32 px on phones. Inside the hero the
  buttons and chips sit 24 px apart (the theme's 32 px bottom margins were collapsing over them).
  Hero height at 1440×900: 562 → 468 px; 390×844: 553 → 525 px.
- Hero art: desktop ring 480 → 420 px, still fully inside the hero; ribbons still sweep the bottom edge.
- Hero → "Shop by category": 64 → 40 px desktop, 40 → 28 px phones.
- Section heads: eyebrow → heading 8 px, heading → divider 12 px, divider → content 28 px (phones 6 / 10 / 24).
- Result: 1440×900 cards start at 745 px (155 px of image visible; was 878). 390×844 "Find your style" at
  679–712 px, above the bottom nav.
- Menu: DM Sans 500, plum #39243F (was rendering 400, #29252B). Kadence registers its self-hosted variable
  DM Sans file only as 400/700; the child theme now registers the same file as 500 (no extra download).
  Mobile drawer menu matches: DM Sans 500, uppercase, .14em, plum, 15 px, 56 px rows. Gold active underline kept.
- Checks: CLS 0 at 360/390/768/1440, no horizontal scroll, reduced motion stops all animation, no JS errors.
  Hero text contrast (worst pixel): eyebrow 4.8, italic 4.7 (large), paragraph 7.3, chips 6.6, buttons 11+.
- Screenshots and sheets: `~/Fabrove/brand/screenshots/spacing-2/`.

## 2026-11-28 — Homepage: tighter section spacing

- Hero fits its content instead of `min(86vh, 760px)`: padding `clamp(2.25rem, 1.2rem + 5vw, 6.25rem)`.
  Heights: 1440×900 760 → 562 px, 768 760 → 415 px, 390 613 → 553 px (no empty band under the trust chips).
- Hero art: desktop ring 560 → 480 px (fully visible, ribbons still sweep the bottom); tablet ring 320 px
  tucked into the bottom-right corner, clear of buttons and chips; phone ring 14 px higher.
- One section rhythm: `--fr-section-y` = 40 px phones → 64 px desktop (was 48–96 px); removed the extra
  32 px block gap between homepage sections.
- "Find your style": eyebrow sits directly on the heading, divider closer; heading→cards 133 → 102 px (desktop).
- Result: at 1440×900 "Shop by category" is at 747 px and "Find your style" at 776–824 px (above the fold;
  before 1003 / 1098). Phone 390×844: eyebrow at 694 px (before 794).
- Unchanged: colours, art, text, animation, header/announcement bar. CLS 0, reduced motion stops all
  animation, no JS errors, no horizontal scroll at 360/390/768/1440.
- Screenshots and before/after sheets: `~/Fabrove/brand/screenshots/spacing/`.

## 2026-11-28 — Hero: richer Orna & Beli colours

- Base gradient deeper: Pearl #F7F3EF → blush #EED5DA → lilac #CDB4D1; glow orbs more saturated.
- Orna ribbons: deeper lilac #B999BE / blush #E2B8C2 fills with a hint of plum #7A5A80 in the main fold;
  no blank white areas any more — the soft sheen lives only on the thin highlight line.
- Gold: ribbon edge and flower line-art in deeper gold #9A7840; flower lines 1.7 px at every size
  (`vector-effect: non-scaling-stroke`), drawing more opaque.
- Beli & Shapla ~15% larger inside the stitch ring (each group scaled about its own centre so nothing crosses
  the ring); shapla petals filled with a soft blush.
- Kantha texture 8%, ribbon running stitch plum at 25%; gold twinkle dots larger and brighter.
- Contrast: a soft pearl glow behind the text column (tablet/desktop only) keeps every hero text ≥ 4.9:1 against
  the darkest pixel behind it; phones pass without it (worst 5.1:1). CLS 0, reduced-motion and off-screen
  pause unchanged. Hero art 23.6 KB. Page weight unchanged (±0.3 KB).
- Brand exports re-rendered with the new colours (`~/Fabrove/brand/hero-orna-beli.svg`, 1640×624 PNG).

## 2026-11-28 — Hero: "Orna & Beli" (evolves Silk & Stitch)

- **Orna:** the three silk waves are now flowing dupatta ribbons (generated by `scripts/hero/build_orna.py`:
  smooth centreline + varying width that pinches where the fabric twists), translucent lilac/blush with a sheen
  gradient. The main ribbon has a thin gold (#D2B07A) edge that draws in once on load — done with a clip
  rectangle growing via `transform: scaleX()` (no stroke animation), skipped with reduced motion and paused
  off-screen. Same 24–38 s drift. On tablets the main ribbon sits 15% further right so its gold edge stays
  clear of the heading.
- **Beli & Shapla:** the paisley is replaced by embroidery-style line art in deep gold — a jasmine spray and
  a water lily on its pad (satin-filled petals), inside the existing stitch ring. Phones: drawn smaller and
  higher so the ring never reaches the heading.
- **Stitches:** faint plum running-stitch lines follow the ribbons (screen-space dashes via
  `vector-effect: non-scaling-stroke`). The kantha texture is unchanged.
- Unchanged and re-verified: text colours (worst-case contrast 4.86:1), hero height/layout, CLS 0 on load,
  no console errors. Hero art: 22.5 KB (markup + CSS). Page weight +3.2 KB mobile, +3.4 KB desktop.
- Brand exports (outside the repo): `~/Fabrove/brand/hero-orna-beli.svg` and a 1640×624 Facebook cover PNG,
  built by `scripts/hero/export_cover.py` from the live markup.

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

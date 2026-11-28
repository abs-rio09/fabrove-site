# fabrove-child theme

Child theme of Kadence. Parent theme files are never edited; all custom code lives here.

| File | Purpose |
|---|---|
| `style.css` | Theme header only (name, `Template: kadence`). Real styles are in `assets/css/`. |
| `functions.php` | Loads assets (minified build when present), announcement bar, floating Messenger button, quick-view AJAX endpoint (nonce-protected), size guide, sticky mobile add-to-cart bar, Messenger/WhatsApp order buttons, product-card badges, homepage shortcodes, WebP image output. Includes the `inc/` modules. |
| `inc/empty-states.php` | "Coming soon" homepage logic (`fr-needs-products` / `fr-only-empty` block classes), empty shop/category/search/filter/cart states, branded search form. |
| `inc/checkout.php` | Bangladesh checkout: field set and order, district/area labels, required mobile number with `01XXXXXXXXX` normalisation + validation, no separate shipping form. |
| `inc/mobile.php` | Bottom navigation bar on phones (Home, Shop, Search, Wishlist, Cart) with live counts. |
| `inc/performance.php` | Removes WooCommerce block checkout prefetch hints, jQuery Migrate, legacy head links and Google Fonts hints. |
| `inc/seo.php` | Titles, meta descriptions, Open Graph/Twitter, JSON-LD (store, website, product enrichment), robots meta/robots.txt, sitemap tidy-up, PNG favicon. |
| `inc/branding.php` | "Stitch Seal" logo: header branding (desktop + mobile, replaces Kadence branding output), footer stacked lockup (filters the brand widget), favicon/app-icon tags, italic-R font preload. Assets in `assets/logo/`. |
| `inc/hero.php` | Homepage hero "Orna & Beli": injects `template-parts/hero-silk.html` (inline SVG background — ribbons from `scripts/hero/build_orna.py`) into the `fr-hero` cover block; preloads the Bangla font on the homepage. |
| `template-parts/content/error-404.php` | Branded 404 page (overrides Kadence's template part). |
| `assets/css/fabrove.css` | Source styles: design tokens (colour, spacing, type, motion), components, pages, accessibility, reduced motion. |
| `assets/js/fabrove.js` | Source scripts: live search, sliders, reveal, quick view, AJAX add to cart, toasts, skeletons, size guide, sticky bar, filter drawer, wishlist, focus trap, phone validation. |
| `assets/*/fabrove.min.*` | Minified build of the two files above — **regenerate with `scripts/build-theme.sh` after every edit**. |
| `assets/fonts/` | Self-hosted Hind Siliguri (Bengali subset, 400/600, OFL). |

The security hardening is **not** in the theme: it lives in `mu-plugins/fabrove-security.php` so it stays active
whatever theme is used.

## Shortcodes

| Shortcode | Output |
|---|---|
| `[fabrove_slider type="new\|best\|sale" limit="8" title="…" sub="…" link="…"]` | Horizontal product slider |
| `[fabrove_categories slugs="three-piece,kurti,saree"]` | Category cards with images |
| `[fabrove_trust]` / `[fabrove_trust compact="1"]` | Trust badges (delivery, COD, exchange, payment) |
| `[fabrove_wishlist]` | Wishlist page content |

## Homepage block classes

| Class on a Group block | Effect |
|---|---|
| `fr-needs-products` | Block is removed while no product is published |
| `fr-only-empty` | Block is shown only while no product is published |

## Settings (WP-CLI, no code edit needed)

```bash
wp option update fabrove_messenger_url   "https://m.me/<your-page>"
wp option update fabrove_whatsapp_number "<country code + number, digits only>"
wp option update fabrove_announcements   "Message 1|Message 2|Message 3"
wp option update fabrove_og_image_id     <attachment ID of a 1200x630 share image>
```

After changing theme files or settings: `scripts/build-theme.sh` (for CSS/JS), deploy, then `wp cache-enabler clear`.

# Changelog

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

## 2026-11-09 — Initial setup

- WordPress + WooCommerce running in Docker (WordPress + MariaDB), compose project `clothing-shop`.
- Public access through Cloudflare Tunnel.
- Kadence theme, shop pages, categories, shipping zones (Inside / Outside Dhaka).
- Payments: Cash on Delivery and bKash / Nagad / Rocket Send Money.
- `scripts/backup.sh` and `scripts/restore.sh` with archive verification and rotation.

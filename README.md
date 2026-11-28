# FabRove

Women's clothing e-commerce shop for Bangladesh — Three Piece, Kurti and Saree, with Cash on Delivery and mobile-wallet payments.

## Tech stack

- **WordPress** + **WooCommerce**
- **Kadence** theme with the custom **fabrove-child** child theme
- **Docker** / Docker Compose (`wordpress:php8.3-apache` + `mariadb:11`, MySQL-compatible)
- **Cloudflare Tunnel** for public HTTPS access
- **Cache Enabler** for page caching
- Own must-use plugin **fabrove-security** for WordPress hardening

## Features

- Live product search (WooCommerce Store API, results while typing, skeleton loading)
- AJAX add to cart with slide-out mini cart, cart-count badge and toast notifications
- Mobile bottom navigation bar (Home, Shop, Search, Wishlist, Cart)
- Bangladesh-friendly checkout: name, mobile number (validated as `01XXXXXXXXX`), district, area, address
- Shop filters: category, price, size, colour (slide-in drawer on mobile)
- Product quick view popup
- Size guide popup on product pages
- Sticky "Add to cart" bar on mobile
- Wishlist (saved in the browser, no account needed) with a `/wishlist/` page
- Order via Messenger / WhatsApp buttons and a floating Messenger button
- Animated homepage: hero, category cards, New Arrivals and Best Sellers sliders, trust badges;
  automatic "Coming soon" state while no product is published
- Friendly empty states (shop, search, filters, cart, wishlist) and a branded 404 page
- Accessibility: AA contrast, visible focus, keyboard-friendly dialogs, reduced-motion support
- SEO: titles, meta descriptions, Open Graph, JSON-LD, sitemap, robots rules
- Announcement bar with delivery charges and payment info
- WebP images generated automatically on upload, native lazy loading, self-hosted fonts,
  minified theme assets
- Page caching (Cloudflare-compatible; cart, checkout and account pages are never cached)
- Payments: Cash on Delivery + bKash / Nagad / Rocket (Send Money with transaction ID)
- Brand design: Ink Plum, Pearl, Misted Lilac and Gold; Cormorant Garamond, DM Sans and Hind Siliguri (Bangla)

## Project structure

```
.
├── docker-compose.yml      # WordPress + MariaDB services (compose project: clothing-shop)
├── .env.example            # Template for database settings (copy to .env)
├── .gitignore
├── README.md
├── scripts/
│   ├── backup.sh           # Database + files backup with verification and rotation
│   ├── restore.sh          # Restore a backup set (asks for confirmation)
│   └── build-theme.sh      # Minify theme CSS/JS (csso + terser via npx)
├── fabrove-child/          # Kadence child theme
│   ├── style.css
│   ├── functions.php
│   ├── inc/                # checkout, empty states, mobile nav, performance, SEO, branding, hero modules
│   ├── template-parts/     # branded 404
│   └── assets/
│       ├── css/            # fabrove.css (source) + fabrove.min.css (build)
│       ├── js/             # fabrove.js (source) + fabrove.min.js (build)
│       └── fonts/          # self-hosted Hind Siliguri (Bengali subset)
├── mu-plugins/
│   └── fabrove-security.php  # WordPress hardening (must-use plugin)
└── docs/
    ├── CHANGELOG.md
    └── theme.md            # What each child-theme file does
```

## Local setup

Requirements: Docker with the Compose plugin.

```bash
git clone https://github.com/abs-rio09/fabrove-site.git
cd fabrove-site
cp .env.example .env        # then fill in your own database name, user and passwords
docker compose up -d
```

Open <http://localhost:8080> and finish the WordPress installer. Then install
WooCommerce and the Kadence theme, and deploy the child theme (next section).

## Theme deploy

The child theme source lives in `fabrove-child/`. After editing CSS or JS, rebuild the
minified files, copy the theme into the running WordPress container, then clear the page
cache so visitors get the new files:

```bash
scripts/build-theme.sh      # needs Node.js; regenerates fabrove.min.css / fabrove.min.js
docker cp fabrove-child/. clothing-shop-wordpress-1:/var/www/html/wp-content/themes/fabrove-child/
docker exec clothing-shop-wordpress-1 chown -R www-data:www-data /var/www/html/wp-content/themes/fabrove-child
sleep 3                     # let PHP opcache notice the new files
docker exec -u www-data clothing-shop-wordpress-1 wp cache-enabler clear
```

The security must-use plugin is deployed the same way:

```bash
docker exec -u www-data clothing-shop-wordpress-1 mkdir -p /var/www/html/wp-content/mu-plugins
docker cp mu-plugins/fabrove-security.php clothing-shop-wordpress-1:/var/www/html/wp-content/mu-plugins/
```

First time only: activate the theme with
`docker exec -u www-data clothing-shop-wordpress-1 wp theme activate fabrove-child`
(this needs WP-CLI inside the container).

## Backup and restore

```bash
scripts/backup.sh                      # creates db-<timestamp>.sql.gz + files-<timestamp>.tar.gz
scripts/restore.sh                     # lists available backup sets
scripts/restore.sh 20261128-010433     # restores one set (type "yes" to confirm)
```

Backups are written to `~/Fabrove/backups` (outside the repo). The backup script
verifies both archives and keeps the newest 7 sets. **Restore overwrites the
current database and WordPress files**, so take a fresh backup first.

## Security notes

- Never commit `.env`, backups, database dumps, customer data, Cloudflare Tunnel
  credentials or real payment numbers. They are excluded in `.gitignore`.
- Database passwords are only read from `.env` and passed to containers as
  environment variables; the scripts never print them.
- Run `git status` and check the staged files before every push — this repository is public.
- `mu-plugins/fabrove-security.php` disables XML-RPC and the file editor, hides versions, blocks
  user enumeration and sends basic security headers. Pages served from the page cache need the
  same headers set at the CDN (Cloudflare transform rule).

## Author

Abu Bakkar Siddik

# FabRove

Women's clothing e-commerce shop for Bangladesh — Three Piece, Kurti and Saree, with Cash on Delivery and mobile-wallet payments.

## Tech stack

- **WordPress** + **WooCommerce**
- **Kadence** theme with the custom **fabrove-child** child theme
- **Docker** / Docker Compose (`wordpress:php8.3-apache` + `mariadb:11`, MySQL-compatible)
- **Cloudflare Tunnel** for public HTTPS access
- **Cache Enabler** for page caching

## Features

- Live product search (WooCommerce Store API, results while typing)
- AJAX add to cart with slide-out mini cart and cart-count badge
- Shop filters: category, price, size, colour (slide-in drawer on mobile)
- Product quick view popup
- Size guide popup on product pages
- Sticky "Add to cart" bar on mobile
- Wishlist (saved in the browser, no account needed) with a `/wishlist/` page
- Order via Messenger / WhatsApp buttons and a floating Messenger button
- Animated homepage: hero, category cards, New Arrivals and Best Sellers sliders, trust badges
- Announcement bar with delivery charges and payment info
- WebP images generated automatically on upload, native lazy loading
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
│   └── restore.sh          # Restore a backup set (asks for confirmation)
├── fabrove-child/          # Kadence child theme
│   ├── style.css
│   ├── functions.php
│   └── assets/
│       ├── css/fabrove.css
│       └── js/fabrove.js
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

The child theme source lives in `fabrove-child/`. Copy it into the running
WordPress container, then clear the page cache so visitors get the new files:

```bash
docker cp fabrove-child/. clothing-shop-wordpress-1:/var/www/html/wp-content/themes/fabrove-child/
docker exec clothing-shop-wordpress-1 chown -R www-data:www-data /var/www/html/wp-content/themes/fabrove-child
docker exec -u www-data clothing-shop-wordpress-1 wp cache-enabler clear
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

## Author

Abu Bakkar Siddik

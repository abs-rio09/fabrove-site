# fabrove-child theme

Child theme of Kadence. Parent theme files are never edited; all custom code lives here.

| File | Purpose |
|---|---|
| `style.css` | Theme header only (name, `Template: kadence`). Real styles are in `assets/css/fabrove.css`. |
| `functions.php` | Loads the CSS/JS and the Bangla font, and adds the shop features: announcement bar, floating Messenger button, quick-view AJAX endpoint, size guide, sticky mobile add-to-cart bar, Messenger/WhatsApp order buttons, product-card badges, WebP image output. Also registers the homepage shortcodes. |
| `assets/css/fabrove.css` | All styling: brand colour variables (overriding Kadence's palette), typography, buttons, header, homepage sections, product cards, filters, modals, product page, footer, mobile rules, reduced-motion support. |
| `assets/js/fabrove.js` | Front-end interactions without extra libraries: live search, sliders, scroll reveal, quick view, AJAX add to cart, size guide popup, sticky add-to-cart bar, mobile filter drawer, wishlist (localStorage). |

## Shortcodes

| Shortcode | Output |
|---|---|
| `[fabrove_slider type="new\|best\|sale" limit="8" title="…" sub="…" link="…"]` | Horizontal product slider |
| `[fabrove_categories slugs="three-piece,kurti,saree"]` | Category cards with images |
| `[fabrove_trust]` / `[fabrove_trust compact="1"]` | Trust badges (delivery, COD, exchange, payment) |
| `[fabrove_wishlist]` | Wishlist page content |

## Settings (WP-CLI, no code edit needed)

```bash
wp option update fabrove_messenger_url  "https://m.me/<your-page>"
wp option update fabrove_whatsapp_number "<country code + number, digits only>"
wp option update fabrove_announcements  "Message 1|Message 2|Message 3"
```

After changing theme files or settings, run `wp cache-enabler clear`.

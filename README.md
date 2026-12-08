# NexFilter — WooCommerce Product Filter

Lightweight, zero-jQuery, 100% free & open-source WooCommerce product filter plugin with instant AJAX filtering, Redis/Memcached object cache support, and a modern UI.

- **Version:** `1.0.0`
- **License:** GPLv3 or later (`LICENSE`)
- **Contributors:** `akilama471`, `nextgenware`
- **Requires:** WordPress `6.0+`, WooCommerce, PHP `7.4+`

---

## Purpose

**NexFilter** was created to provide a free and open-source WooCommerce product filter that includes premium and pro-grade features—so anyone can build a fast, modern store filtering experience without relying on expensive paid plugins or heavy, bloated codebases.

---

## Key Features

- **AJAX Filtering, Sorting & Pagination:** Instant product filtering, WooCommerce sorting sync, compact centered AJAX pagination, and live result count updates without full-page reloads.
- **Redis & Memcached Support:** Automatically uses WordPress external object cache (Redis / Memcached) when available, with automatic transient fallback and cache version busting.
- **Lightweight & Zero jQuery:** Vanilla JavaScript and modern CSS loaded conditionally only on pages using `[nexfilter]`.
- **Flexible Display Styles:** Configure Categories and Brands as Dropdowns or Lists (Multi-select Checkbox / Single-select Radio) with configurable max visible items and auto-scroll.
- **Granular Attribute Selection:** Choose exactly which WooCommerce attributes appear on the frontend, with automatic Colour Swatches for colour attributes.
- **Dual-Handle Price Slider & More:** Overlapping min/max price range slider, Star Rating filter, On-Sale toggle, In-Stock toggle, URL state sync, and clickable active filter chips.
- **Mobile Slide-Out Drawer:** Responsive bottom-trigger filter drawer on mobile screens (`< 768px`).
- **Builder & Widget Ready:** Works via `[nexfilter]` shortcode, Classic WordPress Widget, Gutenberg Block, and Elementor Widget.
- **HPOS Compatible:** Full support for WooCommerce High-Performance Order Storage.

---

## Plugin File Structure

```text
nexfilter/
├── assets/
│   ├── css/
│   │   └── nexfilter.css                       # Frontend & mobile drawer styles
│   └── js/
│       ├── nexfilter.js                        # Vanilla JS AJAX, URL sync, dual slider & chips
│       └── nexfilter-block.js                  # Gutenberg block editor script
├── includes/
│   ├── class-nexfilter-admin.php               # Nextgenware menu & tabbed admin dashboard
│   ├── class-nexfilter-ajax.php                # AJAX filter handler, price bounds & pagination
│   ├── class-nexfilter-cache.php               # Redis/Memcached & transient cache manager
│   ├── class-nexfilter-elementor-widget.php    # Elementor widget integration
│   ├── class-nexfilter-frontend.php            # Shortcode renderer & pagination override
│   ├── class-nexfilter-integrations.php        # Gutenberg, Elementor & WP Widget registration
│   └── class-nexfilter-wp-widget.php           # Classic WordPress Widget
├── LICENSE                                     # GNU General Public License v3.0
├── nexfilter.php                               # Main plugin bootstrap & HPOS declaration
├── README.md                                   # Repository documentation
├── readme.txt                                  # WordPress.org plugin readme
└── uninstall.php                               # Clean option & transient removal on uninstall
```

---

## Installation & Usage

1. Copy the `nexfilter` folder into `/wp-content/plugins/`.
2. Activate **NexFilter** in WordPress Admin → **Plugins**.
3. Configure settings and filter visibility under **Nextgenware → NexFilter** (or click **Dashboard** on the Plugins page).
4. Display the filter using any of these methods:
   - Shortcode: `[nexfilter]`
   - **Appearance → Widgets → NexFilter — Product Filter**
   - **Gutenberg Block:** Search for `NexFilter`
   - **Elementor:** Drag the `NexFilter` widget into your Shop template

---

## Author

- **Author:** H.G Akila Madhushanka
- **Author URI:** [github.com/akilama471](https://github.com/akilama471)
- **Plugin URL:** [github.com/akilama471/NexFilter-WooCommerce](https://github.com/akilama471/NexFilter-WooCommerce)
- **Portfolio:** [akilama471.github.io](https://akilama471.github.io)
- **Email:** [developer.akila5@gmail.com](mailto:developer.akila5@gmail.com)
- **Organization:** Nextgenware

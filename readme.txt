=== NexFilter ===
Contributors: akilama471, nextgenware
Tags: woocommerce, product filter, ajax filter, redis, memcached
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Lightweight, performance-friendly WooCommerce product filter with a modern UI, AJAX filtering, and Redis/Memcached object cache support.

== Description ==

**NexFilter** is a fast, zero-jQuery, 100% free and open-source WooCommerce product filter plugin designed for speed, clean UI, and zero bloat.

= Why NexFilter Was Created =
NexFilter was created to provide a free and open-source WooCommerce product filter that includes premium and pro-grade features—so anyone can build a fast, modern store filtering experience without relying on expensive paid plugins.

= Key Features =
* **AJAX Filtering, Sorting & Pagination:** Instant product filtering, WooCommerce sorting sync, and compact centered AJAX pagination without page reloads.
* **Redis & Memcached Ready:** Automatically uses WordPress external object cache (Redis / Memcached) when available, with automatic transient fallback.
* **Lightweight & Zero jQuery:** Vanilla JavaScript and modern CSS loaded only on pages using `[nexfilter]`.
* **Flexible Display Styles:** Configure Categories and Brands as Dropdowns or Lists (Multi-select Checkbox / Single-select Radio) with configurable max visible items and auto-scroll.
* **Granular Attribute Selection:** Choose exactly which WooCommerce attributes appear in the frontend filter, with automatic Colour Swatches for colour attributes.
* **Dual-Handle Price Slider & More:** Overlapping min/max price range slider, Star Rating filter, On-Sale toggle, In-Stock toggle, URL state sync, and clickable active filter chips.
* **Mobile Slide-Out Drawer:** Responsive bottom-trigger filter drawer on mobile devices (`< 768px`).
* **Builder & Widget Ready:** Works via `[nexfilter]` shortcode, Classic WordPress Widget, Gutenberg Block, and Elementor Widget.
* **HPOS Compatible:** Full support for WooCommerce High-Performance Order Storage.

= Author =
* **Author:** H.G Akila Madhushanka
* **Author URI:** [github.com/akilama471](https://github.com/akilama471)
* **Plugin URL:** [github.com/akilama471/NexFilter-WooCommerce](https://github.com/akilama471/NexFilter-WooCommerce)
* **Portfolio:** [akilama471.github.io](https://akilama471.github.io)
* **Email:** developer.akila5@gmail.com
* **Organization:** Nextgenware

== Installation ==

1. Upload the `nexfilter` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Click **Dashboard** under NexFilter (or go to **Nextgenware → NexFilter**).
4. Add `[nexfilter]` to your shop sidebar or page (or use the Widget, Gutenberg Block, or Elementor Widget).

== Changelog ==

= 1.1.0 =
* Added context-aware Endless Scroll (Shop, Archive, Category, Brand, Search) with Admin Dashboard toggle.
* Added Mobile Slide-Out Filter Drawer, Clickable Active Filter Chips, On-Sale Filter, Colour Swatches, Star Rating Filter, and Live Result Count updates.
* Added granular Attribute Selection, Category/Brand Display Styles (Dropdown/List, Radio/Checkbox, Max Items Scroll), and Dual-Handle Price Slider.

= 1.0.0 =
* Initial release with AJAX filtering, Redis/Memcached caching, flexible display styles, colour swatches, star rating, on-sale filter, dual-handle price slider, mobile drawer, and Nextgenware dashboard.

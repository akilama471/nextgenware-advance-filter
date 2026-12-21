<?php
/**
 * Plugin Name:       Nextgenware Advance FIlter
 * Plugin URI:        https://github.com/akilama471/NexFilter-WooCommerce
 * Description:       Lightweight, performance-friendly WooCommerce product filter with a modern premium UI, AJAX filtering, and Redis/Memcached support.
 * Version:           1.1.0
 * Author:            H.G Akila Madhushanka
 * Author URI:        https://github.com/akilama471
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Text Domain:       nexfilter
 * Domain Path:       /languages
 * WC tested up to:   9.6
 * Requires Plugins:  woocommerce
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * 
 * @package NexFilter
 */

defined( 'ABSPATH' ) || exit;

define( 'NEXFILTER_VERSION', '1.1.0' );
define( 'NEXFILTER_FILE', __FILE__ );
define( 'NEXFILTER_PATH', plugin_dir_path( __FILE__ ) );
define( 'NEXFILTER_URL', plugin_dir_url( __FILE__ ) );
define( 'NEXFILTER_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Declare WooCommerce HPOS compatibility.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Add "Dashboard" link to the left of "Deactivate" on the Plugins page.
 *
 * @param array<string, string> $links Existing plugin action links.
 * @return array<string, string>
 */
add_filter(
	'plugin_action_links_' . NEXFILTER_BASENAME,
	static function ( array $links ): array {
		$dashboard_url  = admin_url( 'admin.php?page=nexfilter' );
		$dashboard_link = '<a href="' . esc_url( $dashboard_url ) . '">' . esc_html__( 'Dashboard', 'nexfilter' ) . '</a>';

		$icon_style   = 'display:inline-flex;align-items:center;vertical-align:middle;text-decoration:none;';
		$social_links = array(
			'ngw_web'    => '<a href="' . esc_url( 'https://akilama471.github.io' ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'Website', 'nexfilter' ) . '" aria-label="' . esc_attr__( 'Website', 'nexfilter' ) . '" style="' . esc_attr( $icon_style ) . '"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></a>',
			'ngw_github' => '<a href="' . esc_url( 'https://github.com/akilama471' ) . '" target="_blank" rel="noopener noreferrer" title="' . esc_attr__( 'GitHub', 'nexfilter' ) . '" aria-label="' . esc_attr__( 'GitHub', 'nexfilter' ) . '" style="' . esc_attr( $icon_style ) . '"><svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg></a>',
		);

		return array_merge( array( 'dashboard' => $dashboard_link ), $links, $social_links );
	}
);

/**
 * Bootstrap NexFilter after plugins are loaded.
 */
add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					if ( ! current_user_can( 'activate_plugins' ) ) {
						return;
					}
					echo '<div class="notice notice-error"><p>' .
						esc_html__( 'NexFilter requires WooCommerce to be installed and active.', 'nexfilter' ) .
						'</p></div>';
				}
			);
			return;
		}

		require_once NEXFILTER_PATH . 'includes/class-nexfilter-cache.php';
		require_once NEXFILTER_PATH . 'includes/class-nexfilter-ajax.php';
		require_once NEXFILTER_PATH . 'includes/class-nexfilter-admin.php';
		require_once NEXFILTER_PATH . 'includes/class-nexfilter-frontend.php';
		require_once NEXFILTER_PATH . 'includes/class-nexfilter-integrations.php';

		NexFilter_Cache::init();
		NexFilter_Ajax::init();
		NexFilter_Admin::init();
		NexFilter_Frontend::init();
		NexFilter_Integrations::init();
	}
);

/**
 * Set default options on activation.
 */
register_activation_hook(
	__FILE__,
	static function () {
		$defaults = array(
			'accent_color'   => '#2563eb',
			'enable_cache'   => 1,
			'cache_ttl'      => 3600,
			'show_counts'    => 1,
			'mobile_drawer'  => 1,
			'products_per_page' => 12,
		);
		if ( false === get_option( 'nexfilter_settings' ) ) {
			add_option( 'nexfilter_settings', $defaults );
		}
	}
);

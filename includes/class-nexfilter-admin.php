<?php
/**
 * Admin Dashboard & Settings for NexFilter under Nextgenware Top Menu.
 *
 * @package NexFilter
 */

defined( 'ABSPATH' ) || exit;

class NexFilter_Admin {

	/**
	 * Register admin hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_nexfilter_flush_cache', array( __CLASS__, 'handle_flush_cache' ) );

		if ( ! defined( 'NEXTGENWARE_PLUGINS_TAB_REGISTERED' ) ) {
			define( 'NEXTGENWARE_PLUGINS_TAB_REGISTERED', true );
			add_filter( 'views_plugins', array( __CLASS__, 'add_nextgenware_plugins_tab' ) );
			add_action( 'pre_current_active_plugins', array( __CLASS__, 'filter_nextgenware_plugins_list' ) );
		}
	}

	/**
	 * Add "Nextgenware" custom tab to the Plugins screen using views_plugins.
	 *
	 * @param array<string, string> $views Existing plugin list views.
	 * @return array<string, string>
	 */
	public static function add_nextgenware_plugins_tab( array $views ): array {
		if ( isset( $views['nextgenware'] ) ) {
			return $views;
		}

		$all_plugins = function_exists( 'get_plugins' ) ? get_plugins() : array();
		$count       = 0;

		foreach ( $all_plugins as $plugin_file => $plugin_data ) {
			if ( self::is_nextgenware_plugin( $plugin_file, $plugin_data ) ) {
				++$count;
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['plugin_status'] ) && 'nextgenware' === sanitize_key( wp_unslash( $_GET['plugin_status'] ) );
		$class   = $current ? ' class="current" aria-current="page"' : '';
		$url     = admin_url( 'plugins.php?plugin_status=nextgenware' );

		$views['nextgenware'] = sprintf(
			'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
			esc_url( $url ),
			$class,
			esc_html__( 'Nextgenware', 'nexfilter' ),
			$count
		);

		return $views;
	}

	/**
	 * Filter the Plugins list table when the "Nextgenware" tab is active.
	 */
	public static function filter_nextgenware_plugins_list(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['plugin_status'] ) || 'nextgenware' !== sanitize_key( wp_unslash( $_GET['plugin_status'] ) ) ) {
			return;
		}

		global $wp_list_table;
		if ( ! is_object( $wp_list_table ) || empty( $wp_list_table->items ) || ! is_array( $wp_list_table->items ) ) {
			return;
		}

		$wp_list_table->items = array_filter(
			$wp_list_table->items,
			static fn( array $plugin_data, string $plugin_file ): bool => self::is_nextgenware_plugin( $plugin_file, $plugin_data ),
			ARRAY_FILTER_USE_BOTH
		);
	}

	/**
	 * Check whether a plugin belongs to Nextgenware / Akila Madhushanka.
	 *
	 * @param string               $plugin_file Plugin basename.
	 * @param array<string, mixed> $plugin_data Plugin header data.
	 * @return bool
	 */
	private static function is_nextgenware_plugin( string $plugin_file, array $plugin_data ): bool {
		if ( defined( 'NEXFILTER_BASENAME' ) && NEXFILTER_BASENAME === $plugin_file ) {
			return true;
		}

		$haystack = strtolower(
			(string) ( $plugin_data['Author'] ?? '' ) . ' ' .
			(string) ( $plugin_data['AuthorURI'] ?? '' ) . ' ' .
			(string) ( $plugin_data['PluginURI'] ?? '' )
		);

		return str_contains( $haystack, 'nextgenware' ) || str_contains( $haystack, 'akilama471' );
	}

	/**
	 * Register "Nextgenware" top-level menu (if not already registered) and "NexFilter" submenu.
	 */
	public static function register_menus(): void {
		$parent_slug = 'nextgenware';

		if ( empty( menu_page_url( $parent_slug, false ) ) ) {
			$svg_icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M4.5 16V4h2.6l5.8 8.1V4h2.6v12h-2.6L7.1 7.9V16H4.5z" fill="#2271b1"/></svg>';
			$icon_url = 'data:image/svg+xml;base64,' . base64_encode( $svg_icon ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

			add_menu_page(
				__( 'Nextgenware', 'nexfilter' ),
				__( 'Nextgenware', 'nexfilter' ),
				'manage_options',
				$parent_slug,
				array( __CLASS__, 'render_dashboard' ),
				$icon_url,
				58
			);
		}

		add_submenu_page(
			$parent_slug,
			__( 'Advance FIlter', 'nexfilter' ),
			__( 'Advance FIlter', 'nexfilter' ),
			'manage_options',
			'nexfilter',
			array( __CLASS__, 'render_dashboard' )
		);

		// Remove auto-generated duplicate first submenu if parent slug differs from plugin slug.
		remove_submenu_page( $parent_slug, $parent_slug );
	}

	/**
	 * Register plugin settings.
	 */
	public static function register_settings(): void {
		register_setting(
			'nexfilter_settings_group',
			'nexfilter_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Sanitize settings before saving.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( array $input ): array {
		$visible_attrs = array();
		if ( ! empty( $input['visible_attributes'] ) && is_array( $input['visible_attributes'] ) ) {
			foreach ( $input['visible_attributes'] as $attr_tax ) {
				$clean = sanitize_key( $attr_tax );
				if ( 0 === strpos( $clean, 'pa_' ) ) {
					$visible_attrs[] = $clean;
				}
			}
		}

		$cat_display   = in_array( $input['cat_display_type'] ?? 'list', array( 'list', 'dropdown' ), true ) ? $input['cat_display_type'] : 'list';
		$cat_select    = in_array( $input['cat_select_mode'] ?? 'checkbox', array( 'checkbox', 'radio' ), true ) ? $input['cat_select_mode'] : 'checkbox';
		$brand_display = in_array( $input['brand_display_type'] ?? 'list', array( 'list', 'dropdown' ), true ) ? $input['brand_display_type'] : 'list';
		$brand_select  = in_array( $input['brand_select_mode'] ?? 'checkbox', array( 'checkbox', 'radio' ), true ) ? $input['brand_select_mode'] : 'checkbox';

		return array(
			'accent_color'       => sanitize_hex_color( $input['accent_color'] ?? '#2563eb' ) ?: '#2563eb',
			'enable_cache'       => ! empty( $input['enable_cache'] ) ? 1 : 0,
			'cache_ttl'          => max( 60, absint( $input['cache_ttl'] ?? 3600 ) ),
			'show_counts'           => ! empty( $input['show_counts'] ) ? 1 : 0,
			'mobile_drawer'         => ! empty( $input['mobile_drawer'] ) ? 1 : 0,
			'enable_endless_scroll' => ! empty( $input['enable_endless_scroll'] ) ? 1 : 0,
			'products_per_page'     => max( 1, min( 48, absint( $input['products_per_page'] ?? 12 ) ) ),
			'show_search'        => ! empty( $input['show_search'] ) ? 1 : 0,
			'show_categories'    => ! empty( $input['show_categories'] ) ? 1 : 0,
			'show_brands'        => ! empty( $input['show_brands'] ) ? 1 : 0,
			'show_attributes'    => ! empty( $input['show_attributes'] ) ? 1 : 0,
			'show_price'         => ! empty( $input['show_price'] ) ? 1 : 0,
			'show_instock'       => ! empty( $input['show_instock'] ) ? 1 : 0,
			'show_onsale'        => ! empty( $input['show_onsale'] ) ? 1 : 0,
			'show_rating'        => ! empty( $input['show_rating'] ) ? 1 : 0,
			'visible_attributes' => $visible_attrs,
			'cat_display_type'   => $cat_display,
			'cat_select_mode'    => $cat_select,
			'cat_max_items'      => max( 3, min( 50, absint( $input['cat_max_items'] ?? 6 ) ) ),
			'brand_display_type' => $brand_display,
			'brand_select_mode'  => $brand_select,
			'brand_max_items'    => max( 3, min( 50, absint( $input['brand_max_items'] ?? 6 ) ) ),
		);
	}

	/**
	 * Handle manual cache flush.
	 */
	public static function handle_flush_cache(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'nexfilter' ) );
		}
		check_admin_referer( 'nexfilter_flush_cache' );
		NexFilter_Cache::bump_version();
		wp_safe_redirect( add_query_arg( 'nexfilter_flushed', '1', admin_url( 'admin.php?page=nexfilter' ) ) );
		exit;
	}

	/**
	 * Render the NexFilter admin dashboard.
	 */
	public static function render_dashboard(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings    = get_option( 'nexfilter_settings', array() );
		$backend     = NexFilter_Cache::get_backend_name();
		$hpos_active = class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		$wc_version  = defined( 'WC_VERSION' ) ? WC_VERSION : 'N/A';
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'NexFilter — WooCommerce Product Filter', 'nexfilter' ); ?></h1>
			<?php if ( ! empty( $_GET['nexfilter_flushed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'NexFilter cache flushed successfully.', 'nexfilter' ); ?></p></div>
			<?php endif; ?>

			<style>
				.nf-tabs { display: flex; gap: 6px; margin: 18px 0 0; border-bottom: 1px solid #c3c4c7; padding-bottom: 0; }
				.nf-tab-btn { background: #f0f0f1; border: 1px solid #c3c4c7; border-bottom: none; padding: 9px 16px; border-radius: 6px 6px 0 0; cursor: pointer; font-weight: 600; color: #50575e; }
				.nf-tab-btn.is-active { background: #fff; color: #1d2327; margin-bottom: -1px; padding-bottom: 10px; }
				.nf-tab-panel { display: none; background: #fff; padding: 24px; border: 1px solid #c3c4c7; border-top: none; border-radius: 0 0 8px 8px; max-width: 960px; }
				.nf-tab-panel.is-active { display: block; }
				.nf-diag-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 20px; }
				.nf-diag-card { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px; }
				.nf-diag-label { font-size: 12px; color: #6b7280; margin-bottom: 4px; }
				.nf-diag-val { font-size: 15px; font-weight: 600; color: #111827; }
			</style>

			<div class="nf-tabs" role="tablist">
				<button type="button" class="nf-tab-btn is-active" data-tab="settings"><?php esc_html_e( 'General Settings', 'nexfilter' ); ?></button>
				<button type="button" class="nf-tab-btn" data-tab="visibility"><?php esc_html_e( 'Filter Visibility', 'nexfilter' ); ?></button>
				<button type="button" class="nf-tab-btn" data-tab="cache"><?php esc_html_e( 'Cache & Diagnostics', 'nexfilter' ); ?></button>
				<button type="button" class="nf-tab-btn" data-tab="usage"><?php esc_html_e( 'Usage', 'nexfilter' ); ?></button>
				<button type="button" class="nf-tab-btn" data-tab="about"><?php esc_html_e( 'About', 'nexfilter' ); ?></button>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( 'nexfilter_settings_group' ); ?>

				<div class="nf-tab-panel is-active" data-panel="settings">
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="nf_accent_color"><?php esc_html_e( 'Accent Color', 'nexfilter' ); ?></label></th>
							<td><input type="color" id="nf_accent_color" name="nexfilter_settings[accent_color]" value="<?php echo esc_attr( $settings['accent_color'] ?? '#2563eb' ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="nf_per_page"><?php esc_html_e( 'Products Per Page', 'nexfilter' ); ?></label></th>
							<td><input type="number" id="nf_per_page" name="nexfilter_settings[products_per_page]" min="1" max="48" value="<?php echo esc_attr( (string) ( $settings['products_per_page'] ?? 12 ) ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Show Term Counts', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_counts]" value="1" <?php checked( ! empty( $settings['show_counts'] ) ); ?> /> <?php esc_html_e( 'Display product counts next to filter options', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Mobile Drawer', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[mobile_drawer]" value="1" <?php checked( ! empty( $settings['mobile_drawer'] ) ); ?> /> <?php esc_html_e( 'Enable slide-out filter drawer on mobile screens', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Endless Scroll', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[enable_endless_scroll]" value="1" <?php checked( ! empty( $settings['enable_endless_scroll'] ) ); ?> /> <?php esc_html_e( 'Enable endless scroll on Shop, Archive, Category, Brand, and Search pages (replaces pagination buttons)', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Object / Transient Cache', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[enable_cache]" value="1" <?php checked( ! empty( $settings['enable_cache'] ) ); ?> /> <?php esc_html_e( 'Cache AJAX filter responses', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><label for="nf_cache_ttl"><?php esc_html_e( 'Cache TTL (seconds)', 'nexfilter' ); ?></label></th>
							<td><input type="number" id="nf_cache_ttl" name="nexfilter_settings[cache_ttl]" min="60" value="<?php echo esc_attr( (string) ( $settings['cache_ttl'] ?? 3600 ) ); ?>" /></td>
						</tr>
					</table>
					<?php submit_button(); ?>
				</div>

				<div class="nf-tab-panel" data-panel="visibility">
					<p class="description"><?php esc_html_e( 'Disable unused filter sections to reduce database queries and keep your storefront fast.', 'nexfilter' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Search Box', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_search]" value="1" <?php checked( (int) ( $settings['show_search'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show keyword search input', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Categories', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_categories]" value="1" <?php checked( (int) ( $settings['show_categories'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show product categories', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Brands', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_brands]" value="1" <?php checked( (int) ( $settings['show_brands'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show product brands', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Attributes', 'nexfilter' ); ?></th>
							<td>
								<label><input type="checkbox" name="nexfilter_settings[show_attributes]" value="1" <?php checked( (int) ( $settings['show_attributes'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show product attributes (Size, Color, etc.)', 'nexfilter' ); ?></label>
								<?php
								$all_attrs     = function_exists( 'wc_get_attribute_taxonomies' ) ? wc_get_attribute_taxonomies() : array();
								$saved_attrs   = $settings['visible_attributes'] ?? null;
								if ( ! empty( $all_attrs ) ) :
									?>
									<div style="margin-top:8px;padding:10px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;display:flex;flex-wrap:wrap;gap:12px;">
										<?php foreach ( $all_attrs as $attr ) :
											$tax_name = wc_attribute_taxonomy_name( $attr->attribute_name );
											$is_checked = ( null === $saved_attrs ) ? true : in_array( $tax_name, (array) $saved_attrs, true );
											?>
											<label><input type="checkbox" name="nexfilter_settings[visible_attributes][]" value="<?php echo esc_attr( $tax_name ); ?>" <?php checked( $is_checked ); ?> /> <?php echo esc_html( $attr->attribute_label ); ?></label>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Category Display Style', 'nexfilter' ); ?></th>
							<td>
								<select name="nexfilter_settings[cat_display_type]">
									<option value="list" <?php selected( $settings['cat_display_type'] ?? 'list', 'list' ); ?>><?php esc_html_e( 'List', 'nexfilter' ); ?></option>
									<option value="dropdown" <?php selected( $settings['cat_display_type'] ?? 'list', 'dropdown' ); ?>><?php esc_html_e( 'Dropdown', 'nexfilter' ); ?></option>
								</select>
								<select name="nexfilter_settings[cat_select_mode]" style="margin-left:6px;">
									<option value="checkbox" <?php selected( $settings['cat_select_mode'] ?? 'checkbox', 'checkbox' ); ?>><?php esc_html_e( 'Multi-select (Checkbox)', 'nexfilter' ); ?></option>
									<option value="radio" <?php selected( $settings['cat_select_mode'] ?? 'checkbox', 'radio' ); ?>><?php esc_html_e( 'Single-select (Radio)', 'nexfilter' ); ?></option>
								</select>
								<label style="margin-left:10px;"><?php esc_html_e( 'Max items:', 'nexfilter' ); ?> <input type="number" name="nexfilter_settings[cat_max_items]" min="3" max="50" value="<?php echo esc_attr( (string) ( $settings['cat_max_items'] ?? 6 ) ); ?>" style="width:65px;" /></label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Brand Display Style', 'nexfilter' ); ?></th>
							<td>
								<select name="nexfilter_settings[brand_display_type]">
									<option value="list" <?php selected( $settings['brand_display_type'] ?? 'list', 'list' ); ?>><?php esc_html_e( 'List', 'nexfilter' ); ?></option>
									<option value="dropdown" <?php selected( $settings['brand_display_type'] ?? 'list', 'dropdown' ); ?>><?php esc_html_e( 'Dropdown', 'nexfilter' ); ?></option>
								</select>
								<select name="nexfilter_settings[brand_select_mode]" style="margin-left:6px;">
									<option value="checkbox" <?php selected( $settings['brand_select_mode'] ?? 'checkbox', 'checkbox' ); ?>><?php esc_html_e( 'Multi-select (Checkbox)', 'nexfilter' ); ?></option>
									<option value="radio" <?php selected( $settings['brand_select_mode'] ?? 'checkbox', 'radio' ); ?>><?php esc_html_e( 'Single-select (Radio)', 'nexfilter' ); ?></option>
								</select>
								<label style="margin-left:10px;"><?php esc_html_e( 'Max items:', 'nexfilter' ); ?> <input type="number" name="nexfilter_settings[brand_max_items]" min="3" max="50" value="<?php echo esc_attr( (string) ( $settings['brand_max_items'] ?? 6 ) ); ?>" style="width:65px;" /></label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Price Range Slider', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_price]" value="1" <?php checked( (int) ( $settings['show_price'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show min/max price slider', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'In Stock Toggle', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_instock]" value="1" <?php checked( (int) ( $settings['show_instock'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show "In stock only" checkbox', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'On Sale Toggle', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_onsale]" value="1" <?php checked( (int) ( $settings['show_onsale'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show "On sale only" checkbox', 'nexfilter' ); ?></label></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Star Rating Filter', 'nexfilter' ); ?></th>
							<td><label><input type="checkbox" name="nexfilter_settings[show_rating]" value="1" <?php checked( (int) ( $settings['show_rating'] ?? 1 ), 1 ); ?> /> <?php esc_html_e( 'Show customer star rating filter', 'nexfilter' ); ?></label></td>
						</tr>
					</table>
					<?php submit_button(); ?>
				</div>
			</form>

			<div class="nf-tab-panel" data-panel="cache">
				<div class="nf-diag-grid">
					<div class="nf-diag-card">
						<div class="nf-diag-label"><?php esc_html_e( 'Active Cache Backend', 'nexfilter' ); ?></div>
						<div class="nf-diag-val"><?php echo esc_html( $backend ); ?></div>
					</div>
					<div class="nf-diag-card">
						<div class="nf-diag-label"><?php esc_html_e( 'Cache Version', 'nexfilter' ); ?></div>
						<div class="nf-diag-val">v<?php echo esc_html( (string) NexFilter_Cache::get_version() ); ?></div>
					</div>
					<div class="nf-diag-card">
						<div class="nf-diag-label"><?php esc_html_e( 'PHP Version', 'nexfilter' ); ?></div>
						<div class="nf-diag-val"><?php echo esc_html( PHP_VERSION ); ?></div>
					</div>
					<div class="nf-diag-card">
						<div class="nf-diag-label"><?php esc_html_e( 'WooCommerce / HPOS', 'nexfilter' ); ?></div>
						<div class="nf-diag-val"><?php echo esc_html( $wc_version . ' / ' . ( $hpos_active ? 'Enabled' : 'Disabled' ) ); ?></div>
					</div>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="nexfilter_flush_cache" />
					<?php wp_nonce_field( 'nexfilter_flush_cache' ); ?>
					<?php submit_button( __( 'Flush Filter Cache', 'nexfilter' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<div class="nf-tab-panel" data-panel="usage">
				<h3><?php esc_html_e( 'How to Display NexFilter', 'nexfilter' ); ?></h3>
				<p><?php esc_html_e( 'Use any of the following lightweight methods:', 'nexfilter' ); ?></p>
				<ul>
					<li><strong><?php esc_html_e( 'Shortcode:', 'nexfilter' ); ?></strong> <code>[nexfilter]</code></li>
					<li><strong><?php esc_html_e( 'WordPress Widgets:', 'nexfilter' ); ?></strong> <?php esc_html_e( 'Appearance → Widgets → NexFilter — Product Filter', 'nexfilter' ); ?></li>
					<li><strong><?php esc_html_e( 'Gutenberg Block:', 'nexfilter' ); ?></strong> <?php esc_html_e( 'Search for "NexFilter" in the Block Editor', 'nexfilter' ); ?></li>
					<li><strong><?php esc_html_e( 'Elementor Widget:', 'nexfilter' ); ?></strong> <?php esc_html_e( 'Drag the "NexFilter" widget into your Shop template', 'nexfilter' ); ?></li>
				</ul>
			</div>

			<div class="nf-tab-panel" data-panel="about">
				<div style="max-width:720px;">
					<h2><?php echo esc_html( sprintf( 'Nextgenware Advance FIlter v%s', NEXFILTER_VERSION ) ); ?></h2>
					<p class="description"><?php esc_html_e( 'Free & Open-Source Lightweight WooCommerce Product Filter Plugin.', 'nexfilter' ); ?></p>

					<table class="widefat striped" style="margin:16px 0;">
						<tbody>
							<tr><th><?php esc_html_e( 'Plugin Name', 'nexfilter' ); ?></th><td>Nextgenware Advance FIlter</td></tr>
							<tr><th><?php esc_html_e( 'Version', 'nexfilter' ); ?></th><td><?php echo esc_html( NEXFILTER_VERSION ); ?></td></tr>
							<tr><th><?php esc_html_e( 'Developer', 'nexfilter' ); ?></th><td>H.G Akila Madhushanka</td></tr>
							<tr><th><?php esc_html_e( 'Portfolio', 'nexfilter' ); ?></th><td><a href="https://akilama471.github.io" target="_blank" rel="noopener noreferrer">akilama471.github.io</a></td></tr>
							<tr><th><?php esc_html_e( 'GitHub', 'nexfilter' ); ?></th><td><a href="https://github.com/akilama471" target="_blank" rel="noopener noreferrer">https://github.com/akilama471</a></td></tr>
							<tr><th><?php esc_html_e( 'Email', 'nexfilter' ); ?></th><td><a href="mailto:developer.akila5@gmail.com">developer.akila5@gmail.com</a></td></tr>
							<tr><th><?php esc_html_e( 'Organization', 'nexfilter' ); ?></th><td>Nextgenware</td></tr>
							<tr><th><?php esc_html_e( 'Organization Website', 'nexfilter' ); ?></th><td><a href="https://nextgenware.lk" target="_blank" rel="noopener noreferrer">https://nextgenware.lk</a></td></tr>
							<tr><th><?php esc_html_e( 'License', 'nexfilter' ); ?></th><td>GNU GPLv3</td></tr>
						</tbody>
					</table>

					<h3><?php esc_html_e( 'Why This Plugin Was Created', 'nexfilter' ); ?></h3>
					<p><?php esc_html_e( 'Created to provide a fast, lightweight, 100% free & open-source WooCommerce product filter with premium/pro-grade features accessible to everyone.', 'nexfilter' ); ?></p>
				</div>
			</div>

			<script>
				document.querySelectorAll('.nf-tab-btn').forEach(function (btn) {
					btn.addEventListener('click', function () {
						var tab = btn.getAttribute('data-tab');
						document.querySelectorAll('.nf-tab-btn').forEach(function (b) { b.classList.remove('is-active'); });
						document.querySelectorAll('.nf-tab-panel').forEach(function (p) { p.classList.remove('is-active'); });
						btn.classList.add('is-active');
						var panel = document.querySelector('.nf-tab-panel[data-panel="' + tab + '"]');
						if (panel) panel.classList.add('is-active');
					});
				});
			</script>
		</div>
		<?php
	}
}

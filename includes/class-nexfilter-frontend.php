<?php
/**
 * Frontend Shortcode & Asset Loader for NexFilter.
 *
 * @package NexFilter
 */

defined( 'ABSPATH' ) || exit;

class NexFilter_Frontend {

	/**
	 * Track whether assets have been enqueued.
	 *
	 * @var bool
	 */
	private static $enqueued = false;

	/**
	 * Register frontend hooks.
	 */
	public static function init(): void {
		add_shortcode( 'nexfilter', array( __CLASS__, 'render_shortcode' ) );
		add_action( 'wp', array( __CLASS__, 'override_wc_pagination' ) );
	}

	/**
	 * Replace WooCommerce default pagination with NexFilter pagination on shop/archive pages.
	 */
	public static function override_wc_pagination(): void {
		if ( is_admin() ) {
			return;
		}
		if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
			remove_action( 'woocommerce_after_shop_loop', 'woocommerce_pagination', 10 );
			remove_action( 'woocommerce_after_shop_loop', 'electro_shop_control_bar_bottom', 90 );
			remove_action( 'electro_shop_control_bar_bottom', 'woocommerce_pagination', 30 );
			add_action( 'woocommerce_after_shop_loop', array( __CLASS__, 'render_initial_pagination' ), 10 );

			$settings = get_option( 'nexfilter_settings', array() );
			if ( ! empty( $settings['enable_endless_scroll'] ) ) {
				add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
			}
		}
	}

	/**
	 * Render NexFilter pagination on initial page load (skipped when endless scroll is active).
	 */
	public static function render_initial_pagination(): void {
		$settings = get_option( 'nexfilter_settings', array() );
		if ( ! empty( $settings['enable_endless_scroll'] ) ) {
			return;
		}
		global $wp_query;
		if ( ! $wp_query instanceof WP_Query ) {
			return;
		}
		$paged = max( 1, (int) get_query_var( 'paged' ) );
		$total = (int) $wp_query->max_num_pages;
		echo NexFilter_Ajax::render_pagination_html( $paged, $total ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Collect current Shop/Archive/Category/Brand/Search context for AJAX & Endless Scroll.
	 *
	 * @return array<string, mixed>
	 */
	private static function get_initial_context(): array {
		global $wp_query;

		$context = array(
			'maxPages'      => ( $wp_query instanceof WP_Query ) ? (int) $wp_query->max_num_pages : 1,
			'currentPage'   => max( 1, (int) get_query_var( 'paged' ) ),
			'search'        => is_search() ? get_search_query( false ) : '',
			'category'      => '',
			'brand'         => '',
			'attributeTax'  => '',
			'attributeTerm' => '',
		);

		$queried = get_queried_object();
		if ( $queried instanceof WP_Term ) {
			if ( 'product_cat' === $queried->taxonomy ) {
				$context['category'] = $queried->slug;
			} elseif ( in_array( $queried->taxonomy, array( 'product_brand', 'pwb-brand' ), true ) ) {
				$context['brand'] = $queried->slug;
			} elseif ( 0 === strpos( $queried->taxonomy, 'pa_' ) ) {
				$context['attributeTax']  = $queried->taxonomy;
				$context['attributeTerm'] = $queried->slug;
			}
		}

		return $context;
	}

	/**
	 * Enqueue frontend assets only when needed.
	 */
	public static function enqueue_assets(): void {
		if ( self::$enqueued ) {
			return;
		}
		self::$enqueued = true;

		$settings = get_option( 'nexfilter_settings', array() );
		$accent   = sanitize_hex_color( $settings['accent_color'] ?? '#2563eb' ) ?: '#2563eb';

		wp_enqueue_style(
			'nexfilter-style',
			NEXFILTER_URL . 'assets/css/nexfilter.css',
			array(),
			NEXFILTER_VERSION
		);
		wp_add_inline_style( 'nexfilter-style', ":root{--nf-accent:{$accent};}" );

		wp_enqueue_script(
			'nexfilter-script',
			NEXFILTER_URL . 'assets/js/nexfilter.js',
			array(),
			NEXFILTER_VERSION,
			true
		);

		wp_localize_script(
			'nexfilter-script',
			'nexfilterConfig',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'nexfilter_nonce' ),
				'perPage'        => absint( $settings['products_per_page'] ?? 12 ),
				'endlessScroll'  => ! empty( $settings['enable_endless_scroll'] ),
				'initialContext' => self::get_initial_context(),
				'i18n'           => array(
					'endOfList' => __( 'No more products to load', 'nexfilter' ),
				),
			)
		);
	}

	/**
	 * Render the [nexfilter] shortcode.
	 *
	 * @return string
	 */
	public static function render_shortcode(): string {
		self::enqueue_assets();

		$settings        = get_option( 'nexfilter_settings', array() );
		$show_counts     = ! empty( $settings['show_counts'] );
		$mobile_drawer   = ! empty( $settings['mobile_drawer'] );
		$show_search     = (int) ( $settings['show_search'] ?? 1 ) === 1;
		$show_categories = (int) ( $settings['show_categories'] ?? 1 ) === 1;
		$show_brands     = (int) ( $settings['show_brands'] ?? 1 ) === 1;
		$show_attributes = (int) ( $settings['show_attributes'] ?? 1 ) === 1;
		$show_price      = (int) ( $settings['show_price'] ?? 1 ) === 1;
		$show_instock    = (int) ( $settings['show_instock'] ?? 1 ) === 1;
		$show_onsale     = (int) ( $settings['show_onsale'] ?? 1 ) === 1;
		$show_rating     = (int) ( $settings['show_rating'] ?? 1 ) === 1;

		$is_locked_cat = false;
		$categories    = array();
		if ( $show_categories ) {
			if ( function_exists( 'is_product_category' ) && is_product_category() ) {
				$queried = get_queried_object();
				if ( $queried instanceof WP_Term && 'product_cat' === $queried->taxonomy ) {
					$categories    = array( $queried );
					$is_locked_cat = true;
				}
			}
			if ( ! $is_locked_cat ) {
				$categories = get_terms(
					array(
						'taxonomy'   => 'product_cat',
						'hide_empty' => true,
						'parent'     => 0,
					)
				);
			}
		}

		$attr_taxonomies = ( $show_attributes && function_exists( 'wc_get_attribute_taxonomies' ) ) ? wc_get_attribute_taxonomies() : array();

		ob_start();
		?>
		<aside class="nexfilter-wrap<?php echo $mobile_drawer ? ' nexfilter-has-drawer' : ''; ?>" aria-label="<?php esc_attr_e( 'Product Filters', 'nexfilter' ); ?>">
			<div class="nexfilter-header">
				<h3 class="nexfilter-title"><?php esc_html_e( 'Filters', 'nexfilter' ); ?></h3>
				<div style="display:flex;align-items:center;gap:8px;">
					<button type="button" class="nexfilter-reset" hidden><?php esc_html_e( 'Clear all', 'nexfilter' ); ?></button>
					<?php if ( $mobile_drawer ) : ?>
						<button type="button" class="nexfilter-drawer-close" aria-label="<?php esc_attr_e( 'Close filters', 'nexfilter' ); ?>">&times;</button>
					<?php endif; ?>
				</div>
			</div>

			<div class="nexfilter-chips" aria-live="polite"></div>

			<?php if ( $show_search ) : ?>
			<div class="nexfilter-group">
				<label class="nexfilter-label" for="nf-search"><?php esc_html_e( 'Search', 'nexfilter' ); ?></label>
				<input type="search" id="nf-search" class="nexfilter-input" placeholder="<?php esc_attr_e( 'Search products…', 'nexfilter' ); ?>" />
			</div>
			<?php endif; ?>

			<?php if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) :
				$cat_display = $settings['cat_display_type'] ?? 'list';
				$cat_mode    = $settings['cat_select_mode'] ?? 'checkbox';
				$cat_max     = max( 3, absint( $settings['cat_max_items'] ?? 6 ) );
				?>
				<details open class="nexfilter-group">
					<summary class="nexfilter-label"><?php esc_html_e( 'Categories', 'nexfilter' ); ?></summary>
					<?php if ( 'dropdown' === $cat_display ) : ?>
						<select class="nexfilter-select nf-cat-select" <?php echo $is_locked_cat ? 'disabled' : ''; ?>>
							<option value=""><?php esc_html_e( 'All Categories', 'nexfilter' ); ?></option>
							<?php foreach ( $categories as $cat ) : ?>
								<option value="<?php echo esc_attr( $cat->slug ); ?>" data-label="<?php echo esc_attr( $cat->name ); ?>" <?php selected( $is_locked_cat ); ?>>
									<?php echo esc_html( $cat->name . ( $show_counts ? ' (' . $cat->count . ')' : '' ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<ul class="nexfilter-list" style="--nf-max-items: <?php echo esc_attr( (string) $cat_max ); ?>;">
							<?php foreach ( $categories as $cat ) : ?>
								<li>
									<label class="nexfilter-check">
										<input type="<?php echo esc_attr( $cat_mode ); ?>" name="nf_cat[]" value="<?php echo esc_attr( $cat->slug ); ?>" data-label="<?php echo esc_attr( $cat->name ); ?>" <?php echo $is_locked_cat ? 'checked disabled' : ''; ?> />
										<span><?php echo esc_html( $cat->name ); ?></span>
										<?php if ( $show_counts ) : ?>
											<span class="nexfilter-count"><?php echo esc_html( (string) $cat->count ); ?></span>
										<?php endif; ?>
									</label>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</details>
			<?php endif; ?>

			<?php
			$brand_tax       = $show_brands ? ( taxonomy_exists( 'product_brand' ) ? 'product_brand' : ( taxonomy_exists( 'pwb-brand' ) ? 'pwb-brand' : '' ) ) : '';
			$is_locked_brand = false;
			if ( '' !== $brand_tax ) :
				$brands = array();
				if ( is_tax( $brand_tax ) ) {
					$queried = get_queried_object();
					if ( $queried instanceof WP_Term && $brand_tax === $queried->taxonomy ) {
						$brands          = array( $queried );
						$is_locked_brand = true;
					}
				}
				if ( ! $is_locked_brand ) {
					$brands = get_terms( array( 'taxonomy' => $brand_tax, 'hide_empty' => true ) );
				}
				if ( ! is_wp_error( $brands ) && ! empty( $brands ) ) :
					$brand_display = $settings['brand_display_type'] ?? 'list';
					$brand_mode    = $settings['brand_select_mode'] ?? 'checkbox';
					$brand_max     = max( 3, absint( $settings['brand_max_items'] ?? 6 ) );
					?>
					<details open class="nexfilter-group">
						<summary class="nexfilter-label"><?php esc_html_e( 'Brands', 'nexfilter' ); ?></summary>
						<?php if ( 'dropdown' === $brand_display ) : ?>
							<select class="nexfilter-select nf-brand-select" <?php echo $is_locked_brand ? 'disabled' : ''; ?>>
								<option value=""><?php esc_html_e( 'All Brands', 'nexfilter' ); ?></option>
								<?php foreach ( $brands as $brand ) : ?>
									<option value="<?php echo esc_attr( $brand->slug ); ?>" data-label="<?php echo esc_attr( $brand->name ); ?>" <?php selected( $is_locked_brand ); ?>>
										<?php echo esc_html( $brand->name . ( $show_counts ? ' (' . $brand->count . ')' : '' ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						<?php else : ?>
							<ul class="nexfilter-list" style="--nf-max-items: <?php echo esc_attr( (string) $brand_max ); ?>;">
								<?php foreach ( $brands as $brand ) : ?>
									<li>
										<label class="nexfilter-check">
											<input type="<?php echo esc_attr( $brand_mode ); ?>" name="nf_brand[]" value="<?php echo esc_attr( $brand->slug ); ?>" data-label="<?php echo esc_attr( $brand->name ); ?>" <?php echo $is_locked_brand ? 'checked disabled' : ''; ?> />
											<span><?php echo esc_html( $brand->name ); ?></span>
											<?php if ( $show_counts ) : ?>
												<span class="nexfilter-count"><?php echo esc_html( (string) $brand->count ); ?></span>
											<?php endif; ?>
										</label>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</details>
					<?php
				endif;
			endif;
			?>

			<?php
			$saved_attrs = $settings['visible_attributes'] ?? null;
			foreach ( $attr_taxonomies as $attr ) :
				$tax_name = wc_attribute_taxonomy_name( $attr->attribute_name );
				if ( null !== $saved_attrs && ! in_array( $tax_name, (array) $saved_attrs, true ) ) {
					continue;
				}
				$terms    = get_terms( array( 'taxonomy' => $tax_name, 'hide_empty' => true ) );
				if ( is_wp_error( $terms ) || empty( $terms ) ) {
					continue;
				}
				$is_color = in_array( $tax_name, array( 'pa_color', 'pa_colour' ), true );
				?>
				<details open class="nexfilter-group">
					<summary class="nexfilter-label"><?php echo esc_html( $attr->attribute_label ); ?></summary>
					<div class="nexfilter-pills">
						<?php foreach ( $terms as $term ) :
							if ( $is_color ) :
								$swatch = self::get_term_swatch_color( $term );
								?>
								<label class="nexfilter-swatch" title="<?php echo esc_attr( $term->name ); ?>">
									<input type="checkbox" name="nf_attr[<?php echo esc_attr( $tax_name ); ?>][]" value="<?php echo esc_attr( $term->slug ); ?>" data-label="<?php echo esc_attr( $term->name ); ?>" />
									<span class="nf-swatch-dot" style="background:<?php echo esc_attr( $swatch ); ?>;"></span>
								</label>
							<?php else : ?>
								<label class="nexfilter-pill">
									<input type="checkbox" name="nf_attr[<?php echo esc_attr( $tax_name ); ?>][]" value="<?php echo esc_attr( $term->slug ); ?>" data-label="<?php echo esc_attr( $term->name ); ?>" />
									<span><?php echo esc_html( $term->name ); ?></span>
								</label>
							<?php endif;
						endforeach; ?>
					</div>
				</details>
			<?php endforeach; ?>

			<?php if ( $show_price ) :
			$bounds = NexFilter_Ajax::get_price_bounds();
			?>
			<details open class="nexfilter-group">
				<summary class="nexfilter-label"><?php esc_html_e( 'Price Range', 'nexfilter' ); ?></summary>
				<div class="nexfilter-dual-range" style="--min-pct:0%;--max-pct:100%;">
					<div class="nf-range-track"></div>
					<div class="nf-range-fill"></div>
					<input type="range" class="nf-range-min" min="<?php echo esc_attr( (string) $bounds['min'] ); ?>" max="<?php echo esc_attr( (string) $bounds['max'] ); ?>" value="<?php echo esc_attr( (string) $bounds['min'] ); ?>" aria-label="<?php esc_attr_e( 'Minimum price', 'nexfilter' ); ?>" />
					<input type="range" class="nf-range-max" min="<?php echo esc_attr( (string) $bounds['min'] ); ?>" max="<?php echo esc_attr( (string) $bounds['max'] ); ?>" value="<?php echo esc_attr( (string) $bounds['max'] ); ?>" aria-label="<?php esc_attr_e( 'Maximum price', 'nexfilter' ); ?>" />
				</div>
				<div class="nexfilter-price-row">
					<input type="number" class="nexfilter-input nf-min-price" placeholder="<?php echo esc_attr( (string) $bounds['min'] ); ?>" min="<?php echo esc_attr( (string) $bounds['min'] ); ?>" max="<?php echo esc_attr( (string) $bounds['max'] ); ?>" />
					<span>–</span>
					<input type="number" class="nexfilter-input nf-max-price" placeholder="<?php echo esc_attr( (string) $bounds['max'] ); ?>" min="<?php echo esc_attr( (string) $bounds['min'] ); ?>" max="<?php echo esc_attr( (string) $bounds['max'] ); ?>" />
				</div>
			</details>
			<?php endif; ?>

			<?php if ( $show_rating ) : ?>
			<details open class="nexfilter-group">
				<summary class="nexfilter-label"><?php esc_html_e( 'Rating', 'nexfilter' ); ?></summary>
				<ul class="nexfilter-list">
					<?php for ( $r = 4; $r >= 1; $r-- ) : ?>
						<li>
							<label class="nexfilter-check">
								<input type="radio" name="nf_rating" value="<?php echo esc_attr( (string) $r ); ?>" />
								<span class="nexfilter-stars" aria-label="<?php echo esc_attr( sprintf( __( '%d stars and up', 'nexfilter' ), $r ) ); ?>">
									<?php echo esc_html( str_repeat( '★', $r ) . str_repeat( '☆', 5 - $r ) ); ?>
								</span>
								<span><?php esc_html_e( '& up', 'nexfilter' ); ?></span>
							</label>
						</li>
					<?php endfor; ?>
				</ul>
			</details>
			<?php endif; ?>

			<?php if ( $show_instock || $show_onsale ) : ?>
			<div class="nexfilter-group" style="display:flex;flex-direction:column;gap:8px;">
				<?php if ( $show_instock ) : ?>
				<label class="nexfilter-check">
					<input type="checkbox" class="nf-in-stock" value="1" />
					<span><?php esc_html_e( 'In stock only', 'nexfilter' ); ?></span>
				</label>
				<?php endif; ?>
				<?php if ( $show_onsale ) : ?>
				<label class="nexfilter-check">
					<input type="checkbox" class="nf-on-sale" value="1" />
					<span><?php esc_html_e( 'On sale only', 'nexfilter' ); ?></span>
				</label>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</aside>
		<?php if ( $mobile_drawer ) : ?>
			<button type="button" class="nexfilter-mobile-trigger" aria-expanded="false">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
				<span><?php esc_html_e( 'Filters', 'nexfilter' ); ?></span>
			</button>
			<div class="nexfilter-drawer-backdrop"></div>
		<?php endif; ?>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Resolve a safe CSS colour for a colour attribute term.
	 *
	 * @param WP_Term $term Term object.
	 * @return string
	 */
	private static function get_term_swatch_color( WP_Term $term ): string {
		foreach ( array( 'product_attribute_color', 'color' ) as $meta_key ) {
			$val = get_term_meta( $term->term_id, $meta_key, true );
			$hex = sanitize_hex_color( is_string( $val ) ? $val : '' );
			if ( $hex ) {
				return $hex;
			}
		}

		$slug = strtolower( preg_replace( '/[^a-z]/', '', $term->slug ) );
		$map  = array(
			'black' => '#111827', 'white' => '#ffffff', 'red' => '#ef4444', 'blue' => '#3b82f6',
			'green' => '#22c55e', 'yellow' => '#eab308', 'orange' => '#f97316', 'purple' => '#a855f7',
			'pink' => '#ec4899', 'gray' => '#6b7280', 'grey' => '#6b7280', 'silver' => '#cbd5e1',
			'gold' => '#d97706', 'brown' => '#78350f', 'navy' => '#1e3a8a', 'titanium' => '#9ca3af',
		);

		return $map[ $slug ] ?? '#9ca3af';
	}
}

<?php
/**
 * Product page shortcodes — variations + add to cart.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product {

	/**
	 * @var bool
	 */
	private static bool $variations_shortcode_used = false;

	/**
	 * Merged panelshopProduct payload (shortcodes may render in any order).
	 *
	 * @var array<string, mixed>
	 */
	private static array $product_localize = array();

	/**
	 * @var bool
	 */
	private static bool $product_localize_hooked = false;

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'panelshop_add_to_cart', array( $this, 'render_add_to_cart' ) );
		add_shortcode( 'panelshop_product_variations', array( $this, 'render_variations' ) );
		add_shortcode( 'panelshop_product_price', array( $this, 'render_product_price' ) );
		add_shortcode( 'panelshop_product_colors', array( $this, 'render_product_colors' ) );
		add_shortcode( 'panelshop_product_card_meta', array( $this, 'render_product_card_meta' ) );
		add_shortcode( 'panelshop_product_single_actions', array( $this, 'render_product_single_actions' ) );
		add_shortcode( 'panelshop_product_card_wishlist', array( $this, 'render_product_card_wishlist' ) );
		add_shortcode( 'panelshop_product_attributes', array( $this, 'render_product_attributes' ) );

		add_action( 'wp_footer', array( $this, 'maybe_hide_wc_variation_form' ), 99 );
	}

	/**
	 * Whether variations shortcode was rendered on this page.
	 */
	public static function variations_shortcode_used(): bool {
		return self::$variations_shortcode_used;
	}

	/**
	 * Hide default WooCommerce variation form when using PanelShop UI.
	 */
	public function maybe_hide_wc_variation_form(): void {
		if ( ! self::$variations_shortcode_used ) {
			return;
		}
		echo '<style>.woocommerce div.product form.variations_form{display:none!important}</style>';
	}

	/**
	 * Resolve product ID from attributes or current loop / page context.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes (product_id, product_source).
	 */
	public static function resolve_product_id( array $atts ): int {
		$product_id = absint( $atts['product_id'] ?? 0 );
		if ( $product_id ) {
			return $product_id;
		}

		$source  = sanitize_key( (string) ( $atts['product_source'] ?? 'auto' ) );
		$queried = is_singular( 'product' ) ? get_queried_object_id() : 0;
		$post_id = get_the_ID();

		if ( 'page' === $source ) {
			if ( $queried > 0 ) {
				return $queried;
			}
			return self::resolve_loop_product_id();
		}

		if ( 'loop' === $source ) {
			$loop_id = self::resolve_loop_product_id();
			if ( $loop_id ) {
				return $loop_id;
			}
			return $queried > 0 ? $queried : 0;
		}

		// auto: loop item on single product page, else page product, else current post / WC global.
		if ( $post_id && 'product' === get_post_type( $post_id ) ) {
			if ( $queried && $post_id !== $queried ) {
				return $post_id;
			}
			if ( ! $queried ) {
				return $post_id;
			}
		}

		if ( $queried > 0 ) {
			return $queried;
		}

		if ( $post_id && 'product' === get_post_type( $post_id ) ) {
			return $post_id;
		}

		return self::resolve_loop_product_id();
	}

	/**
	 * Product ID from Elementor / WooCommerce loop context.
	 */
	private static function resolve_loop_product_id(): int {
		$post_id = get_the_ID();
		if ( $post_id && 'product' === get_post_type( $post_id ) ) {
			return $post_id;
		}

		global $product;
		if ( $product instanceof WC_Product ) {
			$id = $product->get_id();
			if ( $product->is_type( 'variation' ) ) {
				$id = $product->get_parent_id();
			}
			return $id > 0 ? $id : 0;
		}

		return 0;
	}

	/**
	 * Apply card price display mode to formatted price data.
	 *
	 * @param array<string, mixed> $price_data Formatted price.
	 * @param WC_Product           $product    Product.
	 * @param string               $mode       min|max|range|regular|sale.
	 * @return array<string, mixed>
	 */
	public static function apply_price_mode( array $price_data, WC_Product $product, string $mode = 'min' ): array {
		$mode = sanitize_key( $mode );
		if ( ! in_array( $mode, array( 'min', 'max', 'range', 'regular', 'sale' ), true ) ) {
			$mode = 'min';
		}

		if ( ! $product->is_type( 'variable' ) ) {
			if ( 'regular' === $mode ) {
				$regular               = (float) $product->get_regular_price();
				$price_data['regular'] = $regular;
				$price_data['sale']    = $regular;
				$price_data['display'] = $regular;
				$price_data['on_sale'] = false;
				$price_data['discount'] = 0;
			}
			unset( $price_data['display_mode'] );
			return $price_data;
		}

		/** @var WC_Product_Variable $product */
		$bounds = PanelShop_Product_Variations_Handler::get_variable_price_bounds( $product );

		if ( 'range' === $mode ) {
			$price_data['display_mode'] = 'range';
			$price_data['price_min']    = $bounds['price_min'];
			$price_data['price_max']    = $bounds['price_max'];
			$price_data['display']      = $bounds['price_min'];
			return $price_data;
		}

		$extreme = PanelShop_Product_Variations_Handler::get_variable_price_at_extreme( $product, 'max' === $mode ? 'max' : 'min' );

		if ( 'regular' === $mode ) {
			$price_data['regular']     = $extreme['regular'];
			$price_data['sale']        = $extreme['regular'];
			$price_data['display']     = $extreme['regular'];
			$price_data['on_sale']     = false;
			$price_data['discount']    = 0;
			$price_data['display_mode'] = 'single';
			return $price_data;
		}

		$price_data['regular']      = $extreme['on_sale'] ? $extreme['regular'] : $extreme['active'];
		$price_data['sale']         = $extreme['active'];
		$price_data['display']      = $extreme['active'];
		$price_data['on_sale']      = $extreme['on_sale'];
		$price_data['discount']     = $extreme['discount'];
		$price_data['price_min']    = $bounds['price_min'];
		$price_data['price_max']    = $bounds['price_max'];
		$price_data['display_mode'] = 'single';

		return $price_data;
	}

	/**
	 * JSON price payload for data-ps-default-price (SSR truth for JS).
	 *
	 * @param array<string, mixed> $price_data Price data.
	 */
	public static function encode_price_data_attr( array $price_data ): string {
		return esc_attr( (string) wp_json_encode( $price_data, JSON_UNESCAPED_UNICODE ) );
	}

	/**
	 * Merge product JS data and localize once after all shortcodes render.
	 *
	 * @param array<string, mixed> $data Localized fields.
	 */
	private static function merge_product_localize( array $data ): void {
		$product_id = absint( $data['productGroup'] ?? 0 );

		if ( $product_id ) {
			if ( ! isset( self::$product_localize['products'] ) ) {
				self::$product_localize['products'] = array();
			}

			$key    = (string) $product_id;
			$merged = array_merge(
				self::$product_localize['products'][ $key ] ?? array(),
				$data
			);

			if ( isset( $merged['priceData'] ) && is_array( $merged['priceData'] ) ) {
				$merged['defaultPriceData'] = $merged['priceData'];
			}

			self::$product_localize['products'][ $key ] = $merged;
		} else {
			self::$product_localize = array_merge( self::$product_localize, $data );
		}

		self::sync_primary_product_localize();
		self::flush_product_localize();

		if ( self::$product_localize_hooked ) {
			return;
		}

		self::$product_localize_hooked = true;
		add_action( 'wp_print_footer_scripts', array( __CLASS__, 'flush_product_localize' ), 1 );
	}

	/**
	 * Expose primary product payload at root for backward-compatible JS.
	 */
	private static function sync_primary_product_localize(): void {
		$primary_id = 0;

		if ( is_singular( 'product' ) ) {
			$primary_id = get_queried_object_id();
		}

		if ( $primary_id && isset( self::$product_localize['products'][ (string) $primary_id ] ) ) {
			$primary = self::$product_localize['products'][ (string) $primary_id ];
		} elseif ( ! empty( self::$product_localize['products'] ) && 1 === count( self::$product_localize['products'] ) ) {
			$primary = reset( self::$product_localize['products'] );
		} else {
			return;
		}

		foreach ( $primary as $key => $value ) {
			if ( 'products' === $key ) {
				continue;
			}
			self::$product_localize[ $key ] = $value;
		}
	}

	/**
	 * Output merged panelshopProduct on all enqueued product handles.
	 */
	public static function flush_product_localize(): void {
		if ( empty( self::$product_localize ) ) {
			return;
		}

		$handles = array(
			'panelshop-product-variations',
			'panelshop-product-cart',
			'panelshop-product-price',
		);

		foreach ( $handles as $handle ) {
			if ( wp_script_is( $handle, 'enqueued' ) ) {
				wp_localize_script( $handle, 'panelshopProduct', self::$product_localize );
			}
		}
	}

	/**
	 * Enqueue product page assets.
	 */
	private function enqueue_product_assets( int $product_id, array $extra_localize = array() ): void {
		$cart_settings = PanelShop_Settings::get( 'cart' );

		PanelShop_Frontend::enqueue();

		wp_enqueue_style(
			'panelshop-product-purchase',
			PANELSHOP_PLUGIN_URL . 'assets/css/product-purchase.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		wp_enqueue_style(
			'panelshop-product-variations',
			PANELSHOP_PLUGIN_URL . 'assets/css/product-variations.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		wp_enqueue_script(
			'panelshop-product-variations',
			PANELSHOP_PLUGIN_URL . 'assets/js/product-variations.js',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION,
			true
		);

		wp_enqueue_script(
			'panelshop-product-cart',
			PANELSHOP_PLUGIN_URL . 'assets/js/product-cart.js',
			array( 'panelshop-frontend', 'panelshop-product-variations' ),
			PANELSHOP_VERSION,
			true
		);

		$btn_color = $cart_settings['add_to_cart_btn_color'] ?? '#2563eb';
		$btn_hover = $cart_settings['add_to_cart_btn_hover'] ?? '#1d4ed8';

		wp_add_inline_style(
			'panelshop-product-purchase',
			':root{--ps-product-btn-color:' . esc_attr( $btn_color ) . ';--ps-product-btn-hover:' . esc_attr( $btn_hover ) . ';}'
		);

		$general = PanelShop_Settings::get( 'general' );

		$localize = array_merge(
			array(
				'productGroup'      => $product_id,
				'lowStockThreshold' => absint( $cart_settings['low_stock_threshold'] ?? 5 ),
				'warrantyText'      => $cart_settings['warranty_text'] ?? 'گارانتی اصالت و سلامت فیزیکی کالا',
				'currencyLabel'     => PanelShop_Currency::get_label(),
				'currencyHtml'      => PanelShop_Currency::get_markup( 'ps-currency-inline' ),
			),
			$extra_localize
		);

		self::merge_product_localize( $localize );
	}

	/**
	 * Enqueue assets for standalone product price shortcode.
	 */
	private function enqueue_product_price_assets( int $product_id, array $price_data, bool $is_variable ): void {
		PanelShop_Frontend::enqueue();

		wp_enqueue_style(
			'panelshop-product-purchase',
			PANELSHOP_PLUGIN_URL . 'assets/css/product-purchase.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		wp_enqueue_style(
			'panelshop-product-price',
			PANELSHOP_PLUGIN_URL . 'assets/css/product-price.css',
			array( 'panelshop-product-purchase' ),
			PANELSHOP_VERSION
		);

		$general = PanelShop_Settings::get( 'general' );

		$localize = array(
			'productGroup'  => $product_id,
			'priceData'     => $price_data,
			'currencyLabel' => $general['currency_label'] ?? 'تومان',
		);

		self::merge_product_localize( $localize );

		if ( $is_variable && $this->should_sync_variation_price( $product_id ) ) {
			wp_enqueue_script(
				'panelshop-product-price',
				PANELSHOP_PLUGIN_URL . 'assets/js/product-price.js',
				array( 'panelshop-frontend', 'panelshop-product-variations' ),
				PANELSHOP_VERSION,
				true
			);
		}
	}

	/**
	 * Whether standalone price should listen for variation changes (single product page only).
	 */
	private function should_sync_variation_price( int $product_id ): bool {
		if ( ! is_singular( 'product' ) ) {
			return false;
		}

		$page_product_id = get_queried_object_id();
		return $page_product_id > 0 && $page_product_id === $product_id;
	}

	/**
	 * Render variation picker shortcode.
	 */
	public function render_variations( array $atts = array() ): string {
		$atts = shortcode_atts(
			array( 'product_id' => '', 'product_source' => 'page' ),
			$atts,
			'panelshop_product_variations'
		);

		$product_id = self::resolve_product_id( $atts );
		$product    = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return '';
		}

		self::$variations_shortcode_used = true;

		$variation_data = PanelShop_Product_Variations_Handler::get_product_data( $product_id );
		if ( ! $variation_data ) {
			return '';
		}

		$price_data = PanelShop_Product_Variations_Handler::format_price_data( $product );

		$this->enqueue_product_assets(
			$product_id,
			array(
				'variationData' => $variation_data,
				'priceData'     => $price_data,
			)
		);

		ob_start();
		PanelShop_Frontend::load_template(
			'product/variations',
			array(
				'product_id'     => $product_id,
				'variation_data' => $variation_data,
			)
		);
		return ob_get_clean();
	}

	/**
	 * Render add-to-cart purchase box shortcode.
	 */
	public function render_add_to_cart( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'product_id'           => '',
				'product_source'       => 'page',
				'add_text'             => 'افزودن به سبد خرید',
				'variable_text'        => 'انتخاب گزینه محصول',
				'checkout_text'        => 'تسویه حساب',
				'out_of_stock_text'    => 'ناموجود',
				'mobile_add_text'      => 'افزودن به سبد',
				'mobile_variable_text' => 'انتخاب گزینه',
			),
			$atts,
			'panelshop_add_to_cart'
		);

		$product_id = self::resolve_product_id( $atts );
		$product    = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! $product ) {
			return '<p class="ps-product-cart-error">' . esc_html__( 'Product not found.', 'panelshop' ) . '</p>';
		}

		if ( ! $product->is_purchasable() ) {
			return '';
		}

		$cart_settings = PanelShop_Settings::get( 'cart' );
		if ( empty( $cart_settings['ajax_add_to_cart'] ) ) {
			return '';
		}

		$is_variable   = $product->is_type( 'variable' );
		$active_id   = $product_id;
		$price_data  = PanelShop_Product_Variations_Handler::format_price_data( $product );
		$initial_qty = PanelShop_Product_Cart_Handler::get_quantity_in_cart( $active_id );

		if ( $is_variable ) {
			$variation_data = PanelShop_Product_Variations_Handler::get_product_data( $product_id );
			$initial_qty      = 0;
		} else {
			$variation_data = null;
		}

		$this->enqueue_product_assets(
			$product_id,
			array(
				'variationData' => $variation_data,
				'priceData'     => $price_data,
			)
		);

		ob_start();
		PanelShop_Frontend::load_template(
			'product/add-to-cart',
			array(
				'product_id'           => $product_id,
				'active_id'            => $active_id,
				'product'              => $product,
				'initial_qty'          => $initial_qty,
				'checkout_url'         => PanelShop_Product_Cart_Handler::get_checkout_button_url(),
				'is_variable'          => $is_variable,
				'in_stock'             => $product->is_in_stock(),
				'price_data'           => $price_data,
				'warranty_text'        => $cart_settings['warranty_text'] ?? 'گارانتی اصالت و سلامت فیزیکی کالا',
				'low_stock'            => absint( $cart_settings['low_stock_threshold'] ?? 5 ),
				'add_text'             => sanitize_text_field( $atts['add_text'] ),
				'variable_text'        => sanitize_text_field( $atts['variable_text'] ),
				'checkout_text'        => sanitize_text_field( $atts['checkout_text'] ),
				'out_of_stock_text'    => sanitize_text_field( $atts['out_of_stock_text'] ),
				'mobile_add_text'      => sanitize_text_field( $atts['mobile_add_text'] ),
				'mobile_variable_text' => sanitize_text_field( $atts['mobile_variable_text'] ),
			)
		);
		return ob_get_clean();
	}

	/**
	 * Render product price shortcode (price + discount badge only).
	 */
	public function render_product_price( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'product_id'     => '',
				'product_source' => 'auto',
				'price_mode'     => 'min',
			),
			$atts,
			'panelshop_product_price'
		);

		$product_id = self::resolve_product_id( $atts );
		$product    = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! $product ) {
			return '';
		}

		$price_data  = PanelShop_Product_Variations_Handler::format_price_data( $product );
		$price_data  = self::apply_price_mode( $price_data, $product, (string) $atts['price_mode'] );
		$is_variable = $product->is_type( 'variable' );

		$this->enqueue_product_price_assets( $product_id, $price_data, $is_variable );

		ob_start();
		echo '<div class="panelshop-product-price-wrap" data-ps-product-group="' . esc_attr( (string) $product_id ) . '" data-ps-default-price="' . self::encode_price_data_attr( $price_data ) . '">';
		PanelShop_Frontend::load_template(
			'product/price-display',
			array( 'price_data' => $price_data )
		);
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Enqueue assets for product color swatches shortcode.
	 */
	private function enqueue_product_colors_assets(): void {
		PanelShop_Frontend::enqueue();

		wp_enqueue_style(
			'panelshop-product-colors',
			PANELSHOP_PLUGIN_URL . 'assets/css/product-colors.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);
	}

	/**
	 * Render product color swatches shortcode (display only, loop cards).
	 */
	public function render_product_colors( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'product_id'     => '',
				'product_source' => 'auto',
				'max_visible'    => '4',
			),
			$atts,
			'panelshop_product_colors'
		);

		$product_id = self::resolve_product_id( $atts );
		if ( ! $product_id ) {
			return '';
		}

		$colors = PanelShop_Product_Variations_Handler::get_product_color_swatches( $product_id );
		if ( empty( $colors ) ) {
			return '';
		}

		$max_visible = max( 1, min( 20, absint( $atts['max_visible'] ) ) );
		$total       = count( $colors );
		$visible     = array_slice( $colors, 0, $max_visible );
		$overflow    = max( 0, $total - $max_visible );

		$this->enqueue_product_colors_assets();

		ob_start();
		echo '<div class="panelshop-product-colors-wrap" data-ps-product-group="' . esc_attr( (string) $product_id ) . '">';
		PanelShop_Frontend::load_template(
			'product/color-swatches-display',
			array(
				'visible_colors'  => $visible,
				'overflow_count'  => $overflow,
			)
		);
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Enqueue assets for combined card meta row.
	 */
	private function enqueue_product_card_meta_assets(): void {
		PanelShop_Frontend::enqueue();

		wp_enqueue_style(
			'panelshop-product-purchase',
			PANELSHOP_PLUGIN_URL . 'assets/css/product-purchase.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		wp_enqueue_style(
			'panelshop-product-colors',
			PANELSHOP_PLUGIN_URL . 'assets/css/product-colors.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		wp_enqueue_style(
			'panelshop-product-card-meta',
			PANELSHOP_PLUGIN_URL . 'assets/css/product-card-meta.css',
			array( 'panelshop-product-purchase', 'panelshop-product-colors' ),
			PANELSHOP_VERSION
		);
	}

	/**
	 * Render card row: colors (right) + compact price (left).
	 */
	public function render_product_card_meta( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'product_id'     => '',
				'product_source' => 'auto',
				'price_mode'     => 'min',
				'max_visible'    => '3',
			),
			$atts,
			'panelshop_product_card_meta'
		);

		$product_id = self::resolve_product_id( $atts );
		$product    = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! $product ) {
			return '';
		}

		$price_data = PanelShop_Product_Variations_Handler::format_price_data( $product );
		$price_data = self::apply_price_mode( $price_data, $product, (string) $atts['price_mode'] );
		$colors     = PanelShop_Product_Variations_Handler::get_product_color_swatches( $product_id );
		$has_colors = ! empty( $colors );

		$max_visible = max( 1, min( 20, absint( $atts['max_visible'] ) ) );
		$visible     = $has_colors ? array_slice( $colors, 0, $max_visible ) : array();
		$overflow    = $has_colors ? max( 0, count( $colors ) - $max_visible ) : 0;

		$this->enqueue_product_card_meta_assets();

		ob_start();
		echo '<div class="panelshop-product-card-meta" data-ps-product-group="' . esc_attr( (string) $product_id ) . '">';
		PanelShop_Frontend::load_template(
			'product/card-meta-row',
			array(
				'price_data'     => $price_data,
				'visible_colors' => $visible,
				'overflow_count' => $overflow,
				'has_colors'     => $has_colors,
			)
		);
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Enqueue wishlist / share assets.
	 */
	private function enqueue_product_actions_assets(): void {
		PanelShop_Frontend::enqueue();

		wp_enqueue_style( 'panelshop-product-actions' );
		wp_enqueue_script( 'panelshop-product-wishlist' );

		wp_localize_script(
			'panelshop-product-wishlist',
			'panelshopWishlist',
			array(
				'isLoggedIn' => is_user_logged_in(),
				'loginUrl'   => is_user_logged_in()
					? ''
					: PanelShop_Auth_Handler::get_login_url( get_permalink() ?: home_url( '/' ) ),
				'i18n'       => array(
					'added'       => 'به علاقه‌مندی‌ها اضافه شد',
					'removed'     => 'از علاقه‌مندی‌ها حذف شد',
					'login'       => 'برای ذخیره وارد حساب شوید',
					'add'         => 'افزودن به علاقه‌مندی‌ها',
					'remove'      => 'حذف از علاقه‌مندی‌ها',
					'shareCopied' => 'لینک کپی شد',
					'shareFailed' => 'اشتراک‌گذاری انجام نشد',
					'error'       => 'خطایی رخ داد',
				),
			)
		);
	}

	/**
	 * Render single product vertical actions (wishlist + share).
	 */
	public function render_product_single_actions( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'product_id'     => '',
				'product_source' => 'page',
				'show_share'     => '1',
			),
			$atts,
			'panelshop_product_single_actions'
		);

		$product_id = self::resolve_product_id( $atts );
		$product    = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! $product ) {
			return '';
		}

		$this->enqueue_product_actions_assets();

		ob_start();
		echo '<div class="panelshop-product-single-actions-wrap" data-ps-product-group="' . esc_attr( (string) $product_id ) . '">';
		PanelShop_Frontend::load_template(
			'product/single-actions',
			array(
				'product_id'  => $product_id,
				'in_wishlist' => PanelShop_Wishlist::is_in_wishlist( $product_id ),
				'show_share'  => '0' !== $atts['show_share'] && 'false' !== $atts['show_share'],
				'share_url'   => $product->get_permalink(),
				'share_title' => $product->get_name(),
			)
		);
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Render product card wishlist button.
	 */
	public function render_product_card_wishlist( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'product_id'     => '',
				'product_source' => 'auto',
			),
			$atts,
			'panelshop_product_card_wishlist'
		);

		$product_id = self::resolve_product_id( $atts );
		if ( ! $product_id || ! wc_get_product( $product_id ) ) {
			return '';
		}

		$this->enqueue_product_actions_assets();

		ob_start();
		echo '<div class="panelshop-product-card-wishlist-wrap" data-ps-product-group="' . esc_attr( (string) $product_id ) . '">';
		PanelShop_Frontend::load_template(
			'product/card-wishlist',
			array(
				'product_id'  => $product_id,
				'in_wishlist' => PanelShop_Wishlist::is_in_wishlist( $product_id ),
			)
		);
		echo '</div>';
		return ob_get_clean();
	}

	/**
	 * Enqueue assets for product attributes shortcode.
	 */
	private function enqueue_product_attributes_assets(): void {
		PanelShop_Frontend::enqueue();

		wp_enqueue_style(
			'panelshop-product-attributes',
			PANELSHOP_PLUGIN_URL . 'assets/css/product-attributes.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);
	}

	/**
	 * Render product attributes / features (visible WC attributes, card grid, no title).
	 */
	public function render_product_attributes( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'product_id'     => '',
				'product_source' => 'page',
				'exclude_colors' => '1',
			),
			$atts,
			'panelshop_product_attributes'
		);

		$product_id = self::resolve_product_id( $atts );
		if ( ! $product_id ) {
			return '';
		}

		$attributes = PanelShop_Product_Attributes_Handler::get_display_attributes(
			$product_id,
			array(
				'exclude_colors' => '0' !== $atts['exclude_colors'] && 'false' !== $atts['exclude_colors'],
			)
		);

		if ( empty( $attributes ) ) {
			return '';
		}

		$this->enqueue_product_attributes_assets();

		ob_start();
		echo '<div class="panelshop-product-attributes-wrap" data-ps-product-group="' . esc_attr( (string) $product_id ) . '">';
		PanelShop_Frontend::load_template(
			'product/attributes-display',
			array( 'attributes' => $attributes )
		);
		echo '</div>';
		return ob_get_clean();
	}
}

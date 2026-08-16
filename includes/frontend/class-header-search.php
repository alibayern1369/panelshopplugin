<?php
/**
 * Header expandable product search.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Header_Search {

	/**
	 * Default search icon SVG.
	 */
	public static function get_default_icon_svg(): string {
		return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>';
	}

	/**
	 * Icon markup from settings.
	 */
	public static function get_icon_markup(): string {
		$settings = PanelShop_Settings::get( 'header' );
		$icon_url = trim( (string) ( $settings['header_search_icon'] ?? '' ) );

		if ( '' !== $icon_url ) {
			return sprintf(
				'<img class="ps-header-search-icon-img" src="%s" alt="" width="24" height="24" decoding="async" aria-hidden="true">',
				esc_url( $icon_url )
			);
		}

		return self::get_default_icon_svg();
	}

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'panelshop_header_search', array( $this, 'render_header_search' ) );
		add_shortcode( 'panelshop_mobile_search', array( $this, 'render_mobile_search' ) );
	}

	/**
	 * Shared search script config.
	 *
	 * @return array<string, mixed>
	 */
	private function get_search_config(): array {
		$settings = PanelShop_Settings::get( 'header' );

		return array(
			'minChars'    => max( 1, min( 5, absint( $settings['header_search_min_chars'] ?? 2 ) ) ),
			'limit'       => max( 3, min( 12, absint( $settings['header_search_results_limit'] ?? 6 ) ) ),
			'placeholder' => $settings['header_search_placeholder'] ?? 'جستجو در محصولات...',
		);
	}

	/**
	 * Enqueue search assets.
	 *
	 * @param array<string, mixed> $config Search config.
	 * @param bool                 $mobile Mobile widget styles.
	 */
	private function enqueue_search_assets( array $config, bool $mobile = false ): void {
		PanelShop_Frontend::enqueue();
		wp_enqueue_style( 'panelshop-header-search' );
		wp_enqueue_script( 'panelshop-header-search' );

		if ( $mobile ) {
			wp_enqueue_style(
				'panelshop-mobile-search',
				PANELSHOP_PLUGIN_URL . 'assets/css/mobile-search.css',
				array( 'panelshop-header-search' ),
				PANELSHOP_VERSION
			);
		}

		wp_localize_script( 'panelshop-header-search', 'panelshopHeaderSearch', $config );
	}

	/**
	 * Render header search shortcode.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 */
	public function render_header_search( array $atts = array() ): string {
		$settings = PanelShop_Settings::get( 'header' );
		if ( empty( $settings['header_search_enabled'] ) ) {
			return '';
		}

		$config         = $this->get_search_config();
		$expanded_width = max( 180, min( 420, absint( $settings['header_search_expanded_width'] ?? 260 ) ) );

		$this->enqueue_search_assets( $config );

		wp_add_inline_style(
			'panelshop-header-search',
			'.panelshop-header-search { --ps-search-expanded-width: ' . $expanded_width . 'px; }'
		);

		ob_start();
		PanelShop_Frontend::load_template(
			'header/header-search',
			array(
				'icon_markup' => self::get_icon_markup(),
				'placeholder' => $config['placeholder'],
			)
		);
		return ob_get_clean();
	}

	/**
	 * Render mobile full-width search shortcode.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 */
	public function render_mobile_search( array $atts = array() ): string {
		$settings = PanelShop_Settings::get( 'header' );
		if ( empty( $settings['header_search_enabled'] ) ) {
			return '';
		}

		$config = $this->get_search_config();
		$this->enqueue_search_assets( $config, true );

		ob_start();
		PanelShop_Frontend::load_template(
			'header/mobile-search',
			array(
				'placeholder' => $config['placeholder'],
			)
		);
		return ob_get_clean();
	}
}

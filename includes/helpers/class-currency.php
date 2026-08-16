<?php
/**
 * Currency unit display (text or custom SVG from admin).
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Currency {

	/**
	 * Accessible label for currency unit.
	 */
	public static function get_label(): string {
		$general = PanelShop_Settings::get( 'general' );
		return trim( (string) ( $general['currency_label'] ?? 'تومان' ) ) ?: 'تومان';
	}

	/**
	 * Whether a custom SVG/icon is configured.
	 */
	public static function uses_custom_unit(): bool {
		$general = PanelShop_Settings::get( 'general' );
		$icon    = trim( (string) ( $general['currency_icon'] ?? '' ) );
		$inline  = trim( (string) ( $general['currency_svg'] ?? '' ) );

		return '' !== $icon || '' !== $inline;
	}

	/**
	 * Render currency unit HTML for price rows.
	 */
	public static function get_markup( string $extra_class = '' ): string {
		$general = PanelShop_Settings::get( 'general' );
		$label   = self::get_label();
		$icon    = trim( (string) ( $general['currency_icon'] ?? '' ) );
		$inline  = trim( (string) ( $general['currency_svg'] ?? '' ) );

		$classes = trim( 'ps-currency-unit ps-toman-label ' . $extra_class );

		if ( '' !== $inline ) {
			$svg = self::sanitize_svg( $inline );
			if ( '' !== $svg ) {
				return sprintf(
					'<span class="%s ps-currency-unit--inline" aria-label="%s" role="img">%s</span>',
					esc_attr( $classes ),
					esc_attr( $label ),
					$svg // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized SVG.
				);
			}
		}

		if ( '' !== $icon ) {
			return sprintf(
				'<span class="%1$s ps-currency-unit--svg" aria-label="%2$s" role="img"><img src="%3$s" alt="" class="ps-currency-svg" decoding="async" loading="lazy"></span>',
				esc_attr( $classes ),
				esc_attr( $label ),
				esc_url( $icon )
			);
		}

		return sprintf(
			'<span class="%s ps-currency-unit--text">%s</span>',
			esc_attr( $classes ),
			esc_html( $label )
		);
	}

	/**
	 * Allow safe inline SVG for currency icon.
	 *
	 * @param string $svg Raw SVG markup.
	 */
	public static function sanitize_svg( string $svg ): string {
		$allowed = array(
			'svg'    => array(
				'width'           => true,
				'height'          => true,
				'viewbox'         => true,
				'viewBox'         => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'class'           => true,
				'aria-hidden'     => true,
				'xmlns'           => true,
				'role'            => true,
				'focusable'       => true,
			),
			'path'   => array(
				'd'               => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
			),
			'circle' => array(
				'cx'     => true,
				'cy'     => true,
				'r'      => true,
				'fill'   => true,
				'stroke' => true,
			),
			'rect'   => array(
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'rx'     => true,
				'fill'   => true,
				'stroke' => true,
			),
			'g'      => array(
				'fill'      => true,
				'stroke'    => true,
				'transform' => true,
				'class'     => true,
			),
			'text'   => array(
				'x'           => true,
				'y'           => true,
				'fill'        => true,
				'font-size'   => true,
				'font-family' => true,
				'font-weight' => true,
				'text-anchor' => true,
			),
		);

		return wp_kses( $svg, $allowed );
	}
}

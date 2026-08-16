<?php
/**
 * Persian number formatting helpers.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Format {

	/**
	 * Convert Western / Arabic digits to Persian.
	 */
	public static function to_persian_digits( string $value ): string {
		$persian = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$arabic  = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
		$western = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );

		return str_replace( $western, $persian, str_replace( $arabic, $persian, $value ) );
	}

	/**
	 * Format amount with thousands separator and Persian digits.
	 */
	public static function format_number( float|int $amount, int $decimals = 0 ): string {
		$western = number_format( (float) $amount, $decimals, '.', ',' );
		return self::to_persian_digits( $western );
	}

	/**
	 * Format discount percent with Persian digits.
	 */
	public static function format_percent( float|int $value ): string {
		return self::to_persian_digits( (string) (int) round( (float) $value ) ) . '٪';
	}
}

<?php
/**
 * Variable product data for PanelShop variation UI.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Variations_Handler {

	/**
	 * Persian / English color name map.
	 *
	 * @return array<string, string>
	 */
	public static function get_color_map(): array {
		return array(
			'صورتی'     => '#f472b6',
			'pink'      => '#f472b6',
			'قرمز'      => '#ef4444',
			'red'       => '#ef4444',
			'مشکی'      => '#111827',
			'black'     => '#111827',
			'سفید'      => '#f8fafc',
			'white'     => '#f8fafc',
			'آبی'       => '#3b82f6',
			'blue'      => '#3b82f6',
			'سبز'       => '#22c55e',
			'green'     => '#22c55e',
			'زرد'       => '#eab308',
			'yellow'    => '#eab308',
			'نارنجی'    => '#f97316',
			'orange'    => '#f97316',
			'بنفش'      => '#a855f7',
			'purple'    => '#a855f7',
			'خاکستری'   => '#94a3b8',
			'gray'      => '#94a3b8',
			'grey'      => '#94a3b8',
			'قهوه‌ای'   => '#92400e',
			'brown'     => '#92400e',
			'کرم'       => '#fef3c7',
			'cream'     => '#fef3c7',
			'بژ'        => '#d6d3d1',
			'beige'     => '#d6d3d1',
			'meshki'    => '#111827',
			'surati'    => '#f472b6',
			'ghermez'   => '#ef4444',
			'sabz'      => '#22c55e',
			'abi'       => '#3b82f6',
			'sefid'     => '#f8fafc',
			'zard'      => '#eab308',
			'narenji'   => '#f97316',
			'banafsh'   => '#a855f7',
			'khakestari'=> '#94a3b8',
			'ghahvei'   => '#92400e',
		);
	}

	/**
	 * Whether attribute is a color picker type.
	 */
	public static function is_color_attribute( string $slug, string $label ): bool {
		$slug  = strtolower( $slug );
		$label = strtolower( $label );

		if ( $slug === 'color' || $slug === 'pa_color' || str_ends_with( $slug, '-color' ) ) {
			return true;
		}

		if ( str_contains( $slug, 'color' ) || str_contains( $slug, 'colour' ) || str_contains( $slug, 'رنگ' ) ) {
			return true;
		}

		if ( str_contains( $label, 'رنگ' ) || str_contains( $label, 'color' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Normalize a stored color value to #rrggbb when possible.
	 */
	public static function normalize_hex_color( mixed $value ): ?string {
		if ( ! is_string( $value ) ) {
			return null;
		}

		$value = trim( $value );
		if ( '' === $value ) {
			return null;
		}

		if ( preg_match( '/^#?([0-9a-fA-F]{3}([0-9a-fA-F]{3})?([0-9a-fA-F]{2})?)$/', $value, $matches ) ) {
			$hex = strtolower( $matches[1] );
			if ( 3 === strlen( $hex ) ) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			}
			return '#' . $hex;
		}

		if ( preg_match( '/#([0-9a-fA-F]{3,8})\b/', $value, $matches ) ) {
			return self::normalize_hex_color( '#' . $matches[1] );
		}

		return null;
	}

	/**
	 * Resolve hex color for a term or label.
	 */
	public static function resolve_color_hex( string $value, string $label, ?int $term_id = null ): string {
		$from_value = self::normalize_hex_color( $value );
		if ( $from_value ) {
			return $from_value;
		}

		if ( $term_id ) {
			$meta_keys = array(
				'color',
				'colour',
				'hex',
				'product_attribute_color',
				'attribute_color',
				'attribute_pa_color',
				'ux_color',
				'swatch_color',
				'swatches_color',
				'term_color',
				'colorpicker',
				'cwis_color',
				'st-color-swatch',
				'yith_wccl_value',
			);

			foreach ( $meta_keys as $meta_key ) {
				$hex = self::normalize_hex_color( get_term_meta( $term_id, $meta_key, true ) );
				if ( $hex ) {
					return $hex;
				}
			}

			$all_meta = get_term_meta( $term_id );
			foreach ( $all_meta as $meta_values ) {
				foreach ( (array) $meta_values as $meta_value ) {
					$hex = self::normalize_hex_color( $meta_value );
					if ( $hex ) {
						return $hex;
					}
				}
			}

			$term = get_term( $term_id );
			if ( $term && ! is_wp_error( $term ) ) {
				$hex = self::normalize_hex_color( $term->description );
				if ( $hex ) {
					return $hex;
				}
			}
		}

		$map = self::get_color_map();
		$slug = sanitize_title( $value );
		$candidates = array(
			trim( $value ),
			$slug,
			strtolower( trim( $value ) ),
			strtolower( $slug ),
			trim( $label ),
			strtolower( trim( $label ) ),
		);

		foreach ( $candidates as $name ) {
			if ( '' === $name ) {
				continue;
			}
			if ( isset( $map[ $name ] ) ) {
				return $map[ $name ];
			}
		}

		foreach ( $candidates as $name ) {
			if ( '' === $name ) {
				continue;
			}
			foreach ( $map as $key => $hex ) {
				if ( str_contains( $name, $key ) || str_contains( $key, $name ) ) {
					return $hex;
				}
			}
		}

		return self::generate_color_from_string( $slug . '|' . $label );
	}

	/**
	 * Deterministic color from slug/title when no swatch is defined.
	 */
	public static function generate_color_from_string( string $seed ): string {
		$hash = md5( $seed );
		$r    = hexdec( substr( $hash, 0, 2 ) );
		$g    = hexdec( substr( $hash, 2, 2 ) );
		$b    = hexdec( substr( $hash, 4, 2 ) );

		$r = (int) max( 48, min( 200, $r ) );
		$g = (int) max( 48, min( 200, $g ) );
		$b = (int) max( 48, min( 200, $b ) );

		return sprintf( '#%02x%02x%02x', $r, $g, $b );
	}

	/**
	 * Color swatches for card / loop display (first color attribute only).
	 *
	 * @return array<int, array{hex: string, label: string}>
	 */
	public static function get_product_color_swatches( int $product_id ): array {
		$data = self::get_product_data( $product_id );
		if ( ! $data || empty( $data['attributes'] ) ) {
			return array();
		}

		$swatches = array();
		$seen     = array();

		foreach ( $data['attributes'] as $attribute ) {
			if ( 'color' !== ( $attribute['type'] ?? '' ) ) {
				continue;
			}

			foreach ( $attribute['options'] as $option ) {
				$value = (string) ( $option['value'] ?? '' );
				$key   = strtolower( $value );
				if ( '' === $key || isset( $seen[ $key ] ) ) {
					continue;
				}

				$seen[ $key ] = true;
				$label        = (string) ( $option['label'] ?? $value );
				$swatches[]   = array(
					'hex'   => (string) ( $option['hex'] ?? self::resolve_color_hex( $value, $label ) ),
					'label' => $label,
				);
			}

			break;
		}

		return $swatches;
	}

	/**
	 * Build variation payload for frontend.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_product_data( int $product_id ): ?array {
		$product = wc_get_product( $product_id );

		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return null;
		}

		/** @var WC_Product_Variable $product */
		$attributes       = array();
		$variation_matrix = array();

		foreach ( $product->get_variation_attributes() as $attr_name => $options ) {
			$taxonomy = wc_attribute_taxonomy_name( str_replace( 'pa_', '', $attr_name ) );
			$label    = wc_attribute_label( $attr_name, $product );
			$slug     = sanitize_title( $attr_name );
			$is_color = self::is_color_attribute( $slug, $label );

			$attr_options = array();
			foreach ( $options as $option ) {
				$term_id   = 0;
				$opt_label = $option;

				if ( taxonomy_exists( $attr_name ) ) {
					$term = get_term_by( 'slug', $option, $attr_name );
					if ( $term ) {
						$term_id   = (int) $term->term_id;
						$opt_label = $term->name;
					}
				} else {
					$taxonomy_candidates = array(
						$attr_name,
						'attribute_' . $attr_name,
						str_starts_with( $attr_name, 'attribute_' ) ? substr( $attr_name, 10 ) : '',
					);

					foreach ( array_filter( array_unique( $taxonomy_candidates ) ) as $taxonomy ) {
						if ( ! taxonomy_exists( $taxonomy ) ) {
							continue;
						}
						$term = get_term_by( 'slug', $option, $taxonomy );
						if ( $term ) {
							$term_id   = (int) $term->term_id;
							$opt_label = $term->name;
							break;
						}
					}
				}

				$entry = array(
					'value'     => $option,
					'label'     => $opt_label,
					'available' => true,
				);

				if ( $is_color ) {
					$entry['hex'] = self::resolve_color_hex( $option, $opt_label, $term_id );
				}

				$attr_options[] = $entry;
			}

			$attributes[] = array(
				'slug'    => $slug,
				'name'    => $attr_name,
				'label'   => $label,
				'type'    => $is_color ? 'color' : 'box',
				'options' => $attr_options,
			);
		}

		$available = $product->get_available_variations();
		foreach ( $available as $variation ) {
			$variation_matrix[] = array(
				'variation_id' => (int) $variation['variation_id'],
				'attributes'   => $variation['attributes'],
				'is_in_stock'  => (bool) $variation['is_in_stock'],
				'price'        => (float) $variation['display_price'],
				'regular_price'=> (float) $variation['display_regular_price'],
				'max_qty'      => $variation['max_qty'] ?? '',
				'image'        => $variation['image']['src'] ?? '',
			);
		}

		return array(
			'product_id'  => $product_id,
			'attributes'  => $attributes,
			'variations'  => $variation_matrix,
			'default_attributes' => $product->get_default_attributes(),
		);
	}

	/**
	 * Format price data for JS.
	 *
	 * @return array<string, mixed>
	 */
	public static function format_price_data( WC_Product $product ): array {
		if ( $product->is_type( 'variable' ) ) {
			/** @var WC_Product_Variable $product */
			return self::format_variable_price_data( $product );
		}

		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_price();
		$on_sale = $product->is_on_sale() && $regular > $sale;

		$discount = 0;
		if ( $on_sale && $regular > 0 ) {
			$discount = (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
		}

		return array(
			'regular'     => $regular,
			'sale'        => $sale,
			'on_sale'     => $on_sale,
			'discount'    => $discount,
			'in_stock'    => $product->is_in_stock(),
			'stock_qty'   => $product->managing_stock() ? (int) $product->get_stock_quantity() : null,
			'is_variable' => false,
		);
	}

	/**
	 * Min/max active prices from available variations (same source as variation picker JS).
	 *
	 * @param WC_Product_Variable $product Variable product.
	 * @return array{price_min: float, price_max: float, regular_at_min: float}
	 */
	public static function get_variable_price_bounds( WC_Product_Variable $product ): array {
		$price_min      = null;
		$price_max      = null;
		$regular_at_min = null;

		foreach ( $product->get_available_variations() as $variation ) {
			$active = (float) ( $variation['display_price'] ?? 0 );
			if ( $active <= 0 ) {
				continue;
			}

			$var_regular = (float) ( $variation['display_regular_price'] ?? 0 );

			if ( null === $price_min || $active < $price_min ) {
				$price_min      = $active;
				$regular_at_min = $var_regular > 0 ? $var_regular : $active;
			}

			if ( null === $price_max || $active > $price_max ) {
				$price_max = $active;
			}
		}

		if ( null === $price_min || $price_min <= 0 ) {
			$price_min      = (float) $product->get_variation_price( 'min', true );
			$price_max      = (float) $product->get_variation_price( 'max', true );
			$regular_at_min = (float) $product->get_variation_regular_price( 'min', true );
		}

		if ( $regular_at_min <= 0 ) {
			$regular_at_min = $price_min;
		}
		if ( null === $price_max || $price_max <= 0 ) {
			$price_max = $price_min;
		}

		return array(
			'price_min'      => (float) $price_min,
			'price_max'      => (float) $price_max,
			'regular_at_min' => (float) $regular_at_min,
		);
	}

	/**
	 * Active + regular price at min or max variation.
	 *
	 * @param WC_Product_Variable $product  Variable product.
	 * @param string              $extreme  min|max.
	 * @return array{active: float, regular: float, on_sale: bool, discount: int}
	 */
	public static function get_variable_price_at_extreme( WC_Product_Variable $product, string $extreme = 'min' ): array {
		$want_max   = 'max' === $extreme;
		$active     = null;
		$regular    = null;
		$compare_fn = $want_max
			? static fn( $a, $b ) => $a > $b
			: static fn( $a, $b ) => $a < $b;

		foreach ( $product->get_available_variations() as $variation ) {
			$price = (float) ( $variation['display_price'] ?? 0 );
			if ( $price <= 0 ) {
				continue;
			}

			$var_regular = (float) ( $variation['display_regular_price'] ?? 0 );
			if ( $var_regular <= 0 ) {
				$var_regular = $price;
			}

			if ( null === $active || $compare_fn( $price, $active ) ) {
				$active  = $price;
				$regular = $var_regular;
			}
		}

		if ( null === $active || $active <= 0 ) {
			$bounds  = self::get_variable_price_bounds( $product );
			$active  = $want_max ? $bounds['price_max'] : $bounds['price_min'];
			$regular = $want_max
				? (float) $product->get_variation_regular_price( 'max', true )
				: $bounds['regular_at_min'];
		}

		if ( $regular <= 0 ) {
			$regular = $active;
		}

		$on_sale  = $regular > $active && $active > 0;
		$discount = 0;
		if ( $on_sale && $regular > 0 ) {
			$discount = (int) round( ( ( $regular - $active ) / $regular ) * 100 );
		}

		return array(
			'active'   => (float) $active,
			'regular'  => (float) $regular,
			'on_sale'  => $on_sale,
			'discount' => $discount,
		);
	}

	/**
	 * Lowest variation price for variable products (default before selection).
	 *
	 * @param WC_Product_Variable $product Variable product.
	 * @return array<string, mixed>
	 */
	public static function format_variable_price_data( WC_Product_Variable $product ): array {
		$bounds         = self::get_variable_price_bounds( $product );
		$price_min      = $bounds['price_min'];
		$price_max      = $bounds['price_max'];
		$regular_at_min = $bounds['regular_at_min'];

		$on_sale  = $price_min > 0 && $regular_at_min > $price_min;
		$discount = 0;
		if ( $on_sale ) {
			$discount = (int) round( ( ( $regular_at_min - $price_min ) / $regular_at_min ) * 100 );
		}

		return array(
			'regular'     => $on_sale ? $regular_at_min : $price_min,
			'sale'        => $price_min,
			'display'     => $price_min,
			'on_sale'     => $on_sale,
			'discount'    => $discount,
			'in_stock'    => $product->is_in_stock(),
			'stock_qty'   => null,
			'is_variable' => true,
			'price_min'   => $price_min,
			'price_max'   => $price_max,
		);
	}

	/**
	 * Mark unavailable options based on current selection.
	 *
	 * @param array<string, mixed> $data Product variation data.
	 * @param array<string, string> $selected Selected attribute => value.
	 * @return array<string, mixed>
	 */
	public static function mark_option_availability( array $data, array $selected = array() ): array {
		if ( empty( $data['attributes'] ) || empty( $data['variations'] ) ) {
			return $data;
		}

		foreach ( $data['attributes'] as &$attribute ) {
			$attr_name = $attribute['name'];

			foreach ( $attribute['options'] as &$option ) {
				$test = $selected;
				$test[ $attr_name ] = $option['value'];

				$available = false;
				foreach ( $data['variations'] as $variation ) {
					if ( ! $variation['is_in_stock'] ) {
						continue;
					}

					$match = true;
					foreach ( $test as $key => $val ) {
						$var_key = 'attribute_' . $key;
						if ( ! isset( $variation['attributes'][ $var_key ] ) ) {
							continue;
						}
						$var_val = $variation['attributes'][ $var_key ];
						if ( $var_val && $var_val !== $val ) {
							$match = false;
							break;
						}
					}

					if ( $match ) {
						$available = true;
						break;
					}
				}

				$option['available'] = $available;
			}
		}

		unset( $attribute, $option );

		return $data;
	}

	/**
	 * Find matching variation from selection.
	 *
	 * @param array<int, array<string, mixed>> $variations Variations list.
	 * @param array<string, string>            $selected   Selected attributes.
	 */
	public static function find_matching_variation( array $variations, array $selected ): ?array {
		foreach ( $variations as $variation ) {
			$match = true;
			foreach ( $selected as $attr_name => $value ) {
				$key = 'attribute_' . $attr_name;
				if ( ! isset( $variation['attributes'][ $key ] ) ) {
					continue;
				}
				$var_val = $variation['attributes'][ $key ];
				if ( $var_val && $var_val !== $value ) {
					$match = false;
					break;
				}
			}

			if ( $match ) {
				return $variation;
			}
		}

		return null;
	}
}

<?php
/**
 * Base class for PanelShop Elementor widgets.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

abstract class PanelShop_Widget_Base extends \Elementor\Widget_Base {

	/**
	 * Widget settings group key in panelshop_elementor options.
	 */
	abstract protected function get_widget_setting_key(): string;

	/**
	 * @return array<int, string>
	 */
	public function get_categories(): array {
		return array( 'panelshop' );
	}

	/**
	 * @return array<int, string>
	 */
	public function get_keywords(): array {
		return array( 'panelshop', 'پنل‌شاپ', 'woocommerce', 'ووکامرس', 'فارسی' );
	}

	public function get_style_depends(): array {
		$deps = array( 'panelshop-frontend', 'panelshop-elementor' );
		return $deps;
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend' );
	}

	/**
	 * Check if this widget is enabled in admin settings.
	 */
	protected function is_enabled(): bool {
		$settings = PanelShop_Settings::get( 'elementor' );
		if ( empty( $settings['widgets_enabled'] ) ) {
			return false;
		}
		$key = $this->get_widget_setting_key();
		return ! isset( $settings[ $key ] ) || ! empty( $settings[ $key ] );
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		if ( ! $this->skip_appearance_controls() ) {
			$this->register_style_controls();
		}
	}

	/**
	 * Compact loop widgets: no extra Appearance tab (use Elementor Advanced).
	 */
	protected function skip_appearance_controls(): bool {
		return false;
	}

	/**
	 * Minimal shell without double wrapper (price / colors in cards).
	 */
	protected function uses_compact_elementor_shell(): bool {
		return false;
	}

	/**
	 * Single wrapper so Advanced → Layout (width, margin, padding) applies correctly.
	 */
	public function has_widget_inner_wrapper(): bool {
		return ! $this->uses_compact_elementor_shell();
	}

	/**
	 * Widget-specific content controls.
	 */
	abstract protected function register_content_controls(): void;

	/**
	 * Shared style controls.
	 */
	protected function register_style_controls(): void {
		$this->start_controls_section(
			'style_section',
			array(
				'label' => __( 'Appearance', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'primary_color',
			array(
				'label'     => __( 'Primary color override', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .panelshop-elementor-inner' => '--ps-primary-600: {{VALUE}}; --ps-primary-500: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'widget_padding',
			array(
				'label'      => __( 'Padding', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .panelshop-elementor-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'widget_bg',
			array(
				'label'     => __( 'Background', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .panelshop-elementor-inner' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'widget_radius',
			array(
				'label'      => __( 'Border radius', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 48 ) ),
				'selectors'  => array(
					'{{WRAPPER}} .panelshop-elementor-inner' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Open wrapper for shortcode output.
	 */
	protected function render_wrapper_start( string $slug ): void {
		if ( $this->uses_compact_elementor_shell() ) {
			return;
		}
		echo '<div class="panelshop-elementor-widget panelshop-elementor-' . esc_attr( $slug ) . '">';
		echo '<div class="panelshop-elementor-inner" dir="rtl">';
	}

	/**
	 * Close wrapper.
	 */
	protected function render_wrapper_end(): void {
		if ( $this->uses_compact_elementor_shell() ) {
			return;
		}
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Whether Elementor editor is active.
	 */
	protected function is_elementor_editor(): bool {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$editor = \Elementor\Plugin::$instance->editor;
		return $editor && $editor->is_edit_mode();
	}

	/**
	 * Editor placeholder when shortcode cannot run fully.
	 */
	protected function render_editor_placeholder( string $title, string $icon = 'eicon-shortcode' ): void {
		?>
		<div class="panelshop-elementor-placeholder">
			<i class="<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></i>
			<strong><?php echo esc_html( $title ); ?></strong>
			<span><?php esc_html_e( 'Live preview on frontend', 'panelshop' ); ?></span>
		</div>
		<?php
	}

	/**
	 * Shared product source + optional manual ID controls for Elementor widgets.
	 *
	 * @param string $default_source auto|loop|page.
	 */
	protected function register_product_source_controls( string $default_source = 'auto' ): void {
		$this->add_control(
			'product_source',
			array(
				'label'       => __( 'منبع محصول', 'panelshop' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => $default_source,
				'options'     => array(
					'auto' => __( 'خودکار (لوپ در کارت / صفحه در تکی)', 'panelshop' ),
					'loop' => __( 'محصول لوپ / کارت', 'panelshop' ),
					'page' => __( 'محصول صفحه فعلی', 'panelshop' ),
				),
				'description' => __( 'در Loop Grid روی «خودکار» یا «محصول لوپ» بگذارید.', 'panelshop' ),
			)
		);

		$this->add_control(
			'product_id',
			array(
				'label'       => __( 'شناسه محصول (اختیاری)', 'panelshop' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'description' => __( 'در صورت پر شدن، منبع محصول نادیده گرفته می‌شود.', 'panelshop' ),
				'condition'   => array(
					'product_source!' => '',
				),
			)
		);
	}

	/**
	 * Variable product price display mode for card widgets.
	 */
	protected function register_price_mode_control(): void {
		$this->add_control(
			'price_mode',
			array(
				'label'   => __( 'نمایش قیمت (متغیر)', 'panelshop' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'min',
				'options' => array(
					'min'     => __( 'کمترین قیمت', 'panelshop' ),
					'max'     => __( 'بیشترین قیمت', 'panelshop' ),
					'range'   => __( 'محدوده (از … تا …)', 'panelshop' ),
					'regular' => __( 'قیمت اصلی (بدون تخفیف)', 'panelshop' ),
					'sale'    => __( 'قیمت فروش', 'panelshop' ),
				),
			)
		);
	}

	/**
	 * Currency SVG / label size control for price widgets.
	 *
	 * @param string $scope_selector CSS scope (sets --ps-currency-icon-height).
	 * @param int    $default_px     Default height in px.
	 */
	protected function register_currency_icon_size_control( string $scope_selector, int $default_px = 20 ): void {
		$vars = implode(
			' ',
			array(
				'--ps-currency-icon-height: {{SIZE}}{{UNIT}};',
				'--ps-cart-currency-size: {{SIZE}}{{UNIT}};',
				'--ps-card-currency-size: {{SIZE}}{{UNIT}};',
				'--ps-mobile-currency-icon-height: {{SIZE}}{{UNIT}};',
			)
		);

		$this->add_responsive_control(
			'currency_icon_size',
			array(
				'label'      => __( 'سایز واحد پول (SVG / متن)', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 10, 'max' => 48 ),
					'em' => array( 'min' => 0.5, 'max' => 2.5, 'step' => 0.05 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => $default_px,
				),
				'selectors'  => array(
					$scope_selector => $vars,
				),
			)
		);
	}

	/**
	 * Build shortcode attributes from Elementor widget settings.
	 *
	 * @param array<string, mixed> $settings Widget settings.
	 * @param array<string, mixed> $extra    Extra attrs.
	 * @return array<string, string>
	 */
	protected function build_product_shortcode_atts( array $settings, array $extra = array() ): array {
		$atts = array();

		if ( ! empty( $settings['product_id'] ) ) {
			$atts['product_id'] = (string) absint( $settings['product_id'] );
		} elseif ( ! empty( $settings['product_source'] ) ) {
			$atts['product_source'] = sanitize_key( (string) $settings['product_source'] );
		}

		if ( ! empty( $settings['price_mode'] ) ) {
			$atts['price_mode'] = sanitize_key( (string) $settings['price_mode'] );
		}

		foreach ( $extra as $key => $value ) {
			if ( '' === $value || null === $value ) {
				continue;
			}
			$atts[ $key ] = (string) $value;
		}

		return $atts;
	}

	/**
	 * Run shortcode with attributes.
	 *
	 * @param string               $tag Shortcode tag.
	 * @param array<string, mixed> $atts Attributes.
	 */
	protected function render_shortcode( string $tag, array $atts = array() ): void {
		if ( ! $this->is_enabled() ) {
			echo '<p class="panelshop-elementor-disabled">' . esc_html__( 'This widget is disabled in PanelShop settings.', 'panelshop' ) . '</p>';
			return;
		}

		PanelShop_Frontend::enqueue();

		$parts = array();
		foreach ( $atts as $key => $value ) {
			if ( '' === $value || null === $value ) {
				continue;
			}
			$parts[] = $key . '="' . esc_attr( (string) $value ) . '"';
		}

		$shortcode = '[' . $tag . ( $parts ? ' ' . implode( ' ', $parts ) : '' ) . ']';
		echo do_shortcode( $shortcode ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

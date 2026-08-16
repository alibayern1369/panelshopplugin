<?php
/**
 * Content pages — about, contact, terms & returns.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Legal {

	/**
	 * Valid page type keys.
	 *
	 * @var array<int, string>
	 */
	private const PAGE_TYPES = array( 'about', 'contact', 'terms', 'returns' );

	/**
	 * Option key map.
	 *
	 * @var array<string, string>
	 */
	private const PAGE_OPTIONS = array(
		'about'   => 'panelshop_about_page_id',
		'contact' => 'panelshop_contact_page_id',
		'terms'   => 'panelshop_terms_page_id',
		'returns' => 'panelshop_returns_page_id',
	);

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'panelshop_about', array( $this, 'render_about' ) );
		add_shortcode( 'panelshop_contact', array( $this, 'render_contact' ) );
		add_shortcode( 'panelshop_terms', array( $this, 'render_terms' ) );
		add_shortcode( 'panelshop_returns', array( $this, 'render_returns' ) );
	}

	/**
	 * SEO hooks for content pages (document title, meta, JSON-LD).
	 */
	public function register_seo(): void {
		add_filter( 'document_title_parts', array( $this, 'filter_document_title' ) );
		add_action( 'wp_head', array( $this, 'output_seo_head' ), 5 );
	}

	/**
	 * Public URL for a content page.
	 *
	 * @param string $type about|contact|terms|returns.
	 */
	public static function get_page_url( string $type ): string {
		$key = self::PAGE_OPTIONS[ $type ] ?? '';
		if ( '' === $key ) {
			return '';
		}

		$id = (int) get_option( $key );

		return $id > 0 ? ( get_permalink( $id ) ?: '' ) : '';
	}

	/**
	 * Detect current content page type from queried object.
	 */
	public static function get_current_page_type(): string {
		if ( ! is_singular( 'page' ) ) {
			return '';
		}

		$page_id = (int) get_queried_object_id();
		if ( $page_id <= 0 ) {
			return '';
		}

		foreach ( self::PAGE_OPTIONS as $type => $option_key ) {
			if ( $page_id === (int) get_option( $option_key ) ) {
				return $type;
			}
		}

		$post = get_post( $page_id );
		if ( ! $post instanceof WP_Post ) {
			return '';
		}

		$map = array(
			'panelshop_about'   => 'about',
			'panelshop_contact' => 'contact',
			'panelshop_terms'   => 'terms',
			'panelshop_returns' => 'returns',
		);

		foreach ( $map as $shortcode => $type ) {
			if ( has_shortcode( $post->post_content, $shortcode ) ) {
				return $type;
			}
		}

		return '';
	}

	/**
	 * Split admin content into card sections (## Title).
	 *
	 * @return array<int, array{title: string, body: string}>
	 */
	public static function parse_sections( string $content ): array {
		$content = trim( $content );
		if ( '' === $content ) {
			return array();
		}

		if ( ! preg_match( '/^##\s+/m', $content ) ) {
			return array(
				array(
					'title' => '',
					'body'  => $content,
				),
			);
		}

		$parts = preg_split( '/^##\s+/m', $content );
		if ( ! is_array( $parts ) ) {
			return array(
				array(
					'title' => '',
					'body'  => $content,
				),
			);
		}

		array_shift( $parts );

		$sections = array();
		foreach ( $parts as $part ) {
			$part = trim( (string) $part );
			if ( '' === $part ) {
				continue;
			}

			$chunks = preg_split( "/\r\n|\n|\r/", $part, 2 );
			$title  = trim( (string) ( $chunks[0] ?? '' ) );
			$body   = trim( (string) ( $chunks[1] ?? '' ) );

			if ( '' === $body && '' !== $title ) {
				$body  = $title;
				$title = '';
			}

			if ( '' === $body ) {
				continue;
			}

			$sections[] = array(
				'title' => $title,
				'body'  => $body,
			);
		}

		return $sections;
	}

	/**
	 * Render formatted section body.
	 */
	public static function format_body( string $body ): string {
		return wpautop( wp_kses_post( $body ) );
	}

	/**
	 * About page shortcode.
	 */
	public function render_about( array $atts = array() ): string {
		return $this->render_page( 'about' );
	}

	/**
	 * Contact page shortcode.
	 */
	public function render_contact( array $atts = array() ): string {
		return $this->render_page( 'contact' );
	}

	/**
	 * Terms page shortcode.
	 */
	public function render_terms( array $atts = array() ): string {
		return $this->render_page( 'terms' );
	}

	/**
	 * Returns policy shortcode.
	 */
	public function render_returns( array $atts = array() ): string {
		return $this->render_page( 'returns' );
	}

	/**
	 * Customize browser / SEO document title on content pages.
	 *
	 * @param array<string, string> $parts Title parts.
	 * @return array<string, string>
	 */
	public function filter_document_title( array $parts ): array {
		$type = self::get_current_page_type();
		if ( '' === $type ) {
			return $parts;
		}

		$seo = self::get_seo_fields( $type );
		if ( '' !== $seo['title'] ) {
			$parts['title'] = $seo['title'];
		}

		return $parts;
	}

	/**
	 * Output meta description + Organization JSON-LD on content pages.
	 */
	public function output_seo_head(): void {
		$type = self::get_current_page_type();
		if ( '' === $type ) {
			return;
		}

		$seo = self::get_seo_fields( $type );

		// Avoid duplicate meta when a dedicated SEO plugin is active.
		$seo_plugin_active = defined( 'WPSEO_VERSION' )
			|| defined( 'RANK_MATH_VERSION' )
			|| defined( 'AIOSEO_VERSION' )
			|| class_exists( 'The_SEO_Framework\Load', false );

		if ( ! $seo_plugin_active && '' !== $seo['description'] ) {
			echo '<meta name="description" content="' . esc_attr( $seo['description'] ) . '" />' . "\n";
		}

		if ( 'about' === $type || 'contact' === $type ) {
			self::output_organization_schema( $seo['description'] );
		}
	}

	/**
	 * Default visible titles when settings are empty.
	 */
	private static function default_title( string $type ): string {
		$defaults = array(
			'about'   => 'درباره کامفی فیتس',
			'contact' => 'تماس با ما',
			'terms'   => 'قوانین و مقررات',
			'returns' => 'سیاست مرجوعی',
		);

		return $defaults[ $type ] ?? '';
	}

	/**
	 * SEO title/description for a page type.
	 *
	 * @return array{title: string, description: string}
	 */
	private static function get_seo_fields( string $type ): array {
		$settings = PanelShop_Settings::get( 'legal' );
		$title    = trim( (string) ( $settings[ $type . '_seo_title' ] ?? '' ) );
		$desc     = trim( (string) ( $settings[ $type . '_seo_description' ] ?? '' ) );
		$visible  = trim( (string) ( $settings[ $type . '_title' ] ?? '' ) );
		$intro    = trim( (string) ( $settings[ $type . '_intro' ] ?? '' ) );

		if ( '' === $title ) {
			$title = '' !== $visible ? $visible . ' | کامفی فیتس' : self::default_title( $type ) . ' | کامفی فیتس';
		}

		if ( '' === $desc && '' !== $intro ) {
			$desc = wp_strip_all_tags( $intro );
		}

		if ( function_exists( 'mb_substr' ) ) {
			$desc = mb_substr( $desc, 0, 160 );
		} else {
			$desc = substr( $desc, 0, 160 );
		}

		return array(
			'title'       => $title,
			'description' => $desc,
		);
	}

	/**
	 * Brand / Organization structured data (no fake claims).
	 */
	private static function output_organization_schema( string $description ): void {
		$general = PanelShop_Settings::get( 'general' );
		$email   = trim( (string) ( $general['store_email'] ?? '' ) );
		$phone   = trim( (string) ( $general['store_phone'] ?? '' ) );

		$data = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'Organization',
			'name'          => 'کامفی فیتس',
			'alternateName' => array(
				'Comfy Fits',
				'برند کامفی فیتس',
				'فروشگاه کامفی فیتس',
			),
			'url'           => home_url( '/' ),
			'description'   => '' !== $description
				? $description
				: 'برند لباس کامفی فیتس (Comfy Fits) با تمرکز بر راحتی واقعی، فیت مناسب و کیفیت روزمره.',
		);

		$about_url = self::get_page_url( 'about' );
		if ( '' !== $about_url ) {
			$data['sameAs'] = array( $about_url );
		}

		if ( '' !== $email && is_email( $email ) ) {
			$data['email'] = $email;
		}

		if ( '' !== $phone ) {
			$data['telephone'] = $phone;
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}

	/**
	 * Internal nav links for content pages.
	 *
	 * @return array<int, array{type: string, label: string, url: string}>
	 */
	private static function get_nav_links( string $current ): array {
		$labels = array(
			'about'   => 'درباره ما',
			'contact' => 'تماس با ما',
			'terms'   => 'قوانین و مقررات',
			'returns' => 'سیاست مرجوعی',
		);

		$links = array();
		foreach ( $labels as $type => $label ) {
			if ( $type === $current ) {
				continue;
			}
			$url = self::get_page_url( $type );
			if ( '' === $url ) {
				continue;
			}
			$links[] = array(
				'type'  => $type,
				'label' => $label,
				'url'   => $url,
			);
		}

		return $links;
	}

	/**
	 * Contact details from general + dashboard (never invent missing data).
	 *
	 * @return array{phone: string, email: string}
	 */
	private static function get_contact_info(): array {
		$general   = PanelShop_Settings::get( 'general' );
		$dashboard = PanelShop_Settings::get( 'dashboard' );

		$phone = trim( (string) ( $general['store_phone'] ?? '' ) );
		if ( '' === $phone ) {
			$phone = trim( (string) ( $dashboard['support_phone'] ?? '' ) );
		}
		if ( '' === $phone ) {
			$phone = trim( (string) ( $dashboard['support_mobile'] ?? '' ) );
		}

		return array(
			'phone' => $phone,
			'email' => trim( (string) ( $general['store_email'] ?? '' ) ),
		);
	}

	/**
	 * Handle public contact form submission.
	 */
	public function handle_contact_form(): void {
		check_ajax_referer( 'panelshop_contact_form', 'nonce' );

		$honeypot = sanitize_text_field( wp_unslash( $_POST['ps_website'] ?? '' ) );
		if ( '' !== $honeypot ) {
			wp_send_json_success(
				array(
					'message' => __( 'پیام شما با موفقیت ارسال شد.', 'panelshop' ),
				)
			);
		}

		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$rate_key = 'ps_contact_' . md5( $ip );
		if ( get_transient( $rate_key ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'لطفاً چند دقیقه دیگر دوباره تلاش کنید.', 'panelshop' ),
				),
				429
			);
		}

		$name    = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$phone   = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$subject = sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) );
		$message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );

		if ( '' === $name || '' === $phone || '' === $subject || '' === $message ) {
			wp_send_json_error(
				array(
					'message' => __( 'لطفاً فیلدهای ضروری را تکمیل کنید.', 'panelshop' ),
				),
				400
			);
		}

		if ( strlen( $message ) > 2000 ) {
			wp_send_json_error(
				array(
					'message' => __( 'متن پیام خیلی طولانی است.', 'panelshop' ),
				),
				400
			);
		}

		$legal     = PanelShop_Settings::get( 'legal' );
		$general   = PanelShop_Settings::get( 'general' );
		$to        = trim( (string) ( $general['store_email'] ?? '' ) );
		if ( '' === $to || ! is_email( $to ) ) {
			$to = get_option( 'admin_email' );
		}

		$mail_subject = sprintf(
			'[کامفی فیتس] %s',
			$subject
		);

		$body  = "نام: {$name}\n";
		$body .= "موبایل: {$phone}\n";
		$body .= 'ایمیل: ' . ( $email ?: '—' ) . "\n";
		$body .= "موضوع: {$subject}\n\n";
		$body .= $message . "\n";

		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		if ( $email && is_email( $email ) ) {
			$headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
		}

		$sent = wp_mail( $to, $mail_subject, $body, $headers );
		if ( ! $sent ) {
			wp_send_json_error(
				array(
					'message' => __( 'ارسال پیام ناموفق بود. لطفاً بعداً تلاش کنید یا با تلفن تماس بگیرید.', 'panelshop' ),
				),
				500
			);
		}

		set_transient( $rate_key, 1, 2 * MINUTE_IN_SECONDS );

		$success = trim( (string) ( $legal['contact_form_success'] ?? '' ) );
		if ( '' === $success ) {
			$success = __( 'پیام شما با موفقیت ارسال شد. به‌زودی با شما تماس می‌گیریم.', 'panelshop' );
		}

		wp_send_json_success( array( 'message' => $success ) );
	}

	/**
	 * Render content page by type.
	 */
	private function render_page( string $type ): string {
		if ( ! in_array( $type, self::PAGE_TYPES, true ) ) {
			return '';
		}

		$settings = PanelShop_Settings::get( 'legal' );
		$prefix   = $type;

		$title   = trim( (string) ( $settings[ $prefix . '_title' ] ?? '' ) );
		$intro   = trim( (string) ( $settings[ $prefix . '_intro' ] ?? '' ) );
		$content = trim( (string) ( $settings[ $prefix . '_content' ] ?? '' ) );
		$updated = trim( (string) ( $settings[ $prefix . '_updated' ] ?? '' ) );

		if ( '' === $title ) {
			$title = self::default_title( $type );
		}

		// Prefer dashboard hours when legal hours empty.
		if ( '' === trim( (string) ( $settings['contact_hours'] ?? '' ) ) ) {
			$dashboard = PanelShop_Settings::get( 'dashboard' );
			$settings['contact_hours'] = trim( (string) ( $dashboard['support_hours'] ?? '' ) );
		}

		PanelShop_Frontend::enqueue();

		wp_enqueue_style(
			'panelshop-legal',
			PANELSHOP_PLUGIN_URL . 'assets/css/legal.css',
			array( 'panelshop-frontend', 'panelshop-prototype-ui' ),
			PANELSHOP_VERSION
		);

		if ( 'contact' === $type ) {
			wp_enqueue_script(
				'panelshop-contact',
				PANELSHOP_PLUGIN_URL . 'assets/js/contact.js',
				array(),
				PANELSHOP_VERSION,
				true
			);
			wp_localize_script(
				'panelshop-contact',
				'panelshopContact',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'panelshop_contact_form' ),
					'i18n'    => array(
						'sending' => __( 'در حال ارسال…', 'panelshop' ),
						'send'    => __( 'ارسال پیام', 'panelshop' ),
						'error'   => __( 'ارسال ناموفق بود.', 'panelshop' ),
					),
				)
			);
		}

		$sections = self::parse_sections( $content );
		$shop_url = function_exists( 'wc_get_page_permalink' )
			? ( wc_get_page_permalink( 'shop' ) ?: home_url( '/' ) )
			: home_url( '/' );

		$template = 'legal/page';
		if ( 'about' === $type ) {
			$template = 'legal/about';
		} elseif ( 'contact' === $type ) {
			$template = 'legal/contact';
		}

		ob_start();
		PanelShop_Frontend::load_template(
			$template,
			array(
				'page_type'    => $type,
				'title'        => $title,
				'intro'        => $intro,
				'updated'      => $updated,
				'sections'     => $sections,
				'shop_url'     => $shop_url,
				'nav_links'    => self::get_nav_links( $type ),
				'contact_info' => self::get_contact_info(),
				'home_url'     => home_url( '/' ),
				'settings'     => $settings,
			)
		);
		return ob_get_clean();
	}
}

<?php
/**
 * About page — rich brand layout for کامفی فیتس.
 *
 * @package PanelShop
 * @var string $title
 * @var string $intro
 * @var string $updated
 * @var array  $sections
 * @var string $shop_url
 * @var array  $nav_links
 * @var string $home_url
 * @var array  $settings
 */

defined( 'ABSPATH' ) || exit;

$img = static function ( string $key ) use ( $settings ): string {
	return esc_url( trim( (string) ( $settings[ $key ] ?? '' ) ) );
};

$hero     = $img( 'about_hero_image' );
$fabric   = $img( 'about_fabric_image' );
$stitch   = $img( 'about_stitch_image' );
$print    = $img( 'about_print_image' );
$raya     = $img( 'about_raya_image' );
$termeh   = $img( 'about_termeh_image' );
$rahin    = $img( 'about_rahin_image' );
$g1       = $img( 'about_gallery_image_1' );
$g2       = $img( 'about_gallery_image_2' );
$g3       = $img( 'about_gallery_image_3' );

$story    = trim( (string) ( $settings['about_story'] ?? '' ) );
$fabric_t = trim( (string) ( $settings['about_fabric'] ?? '' ) );
$stitch_t = trim( (string) ( $settings['about_stitch'] ?? '' ) );
$print_t  = trim( (string) ( $settings['about_print'] ?? '' ) );
$raya_t   = trim( (string) ( $settings['about_product_raya'] ?? '' ) );
$termeh_t = trim( (string) ( $settings['about_product_termeh'] ?? '' ) );
$rahin_t  = trim( (string) ( $settings['about_product_rahin'] ?? '' ) );
$values   = trim( (string) ( $settings['about_values'] ?? '' ) );
$cta_text = trim( (string) ( $settings['about_cta_text'] ?? '' ) );
$cta_btn  = trim( (string) ( $settings['about_cta_button'] ?? 'مشاهده محصولات کامفی فیتس' ) );

$value_lines = array_values(
	array_filter(
		array_map( 'trim', preg_split( "/\r\n|\n|\r/", $values ) ?: array() )
	)
);

$render_figure = static function ( string $url, string $alt ) {
	if ( '' === $url ) {
		return;
	}
	echo '<figure class="ps-about-media">';
	echo '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async" />';
	echo '</figure>';
};
?>
<div id="panelshop-legal" class="panelshop-legal panelshop-about ps-page-shell ps-legal--about" dir="rtl" itemscope itemtype="https://schema.org/AboutPage">
	<div class="ps-about-container">
		<nav class="ps-legal-breadcrumb" aria-label="<?php esc_attr_e( 'مسیر صفحه', 'panelshop' ); ?>">
			<a href="<?php echo esc_url( $home_url ); ?>"><?php esc_html_e( 'خانه', 'panelshop' ); ?></a>
			<span class="ps-legal-breadcrumb-sep" aria-hidden="true">/</span>
			<span aria-current="page"><?php echo esc_html( $title ); ?></span>
		</nav>

		<header class="ps-about-hero ps-glass-panel">
			<div class="ps-about-hero-copy">
				<p class="ps-legal-brand">
					<span>کامفی فیتس</span>
					<span class="ps-legal-brand-sep" aria-hidden="true">·</span>
					<span lang="en" dir="ltr">Comfy Fits</span>
				</p>
				<h1 class="ps-about-title" itemprop="name"><?php echo esc_html( $title ); ?></h1>
				<?php if ( $intro ) : ?>
					<p class="ps-about-lead" itemprop="description"><?php echo esc_html( $intro ); ?></p>
				<?php endif; ?>
				<div class="ps-about-hero-actions">
					<a class="ps-btn ps-btn-primary" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html( $cta_btn ); ?></a>
					<?php
					$contact_url = PanelShop_Legal::get_page_url( 'contact' );
					if ( $contact_url ) :
						?>
						<a class="ps-btn ps-btn-outline" href="<?php echo esc_url( $contact_url ); ?>"><?php esc_html_e( 'تماس با کامفی فیتس', 'panelshop' ); ?></a>
					<?php endif; ?>
				</div>
				<?php if ( $updated ) : ?>
					<p class="ps-legal-updated"><?php echo esc_html( sprintf( __( 'آخرین بروزرسانی: %s', 'panelshop' ), $updated ) ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $hero ) : ?>
				<div class="ps-about-hero-visual">
					<?php $render_figure( $hero, 'کامفی فیتس — Comfy Fits' ); ?>
				</div>
			<?php endif; ?>
		</header>

		<?php if ( $story ) : ?>
			<section class="ps-about-block ps-glass-panel" aria-labelledby="ps-about-story-heading">
				<div class="ps-about-block-grid<?php echo $g1 ? '' : ' ps-about-block-grid--solo'; ?>">
					<div>
						<h2 id="ps-about-story-heading" class="ps-about-h2">داستان برند کامفی فیتس</h2>
						<div class="ps-about-prose">
							<?php echo PanelShop_Legal::format_body( $story ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</div>
					<?php if ( $g1 ) : ?>
						<?php $render_figure( $g1, 'برند لباس کامفی فیتس' ); ?>
					<?php endif; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $value_lines ) ) : ?>
			<section class="ps-about-values" aria-labelledby="ps-about-values-heading">
				<h2 id="ps-about-values-heading" class="ps-about-h2">ارزش‌های کامفی فیتس</h2>
				<ul class="ps-about-value-grid">
					<?php foreach ( $value_lines as $i => $line ) : ?>
						<li class="ps-about-value-card ps-glass-panel">
							<span class="ps-about-value-index"><?php echo esc_html( (string) ( $i + 1 ) ); ?></span>
							<span><?php echo esc_html( $line ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<?php if ( $fabric_t ) : ?>
			<section class="ps-about-block ps-glass-panel" aria-labelledby="ps-about-fabric-heading">
				<div class="ps-about-block-grid<?php echo $fabric ? '' : ' ps-about-block-grid--solo'; ?>">
					<?php if ( $fabric ) : ?>
						<?php $render_figure( $fabric, 'جنس پارچه‌های کامفی فیتس' ); ?>
					<?php endif; ?>
					<div>
						<h2 id="ps-about-fabric-heading" class="ps-about-h2">جنس پارچه‌ها در کامفی فیتس</h2>
						<p class="ps-about-kicker">دورس دو نخ داخل کرک · نخی ترویرا · پنبه لاکرا نخ ۳۰</p>
						<div class="ps-about-prose">
							<?php echo PanelShop_Legal::format_body( $fabric_t ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $stitch_t ) : ?>
			<section class="ps-about-block ps-glass-panel" aria-labelledby="ps-about-stitch-heading">
				<div class="ps-about-block-grid<?php echo $stitch ? '' : ' ps-about-block-grid--solo'; ?>">
					<div>
						<h2 id="ps-about-stitch-heading" class="ps-about-h2">دوخت و طراحی مینیمال</h2>
						<div class="ps-about-prose">
							<?php echo PanelShop_Legal::format_body( $stitch_t ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</div>
					<?php if ( $stitch ) : ?>
						<?php $render_figure( $stitch, 'کیفیت دوخت کامفی فیتس' ); ?>
					<?php endif; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $print_t ) : ?>
			<section class="ps-about-block ps-glass-panel" aria-labelledby="ps-about-print-heading">
				<div class="ps-about-block-grid<?php echo $print ? '' : ' ps-about-block-grid--solo'; ?>">
					<?php if ( $print ) : ?>
						<?php $render_figure( $print, 'چاپ پلاستیزول با دوام کامفی فیتس' ); ?>
					<?php endif; ?>
					<div>
						<h2 id="ps-about-print-heading" class="ps-about-h2">چاپ پلاستیزول با دوام</h2>
						<div class="ps-about-prose">
							<?php echo PanelShop_Legal::format_body( $print_t ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<section class="ps-about-products" aria-labelledby="ps-about-products-heading">
			<div class="ps-about-section-head">
				<h2 id="ps-about-products-heading" class="ps-about-h2">نمونه‌هایی از محصولات کامفی فیتس</h2>
				<p class="ps-about-section-desc">از بلوز گرم رایا تا شومیز ترمه و تیشرت رهین — سه نمونه از رویکرد کیفیت در فروشگاه کامفی فیتس.</p>
			</div>

			<?php if ( $raya_t ) : ?>
				<article class="ps-about-product ps-glass-panel" id="ps-product-raya">
					<div class="ps-about-block-grid<?php echo $raya ? '' : ' ps-about-block-grid--solo'; ?>">
						<?php if ( $raya ) : ?>
							<?php $render_figure( $raya, 'بلوز زنانه رایا — کامفی فیتس' ); ?>
						<?php endif; ?>
						<div>
							<h3 class="ps-about-h3">بلوز زنانه رایا</h3>
							<p class="ps-about-kicker">پارچه دورس دو نخ داخل کرک · مناسب پاییز و زمستان</p>
							<div class="ps-about-prose">
								<?php echo PanelShop_Legal::format_body( $raya_t ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						</div>
					</div>
				</article>
			<?php endif; ?>

			<?php if ( $termeh_t ) : ?>
				<article class="ps-about-product ps-glass-panel" id="ps-product-termeh">
					<div class="ps-about-block-grid ps-about-block-grid--flip<?php echo $termeh ? '' : ' ps-about-block-grid--solo'; ?>">
						<?php if ( $termeh ) : ?>
							<?php $render_figure( $termeh, 'شومیز زنانه ترمه — کامفی فیتس' ); ?>
						<?php endif; ?>
						<div>
							<h3 class="ps-about-h3">شومیز زنانه ترمه</h3>
							<p class="ps-about-kicker">پارچه نخی ترویرا · دوخت تمیز · نگهداری آسان</p>
							<div class="ps-about-prose">
								<?php echo PanelShop_Legal::format_body( $termeh_t ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						</div>
					</div>
				</article>
			<?php endif; ?>

			<?php if ( $rahin_t ) : ?>
				<article class="ps-about-product ps-glass-panel" id="ps-product-rahin">
					<div class="ps-about-block-grid<?php echo $rahin ? '' : ' ps-about-block-grid--solo'; ?>">
						<?php if ( $rahin ) : ?>
							<?php $render_figure( $rahin, 'تیشرت زنانه رهین — کامفی فیتس' ); ?>
						<?php endif; ?>
						<div>
							<h3 class="ps-about-h3">تیشرت زنانه رهین</h3>
							<p class="ps-about-kicker">پنبه لاکرا نخ ۳۰ · چاپ Travel · مناسب روزهای گرم</p>
							<div class="ps-about-prose">
								<?php echo PanelShop_Legal::format_body( $rahin_t ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						</div>
					</div>
				</article>
			<?php endif; ?>
		</section>

		<?php if ( $g2 || $g3 ) : ?>
			<section class="ps-about-gallery" aria-label="<?php esc_attr_e( 'گالری کامفی فیتس', 'panelshop' ); ?>">
				<?php if ( $g2 ) : ?>
					<?php $render_figure( $g2, 'گالری کامفی فیتس ۱' ); ?>
				<?php endif; ?>
				<?php if ( $g3 ) : ?>
					<?php $render_figure( $g3, 'گالری کامفی فیتس ۲' ); ?>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $sections ) ) : ?>
			<section class="ps-about-extra" aria-labelledby="ps-about-extra-heading">
				<h2 id="ps-about-extra-heading" class="ps-about-h2">بیشتر درباره فروشگاه کامفی فیتس</h2>
				<div class="ps-legal-cards">
					<?php foreach ( $sections as $index => $section ) : ?>
						<article class="ps-card ps-legal-card ps-glass-panel">
							<?php if ( ! empty( $section['title'] ) ) : ?>
								<h3 class="ps-legal-card-title">
									<span class="ps-legal-card-index"><?php echo esc_html( (string) ( $index + 1 ) ); ?></span>
									<?php echo esc_html( $section['title'] ); ?>
								</h3>
							<?php endif; ?>
							<div class="ps-legal-card-body">
								<?php echo PanelShop_Legal::format_body( $section['body'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<section class="ps-about-cta ps-glass-panel">
			<h2 class="ps-about-h2">خرید از کامفی فیتس</h2>
			<?php if ( $cta_text ) : ?>
				<p class="ps-about-lead"><?php echo esc_html( $cta_text ); ?></p>
			<?php endif; ?>
			<a class="ps-btn ps-btn-primary" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html( $cta_btn ); ?></a>
		</section>

		<?php if ( ! empty( $nav_links ) ) : ?>
			<nav class="ps-legal-related" aria-label="<?php esc_attr_e( 'صفحات مرتبط', 'panelshop' ); ?>">
				<h2 class="ps-legal-related-title"><?php esc_html_e( 'صفحات مرتبط کامفی فیتس', 'panelshop' ); ?></h2>
				<ul class="ps-legal-related-list">
					<?php foreach ( $nav_links as $link ) : ?>
						<li>
							<a href="<?php echo esc_url( $link['url'] ); ?>" class="ps-legal-related-link"><?php echo esc_html( $link['label'] ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
	</div>
</div>

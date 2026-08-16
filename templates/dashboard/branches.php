<?php
/**
 * Physical store branches.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

$branches = array(
	array(
		'title'   => 'هاشمیه مشهد',
		'address' => 'خراسان رضوی؛ مشهد، بلوار هاشمیه، حدفاصل هاشمیه ۳۱ و ۳۳',
		'hours'   => 'همه روزه از ساعت ۱۰ تا ۲۳',
	),
	array(
		'title'   => 'بلوار سجاد مشهد',
		'address' => 'خراسان رضوی، مشهد، بلوار سجاد، حدفاصل چهارراه حامد و بزرگمهر، بین سجاد ۱۲ و ۱۴',
		'meta'    => array(
			'کد پستی: ۹۱۸۶۹۹۳۸۳۴',
		),
		'hours'   => 'همه روزه — صبح از ساعت ۹ تا ۱۴ — عصر از ساعت ۱۶ تا ۲۳',
	),
	array(
		'title'   => 'طلای سفید بجنورد',
		'address' => 'خراسان شمالی، شهرستان بجنورد، مجتمع طلای سفید، طبقه همکف، واحد ۳۴',
		'hours'   => 'شنبه تا پنج‌شنبه — صبح ۱۰ تا ۱۴ — عصر ۱۷ تا ۲۲ | جمعه — عصر ۱۷ تا ۲۲',
	),
);
?>
<h1 class="ps-page-title">شعب حضوری</h1>

<div class="ps-branches-list">
	<?php foreach ( $branches as $branch ) : ?>
		<div class="ps-branch-card">
			<div class="ps-branch-card-head">
				<div class="ps-branch-icon" aria-hidden="true">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
				</div>
				<h3><?php echo esc_html( $branch['title'] ); ?></h3>
			</div>
			<p class="ps-branch-address"><?php echo esc_html( $branch['address'] ); ?></p>
			<?php if ( ! empty( $branch['meta'] ) ) : ?>
				<?php foreach ( $branch['meta'] as $line ) : ?>
					<p class="ps-branch-meta"><?php echo esc_html( $line ); ?></p>
				<?php endforeach; ?>
			<?php endif; ?>
			<div class="ps-branch-hours">
				<span class="ps-branch-hours-label">ساعات فعالیت</span>
				<p><?php echo esc_html( $branch['hours'] ); ?></p>
			</div>
		</div>
	<?php endforeach; ?>
</div>

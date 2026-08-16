<?php
/**
 * Address modal for user dashboard.
 *
 * @package PanelShop
 * @var array<string, string> $provinces
 */

defined( 'ABSPATH' ) || exit;

$provinces = isset( $provinces ) && is_array( $provinces ) ? $provinces : PanelShop_Checkout_Handler::get_iran_provinces();
?>
<div id="ps-address-modal" class="ps-modal ps-dashboard-address-modal" style="display:none" aria-hidden="true">
	<div class="ps-modal-backdrop" data-close-modal></div>
	<div class="ps-modal-content" role="dialog" aria-labelledby="ps-address-modal-title">
		<div class="ps-modal-header">
			<h3 id="ps-address-modal-title">افزودن آدرس</h3>
			<button type="button" class="ps-modal-close" data-close-modal aria-label="بستن">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
			</button>
		</div>
		<div class="ps-modal-body">
			<input type="hidden" id="ps-address-id">
			<div class="ps-form-group">
				<label for="ps-addr-label">عنوان آدرس <span class="ps-required">*</span></label>
				<input type="text" id="ps-addr-label" class="ps-input" placeholder="مثلاً: خانه، محل کار">
			</div>
			<div class="ps-form-row">
				<div class="ps-form-group">
					<label for="ps-addr-first-name">نام <span class="ps-required">*</span></label>
					<input type="text" id="ps-addr-first-name" class="ps-input">
				</div>
				<div class="ps-form-group">
					<label for="ps-addr-last-name">نام خانوادگی <span class="ps-required">*</span></label>
					<input type="text" id="ps-addr-last-name" class="ps-input">
				</div>
			</div>
			<div class="ps-form-group">
				<label for="ps-addr-phone">شماره تماس <span class="ps-required">*</span></label>
				<input type="tel" id="ps-addr-phone" class="ps-input" dir="ltr" placeholder="۰۹۱۲XXXXXXX">
			</div>
			<div class="ps-form-row">
				<div class="ps-form-group">
					<label for="ps-addr-state">استان <span class="ps-required">*</span></label>
					<select id="ps-addr-state" class="ps-input">
						<option value="">انتخاب استان</option>
						<?php foreach ( $provinces as $code => $name ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="ps-form-group">
					<label for="ps-addr-city">شهر <span class="ps-required">*</span></label>
					<input type="text" id="ps-addr-city" class="ps-input">
				</div>
			</div>
			<div class="ps-form-group">
				<label for="ps-addr-address">آدرس کامل <span class="ps-required">*</span></label>
				<textarea id="ps-addr-address" class="ps-input ps-textarea" rows="3"></textarea>
			</div>
			<?php
			PanelShop_Frontend::load_template(
				'partials/postcode-field',
				array(
					'input_id' => 'ps-addr-postcode',
					'value'    => '',
				)
			);
			?>
		</div>
		<div class="ps-modal-footer">
			<button type="button" class="ps-btn ps-btn-outline" data-close-modal>انصراف</button>
			<button type="button" class="ps-btn ps-btn-primary" id="ps-save-address">ذخیره آدرس</button>
		</div>
	</div>
</div>

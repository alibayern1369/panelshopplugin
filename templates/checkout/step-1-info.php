<?php
/**
 * Checkout Step 1 - Customer info & addresses.
 *
 * @package PanelShop
 * @var array<string, string> $provinces
 */

defined( 'ABSPATH' ) || exit;

$user     = wp_get_current_user();
$customer = is_user_logged_in() ? new WC_Customer( get_current_user_id() ) : null;
$is_guest = ! is_user_logged_in();
?>
<div class="ps-checkout-step" id="ps-checkout-step-1" data-step="1">
	<div class="ps-checkout-layout">
		<div class="ps-checkout-main">
			<div id="ps-checkout-error" class="ps-checkout-error" style="display:none"></div>

			<div class="ps-card ps-checkout-cart-card">
				<h2 class="ps-card-title-icon">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
					محصولات سبد خرید
				</h2>
				<div id="ps-cart-items-checkout" class="ps-cart-items-list"></div>
			</div>

			<div class="ps-card">
				<h2 class="ps-card-title-icon">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
					اطلاعات مشتری
				</h2>
				<div class="ps-form-row">
					<div class="ps-form-group">
						<label for="ps-billing-first-name">نام <span class="ps-required">*</span></label>
						<input type="text" id="ps-billing-first-name" class="ps-input" placeholder="نام خود را وارد کنید" value="<?php echo esc_attr( $customer ? $customer->get_billing_first_name() : '' ); ?>">
					</div>
					<div class="ps-form-group">
						<label for="ps-billing-last-name">نام خانوادگی <span class="ps-required">*</span></label>
						<input type="text" id="ps-billing-last-name" class="ps-input" placeholder="نام خانوادگی" value="<?php echo esc_attr( $customer ? $customer->get_billing_last_name() : '' ); ?>">
					</div>
					<div class="ps-form-group">
						<label for="ps-billing-phone">شماره موبایل <span class="ps-required">*</span></label>
						<input type="tel" id="ps-billing-phone" class="ps-input" dir="ltr" placeholder="۰۹۱۲XXXXXXX" value="<?php echo esc_attr( $customer ? $customer->get_billing_phone() : '' ); ?>">
					</div>
					<div class="ps-form-group">
						<label for="ps-billing-email">ایمیل</label>
						<input type="email" id="ps-billing-email" class="ps-input" dir="ltr" placeholder="example@email.com" value="<?php echo esc_attr( $customer ? $customer->get_billing_email() : ( $user->ID ? $user->user_email : '' ) ); ?>">
					</div>
				</div>
			</div>

			<div class="ps-card" id="ps-address-card">
				<h2 class="ps-card-title-icon">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
					آدرس تحویل
				</h2>

				<input type="hidden" id="ps-selected-address-id" value="">

				<p id="ps-address-empty-hint" class="ps-address-empty-hint<?php echo $is_guest ? ' is-hidden' : ''; ?>">آدرس خود را وارد کنید</p>

				<div id="ps-saved-addresses" class="ps-address-radio-list"></div>

				<div id="ps-address-form" class="ps-address-form<?php echo $is_guest ? '' : ' is-hidden'; ?>">
					<div class="ps-form-group">
						<label for="ps-billing-label">عنوان آدرس</label>
						<input type="text" id="ps-billing-label" class="ps-input" placeholder="مثلاً: خانه، محل کار" value="خانه">
					</div>
					<div class="ps-form-group">
						<label for="ps-billing-state">استان <span class="ps-required">*</span></label>
						<select id="ps-billing-state" class="ps-input">
							<option value="">انتخاب استان</option>
							<?php foreach ( $provinces as $code => $name ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $customer ? PanelShop_Checkout_Handler::normalize_state_code( $customer->get_billing_state() ) : '', $code ); ?>><?php echo esc_html( $name ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="ps-form-row">
						<div class="ps-form-group">
							<label for="ps-billing-city">شهر <span class="ps-required">*</span></label>
							<input type="text" id="ps-billing-city" class="ps-input" placeholder="نام شهر" value="<?php echo esc_attr( $customer ? $customer->get_billing_city() : '' ); ?>">
						</div>
						<?php
						PanelShop_Frontend::load_template(
							'partials/postcode-field',
							array(
								'input_id' => 'ps-billing-postcode',
								'value'    => $customer ? $customer->get_billing_postcode() : '',
							)
						);
						?>
					</div>
					<div class="ps-form-group">
						<label for="ps-billing-address">آدرس کامل <span class="ps-required">*</span></label>
						<textarea id="ps-billing-address" class="ps-input ps-textarea" rows="3" placeholder="استان، شهر، خیابان، کوچه، پلاک، واحد"><?php echo esc_textarea( $customer ? $customer->get_billing_address_1() : '' ); ?></textarea>
					</div>
				</div>

				<?php if ( ! $is_guest ) : ?>
				<button type="button" class="ps-add-address-btn" id="ps-checkout-add-address-btn">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
					افزودن آدرس جدید
				</button>
				<?php endif; ?>
			</div>

			<div class="ps-card">
				<div class="ps-form-group" style="margin-bottom:0">
					<label class="ps-notes-label" for="ps-order-notes">یادداشت سفارش (اختیاری)</label>
					<textarea id="ps-order-notes" class="ps-input ps-textarea" rows="3" placeholder="در صورت نیاز، توضیحات خود را بنویسید..."></textarea>
				</div>
			</div>

			<div class="ps-checkout-footer-nav ps-checkout-footer-nav--end">
				<button type="button" class="ps-btn ps-btn-primary" id="ps-step1-next">
					<span class="ps-btn-text">ادامه</span>
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
				</button>
			</div>
		</div>

		<div class="ps-checkout-sidebar">
			<?php PanelShop_Frontend::load_template( 'checkout/partials/order-summary' ); ?>
		</div>
	</div>
</div>

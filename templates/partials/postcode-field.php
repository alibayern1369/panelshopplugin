<?php
/**
 * Postcode field with hint (shared).
 *
 * @package PanelShop
 * @var string $input_id Input element ID.
 * @var string $value    Optional value.
 */

defined( 'ABSPATH' ) || exit;

$input_id = $input_id ?? 'ps-postcode';
$value    = $value ?? '';
?>
<div class="ps-form-group ps-postcode-group">
	<label for="<?php echo esc_attr( $input_id ); ?>">
		کد پستی <span class="ps-required">*</span>
		<span class="ps-field-hint-inline">(۱۰ رقم — بدون کد پستی: <span dir="ltr">1111111111</span>)</span>
	</label>
	<input
		type="text"
		id="<?php echo esc_attr( $input_id ); ?>"
		class="ps-input ps-postcode-input"
		dir="ltr"
		inputmode="numeric"
		maxlength="10"
		placeholder="۱۲۳۴۵۶۷۸۹۰"
		required
		value="<?php echo esc_attr( $value ); ?>"
	>
</div>

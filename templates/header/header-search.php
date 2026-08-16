<?php
/**
 * Expandable header search template.
 *
 * @package PanelShop
 *
 * @var string $icon_markup
 * @var string $placeholder
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="panelshop-header-search ps-header-search" dir="rtl">
	<div class="ps-header-search-inner">
		<button type="button" class="ps-header-search-trigger" aria-label="جستجو" aria-expanded="false">
			<span class="ps-header-search-icon" aria-hidden="true">
				<?php echo $icon_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</span>
		</button>
		<div class="ps-header-search-field-wrap" hidden>
			<input
				type="text"
				inputmode="search"
				class="ps-header-search-input"
				placeholder="<?php echo esc_attr( $placeholder ); ?>"
				autocomplete="off"
				autocapitalize="off"
				spellcheck="false"
				aria-label="<?php echo esc_attr( $placeholder ); ?>"
			>
			<button type="button" class="ps-header-search-close" aria-label="بستن جستجو" hidden>
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
			</button>
		</div>
	</div>
	<div class="ps-header-search-results" hidden role="listbox" aria-label="نتایج جستجو"></div>
</div>

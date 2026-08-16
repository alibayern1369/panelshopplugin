<?php
/**
 * Mobile full-width product search (drawer / side menu).
 *
 * @package PanelShop
 *
 * @var string $placeholder
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="panelshop-mobile-search ps-mobile-search" dir="rtl">
	<div class="ps-mobile-search-bar">
		<span class="ps-mobile-search-icon" aria-hidden="true">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
		</span>
		<div class="ps-mobile-search-input-wrap">
			<input
				type="text"
				inputmode="search"
				class="ps-mobile-search-input"
				placeholder="<?php echo esc_attr( $placeholder ); ?>"
				autocomplete="off"
				autocapitalize="off"
				spellcheck="false"
				enterkeyhint="search"
				aria-label="<?php echo esc_attr( $placeholder ); ?>"
			>
		</div>
		<button type="button" class="ps-mobile-search-clear" aria-label="پاک کردن" hidden>
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
		</button>
	</div>
	<div class="ps-mobile-search-results" hidden role="listbox" aria-label="نتایج جستجو"></div>
</div>

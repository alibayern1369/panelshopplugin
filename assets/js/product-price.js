/**
 * PanelShop — standalone product price widget updates.
 */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.panelshop-product-price-wrap').forEach(initPriceWrap);
});

function formatPriceNumber(amount) {
  return PanelShop.formatNumber(amount);
}

function formatPercent(value) {
  return PanelShop.formatPercent(value);
}

function getCurrencyLabel(groupId) {
  return PanelShop.getProductContext(groupId)?.currencyLabel || PanelShop.getCurrencyLabel();
}

function ensureCurrencyUnit(mainRow, groupId) {
  if (!mainRow || mainRow.querySelector('.ps-currency-unit, .ps-toman-label')) return;

  const html = PanelShop.getCurrencyHtml();
  if (html) {
    const wrap = document.createElement('span');
    wrap.className = 'ps-currency-unit ps-toman-label ps-currency-unit--svg';
    wrap.setAttribute('aria-label', getCurrencyLabel(groupId));
    wrap.innerHTML = html;
    mainRow.appendChild(wrap);
    return;
  }

  const label = document.createElement('span');
  label.className = 'ps-currency-unit ps-toman-label ps-currency-unit--text';
  label.textContent = getCurrencyLabel(groupId);
  mainRow.appendChild(label);
}

function updatePriceDisplays(scope, price, groupId) {
  const resolved = PanelShop.resolveProductPrice(price, groupId);
  if (!resolved) return;
  const onSale = Boolean(resolved.on_sale) && Number(resolved.regular) > Number(resolved.sale);
  const display = PanelShop.getPriceDisplayAmount(price, groupId);

  scope.querySelectorAll('.ps-product-price').forEach((block) => {
    block.dataset.onSale = onSale ? '1' : '0';

    let metaRow = block.querySelector('.ps-price-row--meta');
    if (!metaRow) {
      metaRow = document.createElement('div');
      metaRow.className = 'ps-price-row ps-price-row--meta';
      metaRow.innerHTML =
        '<span class="ps-price-regular"></span><span class="ps-price-discount-badge"></span>';
      const mainRow = block.querySelector('.ps-price-row--main');
      block.insertBefore(metaRow, mainRow || block.firstChild);
    }

    const regularEl = block.querySelector('.ps-price-regular');
    const badgeEl = block.querySelector('.ps-price-discount-badge');
    const finalEl = block.querySelector('.ps-price-final');
    const mainRow = block.querySelector('.ps-price-row--main');

    if (onSale) {
      metaRow.classList.remove('is-placeholder');
      metaRow.removeAttribute('aria-hidden');
      if (regularEl) regularEl.textContent = formatPriceNumber(resolved.regular);
      if (badgeEl) badgeEl.textContent = formatPercent(resolved.discount);
    } else {
      metaRow.classList.add('is-placeholder');
      metaRow.setAttribute('aria-hidden', 'true');
      if (regularEl) regularEl.textContent = formatPriceNumber(0);
      if (badgeEl) badgeEl.textContent = '۰٪';
    }

    if (finalEl) finalEl.textContent = formatPriceNumber(display);
    ensureCurrencyUnit(mainRow, groupId);
  });
}

function initPriceWrap(wrap) {
  const groupId = wrap.dataset.psProductGroup || '';
  const initial = PanelShop.resolveProductPrice(null, groupId);
  if (initial) {
    updatePriceDisplays(wrap, initial, groupId);
  }

  document.addEventListener('panelshop:variation-change', (e) => {
    if (String(e.detail?.productGroup) !== String(groupId)) return;
    updatePriceDisplays(wrap, e.detail.price, groupId);
  });
}

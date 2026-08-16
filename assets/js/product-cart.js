/**
 * PanelShop product purchase box + AJAX cart.
 */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.panelshop-product-cart').forEach(initProductCart);
  document.querySelectorAll('.ps-purchase-root').forEach(initPurchaseRoot);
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

function syncMobileBarVars(sourceRoot, mobileBar) {
  if (!sourceRoot || !mobileBar) return;
  const styles = getComputedStyle(sourceRoot);
  for (let i = 0; i < styles.length; i += 1) {
    const name = styles[i];
    if (!name.startsWith('--ps-')) continue;
    const value = styles.getPropertyValue(name).trim();
    if (value) {
      mobileBar.style.setProperty(name, value);
    }
  }
  const rootFont = getComputedStyle(document.documentElement).getPropertyValue('--ps-font').trim();
  if (rootFont) {
    mobileBar.style.setProperty('--ps-font', rootFont);
  }
}

function getPurchaseTexts(root) {
  if (!root) {
    return {
      add: 'افزودن به سبد خرید',
      variable: 'انتخاب گزینه محصول',
      checkout: 'تسویه حساب',
      outOfStock: 'ناموجود',
      mobileAdd: 'افزودن به سبد',
      mobileVariable: 'انتخاب گزینه',
    };
  }
  return {
    add: root.dataset.psTextAdd || 'افزودن به سبد خرید',
    variable: root.dataset.psTextVariable || 'انتخاب گزینه محصول',
    checkout: root.dataset.psTextCheckout || 'تسویه حساب',
    outOfStock: root.dataset.psTextOutOfStock || 'ناموجود',
    mobileAdd: root.dataset.psTextMobileAdd || root.dataset.psTextAdd || 'افزودن به سبد',
    mobileVariable: root.dataset.psTextMobileVariable || root.dataset.psTextVariable || 'انتخاب گزینه',
  };
}

function findMobileBar(groupId) {
  if (!groupId) return null;
  return document.querySelector(
    `.ps-mobile-purchase-bar[data-ps-product-group="${CSS.escape(String(groupId))}"]`
  );
}

function setPurchaseBusy(root, busy) {
  const box = root?.querySelector('.ps-purchase-box');
  if (box) {
    box.classList.toggle('is-busy', busy);
    const overlay = box.querySelector('.ps-purchase-busy');
    if (overlay) overlay.hidden = !busy;
  }
}

function updatePriceDisplays(scopes, price, groupId) {
  const resolved = PanelShop.resolveProductPrice(price, groupId);
  if (!resolved) return;
  const onSale = Boolean(resolved.on_sale) && Number(resolved.regular) > Number(resolved.sale);
  const display = PanelShop.getPriceDisplayAmount(price, groupId);
  const roots = Array.isArray(scopes) ? scopes : [scopes];

  roots.filter(Boolean).forEach((scope) => {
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
  });
}

function updateLowStock(scopes, stockQty, threshold) {
  const roots = Array.isArray(scopes) ? scopes : [scopes];
  const show =
    stockQty !== null &&
    stockQty !== undefined &&
    !Number.isNaN(stockQty) &&
    stockQty > 0 &&
    stockQty < threshold;

  roots.filter(Boolean).forEach((scope) => {
    scope.querySelectorAll('.ps-mobile-low-stock').forEach((el) => {
      el.hidden = !show;
      const text = el.querySelector('.ps-mobile-low-stock-text');
      if (text && show) {
        text.textContent = `تنها ${formatPriceNumber(stockQty)} عدد در انبار باقی مانده`;
      }
    });
  });
}

function setBlockVisible(el, visible) {
  if (!el) return;
  if (visible) {
    el.hidden = false;
    el.removeAttribute('hidden');
    el.style.removeProperty('display');
  } else {
    el.hidden = true;
  }
}

function initPurchaseRoot(root) {
  const groupId = root.dataset.psProductGroup;
  const threshold = parseInt(PanelShop.getProductContext(groupId)?.lowStockThreshold || '5', 10);
  const mobileBar = root.querySelector('.ps-mobile-purchase-bar');
  const cartRoot = root.querySelector('.panelshop-product-cart');
  const isVariable = cartRoot?.dataset.variable === '1';
  const mobileAdd = mobileBar?.querySelector('.ps-product-mobile-add');

  function updateAllPrices(price) {
    const resolved = PanelShop.resolveProductPrice(price, groupId);
    if (!resolved || !groupId) return;

    document
      .querySelectorAll(`[data-ps-product-group="${CSS.escape(String(groupId))}"]`)
      .forEach((scope) => updatePriceDisplays(scope, resolved, groupId));
  }

  function updateAllLowStock(stockQty) {
    if (!groupId) return;

    document
      .querySelectorAll(`[data-ps-product-group="${CSS.escape(String(groupId))}"]`)
      .forEach((scope) => updateLowStock(scope, stockQty, threshold));
  }

  /** Move sticky bar to body so Elementor transform does not break position:fixed. */
  function mountMobileBarToBody() {
    if (!mobileBar) return;

    const isMobile = window.matchMedia('(max-width: 768px)').matches;

    if (isMobile) {
      if (mobileBar.parentElement !== document.body) {
        document.body.appendChild(mobileBar);
      }
      syncMobileBarVars(root, mobileBar);
      mobileBar.setAttribute('dir', 'rtl');
      mobileBar.hidden = false;
      mobileBar.removeAttribute('hidden');
      mobileBar.style.removeProperty('display');
      document.body.classList.add('ps-has-mobile-purchase');
      return;
    }

    mobileBar.hidden = true;
    document.body.classList.remove('ps-has-mobile-purchase');
  }

  function updateMobileBarVisibility() {
    mountMobileBarToBody();
  }

  updateMobileBarVisibility();
  window.addEventListener('resize', updateMobileBarVisibility);

  root._psUpdateMobileBar = updateMobileBarVisibility;

  const texts = getPurchaseTexts(root);

  document.addEventListener('panelshop:variation-change', (e) => {
    if (String(e.detail?.productGroup) !== String(groupId)) return;

    const { variationId, price, inStock, stockQty } = e.detail;

    if (cartRoot && variationId) {
      cartRoot.dataset.productId = String(variationId);
    }

    updateAllPrices(price);
    updateAllLowStock(stockQty ?? null);

    const addLabel = cartRoot?.querySelector('.ps-product-add-label');
    const mobileLabel = mobileBar?.querySelector('.ps-mobile-add-label');

    if (variationId) {
      mobileBar?.querySelector('.ps-mobile-purchase-row')?.classList.add('is-variation-ready');
      if (inStock) {
        cartRoot?._psSetForceDisabled?.(false);
        if (addLabel) addLabel.textContent = texts.add;
        if (mobileLabel) mobileLabel.textContent = texts.mobileAdd;
      } else {
        cartRoot?._psSetForceDisabled?.(true);
        if (addLabel) addLabel.textContent = texts.outOfStock;
        if (mobileLabel) mobileLabel.textContent = texts.outOfStock;
      }
    } else {
      cartRoot?._psSetForceDisabled?.(true);
      if (addLabel) addLabel.textContent = texts.variable;
      if (mobileLabel) mobileLabel.textContent = texts.mobileVariable;
      mobileBar?.querySelector('.ps-mobile-purchase-row')?.classList.remove('is-variation-ready');
    }

    updateMobileBarVisibility();

    if (variationId && typeof cartRoot?._psCheckProduct === 'function') {
      cartRoot._psCheckProduct();
    }
  });

  const mobileRow = mobileBar?.querySelector('.ps-mobile-purchase-row');
  if (mobileRow && !mobileRow.classList.contains('is-in-cart')) {
    mobileRow.classList.add('is-add-mode');
  }

  const initialPrice = PanelShop.resolveProductPrice(null, groupId);
  if (initialPrice) {
    updateAllPrices(initialPrice);
    updateAllLowStock(initialPrice.stock_qty ?? null);
  }

  if (!isVariable && mobileAdd && cartRoot?.dataset.productId) {
    const outOfStock = cartRoot.querySelector('.ps-product-out-of-stock');
    if (!outOfStock) mobileAdd.disabled = false;
    mobileBar?.querySelector('.ps-mobile-purchase-row')?.classList.add('is-variation-ready');
    updateMobileBarVisibility();
  }

  if (mobileAdd && cartRoot) {
    mobileAdd.addEventListener('click', (e) => {
      e.preventDefault();
      if (mobileAdd.disabled || mobileAdd.classList.contains('is-loading')) return;
      if (typeof cartRoot._psAddProduct === 'function') {
        cartRoot._psAddProduct();
      }
    });
  }

  mobileBar?.querySelector('.ps-mobile-qty-plus')?.addEventListener('click', (e) => {
    e.preventDefault();
    if (typeof cartRoot?._psAddProduct === 'function') cartRoot._psAddProduct();
  });

  mobileBar?.querySelector('.ps-mobile-qty-minus')?.addEventListener('click', (e) => {
    e.preventDefault();
    if (typeof cartRoot?._psRemoveProduct === 'function') cartRoot._psRemoveProduct();
  });
}

function initProductCart(root) {
  const defaultEl = root.querySelector('.ps-product-cart-default');
  const activeEl = root.querySelector('.ps-product-cart-active');
  const qtyEl = root.querySelector('.ps-product-qty-value');
  const messageEl = root.querySelector('.ps-product-cart-message');
  const checkoutLink = root.querySelector('.ps-product-checkout-link');
  const addBtn = root.querySelector('.ps-product-add-btn');
  const minusBtn = root.querySelector('.ps-product-qty-minus');
  const plusBtn = root.querySelector('.ps-product-qty-plus');
  const isVariable = root.dataset.variable === '1';
  const purchaseRoot = root.closest('.ps-purchase-root');
  const groupId = purchaseRoot?.dataset.psProductGroup || root.dataset.psProductGroup || '';
  const texts = getPurchaseTexts(purchaseRoot);
  const mobileBar = findMobileBar(groupId) || purchaseRoot?.querySelector('.ps-mobile-purchase-bar');
  const mobileDefault = mobileBar?.querySelector('.ps-mobile-cart-default');
  const mobileActive = mobileBar?.querySelector('.ps-mobile-cart-active');
  const mobileQtyEl = mobileBar?.querySelector('.ps-mobile-qty-value');
  const mobileCheckout = mobileBar?.querySelector('.ps-mobile-checkout-link');
  const mobileAdd = mobileBar?.querySelector('.ps-product-mobile-add');
  const mobileMessageEl = mobileBar?.querySelector('.ps-mobile-cart-message');
  let forceDisabled = Boolean(addBtn?.disabled);

  function setForceDisabled(disabled) {
    forceDisabled = disabled;
    if (addBtn && !root.classList.contains('is-loading')) {
      addBtn.disabled = disabled;
    }
    if (mobileAdd && !mobileAdd.classList.contains('is-loading')) {
      mobileAdd.disabled = disabled;
    }
  }

  function getProductId() {
    return parseInt(root.dataset.productId || '0', 10);
  }

  function setCheckoutUrl(url) {
    if (checkoutLink && url) {
      checkoutLink.href = url;
      root.dataset.checkoutUrl = url;
    }
    if (mobileCheckout && url) {
      mobileCheckout.href = url;
    }
  }

  function showMessage(text, type = 'success') {
    const targets = [messageEl, mobileMessageEl].filter(Boolean);
    if (!targets.length) return;
    targets.forEach((el) => {
      el.textContent = text;
      el.className = el.classList.contains('ps-mobile-cart-message')
        ? 'ps-mobile-cart-message ' + type
        : 'ps-product-cart-message ' + type;
      el.hidden = false;
      clearTimeout(el._timer);
      el._timer = setTimeout(() => {
        el.hidden = true;
      }, 3500);
    });
  }

  function setLoading(loading) {
    root.classList.toggle('is-loading', loading);
    if (addBtn) addBtn.disabled = loading || forceDisabled;
    if (minusBtn) minusBtn.disabled = loading;
    if (plusBtn) plusBtn.disabled = loading;
    if (mobileAdd) {
      mobileAdd.classList.toggle('is-loading', loading);
      mobileAdd.disabled = loading || forceDisabled;
    }
    if (mobileBar) {
      mobileBar.querySelectorAll('.ps-mobile-qty-minus, .ps-mobile-qty-plus').forEach((btn) => {
        btn.disabled = loading;
      });
    }
  }

  function updateUI(quantity, checkoutUrl) {
    const qty = parseInt(quantity || 0, 10);
    if (qtyEl) qtyEl.textContent = PanelShop.formatNumber(qty);
    if (mobileQtyEl) mobileQtyEl.textContent = PanelShop.formatNumber(qty);
    if (checkoutUrl) setCheckoutUrl(checkoutUrl);

    const mobileLabel = mobileBar?.querySelector('.ps-mobile-add-label');
    const inCart = qty > 0;

    setBlockVisible(defaultEl, !inCart);
    setBlockVisible(activeEl, inCart);
    setBlockVisible(mobileDefault, !inCart);
    setBlockVisible(mobileActive, inCart);

    const mobileRow = mobileBar?.querySelector('.ps-mobile-purchase-row');
    if (mobileRow) {
      mobileRow.classList.toggle('is-in-cart', inCart);
      mobileRow.classList.toggle('is-add-mode', !inCart);
    }

    purchaseRoot?._psUpdateMobileBar?.();

    if (!inCart && mobileLabel && !isVariable) {
      mobileLabel.textContent = texts.mobileAdd;
    }
  }

  async function checkProduct() {
    const productId = getProductId();
    if (!productId) return;
    try {
      const data = await PanelShop.ajax('panelshop_product_check', { product_id: productId });
      updateUI(data.quantity, data.checkout_url);
    } catch (e) {
      // silent
    }
  }

  async function addProduct() {
    const productId = getProductId();
    if (!productId) {
      showMessage('محصول یافت نشد', 'error');
      return;
    }
    if (forceDisabled) {
      showMessage('لطفاً گزینه محصول را انتخاب کنید', 'error');
      return;
    }
    setLoading(true);
    try {
      const data = await PanelShop.ajax('panelshop_product_add', { product_id: productId });
      updateUI(data.quantity, data.checkout_url);
      showMessage(data.message || 'محصول به سبد خرید اضافه شد', 'success');
      if (typeof PanelShop.notifyCartUpdated === 'function') {
        PanelShop.notifyCartUpdated();
      } else {
        document.dispatchEvent(new CustomEvent('panelshop:cart-updated'));
      }
    } catch (e) {
      showMessage(e.message || 'خطا در افزودن به سبد', 'error');
    } finally {
      setLoading(false);
    }
  }

  async function removeProduct() {
    const productId = getProductId();
    if (!productId) return;
    setLoading(true);
    try {
      const data = await PanelShop.ajax('panelshop_product_remove', { product_id: productId });
      updateUI(data.quantity, data.checkout_url);
      if (data.message) showMessage(data.message, 'success');
      if (typeof PanelShop.notifyCartUpdated === 'function') {
        PanelShop.notifyCartUpdated();
      } else {
        document.dispatchEvent(new CustomEvent('panelshop:cart-updated'));
      }
    } catch (e) {
      showMessage(e.message || 'خطا در بروزرسانی سبد', 'error');
    } finally {
      setLoading(false);
    }
  }

  root._psAddProduct = addProduct;
  root._psCheckProduct = checkProduct;
  root._psSetForceDisabled = setForceDisabled;
  root._psRemoveProduct = removeProduct;

  addBtn?.addEventListener('click', (e) => {
    e.preventDefault();
    addProduct();
  });
  plusBtn?.addEventListener('click', (e) => {
    e.preventDefault();
    addProduct();
  });
  minusBtn?.addEventListener('click', (e) => {
    e.preventDefault();
    removeProduct();
  });

  if (isVariable) {
    setForceDisabled(true);
    if (addBtn) addBtn.disabled = true;
    if (mobileAdd) mobileAdd.disabled = true;
  } else {
    checkProduct();
  }
}

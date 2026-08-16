/**
 * PanelShop Checkout Flow
 */
document.addEventListener('DOMContentLoaded', () => {
  const checkout = document.getElementById('panelshop-checkout');
  if (!checkout) return;

  PanelShop.bindPostcodeInputs(checkout);

  let cartData = null;
  let selectedShipping = null;
  let selectedPayment = null;
  let selectedAddressId = null;
  let isNewAddressMode = false;
  let addresses = [];

  const SUMMARY_SUFFIXES = ['', '-2', '-3'];
  const isLoggedIn = !!(window.panelshopData?.isLoggedIn || window.panelshopCheckout?.isLoggedIn);
  const Addr = () => PanelShop.Addresses;

  function normalizeStateCode(state) {
    return Addr().normalizeState(state);
  }

  function provinceName(code) {
    return Addr().provinceName(code);
  }

  function getCurrentStep() {
    for (const [n, el] of Object.entries(stepEls)) {
      if (el && el.style.display !== 'none') return parseInt(n, 10);
    }
    return 1;
  }

  async function requestWithFallback(ajaxAction, ajaxPayload, apiMethod, apiEndpoint, apiData) {
    try {
      return await PanelShop.ajax(ajaxAction, ajaxPayload);
    } catch (ajaxErr) {
      try {
        return await PanelShop.api(apiMethod, apiEndpoint, apiData);
      } catch (apiErr) {
        throw ajaxErr;
      }
    }
  }

  async function updateCartItem(key, qty) {
    return requestWithFallback(
      'panelshop_checkout_update_cart',
      { cart_item_key: key, quantity: qty },
      'POST',
      'checkout/update-cart',
      { cart_item_key: key, quantity: qty }
    );
  }

  async function applyCouponCode(code) {
    return requestWithFallback(
      'panelshop_checkout_apply_coupon',
      { code },
      'POST',
      'checkout/apply-coupon',
      { code }
    );
  }

  const stepEls = {
    1: document.getElementById('ps-checkout-step-1'),
    2: document.getElementById('ps-checkout-step-2'),
    3: document.getElementById('ps-checkout-step-3'),
  };

  function provincesMap() {
    return cartData?.provinces || (typeof panelshopCheckout !== 'undefined' ? panelshopCheckout.provinces : {}) || {};
  }

  function setButtonLoading(btn, loading) {
    if (!btn) return;
    btn.disabled = loading;
    btn.classList.toggle('is-loading', loading);
  }

  function showError(msg) {
    const el = document.getElementById('ps-checkout-error');
    if (el) {
      el.textContent = msg;
      el.style.display = 'block';
      el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      setTimeout(() => { el.style.display = 'none'; }, 6000);
    } else {
      alert(msg);
    }
  }

  function redirectToAuth(authUrl, returnUrl) {
    const target = returnUrl || window.location.href;
    const base = authUrl || panelshopData?.dashboardUrl || '/';
    try {
      const url = new URL(base, window.location.origin);
      if ( ! url.searchParams.get('redirect_to') ) {
        url.searchParams.set('redirect_to', target);
      }
      if ( ! url.searchParams.get('panelshop_auth_intent') && /checkout-panelshop|panelshop_checkout|checkout/i.test(target) ) {
        url.searchParams.set('panelshop_auth_intent', 'checkout');
      }
      window.location.href = url.toString();
    } catch (e) {
      window.location.href = base.includes('redirect_to=')
        ? base
        : `${base}${base.includes('?') ? '&' : '?'}redirect_to=${encodeURIComponent(target)}`;
    }
  }

  function showStep(step) {
    Object.entries(stepEls).forEach(([n, el]) => {
      if (el) el.style.display = parseInt(n, 10) === step ? 'block' : 'none';
    });

    document.querySelectorAll('.ps-progress-step').forEach((el) => {
      const s = parseInt(el.dataset.step, 10);
      el.classList.remove('active', 'done');
      if (s === step) el.classList.add('active');
      if (s < step) el.classList.add('done');
    });

    document.querySelectorAll('.ps-progress-connector').forEach((el) => {
      const after = parseInt(el.dataset.after, 10);
      el.classList.toggle('done', after < step);
    });

    window.scrollTo({ top: 0, behavior: 'smooth' });

    if (step === 2) {
      const methods = cartData?.shipping_methods || [];
      if (!selectedShipping && methods.length) {
        selectedShipping = methods[0];
      }
      renderShippingMethods();
      updateTotals();
    }
  }

  async function saveCheckoutStep(step, data) {
    return PanelShop.ajax('panelshop_checkout_save_step', { step, data });
  }

  async function fetchCart() {
    try {
      return await PanelShop.ajax('panelshop_checkout_cart', {});
    } catch (e) {
      return PanelShop.api('GET', 'checkout/cart');
    }
  }

  function formatShippingPrice(price) {
    const amount = parseFloat(price || 0);
    if (amount <= 0) return 'رایگان';
    return PanelShop.formatPriceHtml(amount);
  }

  function showSummaryLoading() {
    const loadingHtml = '<p class="ps-loading">در حال بارگذاری سبد خرید...</p>';
    SUMMARY_SUFFIXES.forEach((suffix) => {
      const itemsEl = document.getElementById(`ps-summary-items${suffix}`);
      if (itemsEl) itemsEl.innerHTML = loadingHtml;
    });
  }

  function isAddressFormHidden() {
    return document.getElementById('ps-address-form')?.classList.contains('is-hidden');
  }

  function getSelectedAddress() {
    if (!selectedAddressId || !addresses.length) return null;
    return addresses.find((a) => String(a.id) === String(selectedAddressId)) || null;
  }

  function getStep1Data() {
    const base = {
      first_name: document.getElementById('ps-billing-first-name')?.value.trim(),
      last_name: document.getElementById('ps-billing-last-name')?.value.trim(),
      phone: document.getElementById('ps-billing-phone')?.value.trim(),
      email: document.getElementById('ps-billing-email')?.value.trim(),
      order_notes: document.getElementById('ps-order-notes')?.value.trim(),
      save_as_new: false,
    };

    if (isLoggedIn) {
      const selected = getSelectedAddress();
      if (!selected) {
        return {
          ...base,
          label: '',
          state: '',
          city: '',
          address_1: '',
          postcode: '',
          address_id: '',
        };
      }

      return {
        ...base,
        label: selected.label || 'خانه',
        state: normalizeStateCode(selected.state || ''),
        city: selected.city || '',
        address_1: selected.address_1 || '',
        postcode: selected.postcode || '',
        address_id: String(selected.id),
      };
    }

    const stateEl = document.getElementById('ps-billing-state');
    let state = normalizeStateCode(stateEl?.value || '');
    if (stateEl && state) stateEl.value = state;

    return {
      ...base,
      label: document.getElementById('ps-billing-label')?.value.trim() || 'خانه',
      state,
      city: document.getElementById('ps-billing-city')?.value.trim() || '',
      address_1: document.getElementById('ps-billing-address')?.value.trim() || '',
      postcode: document.getElementById('ps-billing-postcode')?.value.trim() || '',
      address_id: '',
    };
  }

  function validateStep1() {
    const d = getStep1Data();
    if (!d.first_name || !d.last_name) return 'لطفاً نام و نام خانوادگی را وارد کنید';
    if (!d.phone || d.phone.replace(/\D/g, '').length < 10) return 'شماره موبایل نامعتبر است';

    if (isLoggedIn) {
      if (!selectedAddressId || !getSelectedAddress()) {
        return 'لطفاً یک آدرس انتخاب کنید یا با دکمه «افزودن آدرس جدید» آدرس خود را ثبت کنید';
      }
    }

    if (!d.state) return 'لطفاً استان را انتخاب کنید';
    if (!d.city) return 'لطفاً شهر را وارد کنید';
    if (!d.address_1) return 'لطفاً آدرس را وارد کنید';
    const postcodeErr = PanelShop.validatePostcode(d.postcode);
    if (postcodeErr) return postcodeErr;
    return null;
  }

  function fillAddressForm(addr) {
    const state = normalizeStateCode(addr.state || '');
    const map = {
      'ps-billing-first-name': addr.first_name,
      'ps-billing-last-name': addr.last_name,
      'ps-billing-phone': addr.phone,
      'ps-billing-state': state,
      'ps-billing-city': addr.city,
      'ps-billing-address': addr.address_1,
      'ps-billing-postcode': addr.postcode,
      'ps-billing-label': addr.label,
      'ps-selected-address-id': addr.id != null ? String(addr.id) : '',
    };
    Object.entries(map).forEach(([id, val]) => {
      const el = document.getElementById(id);
      if (el && val !== undefined && val !== null) el.value = val;
    });
    selectedAddressId = addr.id != null ? String(addr.id) : null;
    isNewAddressMode = false;
  }

  function setAddressFormVisible(visible) {
    const form = document.getElementById('ps-address-form');
    if (form) form.classList.toggle('is-hidden', !visible);
  }

  function renderSavedAddresses() {
    const container = document.getElementById('ps-saved-addresses');
    const hint = document.getElementById('ps-address-empty-hint');
    if (!container) return;

    addresses = cartData?.addresses || [];

    if (isLoggedIn) {
      setAddressFormVisible(false);
      isNewAddressMode = false;

      if (!addresses.length) {
        container.innerHTML = '';
        selectedAddressId = null;
        if (hint) hint.classList.remove('is-hidden');
        return;
      }

      if (hint) hint.classList.add('is-hidden');

      if (!selectedAddressId || !addresses.find((a) => String(a.id) === String(selectedAddressId))) {
        selectedAddressId = String(addresses[0].id);
      }

      const selected = getSelectedAddress();
      if (selected) fillAddressForm(selected);

      container.innerHTML = addresses.map((addr) => {
        const id = String(addr.id);
        const selected = id === String(selectedAddressId);
        const label = addr.label || 'آدرس';
        const addrLine = `${provinceName(addr.state)}، ${addr.city}، ${addr.address_1}`;
        const meta = `کد پستی: ${addr.postcode || '—'} | تلفن: ${addr.phone || '—'}`;

        return `
        <div class="ps-address-radio-card${selected ? ' selected' : ''}" data-id="${id}">
          <label class="ps-address-radio-label">
            <input type="radio" name="ps-saved-address" class="ps-radio-input" value="${id}"${selected ? ' checked' : ''}>
            <div class="ps-address-radio-body">
              <div class="ps-address-radio-head">
                <strong>${label}</strong>
              </div>
              <p class="ps-address-text">${addrLine}</p>
              <p class="ps-address-meta">${meta}</p>
            </div>
          </label>
          <div class="ps-address-card-actions">
            <button type="button" class="ps-icon-btn ps-edit-address-btn" data-id="${id}" aria-label="ویرایش">${Addr().ICON_EDIT}</button>
            <button type="button" class="ps-icon-btn ps-icon-btn-danger ps-delete-address-btn" data-id="${id}" aria-label="حذف">${Addr().ICON_DELETE}</button>
          </div>
        </div>
      `;
      }).join('');

      container.querySelectorAll('.ps-address-radio-card').forEach((card) => {
        const radio = card.querySelector('input[type="radio"]');
        const selectCard = () => {
          const addr = addresses.find((a) => String(a.id) === card.dataset.id);
          if (!addr) return;
          container.querySelectorAll('.ps-address-radio-card').forEach((c) => {
            c.classList.remove('selected');
            const r = c.querySelector('input[type="radio"]');
            if (r) r.checked = false;
          });
          card.classList.add('selected');
          if (radio) radio.checked = true;
          fillAddressForm(addr);
        };

        card.querySelector('.ps-address-radio-label')?.addEventListener('click', selectCard);

        card.querySelector('.ps-edit-address-btn')?.addEventListener('click', (e) => {
          e.stopPropagation();
          const addr = addresses.find((a) => String(a.id) === card.dataset.id);
          if (addr) openAddressModal(addr);
        });

        card.querySelector('.ps-delete-address-btn')?.addEventListener('click', async (e) => {
          e.stopPropagation();
          const confirmed = await Addr().confirmDelete();
          if (!confirmed) return;
          try {
            const res = await Addr().remove(card.dataset.id);
            if (String(selectedAddressId) === String(card.dataset.id)) {
              selectedAddressId = null;
            }
            cartData = cartData || {};
            cartData.addresses = Addr().filter(res?.addresses);
            addresses = cartData.addresses;
            renderSavedAddresses();
          } catch (err) {
            showError(err.message);
          }
        });
      });
      return;
    }

    if (hint) hint.classList.add('is-hidden');
    container.innerHTML = '';
    setAddressFormVisible(true);
  }

  async function refreshAddresses() {
    if (!isLoggedIn) return;
    try {
      const data = await Addr().fetch();
      cartData = cartData || {};
      cartData.addresses = Addr().filter(data.addresses);
      addresses = cartData.addresses;
      if (selectedAddressId && !addresses.find((a) => String(a.id) === String(selectedAddressId))) {
        selectedAddressId = addresses[0] ? String(addresses[0].id) : null;
      }
      renderSavedAddresses();
    } catch (err) {
      showError(err.message);
    }
  }

  function openAddressModal(addr = null) {
    const modal = document.getElementById('ps-checkout-address-modal');
    if (!modal) return;

    PanelShop.clearModalError(modal);

    const isEdit = !!addr;
    document.getElementById('ps-checkout-address-modal-title').textContent = isEdit ? 'ویرایش آدرس' : 'افزودن آدرس جدید';
    document.getElementById('ps-checkout-address-id').value = isEdit ? String(addr.id) : '';
    document.getElementById('ps-checkout-addr-label').value = addr?.label || '';
    document.getElementById('ps-checkout-addr-first-name').value = addr?.first_name || document.getElementById('ps-billing-first-name')?.value || '';
    document.getElementById('ps-checkout-addr-last-name').value = addr?.last_name || document.getElementById('ps-billing-last-name')?.value || '';
    document.getElementById('ps-checkout-addr-phone').value = addr?.phone || document.getElementById('ps-billing-phone')?.value || '';
    document.getElementById('ps-checkout-addr-state').value = normalizeStateCode(addr?.state || '');
    document.getElementById('ps-checkout-addr-city').value = addr?.city || '';
    document.getElementById('ps-checkout-addr-address').value = addr?.address_1 || '';
    document.getElementById('ps-checkout-addr-postcode').value = addr?.postcode || '';

    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden', 'false');
    PanelShop.bindPostcodeInputs(modal);
  }

  function closeAddressModal() {
    const modal = document.getElementById('ps-checkout-address-modal');
    if (!modal) return;
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
    const idField = document.getElementById('ps-checkout-address-id');
    if (idField) idField.value = '';
  }

  function getModalAddressData() {
    return {
      label: document.getElementById('ps-checkout-addr-label')?.value.trim(),
      first_name: document.getElementById('ps-checkout-addr-first-name')?.value.trim(),
      last_name: document.getElementById('ps-checkout-addr-last-name')?.value.trim(),
      phone: document.getElementById('ps-checkout-addr-phone')?.value.trim(),
      state: normalizeStateCode(document.getElementById('ps-checkout-addr-state')?.value || ''),
      city: document.getElementById('ps-checkout-addr-city')?.value.trim(),
      address_1: document.getElementById('ps-checkout-addr-address')?.value.trim(),
      postcode: document.getElementById('ps-checkout-addr-postcode')?.value.trim(),
    };
  }

  function renderSummary() {
    if (!cartData || cartData.empty) {
      const emptyHtml = '<p class="ps-loading">سبد خرید خالی است</p>';
      SUMMARY_SUFFIXES.forEach((suffix) => {
        const itemsEl = document.getElementById(`ps-summary-items${suffix}`);
        if (itemsEl) itemsEl.innerHTML = emptyHtml;
      });
      return;
    }

    const itemCount = (cartData.items || []).reduce((sum, item) => sum + item.quantity, 0);
    const itemsLabel = itemCount ? `جمع محصولات (${itemCount} عدد)` : 'جمع محصولات';

    const html = (cartData.items || []).length
      ? (cartData.items || []).map((item) => {
          const thumb = item.image
            ? `<img class="ps-summary-item-thumb" src="${item.image}" alt="">`
            : (window.PanelShopIcons
              ? PanelShopIcons.thumbPlaceholder('ps-summary-item-thumb')
              : '<div class="ps-summary-item-thumb ps-thumb-placeholder"></div>');
          return `
            <div class="ps-summary-item">
              ${thumb}
              <div class="ps-summary-item-info">
                <strong>${item.name}</strong>
                <span>تعداد: ${PanelShop.formatNumber(item.quantity)}</span>
              </div>
              <span class="ps-summary-item-price">${PanelShop.formatPriceHtml(item.subtotal || item.price * item.quantity)}</span>
            </div>
          `;
        }).join('')
      : '<p class="ps-loading">محصولی در سبد نیست</p>';

    SUMMARY_SUFFIXES.forEach((suffix) => {
      const itemsEl = document.getElementById(`ps-summary-items${suffix}`);
      const labelEl = document.getElementById(`ps-summary-items-label${suffix}`);
      if (itemsEl) itemsEl.innerHTML = html;
      if (labelEl) labelEl.textContent = itemsLabel;
    });

    updateTotals();
  }

  function updateTotals() {
    if (!cartData || cartData.empty) return;

    const step = getCurrentStep();
    const subtotal = parseFloat(cartData.subtotal || 0);
    const discount = parseFloat(cartData.discount_total || 0);
    const tax = parseFloat(cartData.tax_total || 0);

    const shippingCost = (step >= 2 && selectedShipping)
      ? parseFloat(selectedShipping.price ?? 0)
      : parseFloat(cartData.shipping_total || 0);

    let total;
    if (step >= 2 && selectedShipping) {
      total = subtotal - discount + shippingCost + tax;
    } else if (cartData.total != null && !Number.isNaN(parseFloat(cartData.total))) {
      total = parseFloat(cartData.total);
    } else {
      total = subtotal - discount + shippingCost + tax;
    }

    cartData.shipping_total = shippingCost;
    cartData.total = total;

    const subtotalText = PanelShop.formatPriceHtml(subtotal);
    const shippingText = (step >= 2 && selectedShipping) || shippingCost > 0
      ? formatShippingPrice(shippingCost)
      : '—';
    const totalText = PanelShop.formatPriceHtml(total);

    SUMMARY_SUFFIXES.forEach((suffix) => {
      const subEl = document.getElementById(`ps-summary-subtotal${suffix}`);
      const shipEl = document.getElementById(`ps-summary-shipping${suffix}`);
      const totalEl = document.getElementById(`ps-summary-total${suffix}`);
      const discRow = document.getElementById(`ps-summary-discount-row${suffix}`);
      const discEl = document.getElementById(`ps-summary-discount${suffix}`);

      if (subEl) subEl.innerHTML = subtotalText;
      if (shipEl) shipEl.innerHTML = shippingText;
      if (totalEl) totalEl.innerHTML = totalText;

      if (discRow) {
        discRow.style.display = discount > 0 ? 'flex' : 'none';
        if (discEl) discEl.innerHTML = PanelShop.formatPriceHtml(discount);
      }
    });
  }

  function getMethodIconHtml(m) {
    if (window.PanelShopIcons) {
      return PanelShopIcons.methodIconHtml(m);
    }
    return '<span class="ps-method-emoji"></span>';
  }

  function renderCartItems() {
    const container = document.getElementById('ps-cart-items-checkout');
    if (!container || !cartData?.items) return;

    if (!cartData.items.length) {
      container.innerHTML = '<p class="ps-loading">سبد خرید خالی است</p>';
      return;
    }

    container.innerHTML = cartData.items.map((item) => {
      const thumb = item.image
        ? `<img class="ps-cart-item-thumb" src="${item.image}" alt="">`
        : (window.PanelShopIcons
          ? PanelShopIcons.thumbPlaceholder('ps-cart-item-thumb')
          : '<div class="ps-cart-item-thumb ps-thumb-placeholder"></div>');
      const variant = item.variant_text
        ? `<p class="ps-cart-item-variant">${item.variant_text}</p>`
        : '';
      return `
        <div class="ps-cart-item-row" data-key="${item.key}">
          ${thumb}
          <div class="ps-cart-item-details">
            <strong>${item.name}</strong>
            ${variant}
          </div>
          <div class="ps-qty-pill">
            <button type="button" class="ps-qty-btn" data-action="plus" data-key="${item.key}" aria-label="افزایش">+</button>
            <span>${PanelShop.formatNumber(item.quantity)}</span>
            <button type="button" class="ps-qty-btn" data-action="minus" data-key="${item.key}" aria-label="کاهش">−</button>
          </div>
          <span class="ps-cart-item-total">${PanelShop.formatPriceHtml(item.subtotal || item.price * item.quantity)}</span>
        </div>
      `;
    }).join('');

    container.querySelectorAll('.ps-qty-btn').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const key = btn.dataset.key;
        const item = cartData.items.find((i) => i.key === key);
        if (!item) return;
        const qty = btn.dataset.action === 'plus' ? item.quantity + 1 : item.quantity - 1;
        try {
          cartData = await updateCartItem(key, qty);
          selectedShipping = null;
          renderSummary();
          renderCartItems();
          renderShippingMethods();
        } catch (err) {
          showError(err.message);
        }
      });
    });
  }

  function renderShippingMethods(methods) {
    const container = document.getElementById('ps-shipping-methods');
    if (!container) return;

    const list = methods || cartData?.shipping_methods || [];
    if (!list.length) {
      container.innerHTML = '<p class="ps-loading">روش ارسالی یافت نشد. لطفاً در ووکامرس ناحیه ارسال را تنظیم کنید.</p>';
      return;
    }

    if (!selectedShipping && getCurrentStep() >= 2 && list.length) {
      selectedShipping = list[0];
    }

    container.innerHTML = list.map((m) => {
      const price = parseFloat(m.price || 0);
      const priceClass = price <= 0 ? 'ps-method-price is-free' : 'ps-method-price';
      const selected = selectedShipping && String(selectedShipping.id) === String(m.id);
      const iconHtml = getMethodIconHtml(m);
      return `
        <label class="ps-method-option${selected ? ' selected' : ''}" data-id="${m.id}">
          <input type="radio" name="ps-shipping" class="ps-radio-input"${selected ? ' checked' : ''}>
          ${iconHtml}
          <div class="ps-method-body">
            <strong>${m.name}</strong>
            ${m.desc ? `<span>${m.desc}</span>` : ''}
          </div>
          <div class="ps-method-aside">
            <div class="${priceClass}">${formatShippingPrice(price)}</div>
            ${m.time ? `<div class="ps-method-time"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>${m.time}</div>` : ''}
          </div>
        </label>
      `;
    }).join('');

    container.querySelectorAll('.ps-method-option').forEach((card) => {
      card.addEventListener('click', () => {
        container.querySelectorAll('.ps-method-option').forEach((c) => {
          c.classList.remove('selected');
          const radio = c.querySelector('input[type="radio"]');
          if (radio) radio.checked = false;
        });
        card.classList.add('selected');
        const radio = card.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
        selectedShipping = list.find((m) => String(m.id) === card.dataset.id);
        updateTotals();
      });
    });
  }

  function renderPaymentMethods(methods) {
    const container = document.getElementById('ps-payment-methods');
    if (!container) return;

    const list = methods || cartData?.payment_methods || [];
    if (!list.length) {
      container.innerHTML = '<p class="ps-loading">درگاه پرداختی فعال نیست.</p>';
      return;
    }

    if (!selectedPayment) {
      selectedPayment = list[0];
    }

    container.innerHTML = list.map((m) => {
      const selected = selectedPayment && String(selectedPayment.id) === String(m.id);
      const iconHtml = getMethodIconHtml(m);
      return `
        <label class="ps-method-option${selected ? ' selected' : ''}" data-id="${m.id}">
          <input type="radio" name="ps-payment" class="ps-radio-input"${selected ? ' checked' : ''}>
          ${iconHtml}
          <div class="ps-method-body">
            <strong>${m.name}</strong>
            <span>${m.desc || ''}</span>
          </div>
        </label>
      `;
    }).join('');

    container.querySelectorAll('.ps-method-option').forEach((card) => {
      card.addEventListener('click', () => {
        container.querySelectorAll('.ps-method-option').forEach((c) => {
          c.classList.remove('selected');
          const radio = c.querySelector('input[type="radio"]');
          if (radio) radio.checked = false;
        });
        card.classList.add('selected');
        const radio = card.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
        selectedPayment = list.find((m) => String(m.id) === card.dataset.id);
        renderOrderReview();
      });
    });
  }

  function renderOrderReview() {
    const container = document.getElementById('ps-order-review');
    if (!container) return;

    const d = getStep1Data();
    const fullAddress = `${provinceName(d.state)}، ${d.city}، ${d.address_1}`;

    container.innerHTML = `
      <div class="ps-review-grid">
        <div class="ps-review-box">
          <span class="ps-review-label">تحویل‌گیرنده</span>
          <p>${d.first_name} ${d.last_name}</p>
        </div>
        <div class="ps-review-box">
          <span class="ps-review-label">شماره تماس</span>
          <p dir="ltr">${d.phone}</p>
        </div>
        <div class="ps-review-box full-width">
          <span class="ps-review-label">آدرس تحویل</span>
          <p>${fullAddress}</p>
        </div>
        <div class="ps-review-box">
          <span class="ps-review-label">شیوه ارسال</span>
          <p>${selectedShipping?.name || '—'}</p>
        </div>
        <div class="ps-review-box">
          <span class="ps-review-label">روش پرداخت</span>
          <p>${selectedPayment?.name || '—'}</p>
        </div>
      </div>
    `;
  }

  function applyCartData(data) {
    if (!data) return;
    cartData = data;
    renderSavedAddresses();
    renderSummary();
    renderCartItems();
    renderShippingMethods();
    renderPaymentMethods();
  }

  async function loadCart() {
    showSummaryLoading();

    if (panelshopCheckout?.paymentError) {
      showError(panelshopCheckout.paymentError);
    }

    try {
      if (typeof panelshopCheckout !== 'undefined' && panelshopCheckout.initialCart && !panelshopCheckout.initialCart.empty) {
        applyCartData(panelshopCheckout.initialCart);
      }

      const fresh = await fetchCart();

      if (fresh.requires_login && fresh.auth_url) {
        redirectToAuth(fresh.auth_url, window.location.href);
        return;
      }

      if (fresh.empty) {
        cartData = fresh;
        renderSummary();
        return;
      }

      applyCartData(fresh);

      if (isLoggedIn) {
        await refreshAddresses();
      }
    } catch (err) {
      if (!cartData || cartData.empty) {
        showError(err.message || 'خطا در بارگذاری سبد خرید');
      }
    }
  }

  document.getElementById('ps-checkout-add-address-btn')?.addEventListener('click', () => {
    isNewAddressMode = true;
    selectedAddressId = null;
    openAddressModal(null);
  });

  document.querySelectorAll('[data-close-modal]').forEach((el) => {
    el.addEventListener('click', closeAddressModal);
  });

  document.getElementById('ps-checkout-save-address')?.addEventListener('click', async () => {
    if (!isLoggedIn) {
      showError('برای ذخیره آدرس باید وارد حساب کاربری شوید');
      return;
    }

    const data = getModalAddressData();
    const modal = document.getElementById('ps-checkout-address-modal');
    const validationErr = Addr().validate(data);
    if (validationErr) {
      PanelShop.showModalError(modal, validationErr);
      return;
    }
    PanelShop.clearModalError(modal);
    const payload = Addr().normalize(data);

    const btn = document.getElementById('ps-checkout-save-address');
    setButtonLoading(btn, true);

    try {
      const editId = document.getElementById('ps-checkout-address-id')?.value || '';
      const res = await Addr().save(payload, editId || null);
      selectedAddressId = String(editId || res?.address?.id || '');
      isNewAddressMode = false;
      if (selectedAddressId) {
        fillAddressForm({ ...payload, id: selectedAddressId });
      }
      closeAddressModal();
      await refreshAddresses();
      setAddressFormVisible(false);
    } catch (err) {
      PanelShop.showModalError(modal, err.message || 'خطا در ذخیره آدرس');
    } finally {
      setButtonLoading(btn, false);
    }
  });

  document.getElementById('ps-step1-next')?.addEventListener('click', async () => {
    const err = validateStep1();
    if (err) { showError(err); return; }

    const btn = document.getElementById('ps-step1-next');
    setButtonLoading(btn, true);

    try {
      const res = await saveCheckoutStep(1, getStep1Data());
      if (res.shipping_methods) cartData.shipping_methods = res.shipping_methods;
      if (res.addresses) {
        cartData.addresses = res.addresses;
        addresses = res.addresses;
      }
      if (res.total != null) cartData.total = res.total;
      renderShippingMethods(res.shipping_methods || cartData.shipping_methods);
      showStep(2);
      updateTotals();
    } catch (e) {
      showError(e.message || 'خطا در ذخیره اطلاعات. لطفاً دوباره تلاش کنید.');
    } finally {
      setButtonLoading(btn, false);
    }
  });

  document.getElementById('ps-step2-back')?.addEventListener('click', () => showStep(1));
  document.getElementById('ps-step3-back')?.addEventListener('click', () => showStep(2));

  document.getElementById('ps-step2-next')?.addEventListener('click', async () => {
    if (!selectedShipping) { showError('لطفاً روش ارسال را انتخاب کنید'); return; }

    const btn = document.getElementById('ps-step2-next');
    setButtonLoading(btn, true);

    try {
      const res = await saveCheckoutStep(2, { shipping_method: selectedShipping.id });
      if (res.payment_methods) cartData.payment_methods = res.payment_methods;
      if (res.shipping_total !== undefined) cartData.shipping_total = res.shipping_total;
      if (res.total !== undefined) cartData.total = res.total;
      renderPaymentMethods(res.payment_methods);
      updateTotals();
      showStep(3);
      renderOrderReview();
    } catch (e) {
      showError(e.message);
    } finally {
      setButtonLoading(btn, false);
    }
  });

  document.getElementById('ps-place-order')?.addEventListener('click', async () => {
    if (!selectedPayment) { showError('لطفاً روش پرداخت را انتخاب کنید'); return; }

    const terms = document.getElementById('ps-terms-agree');
    if (terms && !terms.checked) {
      showError('لطفاً با شرایط و قوانین فروشگاه موافقت کنید');
      return;
    }

    const btn = document.getElementById('ps-place-order');
    setButtonLoading(btn, true);

    try {
      await saveCheckoutStep(3, { payment_method: selectedPayment.id });

      const result = await PanelShop.api('POST', 'checkout/place-order', {});

      if (result.requires_payment_redirect && result.redirect) {
        window.location.assign(result.redirect);
        return;
      }

      const thankYou = result.thank_you || result.redirect || panelshopData.thankYouUrl;
      if (thankYou) {
        window.location.href = thankYou;
        return;
      }
    } catch (e) {
      showError(e.message);
      setButtonLoading(btn, false);
    }
  });

  document.querySelectorAll('.ps-apply-coupon-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const wrap = btn.closest('.ps-summary-body');
      const code = wrap?.querySelector('.ps-coupon-code-input')?.value;
      const msgEl = wrap?.querySelector('.ps-coupon-message');
      if (!code) return;

      try {
        cartData = await applyCouponCode(code);
        renderSummary();
        document.querySelectorAll('.ps-coupon-message').forEach((el) => {
          el.textContent = 'کد تخفیف اعمال شد';
          el.className = 'ps-coupon-message success';
          el.style.display = 'block';
        });
      } catch (err) {
        if (msgEl) {
          msgEl.textContent = err.message;
          msgEl.className = 'ps-coupon-message error';
          msgEl.style.display = 'block';
        }
      }
    });
  });

  document.addEventListener('panelshop:cart-updated', (e) => {
    if (e.detail && typeof e.detail === 'object') {
      applyCartData(e.detail);
    } else {
      loadCart();
    }
  });

  loadCart();
});

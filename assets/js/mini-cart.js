/**
 * PanelShop — Header mini cart (hover dropdown + mobile overlay).
 */
(function () {
  const MOBILE_BP = 768;
  const HOVER_OPEN_DELAY = 120;
  const HOVER_CLOSE_DELAY = 280;

  const i18n = () => ({
    loading: 'در حال بارگذاری...',
    loadError: 'خطا در بارگذاری سبد',
    empty: 'سبد خرید شما خالی است',
    itemOne: '۱ کالا',
    itemMany: (n) => `${PanelShop.formatNumber(n)} کالا`,
    decrease: 'کاهش',
    increase: 'افزایش',
    ...(window.panelshopData?.miniCart || {}),
  });

  function isMobile() {
    return window.matchMedia(`(max-width: ${MOBILE_BP}px)`).matches;
  }

  function itemCount(items) {
    return (items || []).reduce((sum, item) => sum + (item.quantity || 0), 0);
  }

  function formatCountLabel(count) {
    const t = i18n();
    if (!count) return '';
    return count === 1 ? t.itemOne : t.itemMany(count);
  }

  function formatBadgeCount(count) {
    return count > 99 ? '۹۹+' : PanelShop.formatNumber(count);
  }

  function isCartEmpty(data) {
    const items = data?.items || [];
    if (data?.empty === true) return true;
    return items.length === 0;
  }

  async function fetchCart() {
    try {
      return await PanelShop.ajax('panelshop_checkout_cart', {});
    } catch (ajaxErr) {
      return PanelShop.api('GET', 'checkout/cart');
    }
  }

  async function updateCartItem(key, qty) {
    try {
      return await PanelShop.ajax('panelshop_checkout_update_cart', {
        cart_item_key: key,
        quantity: qty,
      });
    } catch (ajaxErr) {
      return PanelShop.api('POST', 'checkout/update-cart', {
        cart_item_key: key,
        quantity: qty,
      });
    }
  }

  function thumbHtml(item) {
    if (item.image) {
      return `<img class="ps-mini-cart-item-thumb" src="${item.image}" alt="" loading="lazy">`;
    }
    if (window.PanelShopIcons) {
      return PanelShopIcons.thumbPlaceholder('ps-mini-cart-item-thumb');
    }
    return '<div class="ps-mini-cart-item-thumb ps-thumb-placeholder"></div>';
  }

  function renderItemRow(item) {
    const t = i18n();
    const variant = item.variant_text
      ? `<span class="ps-mini-cart-item-variant">${item.variant_text}</span>`
      : '';
    const lineTotal = item.subtotal || item.price * item.quantity;
    const qty = PanelShop.formatNumber(item.quantity || 0);
    return `
      <div class="ps-mini-cart-item" data-key="${item.key}">
        ${thumbHtml(item)}
        <div class="ps-mini-cart-item-info">
          <strong class="ps-mini-cart-item-name">${item.name}</strong>
          ${variant}
          <span class="ps-mini-cart-item-unit">${PanelShop.formatPriceHtml(item.price)}</span>
        </div>
        <div class="ps-mini-cart-item-actions">
          <div class="ps-qty-pill ps-mini-qty-pill">
            <button type="button" class="ps-qty-btn" data-action="minus" data-key="${item.key}" aria-label="${t.decrease}">−</button>
            <span>${qty}</span>
            <button type="button" class="ps-qty-btn" data-action="plus" data-key="${item.key}" aria-label="${t.increase}">+</button>
          </div>
          <span class="ps-mini-cart-item-total">${PanelShop.formatPriceHtml(lineTotal)}</span>
        </div>
      </div>
    `;
  }

  function toggleBlock(el, visible) {
    if (!el) return;
    if (visible) {
      el.removeAttribute('hidden');
      el.classList.add('ps-is-visible');
    } else {
      el.setAttribute('hidden', '');
      el.classList.remove('ps-is-visible');
    }
  }

  function bindGlobalCartSync() {
    if (window._psMiniCartSyncBound) return;
    window._psMiniCartSyncBound = true;

    if (typeof jQuery !== 'undefined') {
      jQuery(document.body).on(
        'added_to_cart removed_from_cart updated_wc_div wc_fragments_refreshed wc_cart_button_updated',
        () => {
          document.dispatchEvent(new CustomEvent('panelshop:cart-updated'));
        }
      );
    }
  }

  function initMiniCart(root) {
    if (root.dataset.psMiniCartInit === '1') return;
    root.dataset.psMiniCartInit = '1';

    const trigger = root.querySelector('.ps-mini-cart-trigger');
    const dropdown = root.querySelector('.ps-mini-cart-dropdown');
    const backdrop = root.querySelector('.ps-mini-cart-backdrop');
    const closeBtn = root.querySelector('.ps-mini-cart-close');
    const itemsEl = root.querySelector('.ps-mini-cart-items');
    const emptyEl = root.querySelector('.ps-mini-cart-empty');
    const footerEl = root.querySelector('.ps-mini-cart-footer');
    const badgeEl = root.querySelector('.ps-mini-cart-badge');
    const countLabel = root.querySelector('.ps-mini-cart-count-label');
    const totalEl = root.querySelector('.ps-mini-cart-total');
    const checkoutBtn = root.querySelector('.ps-mini-cart-checkout');
    const showBadge = root.dataset.showBadge === '1';

    let cartData = null;
    let openTimer = null;
    let closeTimer = null;
    let isOpen = false;
    let isLoading = false;

    function setCheckoutUrl(url) {
      if (checkoutBtn && url) {
        checkoutBtn.href = url;
      }
    }

    function pulseBadge() {
      if (!badgeEl) return;
      badgeEl.classList.remove('ps-badge-pulse');
      void badgeEl.offsetWidth;
      badgeEl.classList.add('ps-badge-pulse');
    }

    function updateBadge(count) {
      if (!badgeEl || !showBadge) return;
      badgeEl.textContent = formatBadgeCount(count);
      if (count < 1) {
        badgeEl.setAttribute('hidden', '');
        badgeEl.setAttribute('aria-hidden', 'true');
      } else {
        badgeEl.removeAttribute('hidden');
        badgeEl.setAttribute('aria-hidden', 'false');
      }
    }

    function setOpen(next) {
      isOpen = next;
      root.classList.toggle('is-open', next);
      if (trigger) trigger.setAttribute('aria-expanded', next ? 'true' : 'false');
      if (dropdown) {
        if (next) dropdown.removeAttribute('hidden');
        else dropdown.setAttribute('hidden', '');
      }
      if (backdrop) {
        if (next && isMobile()) backdrop.removeAttribute('hidden');
        else backdrop.setAttribute('hidden', '');
      }
      document.body.classList.toggle('ps-mini-cart-open', next && isMobile());
    }

    function clearTimers() {
      clearTimeout(openTimer);
      clearTimeout(closeTimer);
      openTimer = null;
      closeTimer = null;
    }

    function scheduleOpen() {
      if (isMobile() || isOpen) return;
      clearTimers();
      openTimer = setTimeout(() => setOpen(true), HOVER_OPEN_DELAY);
    }

    function scheduleClose() {
      if (isMobile()) return;
      clearTimers();
      closeTimer = setTimeout(() => setOpen(false), HOVER_CLOSE_DELAY);
    }

    function renderCart(data, options = {}) {
      cartData = data;
      const items = data?.items || [];
      const count = itemCount(items);
      const empty = isCartEmpty(data);

      updateBadge(count);
      if (countLabel) countLabel.textContent = formatCountLabel(count);

      if (data?.requires_login && data?.auth_url) {
        setCheckoutUrl(data.auth_url);
      } else if (root.dataset.checkoutUrl) {
        setCheckoutUrl(root.dataset.checkoutUrl);
      }

      toggleBlock(emptyEl, empty);
      toggleBlock(footerEl, !empty);

      if (!itemsEl) return;

      if (empty) {
        itemsEl.innerHTML = '';
        if (totalEl) totalEl.innerHTML = PanelShop.formatPriceHtml(0);
        return;
      }

      itemsEl.innerHTML = items.map(renderItemRow).join('');
      if (totalEl) totalEl.innerHTML = PanelShop.formatPriceHtml(data.total || 0);

      itemsEl.querySelectorAll('.ps-qty-btn').forEach((btn) => {
        btn.addEventListener('click', async (e) => {
          e.preventDefault();
          e.stopPropagation();
          if (isLoading) return;
          const key = btn.dataset.key;
          const item = items.find((i) => i.key === key);
          if (!item) return;
          const qty = btn.dataset.action === 'plus' ? item.quantity + 1 : item.quantity - 1;
          isLoading = true;
          root.classList.add('is-busy');
          try {
            const updated = await updateCartItem(key, qty);
            document.dispatchEvent(new CustomEvent('panelshop:cart-updated', { detail: updated }));
          } catch (err) {
            // silent
          } finally {
            isLoading = false;
            root.classList.remove('is-busy');
          }
        });
      });

      if (options.pulseBadge) pulseBadge();
    }

    async function refresh(options = {}) {
      if (!itemsEl) return;
      const t = i18n();
      if (!cartData) {
        itemsEl.innerHTML = `
          <div class="ps-mini-cart-loading">
            <span class="ps-mini-cart-spinner"></span>
            <span>${t.loading}</span>
          </div>
        `;
      }
      try {
        const data = await fetchCart();
        renderCart(data, options);
      } catch (err) {
        if (itemsEl) {
          itemsEl.innerHTML = `<p class="ps-mini-cart-error">${t.loadError}</p>`;
        }
      }
    }

    root._psRefreshMiniCart = refresh;

    trigger?.addEventListener('click', (e) => {
      e.preventDefault();
      if (isMobile()) {
        const willOpen = !isOpen;
        setOpen(willOpen);
        if (willOpen) refresh({ pulseBadge: false });
        return;
      }
      if (!isOpen) setOpen(true);
      refresh({ pulseBadge: false });
    });

    closeBtn?.addEventListener('click', () => setOpen(false));
    backdrop?.addEventListener('click', () => setOpen(false));

    root.addEventListener('mouseenter', scheduleOpen);
    root.addEventListener('mouseleave', scheduleClose);
    root.addEventListener('focusin', () => {
      if (!isMobile()) setOpen(true);
    });
    root.addEventListener('focusout', (e) => {
      if (!isMobile() && !root.contains(e.relatedTarget)) {
        scheduleClose();
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && isOpen) setOpen(false);
    });

    document.addEventListener('panelshop:cart-updated', (e) => {
      if (e.detail && typeof e.detail === 'object') {
        renderCart(e.detail, { pulseBadge: true });
      } else {
        refresh({ pulseBadge: true });
      }
    });

    refresh();
  }

  function initAll() {
    bindGlobalCartSync();
    document.querySelectorAll('.panelshop-mini-cart').forEach(initMiniCart);
  }

  document.addEventListener('DOMContentLoaded', initAll);

  window.PanelShop = window.PanelShop || {};
  PanelShop.refreshMiniCart = function refreshMiniCart(detail) {
    document.dispatchEvent(new CustomEvent('panelshop:cart-updated', { detail: detail || null }));
  };
  PanelShop.initMiniCart = initAll;
  PanelShop.fetchCart = fetchCart;
})();

/**
 * PanelShop product wishlist + share actions.
 */
(function (w) {
  'use strict';

  const cfg = w.panelshopWishlist || {};
  const i18n = cfg.i18n || {};
  let wishlistIds = null;
  let wishlistPromise = null;
  let toastTimer = null;

  function api(method, endpoint, data) {
    if (w.PanelShop && typeof w.PanelShop.api === 'function') {
      return w.PanelShop.api(method, endpoint, data);
    }

    const options = {
      method,
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': (w.panelshopData && w.panelshopData.nonce) || '',
      },
      credentials: 'same-origin',
    };

    if (data && method !== 'GET') {
      options.body = JSON.stringify(data);
    }

    const base = (w.panelshopData && w.panelshopData.apiUrl) || '/wp-json/panelshop/v1/';
    return fetch(base + endpoint, options).then(async (res) => {
      const json = await res.json().catch(() => ({}));
      if (!res.ok) {
        throw new Error(json.message || i18n.error || 'خطایی رخ داد');
      }
      return json;
    });
  }

  function ensureToast() {
    let el = document.getElementById('ps-wishlist-toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'ps-wishlist-toast';
      el.className = 'ps-wishlist-toast';
      el.setAttribute('role', 'status');
      el.setAttribute('aria-live', 'polite');
      document.body.appendChild(el);
    }
    return el;
  }

  function showToast(message) {
    if (!message) return;
    const el = ensureToast();
    el.textContent = message;
    el.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      el.classList.remove('is-visible');
    }, 2200);
  }

  function setButtonState(btn, active) {
    btn.classList.toggle('is-active', active);
    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    btn.setAttribute('aria-label', active ? (i18n.remove || 'حذف از علاقه‌مندی‌ها') : (i18n.add || 'افزودن به علاقه‌مندی‌ها'));
  }

  function syncButtons() {
    if (!Array.isArray(wishlistIds)) return;
    document.querySelectorAll('.ps-wishlist-btn[data-product-id]').forEach((btn) => {
      const id = parseInt(btn.dataset.productId, 10);
      if (id > 0) {
        setButtonState(btn, wishlistIds.includes(id));
      }
    });
  }

  function loadWishlistIds() {
    if (!cfg.isLoggedIn) {
      wishlistIds = [];
      return Promise.resolve(wishlistIds);
    }

    if (Array.isArray(wishlistIds)) {
      return Promise.resolve(wishlistIds);
    }

    if (wishlistPromise) {
      return wishlistPromise;
    }

    wishlistPromise = api('GET', 'user/wishlist')
      .then((data) => {
        wishlistIds = Array.isArray(data.ids)
          ? data.ids.map((id) => parseInt(id, 10)).filter(Boolean)
          : (data.products || []).map((p) => parseInt(p.id, 10)).filter(Boolean);
        syncButtons();
        return wishlistIds;
      })
      .catch(() => {
        wishlistIds = [];
        return wishlistIds;
      })
      .finally(() => {
        wishlistPromise = null;
      });

    return wishlistPromise;
  }

  async function toggleWishlist(btn) {
    const productId = parseInt(btn.dataset.productId, 10);
    if (!productId) return;

    if (!cfg.isLoggedIn) {
      showToast(i18n.login || 'برای ذخیره وارد حساب شوید');
      if (cfg.loginUrl) {
        setTimeout(() => {
          w.location.href = cfg.loginUrl;
        }, 700);
      }
      return;
    }

    btn.classList.add('is-loading');

    try {
      const result = await api('POST', 'user/wishlist', { product_id: productId });
      const added = !!result.added;
      setButtonState(btn, added);

      if (!Array.isArray(wishlistIds)) {
        wishlistIds = [];
      }

      if (added) {
        if (!wishlistIds.includes(productId)) {
          wishlistIds.push(productId);
        }
        showToast(i18n.added || 'به علاقه‌مندی‌ها اضافه شد');
      } else {
        wishlistIds = wishlistIds.filter((id) => id !== productId);
        showToast(i18n.removed || 'از علاقه‌مندی‌ها حذف شد');
      }

      syncButtons();
    } catch (err) {
      showToast(err.message || i18n.error || 'خطایی رخ داد');
    } finally {
      btn.classList.remove('is-loading');
    }
  }

  async function shareProduct(container) {
    const url = container.dataset.shareUrl || w.location.href;
    const title = container.dataset.shareTitle || document.title;

    if (navigator.share) {
      try {
        await navigator.share({ title, url });
        return;
      } catch (err) {
        if (err && err.name === 'AbortError') return;
      }
    }

    try {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        await navigator.clipboard.writeText(url);
      } else {
        const input = document.createElement('textarea');
        input.value = url;
        input.setAttribute('readonly', '');
        input.style.position = 'fixed';
        input.style.left = '-9999px';
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
      }
      showToast(i18n.shareCopied || 'لینک کپی شد');
    } catch (e) {
      showToast(i18n.shareFailed || 'اشتراک‌گذاری انجام نشد');
    }
  }

  function bindEvents() {
    document.addEventListener('click', (event) => {
      const wishBtn = event.target.closest('.ps-wishlist-btn');
      if (wishBtn) {
        event.preventDefault();
        toggleWishlist(wishBtn);
        return;
      }

      const shareBtn = event.target.closest('.ps-share-btn');
      if (shareBtn) {
        event.preventDefault();
        const container = shareBtn.closest('.ps-product-single-actions');
        if (container) {
          shareProduct(container);
        }
      }
    });
  }

  function init() {
    bindEvents();
    if (cfg.isLoggedIn) {
      loadWishlistIds();
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})(window);

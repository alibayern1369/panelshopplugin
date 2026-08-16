/**
 * PanelShop Frontend Utilities
 */
function panelshopResolveAjaxUrl() {
  const url = window.panelshopData?.ajaxUrl || '';
  if (url.includes('admin-ajax.php')) return url;
  return `${window.location.origin}/wp-admin/admin-ajax.php`;
}

function panelshopResolveApiUrl() {
  const url = window.panelshopData?.apiUrl || '';
  if (url.includes('wp-json')) {
    return url.endsWith('/') ? url : `${url}/`;
  }
  return `${window.location.origin}/wp-json/panelshop/v1/`;
}

const PanelShop = {
  normalizeDigits(value) {
    if (!value) return '';
    const persian = '۰۱۲۳۴۵۶۷۸۹';
    const arabic = '٠١٢٣٤٥٦٧٨٩';
    return String(value)
      .split('')
      .map((ch) => {
        const pi = persian.indexOf(ch);
        if (pi >= 0) return String(pi);
        const ai = arabic.indexOf(ch);
        if (ai >= 0) return String(ai);
        return ch;
      })
      .join('');
  },

  toPersianDigits(value) {
    const map = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    return String(value ?? '').replace(/\d/g, (d) => map[Number(d)] || d);
  },

  formatNumber(amount, decimals = 0) {
    const western = Number(amount || 0).toLocaleString('en-US', {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals,
    });
    return PanelShop.toPersianDigits(western);
  },

  formatPercent(value) {
    return PanelShop.toPersianDigits(String(Math.round(Number(value) || 0))) + '٪';
  },

  getCurrencyLabel() {
    return panelshopData?.currencyLabel || panelshopData?.currency || 'تومان';
  },

  getCurrencyHtml() {
    return panelshopData?.currencyHtml || '';
  },

  formatPrice(amount) {
    const num = PanelShop.formatNumber(amount);
    const html = PanelShop.getCurrencyHtml();
    if (html) {
      return `${num} ${html}`;
    }
    return `${num} ${PanelShop.getCurrencyLabel()}`;
  },

  formatPriceHtml(amount) {
    const num = PanelShop.formatNumber(amount);
    const html = PanelShop.getCurrencyHtml();
    if (html) {
      return `${num} <span class="ps-currency-inline">${html}</span>`;
    }
    return `${num} ${PanelShop.getCurrencyLabel()}`;
  },

  digitsOnly(value) {
    return PanelShop.normalizeDigits(value).replace(/\D/g, '');
  },

  _recaptchaReady: null,

  loadRecaptcha() {
    const cfg = window.panelshopData?.recaptcha;
    if (!cfg?.enabled || !cfg.siteKey) {
      return Promise.resolve(null);
    }
    if (window.grecaptcha?.execute) {
      return Promise.resolve(window.grecaptcha);
    }
    if (this._recaptchaReady) return this._recaptchaReady;

    this._recaptchaReady = new Promise((resolve, reject) => {
      const existing = document.querySelector('script[data-panelshop-recaptcha]');
      if (existing) {
        const wait = () => {
          if (window.grecaptcha?.ready) {
            window.grecaptcha.ready(() => resolve(window.grecaptcha));
          } else {
            setTimeout(wait, 50);
          }
        };
        wait();
        return;
      }
      const script = document.createElement('script');
      script.src = `https://www.google.com/recaptcha/api.js?render=${encodeURIComponent(cfg.siteKey)}`;
      script.async = true;
      script.defer = true;
      script.dataset.panelshopRecaptcha = '1';
      script.onload = () => {
        if (!window.grecaptcha?.ready) {
          reject(new Error('reCAPTCHA load failed'));
          return;
        }
        window.grecaptcha.ready(() => resolve(window.grecaptcha));
      };
      script.onerror = () => reject(new Error('reCAPTCHA script error'));
      document.head.appendChild(script);
    });
    return this._recaptchaReady;
  },

  async getRecaptchaToken(action = 'otp_send') {
    const cfg = window.panelshopData?.recaptcha;
    if (!cfg?.enabled || !cfg.siteKey) return '';
    try {
      const grecaptcha = await this.loadRecaptcha();
      if (!grecaptcha?.execute) return '';
      return await grecaptcha.execute(cfg.siteKey, { action });
    } catch (e) {
      console.warn('[PanelShop] reCAPTCHA:', e);
      return '';
    }
  },

  api(method, endpoint, data = null) {
    const options = {
      method,
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': panelshopData.nonce,
      },
      credentials: 'same-origin',
    };
    if (data && method !== 'GET') {
      options.body = JSON.stringify(data);
    }
    return fetch(panelshopResolveApiUrl() + endpoint, options).then(async (res) => {
      const text = await res.text();
      let json = {};
      try {
        json = text ? JSON.parse(text) : {};
      } catch (e) {
        json = {};
      }
      if (!res.ok) {
        let msg = json.message || json.data?.message || null;
        if (!msg && json.code === 'rest_cookie_invalid_nonce') {
          msg = 'نشست منقضی شده. لطفاً صفحه را رفرش کنید.';
        }
        if (!msg && res.status === 403) {
          msg = 'دسترسی مجاز نیست. لطفاً دوباره وارد شوید.';
        }
        if (!msg && res.status >= 500) {
          msg = 'خطای سرور (' + res.status + '). با پشتیبانی تماس بگیرید.';
        }
        if (!msg) {
          msg = panelshopData.i18n?.error || 'خطایی رخ داد';
        }
        throw new Error(msg);
      }
      return json;
    });
  },

  ajax(action, payload = {}) {
    const body = new URLSearchParams();
    body.append('action', action);
    body.append('nonce', panelshopData.nonce);
    body.append('payload', JSON.stringify(payload));

    return fetch(panelshopResolveAjaxUrl(), {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      credentials: 'same-origin',
      body: body.toString(),
    }).then(async (res) => {
      const text = (await res.text()).trim();

      if (text === '0') {
        throw new Error('درخواست شناسایی نشد. افزونه را غیرفعال و دوباره فعال کنید.');
      }
      if (text === '-1') {
        throw new Error('نشست منقضی شده است. لطفاً صفحه را رفرش کنید.');
      }

      let json = {};
      try {
        json = text ? JSON.parse(text) : {};
      } catch (e) {
        console.error('[PanelShop] Invalid AJAX response:', text.substring(0, 300));
        throw new Error('پاسخ سرور نامعتبر است. لطفاً صفحه را رفرش کنید.');
      }

      if (typeof json !== 'object' || json === null || Array.isArray(json)) {
        throw new Error('پاسخ سرور نامعتبر است. لطفاً صفحه را رفرش کنید.');
      }

      if (!json.success) {
        const msg = json.data?.message || panelshopData.i18n?.error || 'خطایی رخ داد';
        throw new Error(msg);
      }
      return json.data;
    });
  },

  normalizePostcode(value) {
    return String(value || '').replace(/\D/g, '').slice(0, 10);
  },

  validatePostcode(value) {
    const digits = PanelShop.normalizePostcode(value);
    if (digits.length !== 10) {
      return 'کد پستی الزامی است و باید ۱۰ رقم عددی باشد.';
    }
    return null;
  },

  bindPostcodeInputs(root = document) {
    root.querySelectorAll('.ps-postcode-input').forEach((input) => {
      if (input.dataset.psPostcodeBound) return;
      input.dataset.psPostcodeBound = '1';
      input.addEventListener('input', () => {
        const normalized = PanelShop.normalizePostcode(input.value);
        if (input.value !== normalized) input.value = normalized;
      });
    });
  },

  showMessage(el, message, type = 'success') {
    if (!el) return;
    el.textContent = message;
    el.className = 'ps-message ' + type;
    el.style.display = 'block';
    setTimeout(() => { el.style.display = 'none'; }, 4000);
  },

  showModalError(modal, message) {
    if (!modal) return;
    let err = modal.querySelector('.ps-modal-error');
    if (!err) {
      err = document.createElement('div');
      err.className = 'ps-modal-error';
      err.setAttribute('role', 'alert');
      const body = modal.querySelector('.ps-modal-body');
      if (body) {
        body.insertBefore(err, body.firstChild);
      } else {
        modal.querySelector('.ps-modal-content')?.prepend(err);
      }
    }
    err.textContent = message;
    err.hidden = false;
    err.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  },

  clearModalError(modal) {
    if (!modal) return;
    const err = modal.querySelector('.ps-modal-error');
    if (err) {
      err.hidden = true;
      err.textContent = '';
    }
  },

  $(sel, ctx = document) {
    return ctx.querySelector(sel);
  },

  $$(sel, ctx = document) {
    return [...ctx.querySelectorAll(sel)];
  },

  confirm(options = {}) {
    const {
      title = 'تأیید',
      message = '',
      confirmLabel = 'تأیید',
      cancelLabel = 'انصراف',
      danger = false,
    } = options;

    return new Promise((resolve) => {
      let modal = document.getElementById('ps-confirm-modal');
      if (!modal) {
        modal = document.createElement('div');
        modal.id = 'ps-confirm-modal';
        modal.className = 'ps-modal ps-confirm-modal';
        modal.setAttribute('aria-hidden', 'true');
        modal.innerHTML = `
          <div class="ps-modal-backdrop" data-ps-confirm-close></div>
          <div class="ps-modal-content ps-confirm-card" role="dialog" aria-modal="true">
            <div class="ps-confirm-body">
              <div class="ps-confirm-icon" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <polyline points="3 6 5 6 21 6"/>
                  <path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/>
                </svg>
              </div>
              <h3 class="ps-confirm-title"></h3>
              <p class="ps-confirm-message"></p>
            </div>
            <div class="ps-modal-footer ps-confirm-actions">
              <button type="button" class="ps-btn ps-btn-outline" data-ps-confirm-cancel></button>
              <button type="button" class="ps-btn ps-btn-primary" data-ps-confirm-ok></button>
            </div>
          </div>
        `;
        document.body.appendChild(modal);
      }

      const titleEl = modal.querySelector('.ps-confirm-title');
      const messageEl = modal.querySelector('.ps-confirm-message');
      const okBtn = modal.querySelector('[data-ps-confirm-ok]');
      const cancelBtn = modal.querySelector('[data-ps-confirm-cancel]');
      const backdrop = modal.querySelector('[data-ps-confirm-close]');

      if (titleEl) titleEl.textContent = title;
      if (messageEl) messageEl.textContent = message;
      if (okBtn) {
        okBtn.textContent = confirmLabel;
        okBtn.className = danger ? 'ps-btn ps-btn-danger' : 'ps-btn ps-btn-primary';
      }
      if (cancelBtn) cancelBtn.textContent = cancelLabel;

      const cleanup = (result) => {
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
        okBtn?.removeEventListener('click', onOk);
        cancelBtn?.removeEventListener('click', onCancel);
        backdrop?.removeEventListener('click', onCancel);
        document.removeEventListener('keydown', onKeydown);
        resolve(result);
      };

      const onOk = () => cleanup(true);
      const onCancel = () => cleanup(false);
      const onKeydown = (e) => {
        if (e.key === 'Escape') onCancel();
      };

      okBtn?.addEventListener('click', onOk);
      cancelBtn?.addEventListener('click', onCancel);
      backdrop?.addEventListener('click', onCancel);
      document.addEventListener('keydown', onKeydown);

      modal.style.display = 'flex';
      modal.setAttribute('aria-hidden', 'false');
      cancelBtn?.focus();
    });
  },
};

function renderFullCartPage(data) {
  const container = document.getElementById('ps-cart-items');
  const totalEl = document.getElementById('ps-cart-total');
  if (!container) return;

  const items = data?.items || [];
  if (!items.length || data?.empty) {
    container.innerHTML = '<p class="ps-loading">سبد خرید خالی است</p>';
    if (totalEl) totalEl.innerHTML = PanelShop.formatPriceHtml(0);
    return;
  }

  container.innerHTML = items.map((item) => `
    <div class="ps-cart-item">
      ${item.image ? `<img src="${item.image}" alt="">` : ''}
      <div class="ps-cart-item-info">
        <strong>${item.name}</strong>
        <span>${PanelShop.formatNumber(item.quantity)} × ${PanelShop.formatPriceHtml(item.price)}</span>
      </div>
    </div>
  `).join('');

  if (totalEl) totalEl.innerHTML = PanelShop.formatPriceHtml(data.total || 0);
}

async function notifyCartUpdated() {
  if (typeof PanelShop.fetchCart === 'function') {
    try {
      const cart = await PanelShop.fetchCart();
      document.dispatchEvent(new CustomEvent('panelshop:cart-updated', { detail: cart }));
      return;
    } catch (e) {
      // fallback below
    }
  }
  document.dispatchEvent(new CustomEvent('panelshop:cart-updated'));
}

PanelShop.renderFullCartPage = renderFullCartPage;
PanelShop.notifyCartUpdated = notifyCartUpdated;

PanelShop.isValidPriceData = function isValidPriceData(price) {
  if (!price || typeof price !== 'object') return false;
  return Number(price.regular) > 0 || Number(price.sale) > 0 || Number(price.price_min) > 0;
};

/** Per-product context (avoids wrong global when multiple products/widgets exist). */
PanelShop.getProductContext = function getProductContext(groupId) {
  const root = window.panelshopProduct || {};
  const gid = groupId != null && groupId !== '' ? String(groupId) : '';

  if (gid && root.products && root.products[gid]) {
    return root.products[gid];
  }

  if (gid && String(root.productGroup) === gid) {
    return root;
  }

  if (!gid && root.productGroup) {
    return root;
  }

  return root;
};

/** Default price embedded in HTML by PHP (SSR truth). */
PanelShop.getDefaultPriceFromDom = function getDefaultPriceFromDom(groupId) {
  if (!groupId) return null;
  const el = document.querySelector(
    `[data-ps-product-group="${CSS.escape(String(groupId))}"][data-ps-default-price]`
  );
  if (!el?.dataset?.psDefaultPrice) return null;
  try {
    const parsed = JSON.parse(el.dataset.psDefaultPrice);
    return PanelShop.isValidPriceData(parsed) ? parsed : null;
  } catch (e) {
    return null;
  }
};

/** Default (lowest) or selected variation price for product widgets. */
PanelShop.resolveProductPrice = function resolveProductPrice(price, groupId) {
  if (PanelShop.isValidPriceData(price)) return price;

  const domPrice = PanelShop.getDefaultPriceFromDom(groupId);
  if (domPrice) return domPrice;

  const ctx = PanelShop.getProductContext(groupId);
  return ctx?.defaultPriceData || ctx?.priceData || null;
};

/** Amount shown in .ps-price-final (variable default = price_min). */
PanelShop.getPriceDisplayAmount = function getPriceDisplayAmount(price, groupId) {
  const resolved = PanelShop.resolveProductPrice(price, groupId);
  if (!resolved) return 0;

  if (resolved.is_variable && Number(resolved.price_min) > 0) {
    return Number(resolved.price_min);
  }

  const regular = Number(resolved.regular) || 0;
  const sale = Number(resolved.sale) || 0;
  const onSale = Boolean(resolved.on_sale) && regular > sale;
  return onSale ? sale : sale || regular;
};

document.addEventListener('DOMContentLoaded', () => {
  PanelShop.bindPostcodeInputs();

  if (document.getElementById('panelshop-cart')) {
    PanelShop.api('GET', 'checkout/cart').then(renderFullCartPage).catch(() => {});
  }
});

document.addEventListener('panelshop:cart-updated', (e) => {
  if (!document.getElementById('panelshop-cart')) return;
  if (e.detail && typeof e.detail === 'object') {
    renderFullCartPage(e.detail);
    return;
  }
  PanelShop.api('GET', 'checkout/cart').then(renderFullCartPage).catch(() => {});
});

/**
 * PanelShop User Dashboard
 */
document.addEventListener('DOMContentLoaded', () => {
  const dashboard = document.getElementById('panelshop-dashboard');
  if (!dashboard) return;

  const Addr = () => PanelShop.Addresses;
  let cachedAddresses = [];

  function provinceName(code) {
    return Addr().provinceName(code);
  }

  function normalizeState(state) {
    return Addr().normalizeState(state);
  }

  let activeTab = 'overview';
  let lastTab = 'overview';
  const loadedTabs = new Set();

  function resolveInitialTab() {
    const params = new URLSearchParams(window.location.search);
    const fromQuery = params.get('ps_tab') || params.get('tab');
    const fromHash = (window.location.hash || '').replace(/^#/, '');
    const candidate = (fromQuery || fromHash || '').trim();
    if (!candidate || candidate === 'logout') return '';
    return document.getElementById('ps-tab-' + candidate) ? candidate : '';
  }

  function switchTab(tab, force) {
    if (!force && tab === activeTab) return;

    if (tab !== 'logout') {
      lastTab = tab;
    }

    document.querySelectorAll('.ps-nav-item[data-tab], .ps-nav-item.ps-logout-tab').forEach((b) => {
      b.classList.toggle('active', b.dataset.tab === tab);
    });
    document.querySelectorAll('.ps-mobile-nav-item').forEach((b) => {
      b.classList.toggle('active', b.dataset.tab === tab);
    });

    const outgoing = document.getElementById('ps-tab-' + activeTab);
    const incoming = document.getElementById('ps-tab-' + tab);

    if (outgoing && outgoing !== incoming) {
      outgoing.classList.remove('active');
    }

    if (incoming) {
      incoming.classList.add('active');
    }

    activeTab = tab;

    if (tab !== 'logout') {
      loadTabData(tab);
    }
  }

  function buildMobileNav() {
    const container = document.getElementById('ps-dashboard-mobile-nav');
    if (!container) return;
    const items = document.querySelectorAll('.ps-nav-item[data-tab], .ps-nav-item.ps-logout-tab');
    container.innerHTML = '';
    items.forEach((btn) => {
      const clone = document.createElement('button');
      clone.type = 'button';
      const isLogout = btn.dataset.tab === 'logout';
      clone.className = 'ps-mobile-nav-item' + (btn.classList.contains('active') ? ' active' : '') + (isLogout ? ' ps-mobile-nav-logout' : '');
      clone.dataset.tab = btn.dataset.tab;
      clone.textContent = btn.dataset.label || btn.textContent.trim().replace(/\s*\d+\s*$/, '').trim();
      clone.addEventListener('click', () => switchTab(btn.dataset.tab));
      container.appendChild(clone);
    });
  }

  document.querySelectorAll('.ps-nav-item[data-tab], .ps-nav-item.ps-logout-tab').forEach((btn) => {
    btn.addEventListener('click', () => switchTab(btn.dataset.tab));
  });

  document.getElementById('ps-logout-cancel')?.addEventListener('click', () => {
    switchTab(lastTab || 'overview');
  });

  document.querySelectorAll('.ps-stat-card[data-goto]').forEach((card) => {
    card.addEventListener('click', () => switchTab(card.dataset.goto));
  });

  buildMobileNav();
  PanelShop.bindPostcodeInputs(document.getElementById('panelshop-dashboard') || document);

  const initialTab = resolveInitialTab();
  if (initialTab && initialTab !== 'overview') {
    switchTab(initialTab, true);
  } else {
    loadedTabs.add('overview');
    loadOverview();
  }

  async function loadTabData(tab) {
    if (tab === 'addresses') {
      await loadAddresses();
      loadedTabs.add(tab);
      return;
    }

    if (loadedTabs.has(tab)) return;
    loadedTabs.add(tab);

    switch (tab) {
      case 'overview': await loadOverview(); break;
      case 'orders': await loadOrders(); break;
      case 'downloads': await loadDownloads(); break;
      case 'wishlist': await loadWishlist(); break;
      case 'notifications': await loadNotifications(); break;
      case 'support': await loadSupportTickets(); break;
    }
  }

  function formatRelativeTime(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    if (Number.isNaN(d.getTime())) return dateStr;
    const diff = Date.now() - d.getTime();
    const mins = Math.max(1, Math.floor(diff / 60000));
    if (mins < 60) return `${mins} دقیقه پیش`;
    const hrs = Math.floor(mins / 60);
    if (hrs < 24) return `${hrs} ساعت پیش`;
    const days = Math.floor(hrs / 24);
    return `${days} روز پیش`;
  }

  function defaultNotifIcon(type) {
    if (type === 'promo') return 'star';
    if (type === 'warning') return 'bell';
    if (type === 'success') return 'check';
    if (type === 'support') return 'headset';
    return 'truck';
  }

  function notifIconHtml(n) {
    const type = n.type || 'info';
    if (n.icon_image) {
      return `<div class="ps-notif-icon-box type-${esc(type)}"><img src="${esc(n.icon_image)}" alt=""></div>`;
    }
    const iconKey = n.icon || defaultNotifIcon(type);
    const inner = window.PanelShopIcons
      ? PanelShopIcons.svg(iconKey, 20).replace('class="ps-icon-svg"', 'class="ps-icon-svg ps-notif-svg"')
      : '';
    return `<div class="ps-notif-icon-box type-${esc(type)}">${inner}</div>`;
  }

  const SUPPORT_STORAGE_KEY = 'panelshop_support_tickets';
  const DEFAULT_SUPPORT_TICKETS = [
    { id: 'T-105', subject: 'مشکل در ارسال سفارش', status: 'waiting', date: '۱۴۰۳/۰۹/۱۴' },
    { id: 'T-104', subject: 'سوال درباره موجودی محصول', status: 'answered', date: '۱۴۰۳/۰۹/۱۰' },
    { id: 'T-098', subject: 'درخواست تغییر آدرس', status: 'closed', date: '۱۴۰۳/۰۸/۲۸' },
  ];

  function getSupportTickets() {
    try {
      const raw = localStorage.getItem(SUPPORT_STORAGE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (Array.isArray(parsed) && parsed.length) return parsed;
      }
    } catch (e) {
      /* ignore */
    }
    return [...DEFAULT_SUPPORT_TICKETS];
  }

  function saveSupportTickets(tickets) {
    try {
      localStorage.setItem(SUPPORT_STORAGE_KEY, JSON.stringify(tickets));
    } catch (e) {
      /* ignore */
    }
  }

  function supportStatusLabel(status) {
    if (status === 'answered') return 'پاسخ داده شده';
    if (status === 'closed') return 'بسته شده';
    return 'در انتظار پاسخ';
  }

  function loadSupportTickets() {
    const container = document.getElementById('ps-support-tickets-list');
    if (!container) return;

    const tickets = getSupportTickets();
    container.innerHTML = tickets.map((t) => `
      <div class="ps-support-ticket-card" data-id="${esc(t.id)}">
        <div class="ps-support-ticket-main">
          <div class="ps-support-ticket-top">
            <span class="ps-support-status ps-support-status--${esc(t.status || 'waiting')}">${esc(supportStatusLabel(t.status))}</span>
            <span class="ps-support-ticket-id">${esc(t.id)}</span>
          </div>
          <strong class="ps-support-ticket-subject">${esc(t.subject)}</strong>
          <span class="ps-support-ticket-date">${esc(t.date || '')}</span>
        </div>
        <span class="ps-support-ticket-chevron" aria-hidden="true">${window.PanelShopIcons ? PanelShopIcons.svg('chevronLeft', 16) : ''}</span>
      </div>
    `).join('');
  }

  function openSupportModal() {
    const modal = document.getElementById('ps-support-modal');
    if (!modal) return;
    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden', 'false');
  }

  function closeSupportModal() {
    const modal = document.getElementById('ps-support-modal');
    if (!modal) return;
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
  }

  function renderRecentPurchases(items) {
    const box = document.getElementById('ps-recent-purchases');
    if (!box) return;
    if (!items || !items.length) {
      box.innerHTML = '<p class="ps-loading">هنوز خریدی ثبت نشده</p>';
      return;
    }
    box.innerHTML = items.map((p) => `
      <a class="ps-purchase-card" href="${esc(p.url || '#')}" ${p.url ? '' : 'style="pointer-events:none"'}>
        ${productThumb(p.image, 'ps-purchase-card-img')}
        <div class="ps-purchase-card-body">
          <strong>${esc(p.name)}</strong>
          <div class="ps-purchase-meta">سفارش #${esc(p.order_number)} · ${esc(p.date || '')}</div>
          <div class="ps-purchase-price">${PanelShop.formatPriceHtml(p.price)}</div>
        </div>
      </a>
    `).join('');
  }

  async function loadOverview() {
    try {
      const data = await PanelShop.api('GET', 'user/overview');
      const activeEl = document.getElementById('ps-stat-active');
      const completedEl = document.getElementById('ps-stat-completed');
      if (activeEl) activeEl.textContent = data.active_orders ?? data.pending_orders ?? 0;
      if (completedEl) completedEl.textContent = data.completed_orders ?? 0;
      const spentEl = document.getElementById('ps-stat-spent');
      if (spentEl) spentEl.innerHTML = PanelShop.formatPriceHtml(data.total_spent);
      const wishEl = document.getElementById('ps-stat-wishlist');
      if (wishEl) wishEl.textContent = data.wishlist_count ?? 0;
      renderRecentPurchases(data.recent_purchases || []);

      const badge = document.getElementById('ps-notif-badge');
      if (badge && data.unread_notifications > 0) {
        badge.textContent = data.unread_notifications;
        badge.style.display = 'inline';
      }
    } catch (err) {
      console.error(err);
    }
  }

  function esc(str) {
    const d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
  }

  /** Valid image URL only — blocks broken srcset tokens like "2x". */
  function imageUrl(url) {
    if (!url || typeof url !== 'string') return '';
    const first = url.trim().split(/\s+/)[0];
    if (!first || first === '1x' || first === '2x') return '';
    if (/^(https?:|\/|data:image)/i.test(first)) {
      return esc(first);
    }
    return '';
  }

  function productThumb(url, className) {
    const safe = imageUrl(url);
    if (safe) {
      return `<img class="${className}" src="${safe}" alt="" loading="lazy" decoding="async">`;
    }
    if (window.PanelShopIcons) {
      return PanelShopIcons.thumbPlaceholder(className);
    }
    return `<div class="${className} ps-thumb-placeholder"></div>`;
  }

  function orderThumb(item) {
    return productThumb(item.image, 'ps-order-item-thumb');
  }

  async function loadOrders(status = 'all') {
    const container = document.getElementById('ps-orders-list');
    if (!container) return;
    container.innerHTML = '<p class="ps-loading">در حال بارگذاری…</p>';

    try {
      const endpoint = status === 'all' ? 'user/orders' : `user/orders?status=${status}`;
      const data = await PanelShop.api('GET', endpoint);

      if (!data.orders || !data.orders.length) {
        container.innerHTML = '<p class="ps-loading">سفارشی یافت نشد</p>';
        return;
      }

      const statusMap = {
        processing: { label: 'در حال پردازش', class: 'status-processing' },
        completed: { label: 'تکمیل‌شده', class: 'status-completed' },
        cancelled: { label: 'لغو‌شده', class: 'status-cancelled' },
        pending: { label: 'در انتظار پرداخت', class: 'status-pending' },
        'on-hold': { label: 'معلق', class: 'status-on-hold' },
        shipped: { label: 'ارسال‌شده', class: 'status-shipped' },
        failed: { label: 'ناموفق', class: 'status-failed' },
      };

      container.innerHTML = data.orders.map((order) => {
        const st = statusMap[order.status] || { label: order.status, class: 'status-pending' };
        const thumbs = (order.items || []).slice(0, 4).map(orderThumb).join('');
        const showInvoice = order.status === 'completed' && order.invoice_url;
        return `
        <div class="ps-order-card">
          <div class="ps-order-card-inner">
            <div class="ps-order-header">
              <span class="ps-order-number">سفارش #${esc(order.number)}</span>
              <span class="ps-status-badge ${st.class}">${st.label}</span>
            </div>
            <p style="font-size:13px;color:var(--ps-surface-400);margin:0">${esc(order.date)} — ${order.item_count} محصول</p>
            ${thumbs ? `<div class="ps-order-items-preview">${thumbs}</div>` : ''}
            <div class="ps-order-card-footer">
              <span style="font-size:12px;color:var(--ps-surface-500)">مبلغ کل</span>
              <span style="font-weight:800;color:var(--ps-primary-600)">${PanelShop.formatPriceHtml(order.total)}</span>
            </div>
            ${showInvoice ? `
            <div class="ps-order-actions">
              <a href="${esc(order.invoice_url)}" target="_blank" rel="noopener" class="ps-btn ps-btn-outline ps-btn-invoice">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                دانلود فاکتور PDF
              </a>
            </div>` : ''}
          </div>
        </div>
      `;
      }).join('');
    } catch (err) {
      container.innerHTML = '<p class="ps-loading">خطا در بارگذاری</p>';
    }
  }

  document.querySelectorAll('.ps-filter-tab').forEach((tab) => {
    tab.addEventListener('click', () => {
      document.querySelectorAll('.ps-filter-tab').forEach((t) => t.classList.remove('active'));
      tab.classList.add('active');
      loadOrders(tab.dataset.status);
    });
  });

  async function loadDownloads() {
    const container = document.getElementById('ps-downloads-list');
    if (!container) return;
    container.innerHTML = '<p class="ps-loading">در حال بارگذاری…</p>';

    try {
      const data = await PanelShop.api('GET', 'user/downloads');

      if (!data.downloads || !data.downloads.length) {
        container.innerHTML = '<p class="ps-loading">فایلی برای دانلود وجود ندارد</p>';
        return;
      }

      container.innerHTML = data.downloads.map((dl) => `
        <div class="ps-order-card">
          <div class="ps-order-card-inner">
            <strong>${esc(dl.product)}</strong>
            <p style="font-size:13px;color:var(--ps-surface-500);margin:4px 0">${esc(dl.name)}</p>
            ${dl.expires ? `<p style="font-size:12px;color:var(--ps-surface-400)">انقضا: ${esc(dl.expires)}</p>` : ''}
            <a href="${esc(dl.download_url)}" class="ps-btn ps-btn-primary" style="margin-top:12px;font-size:13px;padding:8px 16px" download>دانلود</a>
          </div>
        </div>
      `).join('');
    } catch (err) {
      container.innerHTML = '<p class="ps-loading">خطا در بارگذاری</p>';
    }
  }

  async function loadAddresses() {
    const container = document.getElementById('ps-addresses-list');
    if (!container) return;
    container.innerHTML = '<p class="ps-loading">در حال بارگذاری…</p>';

    try {
      const data = await Addr().fetch();
      cachedAddresses = Addr().filter(data.addresses);

      if (!cachedAddresses.length) {
        container.innerHTML = `<p class="ps-address-empty-hint">${Addr().EMPTY_HINT}</p>`;
        return;
      }

      container.innerHTML = cachedAddresses.map((addr) => {
        const id = esc(addr.id);
        const label = esc(addr.label || 'آدرس');
        const addrLine = `${provinceName(addr.state)}، ${esc(addr.city)}، ${esc(addr.address_1)}`;
        const meta = `کد پستی: ${esc(addr.postcode || '—')} | تلفن: ${esc(addr.phone || '—')}`;

        return `
        <div class="ps-address-dashboard-card" data-id="${id}">
          <div class="ps-address-dashboard-head">
            <div class="ps-address-dashboard-title">
              <span class="ps-address-pin-icon" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
              </span>
              <strong>${label}</strong>
            </div>
            <div class="ps-address-card-actions">
              <button type="button" class="ps-icon-btn ps-edit-address" data-id="${id}" aria-label="ویرایش">${Addr().ICON_EDIT}</button>
              <button type="button" class="ps-icon-btn ps-icon-btn-danger ps-delete-address" data-id="${id}" aria-label="حذف">${Addr().ICON_DELETE}</button>
            </div>
          </div>
          <p class="ps-address-text">${addrLine}</p>
          <p class="ps-address-meta">${meta}</p>
        </div>
        `;
      }).join('');

      container.querySelectorAll('.ps-delete-address').forEach((btn) => {
        btn.addEventListener('click', async (e) => {
          e.stopPropagation();
          const confirmed = await Addr().confirmDelete();
          if (!confirmed) return;
          try {
            const res = await Addr().remove(btn.dataset.id);
            cachedAddresses = Addr().filter(res?.addresses);
            loadAddresses();
          } catch (err) {
            alert(err.message);
          }
        });
      });

      container.querySelectorAll('.ps-edit-address').forEach((btn) => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          openAddressModal(btn.dataset.id);
        });
      });
    } catch (err) {
      container.innerHTML = '<p class="ps-loading">خطا در بارگذاری</p>';
    }
  }

  function openAddressModal(id) {
    const modal = document.getElementById('ps-address-modal');
    const addr = id ? cachedAddresses.find((a) => String(a.id) === String(id)) : null;

    if (modal) PanelShop.clearModalError(modal);

    document.getElementById('ps-address-modal-title').textContent = id ? 'ویرایش آدرس' : 'افزودن آدرس جدید';
    document.getElementById('ps-address-id').value = id ? String(id) : '';
    document.getElementById('ps-addr-label').value = addr?.label || '';
    document.getElementById('ps-addr-first-name').value = addr?.first_name || '';
    document.getElementById('ps-addr-last-name').value = addr?.last_name || '';
    document.getElementById('ps-addr-phone').value = addr?.phone || '';
    document.getElementById('ps-addr-state').value = normalizeState(addr?.state || '');
    document.getElementById('ps-addr-city').value = addr?.city || '';
    document.getElementById('ps-addr-address').value = addr?.address_1 || '';
    document.getElementById('ps-addr-postcode').value = addr?.postcode || '';

    if (modal) {
      modal.style.display = 'flex';
      modal.setAttribute('aria-hidden', 'false');
      PanelShop.bindPostcodeInputs(modal);
    }
  }

  function closeAddressModal() {
    const modal = document.getElementById('ps-address-modal');
    if (modal) {
      modal.style.display = 'none';
      modal.setAttribute('aria-hidden', 'true');
    }
    const idField = document.getElementById('ps-address-id');
    if (idField) idField.value = '';
  }

  document.getElementById('ps-add-address-btn')?.addEventListener('click', () => {
    openAddressModal(null);
  });

  document.querySelectorAll('#ps-address-modal [data-close-modal]').forEach((el) => {
    el.addEventListener('click', closeAddressModal);
  });

  document.getElementById('ps-save-address')?.addEventListener('click', async () => {
    const modal = document.getElementById('ps-address-modal');
    const data = {
      label: document.getElementById('ps-addr-label').value.trim(),
      first_name: document.getElementById('ps-addr-first-name').value.trim(),
      last_name: document.getElementById('ps-addr-last-name').value.trim(),
      phone: document.getElementById('ps-addr-phone').value.trim(),
      state: document.getElementById('ps-addr-state').value,
      city: document.getElementById('ps-addr-city').value.trim(),
      address_1: document.getElementById('ps-addr-address').value.trim(),
      postcode: document.getElementById('ps-addr-postcode').value.trim(),
    };

    const validationErr = Addr().validate(data);
    if (validationErr) {
      PanelShop.showModalError(modal, validationErr);
      return;
    }
    PanelShop.clearModalError(modal);
    const payload = Addr().normalize(data);

    const btn = document.getElementById('ps-save-address');
    if (btn) {
      btn.disabled = true;
      btn.classList.add('is-loading');
    }

    try {
      const editId = document.getElementById('ps-address-id')?.value || '';
      await Addr().save(payload, editId || null);
      closeAddressModal();
      await loadAddresses();
    } catch (err) {
      PanelShop.showModalError(modal, err.message);
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.classList.remove('is-loading');
      }
    }
  });

  document.getElementById('ps-save-account')?.addEventListener('click', async () => {
    const msgEl = document.getElementById('ps-account-message');
    const passwordInput = document.getElementById('ps-account-password');
    const currentInput = document.getElementById('ps-account-current-password');
    const payload = {
      first_name: document.getElementById('ps-account-first-name').value,
      last_name: document.getElementById('ps-account-last-name').value,
      email: document.getElementById('ps-account-email').value,
      password: passwordInput?.value || '',
    };
    if (currentInput) {
      payload.current_password = currentInput.value || '';
    }
    try {
      await PanelShop.api('POST', 'user/account', payload);
      PanelShop.showMessage(msgEl, 'تغییرات با موفقیت ذخیره شد', 'success');
      if (passwordInput) passwordInput.value = '';
      if (currentInput) currentInput.value = '';
    } catch (err) {
      PanelShop.showMessage(msgEl, err.message, 'error');
    }
  });

  async function loadWishlist() {
    const container = document.getElementById('ps-wishlist-grid');
    if (!container) return;

    try {
      const data = await PanelShop.api('GET', 'user/wishlist');

      if (!data.products || !data.products.length) {
        container.innerHTML = '<p class="ps-loading">لیست علاقه‌مندی خالی است</p>';
        return;
      }

      container.innerHTML = data.products.map((p) => `
        <div class="ps-wishlist-item">
          ${productThumb(p.image, 'ps-wishlist-thumb')}
          <div class="ps-wishlist-item-info">
            <strong>${esc(p.name)}</strong>
            <span>${PanelShop.formatPriceHtml(p.price)}</span>
            <a href="${esc(p.url)}" class="ps-btn ps-btn-primary">مشاهده محصول</a>
          </div>
        </div>
      `).join('');
    } catch (err) {
      container.innerHTML = '<p class="ps-loading">خطا در بارگذاری</p>';
    }
  }

  async function loadNotifications() {
    const container = document.getElementById('ps-notifications-list');
    if (!container) return;

    try {
      const data = await PanelShop.api('GET', 'user/notifications');

      if (!data.notifications || !data.notifications.length) {
        container.innerHTML = '<p class="ps-loading">اعلانی وجود ندارد</p>';
        return;
      }

      container.innerHTML = data.notifications.map((n) => `
        <div class="ps-notification-card ${n.is_read ? 'is-read' : 'unread'}">
          ${!n.is_read ? '<span class="ps-notif-unread-dot" aria-hidden="true"></span>' : ''}
          <div class="ps-notification-card-body">
            <strong>${esc(n.title)}</strong>
            <p class="ps-notif-message">${esc(n.message)}</p>
            <span class="ps-notif-time">
              ${window.PanelShopIcons ? PanelShopIcons.svg('clock', 12) : ''}
              ${esc(formatRelativeTime(n.date))}
            </span>
          </div>
          ${notifIconHtml(n)}
        </div>
      `).join('');
    } catch (err) {
      container.innerHTML = '<p class="ps-loading">خطا در بارگذاری</p>';
    }
  }

  document.getElementById('ps-new-ticket-btn')?.addEventListener('click', openSupportModal);
  document.querySelectorAll('[data-close-support-modal]').forEach((el) => {
    el.addEventListener('click', closeSupportModal);
  });

  document.getElementById('ps-send-support')?.addEventListener('click', () => {
    const subject = document.getElementById('ps-support-subject')?.value?.trim();
    const message = document.getElementById('ps-support-message')?.value?.trim();
    const msgEl = document.getElementById('ps-support-message-box');

    if (!subject || !message) {
      PanelShop.showMessage(msgEl, 'موضوع و پیام را وارد کنید.', 'error');
      return;
    }

    const tickets = getSupportTickets();
    const id = 'T-' + String(Date.now()).slice(-5);
    const today = new Date();
    const date = today.toLocaleDateString('fa-IR');
    tickets.unshift({ id, subject, status: 'waiting', date, message });
    saveSupportTickets(tickets);
    loadSupportTickets();
    closeSupportModal();
    document.getElementById('ps-support-subject').value = '';
    document.getElementById('ps-support-message').value = '';
    PanelShop.showMessage(msgEl, 'تیکت شما ثبت شد. به‌زودی پاسخ می‌دهیم.', 'success');
  });
});

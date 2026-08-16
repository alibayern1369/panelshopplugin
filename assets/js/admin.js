/**
 * PanelShop Admin Panel — Phase D (13 tabs complete)
 */
document.addEventListener('DOMContentLoaded', () => {
  const admin = document.getElementById('panelshop-admin');
  if (!admin || typeof panelshopAdmin === 'undefined') return;

  let settings = JSON.parse(JSON.stringify(panelshopAdmin.settings));
  let modalState = null;

  const tabLabels = panelshopAdmin.tabLabels || {
    general: 'تنظیمات عمومی',
    styling: 'ظاهر و برندینگ',
    dashboard: 'داشبورد کاربری',
    cart: 'سبد خرید',
    header: 'هدر',
    legal: 'صفحات محتوا',
    auth: 'ورود / ثبت‌نام',
    otp: 'رمز یکبار مصرف',
    sms: 'سرویس پیامک',
    api: 'وب سرویس / API',
    notifications: 'اعلان‌ها',
    security: 'امنیت',
    integrations: 'یکپارچه‌سازی',
    elementor: 'ویجت‌های المنتور',
  };

  const headerDefaults = panelshopAdmin.headerDefaults || {
    mini_account_enabled: true,
    mini_account_icon: '',
    mini_account_position: 'right',
    mini_account_guest_title: 'ورود / ثبت‌نام',
    mini_account_guest_text: 'با شماره موبایل وارد شوید',
    mini_account_guest_button: 'ورود به حساب',
    header_search_enabled: true,
    header_search_icon: '',
    header_search_expanded_width: 260,
    header_search_placeholder: 'جستجو در محصولات...',
    header_search_min_chars: 2,
    header_search_results_limit: 6,
  };

  function ensureHeaderSettings() {
    if (!settings.header || typeof settings.header !== 'object' || Array.isArray(settings.header)) {
      settings.header = { ...headerDefaults };
      return;
    }
    settings.header = { ...headerDefaults, ...settings.header };
  }

  ensureHeaderSettings();

  const dashboardTabDefs = [
    { key: 'overview', label: 'نمای کلی', icon: 'chart' },
    { key: 'orders', label: 'سفارشات', icon: 'package' },
    { key: 'downloads', label: 'دانلودها', icon: 'download' },
    { key: 'addresses', label: 'آدرس‌ها', icon: 'pin' },
    { key: 'account', label: 'جزئیات حساب', icon: 'user' },
    { key: 'wishlist', label: 'علاقه‌مندی‌ها', icon: 'heart' },
    { key: 'notifications', label: 'اعلان‌ها', icon: 'bell' },
    { key: 'support', label: 'پشتیبانی', icon: 'headset' },
    { key: 'branches', label: 'شعب حضوری', icon: 'store' },
  ];

  const elementorWidgets = [
    { key: 'widget_auth', label: 'فرم ورود / ثبت‌نام', desc: 'احراز هویت با OTP' },
    { key: 'widget_checkout', label: 'تسویه حساب', desc: 'چک‌اوت ۳ مرحله‌ای' },
    { key: 'widget_dashboard', label: 'داشبورد کاربری', desc: 'پنل حساب کاربری' },
    { key: 'widget_cart', label: 'سبد خرید', desc: 'ویجت سبد خرید' },
    { key: 'widget_mini_cart', label: 'مینی‌کارت هدر', desc: 'سبد خرید کشویی با هاور' },
    { key: 'widget_mini_account', label: 'مینی حساب هدر', desc: 'ورود و منوی حساب کاربری' },
    { key: 'widget_header_search', label: 'جستجوی هدر', desc: 'آیکون جستجو با باز شدن ورودی' },
    { key: 'widget_mobile_search', label: 'جستجوی موبایل', desc: 'نوار جستجوی تمام‌عرض برای منوی کناری' },
    { key: 'widget_product_cart', label: 'افزودن به سبد محصول', desc: 'باکس قیمت و دکمه خرید' },
    { key: 'widget_product_variations', label: 'متغیرهای محصول', desc: 'انتخاب رنگ و سایز' },
    { key: 'widget_product_price', label: 'قیمت محصول', desc: 'لوپ/کارت — چینش، عرض و سایز فونت' },
    { key: 'widget_product_gallery', label: 'گالری محصول', desc: 'تصاویر محصول — دسکتاپ، موبایل و لایت‌باکس' },
    { key: 'widget_product_colors', label: 'رنگ‌های محصول', desc: 'دایره‌های رنگی لوپ — غیرکلیکی' },
    { key: 'widget_product_attributes', label: 'ویژگی‌های محصول', desc: 'کارت‌های مشخصات — بدون عنوان' },
    { key: 'widget_product_card_meta', label: 'قیمت + رنگ کارت', desc: 'یک سطر — رنگ راست، قیمت چپ' },
    { key: 'widget_product_single_actions', label: 'علاقه‌مندی و اشتراک محصول', desc: 'صفحه تکی — عمودی: قلب + اشتراک' },
    { key: 'widget_product_card_wishlist', label: 'علاقه‌مندی کارت', desc: 'لوپ/کارت — فقط آیکون قلب' },
    { key: 'widget_thankyou', label: 'صفحه تشکر', desc: 'تأیید سفارش' },
  ];

  const panelsContainer = document.getElementById('ps-admin-panels');

  function esc(str) {
    const div = document.createElement('div');
    div.textContent = str == null ? '' : String(str);
    return div.innerHTML;
  }

  function infoBox(text) {
    return `<div class="ps-admin-info">${esc(text)}</div>`;
  }

  function adminIcon(name) {
    return window.PanelShopIcons ? PanelShopIcons.svg(name) : '';
  }

  function methodPreviewHtml(m, type) {
    if (m.logo) {
      return `<img src="${esc(m.logo)}" alt="">`;
    }
    const iconKey = m.icon || (type === 'shipping' ? 'package' : 'card');
    if (window.PanelShopIcons) {
      return PanelShopIcons.methodIconHtml({ icon: iconKey });
    }
    return '';
  }

  function field(group, key, label, value, type = 'text', attrs = '') {
    const v = value == null ? '' : value;
    return `<div class="ps-field"><label>${label}</label><input type="${type}" data-group="${group}" data-key="${key}" value="${esc(v)}" ${attrs}></div>`;
  }

  function textareaField(group, key, label, value, rows = 3) {
    return `<div class="ps-field"><label>${label}</label><textarea data-group="${group}" data-key="${key}" rows="${rows}">${esc(value || '')}</textarea></div>`;
  }

  function selectField(group, key, label, options, value) {
    return `<div class="ps-field"><label>${label}</label><select data-group="${group}" data-key="${key}">
      ${options.map((o) => `<option value="${esc(o.value)}" ${String(value) === String(o.value) ? 'selected' : ''}>${esc(o.label)}</option>`).join('')}
    </select></div>`;
  }

  function toggleField(group, key, label, checked, desc = '') {
    return `<div class="ps-toggle">
      <div><label>${label}</label>${desc ? `<p class="ps-toggle-desc">${esc(desc)}</p>` : ''}</div>
      <button type="button" class="ps-switch ${checked ? 'on' : ''}" data-group="${group}" data-key="${key}" data-type="toggle"></button>
    </div>`;
  }

  function mediaField(group, key, label, url) {
    const id = `ps-media-${group}-${key}`;
    return `<div class="ps-field ps-media-field">
      <label>${esc(label)}</label>
      <div class="ps-media-row">
        <input type="url" id="${id}" data-group="${group}" data-key="${key}" value="${esc(url || '')}" class="ps-input" dir="ltr" placeholder="https://...">
        <button type="button" class="button ps-media-pick" data-target="${id}">انتخاب</button>
        <button type="button" class="button ps-media-clear" data-target="${id}">حذف</button>
      </div>
      <div class="ps-media-preview" data-preview-for="${id}" ${url ? '' : 'hidden'}>${url ? `<img src="${esc(url)}" alt="">` : ''}</div>
    </div>`;
  }

  function pageLinksCard() {
    const pages = panelshopAdmin.pages || {};
    const items = [
      ['auth', 'صفحه ورود'],
      ['checkout', 'صفحه تسویه'],
      ['dashboard', 'صفحه داشبورد'],
      ['cart', 'صفحه سبد'],
      ['thankyou', 'صفحه تشکر'],
      ['about', 'درباره ما'],
      ['contact', 'تماس با ما'],
      ['terms', 'قوانین و مقررات'],
      ['returns', 'سیاست مرجوعی'],
    ];
    const rows = items.map(([k, label]) => {
      const url = pages[k];
      return `<div class="ps-page-link-row"><span>${label}</span>${url ? `<a href="${esc(url)}" target="_blank" rel="noopener">${esc(url)}</a>` : '<em>ایجاد نشده</em>'}</div>`;
    }).join('');
    const missing = items.some(([k]) => !pages[k]);
    const actionBtn = missing
      ? '<button type="button" class="button button-primary" id="ps-ensure-pages">ساخت صفحات گم‌شده</button>'
      : '';
    return `<div class="ps-admin-card" id="ps-pages-card"><h3>صفحات پلاگین</h3>${infoBox('اگر افزونه را حذف و دوباره نصب کردید، ممکن است شناسه صفحات قدیمی در دیتابیس مانده باشد. با دکمه زیر یا به‌روزرسانی افزونه، صفحات دوباره ساخته می‌شوند.')}${rows}${actionBtn ? `<div class="ps-admin-actions">${actionBtn}</div>` : ''}</div>`;
  }

  function renderMethodsList(methods, type) {
    if (!methods.length) return '<p class="ps-muted">روشی تعریف نشده</p>';
    return `<div class="ps-methods-list">${methods.map((m, i) => `
      <div class="ps-method-item">
        <span class="ps-method-emoji">${methodPreviewHtml(m, type)}</span>
        <div class="ps-method-item-info">
          <strong>${esc(m.name)} ${m.enabled ? '' : '<span class="ps-badge-off">غیرفعال</span>'}</strong>
          <span>${esc(m.desc || '')}</span>
          ${type === 'shipping' ? `<small>${Number(m.price) === 0 ? 'رایگان' : Number(m.price).toLocaleString('fa-IR') + ' تومان'} ${m.time ? '• ' + esc(m.time) : ''}</small>` : ''}
          ${type === 'payment' && m.type === 'redirect' ? '<small>لینک پرداخت</small>' : ''}
        </div>
        <div class="ps-method-item-actions">
          <button type="button" class="ps-btn-sm ps-edit-method" data-type="${type}" data-index="${i}">ویرایش</button>
          <button type="button" class="ps-btn-sm danger ps-remove-method" data-type="${type}" data-index="${i}">حذف</button>
        </div>
      </div>
    `).join('')}</div>`;
  }

  function renderDashboardTabs(enabled) {
    const list = Array.isArray(enabled) ? enabled : [];
    return dashboardTabDefs.map((tab) => {
      const on = list.includes(tab.key);
      return `<label class="ps-tab-check">
        <input type="checkbox" data-dashboard-tab="${tab.key}" ${on ? 'checked' : ''}>
        <span class="ps-tab-check-icon">${adminIcon(tab.icon)}</span>
        <span>${tab.label}</span>
        <span class="ps-tab-check-status ${on ? 'on' : ''}">${on ? 'فعال' : 'غیرفعال'}</span>
      </label>`;
    }).join('');
  }

  function getHeaderPanelHtml() {
    const tpl = document.getElementById('ps-tpl-panel-header');
    if (tpl && tpl.innerHTML.trim()) {
      return tpl.innerHTML;
    }
    return `<div class="ps-admin-card"><h3>هدر</h3><p class="ps-muted">خطا در بارگذاری تنظیمات هدر. صفحه را رفرش کنید.</p></div>`;
  }

  function renderPanelContent(tab) {
    const s = settings[tab] || {};

    switch (tab) {
      case 'general':
        return `
          <div class="ps-admin-card"><h3>تنظیمات عمومی</h3>
            ${field('general', 'plugin_name', 'نام پلاگین / فروشگاه', s.plugin_name)}
            ${field('general', 'store_phone', 'تلفن فروشگاه', s.store_phone, 'tel', 'dir="ltr"')}
            ${field('general', 'store_email', 'ایمیل فروشگاه', s.store_email, 'email', 'dir="ltr"')}
            ${field('general', 'currency_label', 'برچسب واحد پول (متن جایگزین)', s.currency_label || 'تومان')}
            ${infoBox('SVG واحد پول: از کتابخانه رسانه یک فایل SVG انتخاب کنید. در همه بخش‌های قیمت (کارت، تکی، موبایل، سبد) به‌جای متن «تومان» نمایش داده می‌شود.')}
            <div class="ps-field ps-media-field">
              <label>آیکون SVG واحد پول</label>
              <div class="ps-media-row">
                <input type="url" id="ps-currency-icon-url" data-group="general" data-key="currency_icon" value="${esc(s.currency_icon || '')}" class="ps-input" dir="ltr" placeholder="https://.../toman.svg">
                <button type="button" class="button" id="ps-currency-icon-pick">انتخاب SVG</button>
                <button type="button" class="button" id="ps-currency-icon-clear">حذف</button>
              </div>
              <div id="ps-currency-icon-preview" class="ps-media-preview" ${s.currency_icon ? '' : 'hidden'}>${s.currency_icon ? `<img src="${esc(s.currency_icon)}" alt="">` : ''}</div>
            </div>
            ${field('general', 'currency_icon_height', 'ارتفاع پیش‌فرض SVG واحد پول (px)', s.currency_icon_height || 20, 'number', 'dir="ltr" min="10" max="48"')}
            ${field('general', 'redirect_after_login', 'آدرس ریدایرکت پس از ورود (اختیاری)', s.redirect_after_login, 'url', 'dir="ltr" placeholder="https://"')}
            <div class="ps-field-row">
              ${field('general', 'developer_name', 'طراح / توسعه‌دهنده', s.developer_name || 'علی دلاور')}
              ${field('general', 'developer_phone', 'تلفن توسعه‌دهنده', s.developer_phone || '09358807027', 'tel', 'dir="ltr"')}
            </div>
            ${field('general', 'developer_url', 'وب‌سایت توسعه‌دهنده', s.developer_url || 'https://klandweb.ir', 'url', 'dir="ltr"')}
          </div>
          ${pageLinksCard()}`;

      case 'styling':
        return `
          <div class="ps-admin-card"><h3>ظاهر و برندینگ</h3>
            ${infoBox('رنگ‌ها و فونت در استایل فرانت‌اند و پنل ادمین اعمال می‌شوند.')}
            <div class="ps-field-row">
              ${field('styling', 'primary_color', 'رنگ اصلی', s.primary_color || '#2563eb', 'color')}
              ${field('styling', 'accent_color', 'رنگ تأکید', s.accent_color || '#22c55e', 'color')}
            </div>
            ${selectField('styling', 'font_family', 'فونت کلی افزونه', [
              { value: 'Vazirmatn', label: 'وزیرمتن' },
              { value: 'IRANSans', label: 'ایران‌سنس (از تم/سیستم)' },
              { value: 'Ravagh', label: 'Ravagh (از تم/Elementor)' },
              { value: 'Yekan', label: 'یکان (از تم/سیستم)' },
              { value: 'elementor', label: 'تایپوگرافی Elementor' },
              { value: 'system-ui', label: 'فونت سیستم' },
            ], s.font_family || 'Vazirmatn')}
            ${field('styling', 'border_radius', 'شعاع گوشه (px)', s.border_radius || 12, 'number')}
            ${field('styling', 'layout_max_width', 'عرض کانتینر صفحات (px)', s.layout_max_width || 1280, 'number', 'dir="ltr" min="960" max="1920"')}
            ${toggleField('styling', 'rtl_enabled', 'فعال‌سازی RTL', s.rtl_enabled !== false, 'چینش راست‌به‌چپ برای فارسی')}
          </div>`;

      case 'dashboard':
        return `
          <div class="ps-admin-card"><h3>بخش‌های داشبورد</h3>
            ${infoBox('تب‌های غیرفعال در داشبورد کاربر نمایش داده نمی‌شوند.')}
            <div class="ps-tab-checklist">${renderDashboardTabs(s.enabled_tabs)}</div>
          </div>
          <div class="ps-admin-card"><h3>ویجت‌های نمای کلی</h3>
            ${toggleField('dashboard', 'show_stats', 'نمایش آمار خرید', s.show_stats !== false)}
            ${toggleField('dashboard', 'show_recent_orders', 'نمایش سفارشات اخیر', s.show_recent_orders !== false)}
          </div>
          <div class="ps-admin-card"><h3>بخش پشتیبانی</h3>
            ${infoBox('شماره‌های تماس در تب «پشتیبانی» داشبورد کاربر نمایش داده می‌شوند.')}
            ${field('dashboard', 'support_title', 'عنوان بخش', s.support_title || 'پشتیبانی فروشگاه')}
            ${field('dashboard', 'support_subtitle', 'زیرعنوان', s.support_subtitle || 'برای پیگیری سفارش یا سوالات با ما در تماس باشید')}
            <div class="ps-field-row">
              ${field('dashboard', 'support_phone', 'تلفن ثابت / وبسایت', s.support_phone || '', 'tel', 'dir="ltr" placeholder="051-12345678"')}
              ${field('dashboard', 'support_mobile', 'موبایل پشتیبانی', s.support_mobile || '', 'tel', 'dir="ltr" placeholder="09123456789"')}
            </div>
            ${field('dashboard', 'support_hours', 'ساعات پاسخگویی', s.support_hours || 'شنبه تا پنج‌شنبه، ۹ تا ۱۸')}
          </div>`;

      case 'cart':
        return `
          <div class="ps-admin-card"><h3>تنظیمات سبد خرید</h3>
            ${toggleField('cart', 'mini_cart_enabled', 'سبد خرید کشویی', s.mini_cart_enabled !== false)}
            ${toggleField('cart', 'ajax_add_to_cart', 'به‌روزرسانی آجاکسی', s.ajax_add_to_cart !== false)}
            ${toggleField('cart', 'show_item_count', 'نمایش تعداد روی آیکون', s.show_item_count !== false)}
            ${selectField('cart', 'side_cart_position', 'موقعیت پنل', [
              { value: 'right', label: 'راست' },
              { value: 'left', label: 'چپ' },
            ], s.side_cart_position || 'right')}
            ${field('cart', 'continue_shopping_text', 'متن دکمه ادامه خرید', s.continue_shopping_text || 'ادامه خرید')}
            ${field('cart', 'empty_cart_text', 'متن سبد خالی', s.empty_cart_text || 'سبد خرید شما خالی است')}
            ${infoBox('آیکون مینی‌کارت در تب «هدر» تنظیم می‌شود.')}
          </div>
          <div class="ps-admin-card"><h3>باکس خرید محصول</h3>
            <div class="ps-field-row">
              ${field('cart', 'add_to_cart_btn_color', 'رنگ دکمه افزودن', s.add_to_cart_btn_color || '#2563eb', 'color')}
              ${field('cart', 'add_to_cart_btn_hover', 'رنگ دکمه (هاور)', s.add_to_cart_btn_hover || '#1d4ed8', 'color')}
            </div>
            ${field('cart', 'warranty_text', 'متن گارانتی', s.warranty_text || 'گارانتی اصالت و سلامت فیزیکی کالا')}
            ${field('cart', 'low_stock_threshold', 'آستانه موجودی کم (موبایل)', s.low_stock_threshold || 5, 'number', 'min="1" max="99"')}
          </div>
          <div class="ps-admin-card"><h3>شورت‌کدهای صفحه محصول</h3>
            ${infoBox('در Elementor دو ستون: ستون راست متغیرها، ستون چپ افزودن به سبد. روی صفحه تک‌محصول نیازی به product_id نیست.')}
            <div class="ps-shortcode-row">
              <label>متغیرها</label>
              <div class="ps-inline-actions">
                <input type="text" readonly value="[panelshop_product_variations]" class="ps-shortcode-input" dir="ltr">
                <button type="button" class="button ps-copy-shortcode" data-shortcode="[panelshop_product_variations]">کپی</button>
              </div>
            </div>
            <div class="ps-shortcode-row">
              <label>افزودن به سبد</label>
              <div class="ps-inline-actions">
                <input type="text" readonly value="[panelshop_add_to_cart]" class="ps-shortcode-input" dir="ltr">
                <button type="button" class="button ps-copy-shortcode" data-shortcode="[panelshop_add_to_cart]">کپی</button>
              </div>
            </div>
            ${infoBox('در Loop Grid یا کارت محصول product_id را خالی بگذارید — قیمت همان محصول لوپ نمایش داده می‌شود.')}
            <div class="ps-shortcode-row">
              <label>قیمت + رنگ کارت</label>
              <div class="ps-inline-actions">
                <input type="text" readonly value="[panelshop_product_card_meta max_visible=&quot;3&quot;]" class="ps-shortcode-input" dir="ltr">
                <button type="button" class="button ps-copy-shortcode" data-shortcode='[panelshop_product_card_meta max_visible="3"]'>کپی</button>
              </div>
            </div>
            <div class="ps-shortcode-row">
              <label>رنگ‌های محصول</label>
              <div class="ps-inline-actions">
                <input type="text" readonly value="[panelshop_product_colors max_visible=&quot;4&quot;]" class="ps-shortcode-input" dir="ltr">
                <button type="button" class="button ps-copy-shortcode" data-shortcode='[panelshop_product_colors max_visible="4"]'>کپی</button>
              </div>
            </div>
            <div class="ps-shortcode-row">
              <label>قیمت محصول</label>
              <div class="ps-inline-actions">
                <input type="text" readonly value="[panelshop_product_price]" class="ps-shortcode-input" dir="ltr">
                <button type="button" class="button ps-copy-shortcode" data-shortcode="[panelshop_product_price]">کپی</button>
              </div>
            </div>
            <div class="ps-shortcode-row">
              <label>نمونه Elementor (دو ستون)</label>
              <div class="ps-inline-actions">
                <input type="text" readonly value="[panelshop_product_variations] | [panelshop_add_to_cart]" class="ps-shortcode-input" dir="ltr">
                <button type="button" class="button ps-copy-shortcode" data-shortcode="[panelshop_product_variations] | [panelshop_add_to_cart]">کپی</button>
              </div>
            </div>
          </div>`;

      case 'header':
        return getHeaderPanelHtml();

      case 'auth':
        return `
          <div class="ps-admin-card"><h3>ورود و ثبت‌نام</h3>
            ${infoBox('جریان OTP: شماره موبایل → کد تأیید → ورود یا تکمیل نام (کاربر جدید)')}
            ${toggleField('auth', 'otp_login_only', 'ورود فقط با OTP', s.otp_login_only !== false, 'غیرفعال کردن ورود با رمز عبور')}
            ${toggleField('auth', 'auto_register', 'ثبت‌نام خودکار', s.auto_register !== false, 'ایجاد حساب برای شماره‌های جدید')}
            ${toggleField('auth', 'require_name', 'الزامی بودن نام', s.require_name !== false, 'نام و نام خانوادگی برای کاربران جدید')}
            ${toggleField('auth', 'custom_auth_page', 'صفحه ورود سفارشی', s.custom_auth_page !== false)}
            ${field('auth', 'redirect_url', 'آدرس ریدایرکت پس از ورود', s.redirect_url, 'url', 'dir="ltr" placeholder="خالی = داشبورد"')}
          </div>
          <div class="ps-admin-card"><h3>متون صفحه ورود</h3>
            ${field('auth', 'auth_page_title', 'عنوان', s.auth_page_title || 'ورود یا ثبت‌نام')}
            ${field('auth', 'auth_page_subtitle', 'زیرعنوان', s.auth_page_subtitle || 'شماره موبایل خود را وارد کنید')}
            ${field('auth', 'auth_button_text', 'متن دکمه', s.auth_button_text || 'ادامه')}
            ${field('auth', 'auth_store_subtitle', 'زیرعنوان فروشگاه', s.auth_store_subtitle || 'فروشگاه آنلاین شما')}
            ${field('auth', 'auth_powered_text', 'متن پاور فوتر', s.auth_powered_text || 'قدرت گرفته از پنل‌شاپ')}
            <div class="ps-field">
              <label>لوگو صفحه ورود</label>
              <div class="ps-inline-actions">
                <input type="text" id="ps-auth-logo-url" data-group="auth" data-key="auth_logo" value="${esc(s.auth_logo || '')}" dir="ltr" placeholder="https://...">
                <button type="button" class="button" id="ps-auth-logo-pick">انتخاب تصویر</button>
                <button type="button" class="button" id="ps-auth-logo-clear">حذف</button>
              </div>
              <div id="ps-auth-logo-preview" class="ps-logo-preview" ${s.auth_logo ? '' : 'hidden'}">${s.auth_logo ? `<img src="${esc(s.auth_logo)}" alt="">` : ''}</div>
            </div>
          </div>`;

      case 'otp':
        return `
          <div class="ps-admin-card"><h3>تنظیمات OTP</h3>
            ${toggleField('otp', 'otp_enabled', 'فعال‌سازی OTP', s.otp_enabled !== false)}
            <div class="ps-field-row">
              ${field('otp', 'code_length', 'طول کد', s.code_length || 5, 'number', 'min="4" max="8"')}
              ${field('otp', 'expiry_seconds', 'انقضا (ثانیه)', s.expiry_seconds || 120, 'number')}
            </div>
            <div class="ps-field-row">
              ${field('otp', 'max_attempts', 'حداکثر تلاش', s.max_attempts || 5, 'number')}
              ${field('otp', 'resend_cooldown', 'فاصله ارسال مجدد (ثانیه)', s.resend_cooldown || 120, 'number')}
            </div>
            ${field('otp', 'phone_hourly_limit', 'محدودیت ارسال برای هر شماره (در ساعت)', s.phone_hourly_limit || 5, 'number')}
            ${toggleField('otp', 'email_fallback', 'ارسال کد از طریق ایمیل (fallback)', !!s.email_fallback, 'وقتی SMS در دسترس نیست')}
            ${toggleField('otp', 'rate_limit_enabled', 'محدودیت نرخ ارسال', s.rate_limit_enabled !== false)}
            ${toggleField('otp', 'lock_after_fail', 'قفل موقت پس از خطا', s.lock_after_fail !== false)}
          </div>`;

      case 'sms': {
        const provider = s.provider || 'melipayamak';
        return `
          <div class="ps-admin-card"><h3>سرویس پیامک</h3>
            ${selectField('sms', 'provider', 'ارائه‌دهنده', [
              { value: 'mock', label: 'آزمایشی (بدون ارسال واقعی)' },
              { value: 'melipayamak', label: 'ملی‌پیامک' },
              { value: 'kavenegar', label: 'کاوه‌نگار' },
              { value: 'custom', label: 'API سفارشی' },
            ], provider)}
            <div class="ps-provider-panel" data-provider="melipayamak" style="${provider === 'melipayamak' ? '' : 'display:none'}">
              ${field('sms', 'melipayamak_username', 'نام کاربری ملی‌پیامک', s.melipayamak_username)}
              ${field('sms', 'melipayamak_password', 'رمز ملی‌پیامک', s.melipayamak_password, 'password')}
              ${field('sms', 'melipayamak_from', 'شماره ارسال (SendSMS / SendOtp)', s.melipayamak_from, 'text', 'dir="ltr"')}
              ${field('sms', 'melipayamak_otp_body_id', 'کد متن الگو OTP (bodyId)', s.melipayamak_otp_body_id || '', 'text', 'dir="ltr" placeholder="مثال: 123456"')}
              ${field('sms', 'melipayamak_order_body_id', 'کد متن الگو سفارش مدیر (bodyId)', s.melipayamak_order_body_id || '', 'text', 'dir="ltr" placeholder="مثال: 654321"')}
              ${field('sms', 'melipayamak_customer_order_body_id', 'کد متن الگو ثبت سفارش مشتری (bodyId)', s.melipayamak_customer_order_body_id || '', 'text', 'dir="ltr" placeholder="مثال: 789012"')}
              <p class="ps-hint">برای <strong>خط خدماتی پترن</strong> کد bodyId از پنل ملی‌پیامک را وارد کنید. OTP: <code>{0}</code> = کد. سفارش مدیر: ۷ متغیر (<code>{0}</code> نام، <code>{1}</code> شماره، …). ثبت سفارش مشتری: ۴ متغیر — <code>{0}</code> نام، <code>{1}</code> کد سفارش، <code>{2}</code> مبلغ، <code>{3}</code> وضعیت.</p>
            </div>
            <div class="ps-provider-panel" data-provider="kavenegar" style="${provider === 'kavenegar' ? '' : 'display:none'}">
              ${field('sms', 'kavenegar_api_key', 'API Key کاوه‌نگار', s.kavenegar_api_key, 'text', 'dir="ltr"')}
              ${field('sms', 'kavenegar_sender', 'شماره ارسال', s.kavenegar_sender, 'text', 'dir="ltr"')}
            </div>
            <div class="ps-provider-panel" data-provider="custom" style="${provider === 'custom' ? '' : 'display:none'}">
              ${field('sms', 'custom_api_url', 'آدرس API', s.custom_api_url, 'url', 'dir="ltr"')}
              ${field('sms', 'custom_api_key', 'کلید API', s.custom_api_key, 'text', 'dir="ltr"')}
            </div>
            <div class="ps-provider-panel" data-provider="mock" style="${provider === 'mock' ? '' : 'display:none'}">
              ${infoBox('در حالت آزمایشی پیامک واقعی ارسال نمی‌شود. در حالت WP_DEBUG کد OTP در پاسخ API نمایش داده می‌شود.')}
            </div>
            ${textareaField('sms', 'otp_template', 'قالب پیامک OTP (کاوه‌نگار و آزمایشی)', s.otp_template || 'کد تأیید شما: {code}', 3)}
            <p class="ps-hint">برای <strong>ملی‌پیامک</strong> با bodyId OTP متن از الگوی تأییدشده پنل ارسال می‌شود. بدون bodyId از API <code>SendOtp</code> استفاده می‌شود. این فیلد فقط برای کاوه‌نگار و آزمایشی است.</p>
            <p class="ps-hint">متغیرها (غیر ملی‌پیامک): <code>{code}</code> <code>{expire}</code> <code>{phone}</code></p>
            ${textareaField('sms', 'admin_phones', 'شماره موبایل مدیران', s.admin_phones || s.admin_phone || '', 3)}
            <p class="ps-hint">می‌توانید چند شماره با خط جدید یا کاما وارد کنید.</p>
            ${toggleField('sms', 'notify_new_order', 'اعلان سفارش جدید به مدیر', s.notify_new_order !== false)}
            ${textareaField('sms', 'order_notify_template', 'قالب پیامک سفارش مدیر (پیش‌نمایش / بدون bodyId)', s.order_notify_template || 'سفارش #{order_id}\n{customer_name} - {customer_phone}\n{address}\n{items}\nمبلغ: {total}\nارسال: {shipping_method}\nپرداخت: {payment_method}', 6)}
            <p class="ps-hint">با <strong>bodyId سفارش مدیر</strong> متن از الگوی ملی‌پیامک ارسال می‌شود؛ این قالب فقط برای ارسال آزاد (SendSMS) است.</p>
            <p class="ps-hint">متغیرها: <code>{order_id}</code> <code>{customer_name}</code> <code>{customer_phone}</code> <code>{address}</code> <code>{items}</code> <code>{total}</code> <code>{shipping_method}</code> <code>{payment_method}</code></p>
            ${toggleField('sms', 'notify_customer_order_placed', 'پیامک ثبت سفارش به مشتری', s.notify_customer_order_placed !== false, 'بعد از پرداخت موفق — زرین‌پال، سفارش رایگان (کد تخفیف)، COD و روش‌های بدون درگاه')}
            ${textareaField('sms', 'customer_order_template', 'قالب پیامک ثبت سفارش مشتری (پیش‌نمایش / بدون bodyId)', s.customer_order_template || 'مشتری گرامی {customer_name} 🌟 سفارش شما با موفقیت ثبت شد. 🧾 کد سفارش: {order_id} 💰 مبلغ: {total} 📦 وضعیت: {order_status} از اعتماد شما به «کامفی فیتس» سپاسگزاریم 💙', 5)}
            <p class="ps-hint">با <strong>bodyId ثبت سفارش مشتری</strong> متن از الگوی ملی‌پیامک ارسال می‌شود. الگو در پنل: <code>{0}</code> نام، <code>{1}</code> کد سفارش، <code>{2}</code> مبلغ، <code>{3}</code> وضعیت.</p>
            <p class="ps-hint">متغیرها (ارسال آزاد): <code>{customer_name}</code> <code>{order_id}</code> <code>{total}</code> <code>{order_status}</code> <code>{payment_method}</code></p>
            <div class="ps-field" style="margin-top:16px">
              <label>تست پیامک</label>
              <div class="ps-inline-actions">
                <input type="tel" id="ps-test-phone" placeholder="09123456789" dir="ltr">
                <button type="button" class="button" id="ps-test-sms-btn">ارسال تست</button>
              </div>
            </div>
          </div>`;
      }

      case 'api':
        return `
          <div class="ps-admin-card"><h3>وب‌سرویس REST API</h3>
            ${infoBox('آدرس پایه: ' + esc(panelshopAdmin.apiUrl || '/wp-json/panelshop/v1/'))}
            ${toggleField('api', 'enable_rest', 'فعال‌سازی REST API', s.enable_rest !== false)}
            ${field('api', 'rate_limit', 'محدودیت درخواست (در دقیقه)', s.rate_limit || 10, 'number')}
          </div>
          <div class="ps-admin-card"><h3>وضعیت سرویس‌ها</h3>
            <div class="ps-service-row"><span>OTP / پیامک</span><span class="ps-service-ok">فعال</span></div>
            <div class="ps-service-row"><span>API تسویه حساب</span><span class="ps-service-ok">فعال</span></div>
            <div class="ps-service-row"><span>API داشبورد کاربری</span><span class="ps-service-ok">فعال</span></div>
          </div>`;

      case 'legal':
        return `
          <div class="ps-admin-card"><h3>درباره ما — کامفی فیتس</h3>
            ${infoBox('صفحه درباره ما شامل داستان برند، پارچه، دوخت، چاپ پلاستیزول و معرفی محصولات است. همه متن‌ها و عکس‌ها از همینجا قابل ویرایش‌اند. گوشه عکس‌ها در فرانت به‌صورت ایفونی (گردی زیاد) نمایش داده می‌شود.')}
            ${field('legal', 'about_title', 'عنوان صفحه', s.about_title || 'درباره کامفی فیتس')}
            ${field('legal', 'about_intro', 'زیرعنوان / لید', s.about_intro || '')}
            ${field('legal', 'about_updated', 'تاریخ بروزرسانی (اختیاری)', s.about_updated || '', 'text', 'placeholder="مثلاً ۱۴۰۴/۰۱/۱۵"')}
            ${field('legal', 'about_seo_title', 'عنوان SEO', s.about_seo_title || '')}
            ${textareaField('legal', 'about_seo_description', 'توضیح SEO (متا)', s.about_seo_description || '', 2)}
            ${textareaField('legal', 'about_story', 'داستان برند', s.about_story || '', 8)}
            ${textareaField('legal', 'about_values', 'ارزش‌ها (هر خط یک مورد)', s.about_values || '', 6)}
            ${textareaField('legal', 'about_fabric', 'جنس پارچه‌ها', s.about_fabric || '', 10)}
            ${textareaField('legal', 'about_stitch', 'دوخت و طراحی', s.about_stitch || '', 8)}
            ${textareaField('legal', 'about_print', 'چاپ پلاستیزول', s.about_print || '', 8)}
            ${textareaField('legal', 'about_product_raya', 'بلوز زنانه رایا', s.about_product_raya || '', 10)}
            ${textareaField('legal', 'about_product_termeh', 'شومیز زنانه ترمه', s.about_product_termeh || '', 10)}
            ${textareaField('legal', 'about_product_rahin', 'تیشرت زنانه رهین', s.about_product_rahin || '', 8)}
            ${textareaField('legal', 'about_content', 'بخش‌های اضافی (با ## عنوان)', s.about_content || '', 8)}
            ${field('legal', 'about_cta_text', 'متن دعوت به خرید', s.about_cta_text || '')}
            ${field('legal', 'about_cta_button', 'متن دکمه CTA', s.about_cta_button || 'مشاهده محصولات کامفی فیتس')}
            <h4 style="margin:18px 0 10px">تصاویر صفحه درباره ما (قابل تغییر)</h4>
            ${mediaField('legal', 'about_hero_image', 'تصویر هیرو', s.about_hero_image || '')}
            ${mediaField('legal', 'about_fabric_image', 'تصویر بخش پارچه', s.about_fabric_image || '')}
            ${mediaField('legal', 'about_stitch_image', 'تصویر بخش دوخت', s.about_stitch_image || '')}
            ${mediaField('legal', 'about_print_image', 'تصویر بخش چاپ', s.about_print_image || '')}
            ${mediaField('legal', 'about_raya_image', 'تصویر بلوز رایا', s.about_raya_image || '')}
            ${mediaField('legal', 'about_termeh_image', 'تصویر شومیز ترمه', s.about_termeh_image || '')}
            ${mediaField('legal', 'about_rahin_image', 'تصویر تیشرت رهین', s.about_rahin_image || '')}
            ${mediaField('legal', 'about_gallery_image_1', 'گالری ۱ (کنار داستان برند)', s.about_gallery_image_1 || '')}
            ${mediaField('legal', 'about_gallery_image_2', 'گالری ۲', s.about_gallery_image_2 || '')}
            ${mediaField('legal', 'about_gallery_image_3', 'گالری ۳', s.about_gallery_image_3 || '')}
            <div class="ps-shortcode-row">
              <label>شورت‌کد</label>
              <div class="ps-inline-actions">
                <input type="text" readonly value="[panelshop_about]" class="ps-shortcode-input" dir="ltr">
                <button type="button" class="button ps-copy-shortcode" data-shortcode="[panelshop_about]">کپی</button>
              </div>
            </div>
          </div>
          <div class="ps-admin-card"><h3>تماس با ما</h3>
            ${infoBox('شماره و ایمیل از تنظیمات عمومی خوانده می‌شود. واتساپ/تلگرام/اینستاگرام و فرم تماس را اینجا تنظیم کنید.')}
            ${field('legal', 'contact_title', 'عنوان صفحه', s.contact_title || 'تماس با ما')}
            ${field('legal', 'contact_intro', 'زیرعنوان', s.contact_intro || '')}
            ${field('legal', 'contact_updated', 'تاریخ بروزرسانی (اختیاری)', s.contact_updated || '', 'text', 'placeholder="مثلاً ۱۴۰۴/۰۱/۱۵"')}
            ${field('legal', 'contact_seo_title', 'عنوان SEO', s.contact_seo_title || '')}
            ${textareaField('legal', 'contact_seo_description', 'توضیح SEO (متا)', s.contact_seo_description || '', 2)}
            ${field('legal', 'contact_hours', 'ساعات پاسخگویی', s.contact_hours || 'شنبه تا پنج‌شنبه، ۹ تا ۱۸')}
            ${field('legal', 'contact_whatsapp', 'واتساپ (شماره یا لینک)', s.contact_whatsapp || '', 'text', 'dir="ltr" placeholder="0912... یا https://wa.me/..."')}
            ${field('legal', 'contact_telegram', 'تلگرام (@ یا لینک)', s.contact_telegram || '', 'text', 'dir="ltr"')}
            ${field('legal', 'contact_instagram', 'اینستاگرام (@ یا لینک)', s.contact_instagram || '', 'text', 'dir="ltr"')}
            ${textareaField('legal', 'contact_address', 'آدرس (اختیاری — خالی بگذارید اگر ندارید)', s.contact_address || '', 2)}
            ${textareaField('legal', 'contact_map_embed', 'کد iframe نقشه (اختیاری)', s.contact_map_embed || '', 3)}
            ${toggleField('legal', 'contact_form_enabled', 'فعال‌سازی فرم تماس', s.contact_form_enabled !== false)}
            ${field('legal', 'contact_form_title', 'عنوان فرم', s.contact_form_title || 'پیام به کامفی فیتس')}
            ${field('legal', 'contact_form_subtitle', 'زیرعنوان فرم', s.contact_form_subtitle || '')}
            ${field('legal', 'contact_form_success', 'پیام موفقیت ارسال', s.contact_form_success || '')}
            ${textareaField('legal', 'contact_content', 'متن راهنما (با ## عنوان)', s.contact_content || '', 8)}
            <div class="ps-shortcode-row">
              <label>شورت‌کد</label>
              <div class="ps-inline-actions">
                <input type="text" readonly value="[panelshop_contact]" class="ps-shortcode-input" dir="ltr">
                <button type="button" class="button ps-copy-shortcode" data-shortcode="[panelshop_contact]">کپی</button>
              </div>
            </div>
          </div>
          <div class="ps-admin-card"><h3>قوانین و مقررات</h3>
            ${infoBox('برای چند کارت جدا، هر بخش را با ## عنوان شروع کنید. مثال: ## ثبت سفارش')}
            ${field('legal', 'terms_title', 'عنوان صفحه', s.terms_title || 'قوانین و مقررات')}
            ${field('legal', 'terms_intro', 'زیرعنوان', s.terms_intro || '')}
            ${field('legal', 'terms_updated', 'تاریخ بروزرسانی (اختیاری)', s.terms_updated || '', 'text', 'placeholder="مثلاً ۱۴۰۴/۰۱/۱۵"')}
            ${field('legal', 'terms_seo_title', 'عنوان SEO', s.terms_seo_title || '')}
            ${textareaField('legal', 'terms_seo_description', 'توضیح SEO (متا)', s.terms_seo_description || '', 2)}
            ${textareaField('legal', 'terms_content', 'متن صفحه', s.terms_content || '', 14)}
            <div class="ps-shortcode-row">
              <label>شورت‌کد</label>
              <div class="ps-inline-actions">
                <input type="text" readonly value="[panelshop_terms]" class="ps-shortcode-input" dir="ltr">
                <button type="button" class="button ps-copy-shortcode" data-shortcode="[panelshop_terms]">کپی</button>
              </div>
            </div>
          </div>
          <div class="ps-admin-card"><h3>سیاست مرجوعی</h3>
            ${field('legal', 'returns_title', 'عنوان صفحه', s.returns_title || 'سیاست مرجوعی')}
            ${field('legal', 'returns_intro', 'زیرعنوان', s.returns_intro || '')}
            ${field('legal', 'returns_updated', 'تاریخ بروزرسانی (اختیاری)', s.returns_updated || '', 'text', 'placeholder="مثلاً ۱۴۰۴/۰۱/۱۵"')}
            ${field('legal', 'returns_seo_title', 'عنوان SEO', s.returns_seo_title || '')}
            ${textareaField('legal', 'returns_seo_description', 'توضیح SEO (متا)', s.returns_seo_description || '', 2)}
            ${textareaField('legal', 'returns_content', 'متن صفحه', s.returns_content || '', 14)}
            <div class="ps-shortcode-row">
              <label>شورت‌کد</label>
              <div class="ps-inline-actions">
                <input type="text" readonly value="[panelshop_returns]" class="ps-shortcode-input" dir="ltr">
                <button type="button" class="button ps-copy-shortcode" data-shortcode="[panelshop_returns]">کپی</button>
              </div>
            </div>
          </div>
          ${pageLinksCard()}`;

      case 'checkout': {
        const paymentUrls = panelshopAdmin.paymentUrls || {};
        const gatewayRows = (paymentUrls.gateways || []).map((g) =>
          `<div class="ps-page-link-row"><span>${esc(g.name)}</span><code dir="ltr">${esc(g.callback)}</code></div>`
        ).join('') || '<p class="ps-muted">درگاه فعالی یافت نشد.</p>';

        return `
          <div class="ps-admin-card"><h3>تنظیمات تسویه حساب</h3>
            ${toggleField('checkout', 'steps_enabled', 'چک‌اوت ۳ مرحله‌ای', s.steps_enabled !== false)}
            ${toggleField('checkout', 'guest_checkout', 'خرید مهمان', !!s.guest_checkout)}
            ${toggleField('checkout', 'show_order_notes', 'یادداشت سفارش', s.show_order_notes !== false)}
            ${toggleField('checkout', 'use_wc_shipping', 'روش‌های ارسال ووکامرس', s.use_wc_shipping !== false)}
            ${toggleField('checkout', 'use_wc_payment', 'درگاه‌های پرداخت ووکامرس (زرین‌پال و…)', s.use_wc_payment !== false)}
            ${toggleField('checkout', 'fallback_custom_shipping', 'روش‌های ارسال سفارشی افزونه', s.fallback_custom_shipping !== false)}
            ${toggleField('checkout', 'fallback_custom_payment', 'روش‌های پرداخت سفارشی افزونه', s.fallback_custom_payment !== false)}
          </div>
          <div class="ps-admin-card"><h3>آیکون روش‌های ارسال و پرداخت</h3>
            ${infoBox('اندازه و گوشه آیکون/لوگوی روش‌ها در صفحه تسویه حساب اعمال می‌شود.')}
            <div class="ps-field-row">
              ${field('checkout', 'method_icon_size', 'اندازه آیکون (px)', s.method_icon_size ?? 52, 'number', 'min="32" max="96"')}
              ${field('checkout', 'method_icon_radius', 'شعاع گوشه (px)', s.method_icon_radius ?? 10, 'number', 'min="0" max="50"')}
            </div>
          </div>
          <div class="ps-admin-card"><h3>درگاه زرین‌پال (پنل‌شاپ)</h3>
            ${infoBox('درگاه بومی پنل‌شاپ — افزونه جداگانه زرین‌پال ووکامرس را غیرفعال کنید.')}
            ${toggleField('checkout', 'zarinpal_enabled', 'فعال‌سازی درگاه زرین‌پال', s.zarinpal_enabled !== false)}
            ${field('checkout', 'zarinpal_merchant_id', 'مرچنت‌کد (UUID)', s.zarinpal_merchant_id || '', 'text', 'dir="ltr" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"')}
            ${field('checkout', 'zarinpal_title', 'عنوان در checkout', s.zarinpal_title || 'پرداخت آنلاین (زرین‌پال)', 'text')}
            ${field('checkout', 'zarinpal_subtitle', 'زیرعنوان در checkout', s.zarinpal_subtitle || '', 'text', 'placeholder="مثلاً پرداخت امن با درگاه زرین‌پال"')}
            <div class="ps-form-row">
              <label>لوگوی درگاه</label>
              <div class="ps-logo-picker">
                <div class="ps-logo-preview" id="ps-zarinpal-logo-preview" ${s.zarinpal_logo ? '' : 'hidden'}>${s.zarinpal_logo ? `<img src="${esc(s.zarinpal_logo)}" alt="">` : ''}</div>
                <div class="ps-logo-picker-actions">
                  <input type="url" id="ps-zarinpal-logo-url" data-group="checkout" data-key="zarinpal_logo" value="${esc(s.zarinpal_logo || '')}" dir="ltr" placeholder="https://">
                  <button type="button" class="button" id="ps-zarinpal-logo-pick">انتخاب از کتابخانه</button>
                  <button type="button" class="button" id="ps-zarinpal-logo-clear">حذف لوگو</button>
                </div>
              </div>
            </div>
            ${toggleField('checkout', 'zarinpal_sandbox', 'حالت تست (Sandbox)', !!s.zarinpal_sandbox)}
            ${field('checkout', 'zarinpal_payment_domain', 'دامنه CNAME API (پنل زرین‌پال)', s.zarinpal_payment_domain || '', 'url', 'dir="ltr" placeholder="https://payment.comfyfits.ir"')}
            ${field('checkout', 'zarinpal_api_base', 'آدرس API سفارشی (اختیاری)', s.zarinpal_api_base || '', 'url', 'dir="ltr" placeholder="خالی بگذار — از دامنه CNAME بالا استفاده می‌شود"')}
            ${infoBox('تنظیمات کارکرد (v1.1.2): دامنه CNAME فقط برای API سرور است. Callback روی دامنه اصلی: /?wc-api=panelshop_zarinpal — نه روی زیردامنه payment.')}
            ${infoBox('DNS: payment → CNAME → zpc.zarinpal.com | IP سرور 5.39.60.228 در پنل زرین‌پال ثبت شود.')}
            ${infoBox('IP سرور را در پنل زرین‌پال → Main Server IP ثبت کنید.')}
            <div class="ps-admin-actions"><button type="button" class="button" id="ps-test-zarinpal-btn">تست اتصال سرور به زرین‌پال</button></div>
            <div id="ps-zarinpal-test-result" class="ps-muted" style="margin-top:8px"></div>
            <div class="ps-page-link-row"><span>Callback</span><code dir="ltr">${esc(paymentUrls.callbackSample || '')}</code></div>
          </div>
          <div class="ps-admin-card"><h3>درگاه اسنپ‌پی (اقساطی — پنل‌شاپ)</h3>
            ${infoBox('درگاه بومی پنل‌شاپ — مستقیم به صفحه پرداخت اسنپ‌پی می‌رود (بدون صفحه order-pay). اگر افزونه رسمی اسنپ‌پی نصب است، آن را غیرفعال کنید تا تداخل نداشته باشد.')}
            ${infoBox('هاست خارج: Connection refused یعنی سرور به api.snapppay.ir وصل نمی‌شود. مثل زرین‌پال، «آدرس پروکسی API» را روی reverse-proxy ایران بگذارید و IP همان پروکسی را در تیکت اسنپ‌پی ثبت کنید (حداکثر ۳ IP).')}
            ${toggleField('checkout', 'snapppay_enabled', 'فعال‌سازی درگاه اسنپ‌پی', !!s.snapppay_enabled)}
            ${field('checkout', 'snapppay_client_id', 'Client ID', s.snapppay_client_id || '', 'text', 'dir="ltr"')}
            ${field('checkout', 'snapppay_client_secret', 'Client Secret', s.snapppay_client_secret || '', 'text', 'dir="ltr"')}
            ${field('checkout', 'snapppay_username', 'Username', s.snapppay_username || '', 'text', 'dir="ltr"')}
            ${field('checkout', 'snapppay_password', 'Password', s.snapppay_password || '', 'text', 'dir="ltr"')}
            ${field('checkout', 'snapppay_base_url', 'Base URL رسمی', s.snapppay_base_url || 'https://api.snapppay.ir', 'url', 'dir="ltr"')}
            ${field('checkout', 'snapppay_api_base', 'آدرس پروکسی API (اختیاری)', s.snapppay_api_base || '', 'url', 'dir="ltr" placeholder="https://snapp-proxy.example.ir — مسیرها مثل /api/online/... فوروارد شوند"')}
            ${field('checkout', 'snapppay_title', 'عنوان در checkout', s.snapppay_title || 'پرداخت اقساطی اسنپ‌پی', 'text')}
            ${field('checkout', 'snapppay_subtitle', 'زیرعنوان در checkout', s.snapppay_subtitle || '', 'text')}
            <div class="ps-form-row">
              <label>لوگوی درگاه</label>
              <div class="ps-logo-picker">
                <div class="ps-logo-preview" id="ps-snapppay-logo-preview" ${s.snapppay_logo ? '' : 'hidden'}>${s.snapppay_logo ? `<img src="${esc(s.snapppay_logo)}" alt="">` : ''}</div>
                <div class="ps-logo-picker-actions">
                  <input type="url" id="ps-snapppay-logo-url" data-group="checkout" data-key="snapppay_logo" value="${esc(s.snapppay_logo || '')}" dir="ltr" placeholder="https://">
                  <button type="button" class="button" id="ps-snapppay-logo-pick">انتخاب از کتابخانه</button>
                  <button type="button" class="button" id="ps-snapppay-logo-clear">حذف لوگو</button>
                </div>
              </div>
            </div>
            ${infoBox('Callback خودکار: /?wc-api=panelshop_snapppay')}
            <div class="ps-admin-actions"><button type="button" class="button" id="ps-test-snapppay-btn">تست اتصال سرور به اسنپ‌پی</button></div>
            <div id="ps-snapppay-test-result" class="ps-muted" style="margin-top:8px"></div>
          </div>
          <div class="ps-admin-card"><h3>آدرس بازگشت پس از پرداخت</h3>
            ${infoBox('پس از پرداخت موفق، مشتری به صفحه تشکر پنل‌شاپ هدایت می‌شود.')}
            <div class="ps-page-link-row"><span>صفحه تشکر</span>${paymentUrls.returnSample ? `<code dir="ltr">${esc(paymentUrls.returnSample)}</code>` : '<em>ایجاد نشده</em>'}</div>
          </div>
          <div class="ps-admin-card"><h3>Callback درگاه‌ها</h3>
            ${infoBox('زرین‌پال پنل‌شاپ به‌صورت خودکار callback را مدیریت می‌کند — نیازی به تنظیم دستی نیست.')}
            ${gatewayRows}
          </div>
          <div class="ps-admin-card"><h3>روش‌های ارسال <span class="ps-count-badge">${(settings.shipping_methods || []).length}</span></h3>
            ${renderMethodsList(settings.shipping_methods || [], 'shipping')}
            <button type="button" class="button ps-add-method" data-type="shipping">+ افزودن روش ارسال</button>
          </div>
          <div class="ps-admin-card"><h3>روش‌های پرداخت <span class="ps-count-badge">${(settings.payment_methods || []).length}</span></h3>
            ${renderMethodsList(settings.payment_methods || [], 'payment')}
            <button type="button" class="button ps-add-method" data-type="payment">+ افزودن روش پرداخت</button>
          </div>`;
      }

      case 'notifications':
        return `
          <div class="ps-admin-card"><h3>اعلان‌های پنل کاربری</h3>
            ${infoBox('این اعلان‌ها در تب «اعلان‌ها» داشبورد کاربر نمایش داده می‌شوند.')}
            <div id="ps-notifications-admin-list"><p class="ps-muted">${esc(panelshopAdmin.i18n?.loadingNotifs || 'در حال بارگذاری…')}</p></div>
            <button type="button" class="button button-primary" id="ps-add-notification" style="margin-top:12px">+ افزودن اعلان</button>
          </div>`;

      case 'security':
        return `
          <div class="ps-admin-card"><h3>امنیت</h3>
            ${toggleField('security', 'protect_rest_api', 'محافظت REST API (Nonce)', s.protect_rest_api !== false, 'درخواست‌های ورود و تسویه باید nonce معتبر داشته باشند')}
            ${toggleField('security', 'login_rate_limit', 'محدودیت تلاش ورود', s.login_rate_limit !== false, 'محدود کردن تلاش‌های تأیید OTP / ورود بر اساس IP')}
            ${toggleField('security', 'hide_wp_login', 'محدود کردن wp-login.php', !!s.hide_wp_login, 'بازدیدکنندگان را به صفحه ورود پنل‌شاپ بفرستد (ورود ادمین با ?panelshop_admin=1 باز می‌ماند)')}
            ${field('security', 'max_otp_attempts', 'حداکثر تلاش OTP', s.max_otp_attempts || 5, 'number')}
            ${field('security', 'ip_rate_limit', 'محدودیت IP (در ساعت)', s.ip_rate_limit || 20, 'number')}
            ${field('security', 'block_duration', 'مدت مسدودسازی (ثانیه)', s.block_duration || 3600, 'number')}
          </div>
          <div class="ps-admin-card"><h3>Google reCAPTCHA v3</h3>
            ${infoBox('کپچای نامرئی برای جلوگیری از ربات و مصرف بی‌رویه پیامک. کلیدها را از Google reCAPTCHA Admin بگیرید (نوع: reCAPTCHA v3).')}
            ${toggleField('security', 'recaptcha_enabled', 'فعال‌سازی reCAPTCHA روی ارسال OTP', !!s.recaptcha_enabled, 'روی auth/check-phone و otp/resend اعمال می‌شود')}
            ${field('security', 'recaptcha_site_key', 'Site Key', s.recaptcha_site_key || '', 'text', 'dir="ltr" placeholder="6L..."')}
            ${field('security', 'recaptcha_secret_key', 'Secret Key', s.recaptcha_secret_key || '', 'text', 'dir="ltr" placeholder="6L..."')}
            ${field('security', 'recaptcha_min_score', 'حداقل امتیاز (۰.۱ تا ۱)', s.recaptcha_min_score ?? 0.5, 'number', 'dir="ltr" min="0.1" max="1" step="0.1"')}
            <p class="ps-hint">آدرس ساخت کلید: <a href="https://www.google.com/recaptcha/admin" target="_blank" rel="noopener">google.com/recaptcha/admin</a> — دامنه سایت را اضافه کنید. اگر گوگل در ایران در دسترس نیست، برای ساخت کلید از VPN استفاده کنید.</p>
          </div>`;

      case 'integrations':
        return `
          <div class="ps-admin-card"><h3>یکپارچه‌سازی ووکامرس</h3>
            ${infoBox('با فعال بودن جایگزینی، کاربران به صفحات پنل‌شاپ هدایت می‌شوند.')}
            ${toggleField('integrations', 'replace_wc_checkout', 'جایگزینی چک‌اوت ووکامرس', !!s.replace_wc_checkout)}
            ${toggleField('integrations', 'replace_wc_myaccount', 'جایگزینی حساب کاربری', !!s.replace_wc_myaccount)}
            ${toggleField('integrations', 'disable_wc_styles', 'غیرفعال‌سازی استایل WC', s.disable_wc_styles !== false)}
          </div>`;

      case 'elementor':
        return `
          <div class="ps-admin-card"><h3>ویجت‌های المنتور</h3>
            ${toggleField('elementor', 'widgets_enabled', 'فعال‌سازی همه ویجت‌ها', s.widgets_enabled !== false)}
            ${elementorWidgets.map((w) => toggleField('elementor', w.key, w.label, s[w.key] !== false, w.desc)).join('')}
            <p class="ps-muted" style="margin-top:12px">دسته در المنتور: <strong>PanelShop / پنل‌شاپ</strong></p>
          </div>`;

      default:
        return `<div class="ps-admin-card"><h3>${tabLabels[tab]}</h3><p class="ps-muted">تنظیمات این بخش در دسترس نیست.</p></div>`;
    }
  }

  function renderPanels() {
    ensureHeaderSettings();
    panelsContainer.innerHTML = Object.keys(tabLabels).map((tab) => {
      let html = '';
      try {
        html = renderPanelContent(tab);
      } catch (err) {
        console.error('[PanelShop] Panel render failed:', tab, err);
        html = `<div class="ps-admin-card"><h3>${esc(tabLabels[tab] || tab)}</h3><p class="ps-muted">خطا در بارگذاری این بخش. صفحه را رفرش کنید.</p></div>`;
      }
      if (!html) {
        html = `<div class="ps-admin-card"><h3>${esc(tabLabels[tab] || tab)}</h3><p class="ps-muted">محتوایی برای این بخش یافت نشد.</p></div>`;
      }
      return `<div class="ps-admin-panel" id="ps-panel-${tab}" data-tab="${tab}">${html}</div>`;
    }).join('');
    bindPanelEvents();
  }

  function bindPanelEvents() {
    panelsContainer.querySelectorAll('input[data-group], select[data-group], textarea[data-group]').forEach((el) => {
      el.addEventListener('change', () => syncField(el));
      if (el.tagName === 'TEXTAREA' || el.type === 'text' || el.type === 'url' || el.type === 'tel' || el.type === 'password' || el.type === 'number') {
        el.addEventListener('input', () => syncField(el));
      }
    });

    panelsContainer.querySelectorAll('.ps-switch').forEach((btn) => {
      btn.addEventListener('click', () => {
        btn.classList.toggle('on');
        const group = btn.dataset.group;
        const key = btn.dataset.key;
        if (!settings[group]) settings[group] = {};
        settings[group][key] = btn.classList.contains('on');
      });
    });

    panelsContainer.querySelectorAll('[data-dashboard-tab]').forEach((cb) => {
      cb.addEventListener('change', () => {
        if (!settings.dashboard) settings.dashboard = {};
        const tabs = new Set(settings.dashboard.enabled_tabs || []);
        if (cb.checked) tabs.add(cb.dataset.dashboardTab);
        else tabs.delete(cb.dataset.dashboardTab);
        settings.dashboard.enabled_tabs = [...tabs];
        const label = cb.closest('.ps-tab-check');
        const status = label?.querySelector('.ps-tab-check-status');
        if (status) {
          status.textContent = cb.checked ? 'فعال' : 'غیرفعال';
          status.classList.toggle('on', cb.checked);
        }
      });
    });

    const providerSelect = panelsContainer.querySelector('[data-group="sms"][data-key="provider"]');
    providerSelect?.addEventListener('change', (e) => {
      syncField(e.target);
      panelsContainer.querySelectorAll('.ps-provider-panel').forEach((panel) => {
        panel.style.display = panel.dataset.provider === e.target.value ? '' : 'none';
      });
    });

    document.getElementById('ps-test-sms-btn')?.addEventListener('click', testSms);
    document.getElementById('ps-test-zarinpal-btn')?.addEventListener('click', testZarinpal);
    document.getElementById('ps-test-snapppay-btn')?.addEventListener('click', testSnapppay);
    document.getElementById('ps-ensure-pages')?.addEventListener('click', ensurePages);
    bindAuthLogoPicker();
    bindZarinpalLogoPicker();
    bindSnapppayLogoPicker();
    bindMiniCartIconPicker();
    bindCurrencyIconPicker();
    bindMiniAccountIconPicker();
    bindHeaderSearchIconPicker();
    bindGenericMediaPickers();

    panelsContainer.querySelectorAll('.ps-copy-shortcode').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const text = btn.dataset.shortcode || '';
        try {
          await navigator.clipboard.writeText(text);
          showMessage(panelshopAdmin.i18n?.copied || 'شورت‌کد کپی شد', 'success');
        } catch (e) {
          const input = btn.closest('.ps-inline-actions')?.querySelector('input');
          if (input) {
            input.select();
            document.execCommand('copy');
            showMessage(panelshopAdmin.i18n?.copied || 'شورت‌کد کپی شد', 'success');
          }
        }
      });
    });

    panelsContainer.querySelectorAll('.ps-add-method').forEach((btn) => {
      btn.addEventListener('click', () => openMethodModal(btn.dataset.type));
    });

    panelsContainer.querySelectorAll('.ps-edit-method').forEach((btn) => {
      btn.addEventListener('click', () => openMethodModal(btn.dataset.type, parseInt(btn.dataset.index, 10)));
    });

    panelsContainer.querySelectorAll('.ps-remove-method').forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.dataset.type === 'shipping' ? 'shipping_methods' : 'payment_methods';
        settings[key].splice(parseInt(btn.dataset.index, 10), 1);
        renderPanels();
        showPanel('checkout');
      });
    });

    document.getElementById('ps-add-notification')?.addEventListener('click', () => openNotificationModal());
  }

  function syncField(el) {
    const group = el.dataset.group;
    const key = el.dataset.key;
    if (!settings[group]) settings[group] = {};
    let val = el.value;
    if (el.type === 'number') val = Number(val);
    settings[group][key] = val;
  }

  function bindLogoPicker(initialUrl = '') {
    const input = document.getElementById('ps-modal-logo');
    const preview = document.getElementById('ps-modal-logo-preview');
    const pickBtn = document.getElementById('ps-modal-logo-pick');
    const clearBtn = document.getElementById('ps-modal-logo-clear');

    const updatePreview = (url) => {
      if (!preview) return;
      if (url) {
        preview.innerHTML = `<img src="${esc(url)}" alt="">`;
        preview.hidden = false;
      } else {
        preview.innerHTML = '';
        preview.hidden = true;
      }
    };

    updatePreview(initialUrl);

    pickBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (typeof wp === 'undefined' || !wp.media) return;

      const frame = wp.media({
        title: panelshopAdmin.i18n?.pickLogo || 'انتخاب از کتابخانه',
        button: { text: panelshopAdmin.i18n?.pickLogo || 'انتخاب' },
        library: { type: 'image' },
        multiple: false,
      });

      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        const url = attachment.url || '';
        if (input) input.value = url;
        updatePreview(url);
      });

      frame.open();
    });

    clearBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (input) input.value = '';
      updatePreview('');
    });

    input?.addEventListener('input', () => updatePreview(input.value.trim()));
  }

  function bindMiniCartIconPicker() {
    const input = document.getElementById('ps-mini-cart-icon-url');
    const preview = document.getElementById('ps-mini-cart-icon-preview');
    const pickBtn = document.getElementById('ps-mini-cart-icon-pick');
    const clearBtn = document.getElementById('ps-mini-cart-icon-clear');

    const updatePreview = (url) => {
      if (!preview) return;
      if (url) {
        preview.innerHTML = `<img src="${esc(url)}" alt="" width="24" height="24">`;
        preview.hidden = false;
      } else {
        preview.innerHTML = '';
        preview.hidden = true;
      }
    };

    if (input) updatePreview(input.value.trim());

    pickBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (typeof wp === 'undefined' || !wp.media) return;
      const frame = wp.media({
        title: 'انتخاب آیکون سبد خرید',
        button: { text: 'انتخاب' },
        library: { type: 'image' },
        multiple: false,
      });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        const url = attachment.url || '';
        input.value = url;
        syncField(input);
        updatePreview(url);
      });
      frame.open();
    });

    clearBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (input) {
        input.value = '';
        syncField(input);
      }
      updatePreview('');
    });

    input?.addEventListener('input', () => {
      syncField(input);
      updatePreview(input.value.trim());
    });
  }

  function bindGenericMediaPickers() {
    panelsContainer.querySelectorAll('.ps-media-pick').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        if (typeof wp === 'undefined' || !wp.media) return;
        const targetId = btn.dataset.target;
        const input = document.getElementById(targetId);
        const preview = panelsContainer.querySelector(`[data-preview-for="${targetId}"]`);
        if (!input) return;

        const frame = wp.media({
          title: 'انتخاب تصویر',
          button: { text: 'انتخاب' },
          library: { type: 'image' },
          multiple: false,
        });

        frame.on('select', () => {
          const attachment = frame.state().get('selection').first().toJSON();
          const url = attachment.url || '';
          input.value = url;
          syncField(input);
          if (preview) {
            preview.innerHTML = url ? `<img src="${esc(url)}" alt="">` : '';
            preview.hidden = !url;
          }
        });

        frame.open();
      });
    });

    panelsContainer.querySelectorAll('.ps-media-clear').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        const targetId = btn.dataset.target;
        const input = document.getElementById(targetId);
        const preview = panelsContainer.querySelector(`[data-preview-for="${targetId}"]`);
        if (input) {
          input.value = '';
          syncField(input);
        }
        if (preview) {
          preview.innerHTML = '';
          preview.hidden = true;
        }
      });
    });

    panelsContainer.querySelectorAll('.ps-media-field input[type="url"]').forEach((input) => {
      input.addEventListener('input', () => {
        const preview = panelsContainer.querySelector(`[data-preview-for="${input.id}"]`);
        const url = input.value.trim();
        if (!preview) return;
        if (url) {
          preview.innerHTML = `<img src="${esc(url)}" alt="">`;
          preview.hidden = false;
        } else {
          preview.innerHTML = '';
          preview.hidden = true;
        }
      });
    });
  }

  function bindCurrencyIconPicker() {
    const input = document.getElementById('ps-currency-icon-url');
    const preview = document.getElementById('ps-currency-icon-preview');
    const pickBtn = document.getElementById('ps-currency-icon-pick');
    const clearBtn = document.getElementById('ps-currency-icon-clear');

    const updatePreview = (url) => {
      if (!preview) return;
      if (url) {
        preview.innerHTML = `<img src="${esc(url)}" alt="" style="height:28px;width:auto;max-width:120px">`;
        preview.hidden = false;
      } else {
        preview.innerHTML = '';
        preview.hidden = true;
      }
    };

    if (input) updatePreview(input.value.trim());

    pickBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (typeof wp === 'undefined' || !wp.media) return;
      const frame = wp.media({
        title: 'انتخاب SVG واحد پول',
        button: { text: 'انتخاب' },
        library: { type: 'image' },
        multiple: false,
      });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        const url = attachment.url || '';
        input.value = url;
        syncField(input);
        updatePreview(url);
      });
      frame.open();
    });

    clearBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (input) {
        input.value = '';
        syncField(input);
      }
      updatePreview('');
    });

    input?.addEventListener('input', () => {
      syncField(input);
      updatePreview(input.value.trim());
    });
  }

  function bindMiniAccountIconPicker() {
    const input = document.getElementById('ps-mini-account-icon-url');
    const preview = document.getElementById('ps-mini-account-icon-preview');
    const pickBtn = document.getElementById('ps-mini-account-icon-pick');
    const clearBtn = document.getElementById('ps-mini-account-icon-clear');

    const updatePreview = (url) => {
      if (!preview) return;
      if (url) {
        preview.innerHTML = `<img src="${esc(url)}" alt="" width="24" height="24">`;
        preview.hidden = false;
      } else {
        preview.innerHTML = '';
        preview.hidden = true;
      }
    };

    if (input) updatePreview(input.value.trim());

    pickBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (typeof wp === 'undefined' || !wp.media) return;
      const frame = wp.media({
        title: 'انتخاب آیکون حساب کاربری',
        button: { text: 'انتخاب' },
        library: { type: 'image' },
        multiple: false,
      });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        const url = attachment.url || '';
        input.value = url;
        syncField(input);
        updatePreview(url);
      });
      frame.open();
    });

    clearBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (input) {
        input.value = '';
        syncField(input);
      }
      updatePreview('');
    });

    input?.addEventListener('input', () => {
      syncField(input);
      updatePreview(input.value.trim());
    });
  }

  function bindHeaderSearchIconPicker() {
    const input = document.getElementById('ps-header-search-icon-url');
    const preview = document.getElementById('ps-header-search-icon-preview');
    const pickBtn = document.getElementById('ps-header-search-icon-pick');
    const clearBtn = document.getElementById('ps-header-search-icon-clear');

    const updatePreview = (url) => {
      if (!preview) return;
      if (url) {
        preview.innerHTML = `<img src="${esc(url)}" alt="" width="24" height="24">`;
        preview.hidden = false;
      } else {
        preview.innerHTML = '';
        preview.hidden = true;
      }
    };

    if (input) updatePreview(input.value.trim());

    pickBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (typeof wp === 'undefined' || !wp.media) return;
      const frame = wp.media({
        title: 'انتخاب آیکون جستجو',
        button: { text: 'انتخاب' },
        library: { type: 'image' },
        multiple: false,
      });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        const url = attachment.url || '';
        input.value = url;
        syncField(input);
        updatePreview(url);
      });
      frame.open();
    });

    clearBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (input) {
        input.value = '';
        syncField(input);
      }
      updatePreview('');
    });

    input?.addEventListener('input', () => {
      syncField(input);
      updatePreview(input.value.trim());
    });
  }

  function bindZarinpalLogoPicker() {
    const input = document.getElementById('ps-zarinpal-logo-url');
    const preview = document.getElementById('ps-zarinpal-logo-preview');
    const pickBtn = document.getElementById('ps-zarinpal-logo-pick');
    const clearBtn = document.getElementById('ps-zarinpal-logo-clear');

    const updatePreview = (url) => {
      if (!preview) return;
      if (url) {
        preview.innerHTML = `<img src="${esc(url)}" alt="">`;
        preview.hidden = false;
      } else {
        preview.innerHTML = '';
        preview.hidden = true;
      }
    };

    if (input) updatePreview(input.value.trim());

    pickBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (typeof wp === 'undefined' || !wp.media) return;
      const frame = wp.media({
        title: 'انتخاب لوگوی درگاه',
        button: { text: 'انتخاب' },
        library: { type: 'image' },
        multiple: false,
      });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        const url = attachment.url || '';
        input.value = url;
        syncField(input);
        updatePreview(url);
      });
      frame.open();
    });

    clearBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (input) {
        input.value = '';
        syncField(input);
      }
      updatePreview('');
    });

    input?.addEventListener('input', () => {
      syncField(input);
      updatePreview(input.value.trim());
    });
  }

  function bindSnapppayLogoPicker() {
    const input = document.getElementById('ps-snapppay-logo-url');
    const preview = document.getElementById('ps-snapppay-logo-preview');
    const pickBtn = document.getElementById('ps-snapppay-logo-pick');
    const clearBtn = document.getElementById('ps-snapppay-logo-clear');

    const updatePreview = (url) => {
      if (!preview) return;
      if (url) {
        preview.innerHTML = `<img src="${esc(url)}" alt="">`;
        preview.hidden = false;
      } else {
        preview.innerHTML = '';
        preview.hidden = true;
      }
    };

    if (input) updatePreview(input.value.trim());

    pickBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (typeof wp === 'undefined' || !wp.media) return;
      const frame = wp.media({
        title: 'انتخاب لوگوی اسنپ‌پی',
        button: { text: 'انتخاب' },
        library: { type: 'image' },
        multiple: false,
      });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        const url = attachment.url || '';
        input.value = url;
        syncField(input);
        updatePreview(url);
      });
      frame.open();
    });

    clearBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (input) {
        input.value = '';
        syncField(input);
      }
      updatePreview('');
    });

    input?.addEventListener('input', () => {
      syncField(input);
      updatePreview(input.value.trim());
    });
  }

  function bindAuthLogoPicker() {
    const input = document.getElementById('ps-auth-logo-url');
    const preview = document.getElementById('ps-auth-logo-preview');
    const pickBtn = document.getElementById('ps-auth-logo-pick');
    const clearBtn = document.getElementById('ps-auth-logo-clear');

    const updatePreview = (url) => {
      if (!preview) return;
      if (url) {
        preview.innerHTML = `<img src="${esc(url)}" alt="">`;
        preview.hidden = false;
      } else {
        preview.innerHTML = '';
        preview.hidden = true;
      }
    };

    if (input) updatePreview(input.value.trim());

    pickBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (typeof wp === 'undefined' || !wp.media) return;
      const frame = wp.media({
        title: 'انتخاب لوگو',
        button: { text: 'انتخاب' },
        library: { type: 'image' },
        multiple: false,
      });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        const url = attachment.url || '';
        input.value = url;
        syncField(input);
        updatePreview(url);
      });
      frame.open();
    });

    clearBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (input) {
        input.value = '';
        syncField(input);
      }
      updatePreview('');
    });

    input?.addEventListener('input', () => {
      syncField(input);
      updatePreview(input.value.trim());
    });
  }

  function bindNotifIconPicker(initialUrl = '') {
    const input = document.getElementById('ps-modal-notif-icon-image');
    const preview = document.getElementById('ps-modal-notif-icon-preview');
    const pickBtn = document.getElementById('ps-modal-notif-icon-pick');
    const clearBtn = document.getElementById('ps-modal-notif-icon-clear');

    const updatePreview = (url) => {
      if (!preview) return;
      if (url) {
        preview.innerHTML = `<img src="${esc(url)}" alt="">`;
        preview.hidden = false;
      } else {
        preview.innerHTML = '';
        preview.hidden = true;
      }
    };

    updatePreview(initialUrl);

    pickBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (typeof wp === 'undefined' || !wp.media) return;
      const frame = wp.media({
        title: 'انتخاب آیکن اعلان',
        button: { text: 'انتخاب' },
        library: { type: 'image' },
        multiple: false,
      });
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first().toJSON();
        const url = attachment.url || '';
        if (input) input.value = url;
        updatePreview(url);
      });
      frame.open();
    });

    clearBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (input) input.value = '';
      updatePreview('');
    });

    input?.addEventListener('input', () => updatePreview(input.value.trim()));
  }

  function openMethodModal(type, index = null) {
    const key = type === 'shipping' ? 'shipping_methods' : 'payment_methods';
    const item = index != null ? { ...settings[key][index] } : {
      id: Date.now(),
      name: '',
      desc: '',
      icon: type === 'shipping' ? 'package' : 'card',
      logo: '',
      enabled: true,
      ...(type === 'shipping' ? { price: 0, time: '' } : { type: 'cod', payment_url: '' }),
    };

    modalState = { kind: 'method', type, index, key };

    document.getElementById('ps-admin-modal-title').textContent =
      (index != null ? 'ویرایش ' : 'افزودن ') + (type === 'shipping' ? 'روش ارسال' : 'روش پرداخت');

    document.getElementById('ps-admin-modal-body').innerHTML = `
      <div class="ps-field"><label>نام *</label><input type="text" id="ps-modal-name" value="${esc(item.name)}"></div>
      <div class="ps-field"><label>توضیحات</label><input type="text" id="ps-modal-desc" value="${esc(item.desc)}"></div>
      <div class="ps-field"><label>آیکون (ایموجی)</label><input type="text" id="ps-modal-icon" value="${esc(item.icon)}"></div>
      <div class="ps-field">
        <label>${esc(panelshopAdmin.i18n?.logoUrl || 'لوگو')}</label>
        <div class="ps-logo-picker">
          <div class="ps-logo-preview" id="ps-modal-logo-preview" ${item.logo ? '' : 'hidden'}>${item.logo ? `<img src="${esc(item.logo)}" alt="">` : ''}</div>
          <div class="ps-logo-picker-actions">
            <input type="url" id="ps-modal-logo" value="${esc(item.logo || '')}" dir="ltr" placeholder="https://">
            <button type="button" class="button" id="ps-modal-logo-pick">${esc(panelshopAdmin.i18n?.pickLogo || 'انتخاب از کتابخانه')}</button>
            <button type="button" class="button" id="ps-modal-logo-clear">${esc(panelshopAdmin.i18n?.removeLogo || 'حذف لوگو')}</button>
          </div>
        </div>
      </div>
      ${type === 'shipping' ? `
        <div class="ps-field-row">
          <div class="ps-field"><label>هزینه (تومان)</label><input type="number" id="ps-modal-price" value="${item.price || 0}" dir="ltr"></div>
          <div class="ps-field"><label>زمان تحویل</label><input type="text" id="ps-modal-time" value="${esc(item.time || '')}"></div>
        </div>` : `
        <div class="ps-field"><label>${esc(panelshopAdmin.i18n?.paymentType || 'نوع پرداخت')}</label>
          <select id="ps-modal-payment-type">
            <option value="cod" ${(item.type || 'cod') === 'cod' ? 'selected' : ''}>ثبت سفارش / پرداخت در محل</option>
            <option value="redirect" ${item.type === 'redirect' ? 'selected' : ''}>انتقال به لینک پرداخت</option>
          </select>
        </div>
        <div class="ps-field" id="ps-modal-payment-url-wrap" style="${item.type === 'redirect' ? '' : 'display:none'}">
          <label>${esc(panelshopAdmin.i18n?.paymentUrl || 'لینک پرداخت')}</label>
          <input type="url" id="ps-modal-payment-url" value="${esc(item.payment_url || '')}" dir="ltr" placeholder="https://pay.example.com/?order={order_id}">
          <p class="ps-muted" style="margin-top:6px;font-size:12px">${esc(panelshopAdmin.i18n?.paymentUrlHelp || '')}</p>
        </div>`}
      <label class="ps-check-label"><input type="checkbox" id="ps-modal-enabled" ${item.enabled !== false ? 'checked' : ''}> فعال</label>
    `;

    bindLogoPicker(item.logo || '');

    if (type === 'payment') {
      const typeSelect = document.getElementById('ps-modal-payment-type');
      const urlWrap = document.getElementById('ps-modal-payment-url-wrap');
      typeSelect?.addEventListener('change', () => {
        if (urlWrap) urlWrap.style.display = typeSelect.value === 'redirect' ? '' : 'none';
      });
    }

    showModal();
  }

  function openNotificationModal(data = null) {
    modalState = { kind: 'notification', data };
    document.getElementById('ps-admin-modal-title').textContent = data ? 'ویرایش اعلان' : 'افزودن اعلان';
    document.getElementById('ps-admin-modal-body').innerHTML = `
      <div class="ps-field"><label>عنوان *</label><input type="text" id="ps-modal-notif-title" value="${esc(data?.title || '')}"></div>
      <div class="ps-field"><label>متن *</label><textarea id="ps-modal-notif-message" rows="3">${esc(data?.message || '')}</textarea></div>
      <div class="ps-field-row">
        <div class="ps-field"><label>نوع</label>
          <select id="ps-modal-notif-type">
            <option value="promo" ${data?.type === 'promo' ? 'selected' : ''}>تخفیف / پیشنهاد</option>
            <option value="info" ${!data || data.type === 'info' ? 'selected' : ''}>اطلاع‌رسانی / ارسال</option>
            <option value="success" ${data?.type === 'success' ? 'selected' : ''}>موفقیت / تحویل</option>
            <option value="warning" ${data?.type === 'warning' ? 'selected' : ''}>پشتیبانی</option>
          </select>
        </div>
        <div class="ps-field"><label>آیکن (اختیاری)</label>
          <select id="ps-modal-notif-icon">
            <option value="">پیش‌فرض نوع</option>
            <option value="truck" ${data?.icon === 'truck' ? 'selected' : ''}>ارسال</option>
            <option value="star" ${data?.icon === 'star' ? 'selected' : ''}>ستاره</option>
            <option value="check" ${data?.icon === 'check' ? 'selected' : ''}>تأیید</option>
            <option value="headset" ${data?.icon === 'headset' ? 'selected' : ''}>پشتیبانی</option>
            <option value="bell" ${data?.icon === 'bell' ? 'selected' : ''}>اعلان</option>
            <option value="gift" ${data?.icon === 'gift' ? 'selected' : ''}>هدیه</option>
          </select>
        </div>
      </div>
      <div class="ps-field">
        <label>تصویر آیکن (اختیاری)</label>
        <div class="ps-inline-actions">
          <input type="text" id="ps-modal-notif-icon-image" value="${esc(data?.icon_image || '')}" dir="ltr" placeholder="https://...">
          <button type="button" class="button" id="ps-modal-notif-icon-pick">انتخاب تصویر</button>
          <button type="button" class="button" id="ps-modal-notif-icon-clear">حذف</button>
        </div>
        <div id="ps-modal-notif-icon-preview" class="ps-logo-preview" ${data?.icon_image ? '' : 'hidden'}">${data?.icon_image ? `<img src="${esc(data.icon_image)}" alt="">` : ''}</div>
      </div>
      <div class="ps-field"><label>مخاطب</label>
        <select id="ps-modal-notif-target">
          <option value="all" ${!data || data.target === 'all' ? 'selected' : ''}>همه کاربران</option>
          <option value="customers" ${data?.target === 'customers' ? 'selected' : ''}>مشتریان</option>
          <option value="new" ${data?.target === 'new' ? 'selected' : ''}>کاربران جدید</option>
        </select>
      </div>
      <label class="ps-check-label"><input type="checkbox" id="ps-modal-notif-active" ${data?.is_active !== 0 && data?.is_active !== false ? 'checked' : ''}> فعال</label>
      <div class="ps-notif-preview" id="ps-notif-preview"></div>
    `;

    const updatePreview = () => {
      const title = document.getElementById('ps-modal-notif-title')?.value || 'عنوان اعلان';
      const message = document.getElementById('ps-modal-notif-message')?.value || 'متن اعلان';
      const type = document.getElementById('ps-modal-notif-type')?.value || 'info';
      const preview = document.getElementById('ps-notif-preview');
      if (preview) {
        preview.className = `ps-notif-preview type-${type}`;
        preview.innerHTML = `<strong>${esc(title)}</strong><p>${esc(message)}</p>`;
      }
    };

    document.getElementById('ps-admin-modal-body').querySelectorAll('input, textarea, select').forEach((el) => {
      el.addEventListener('input', updatePreview);
      el.addEventListener('change', updatePreview);
    });
    updatePreview();
    bindNotifIconPicker(data?.icon_image || '');
    showModal();
  }

  function showModal() {
    const modal = document.getElementById('ps-admin-modal');
    if (modal) {
      modal.hidden = false;
      modal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('ps-admin-modal-open');
    }
  }

  function hideModal() {
    const modal = document.getElementById('ps-admin-modal');
    if (modal) {
      modal.hidden = true;
      modal.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('ps-admin-modal-open');
    }
    modalState = null;
  }

  document.getElementById('ps-admin-modal-save')?.addEventListener('click', async () => {
    if (!modalState) return;

    if (modalState.kind === 'method') {
      const payload = {
        name: document.getElementById('ps-modal-name')?.value.trim(),
        desc: document.getElementById('ps-modal-desc')?.value.trim(),
        icon: document.getElementById('ps-modal-icon')?.value.trim() || 'package',
        logo: document.getElementById('ps-modal-logo')?.value.trim(),
        enabled: document.getElementById('ps-modal-enabled')?.checked,
      };
      if (!payload.name) { showMessage(panelshopAdmin.i18n?.nameRequired || 'نام الزامی است', 'error'); return; }

      if (modalState.type === 'shipping') {
        payload.price = Number(document.getElementById('ps-modal-price')?.value || 0);
        payload.time = document.getElementById('ps-modal-time')?.value.trim();
      } else {
        payload.type = document.getElementById('ps-modal-payment-type')?.value || 'cod';
        payload.payment_url = document.getElementById('ps-modal-payment-url')?.value.trim() || '';
        if (payload.type === 'redirect' && !payload.payment_url) {
          showMessage('برای انتقال به لینک پرداخت، آدرس لینک الزامی است', 'error');
          return;
        }
      }

      if (!settings[modalState.key]) settings[modalState.key] = [];

      if (modalState.index != null) {
        payload.id = settings[modalState.key][modalState.index].id;
        settings[modalState.key][modalState.index] = { ...settings[modalState.key][modalState.index], ...payload };
      } else {
        payload.id = Date.now();
        settings[modalState.key].push(payload);
      }

      hideModal();
      renderPanels();
      showPanel('checkout');
      return;
    }

    if (modalState.kind === 'notification') {
      const body = {
        id: modalState.data?.id || 0,
        title: document.getElementById('ps-modal-notif-title')?.value.trim(),
        message: document.getElementById('ps-modal-notif-message')?.value.trim(),
        type: document.getElementById('ps-modal-notif-type')?.value,
        icon: document.getElementById('ps-modal-notif-icon')?.value || '',
        icon_image: document.getElementById('ps-modal-notif-icon-image')?.value.trim() || '',
        target: document.getElementById('ps-modal-notif-target')?.value,
        is_active: document.getElementById('ps-modal-notif-active')?.checked,
      };
      if (!body.title || !body.message) { showMessage(panelshopAdmin.i18n?.notifRequired || 'عنوان و متن الزامی است', 'error'); return; }

      await fetch(panelshopAdmin.apiUrl + 'admin/notifications', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': panelshopAdmin.nonce },
        body: JSON.stringify(body),
      });
      hideModal();
      loadAdminNotifications();
    }
  });

  document.querySelectorAll('.ps-admin-modal-close, .ps-admin-modal-backdrop').forEach((el) => {
    el.addEventListener('click', hideModal);
  });

  async function testSms() {
    const phone = document.getElementById('ps-test-phone')?.value;
    try {
      const res = await fetch(panelshopAdmin.apiUrl + 'admin/test-sms', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': panelshopAdmin.nonce },
        body: JSON.stringify({ phone }),
      });
      const data = await res.json();
      showMessage(data.success ? (panelshopAdmin.i18n?.smsSent || 'پیامک ارسال شد') : (data.message || panelshopAdmin.i18n?.smsError || 'خطا'), data.success ? 'success' : 'error');
    } catch (e) {
      showMessage(panelshopAdmin.i18n?.smsError || 'خطا در ارسال', 'error');
    }
  }

  async function testZarinpal() {
    const btn = document.getElementById('ps-test-zarinpal-btn');
    const box = document.getElementById('ps-zarinpal-test-result');
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'در حال تست…';
    }
    if (box) box.textContent = '';
    try {
      const res = await fetch(panelshopAdmin.apiUrl + 'admin/test-zarinpal', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': panelshopAdmin.nonce },
        body: '{}',
      });
      const data = await res.json();
      const results = data.results || {};
      const lines = Object.entries(results).map(([k, v]) => {
        const ok = v && v.ok === 'yes';
        const info = v && v.ok === 'info';
        const icon = ok ? '✓' : info ? 'ℹ' : '✗';
        return `${k}: ${icon} ${(v && v.message) || ''}`;
      });
      if (box) {
        box.innerHTML = lines.map((l) => `<div>${esc(l)}</div>`).join('');
      }
      const apiOk =
        results['live_merchant']?.ok === 'yes' ||
        results['payment.comfyfits.ir (proxy)']?.ok === 'yes' ||
        results['proxy_priority']?.ok === 'yes' ||
        results['payment.zarinpal.com']?.ok === 'yes' ||
        results['api.zarinpal.com']?.ok === 'yes' ||
        Object.keys(results).some((k) => k.includes('(proxy)') && results[k]?.ok === 'yes');
      const ipIssue = results['live_merchant']?.ok === 'no';
      showMessage(
        ipIssue
          ? 'اتصال OK — IP سرور را در پنل زرین‌پال ثبت کنید (live_merchant).'
          : apiOk
            ? 'اتصال به زرین‌پال برقرار است.'
            : 'اتصال به زرین‌پال ناموفق — DNS و IP سرور را بررسی کنید.',
        ipIssue ? 'error' : apiOk ? 'success' : 'error'
      );
    } catch (e) {
      if (box) box.textContent = 'خطا در تست اتصال';
      showMessage('خطا در تست اتصال زرین‌پال', 'error');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.textContent = 'تست اتصال سرور به زرین‌پال';
      }
    }
  }

  async function testSnapppay() {
    const btn = document.getElementById('ps-test-snapppay-btn');
    const box = document.getElementById('ps-snapppay-test-result');
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'در حال تست…';
    }
    if (box) box.textContent = '';
    try {
      const res = await fetch(panelshopAdmin.apiUrl + 'admin/test-snapppay', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': panelshopAdmin.nonce },
        body: '{}',
      });
      const data = await res.json();
      const msg = data.message || (data.success ? 'اتصال موفق' : 'اتصال ناموفق');
      if (box) box.textContent = msg + (data.ip ? ` | IP: ${data.ip}` : '');
      showMessage(msg, data.success ? 'success' : 'error');
    } catch (e) {
      if (box) box.textContent = 'خطا در تست اتصال';
      showMessage('خطا در تست اتصال اسنپ‌پی', 'error');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.textContent = 'تست اتصال سرور به اسنپ‌پی';
      }
    }
  }

  async function ensurePages() {
    const btn = document.getElementById('ps-ensure-pages');
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'در حال ساخت…';
    }
    try {
      const body = new FormData();
      body.append('action', 'panelshop_ensure_pages');
      body.append('nonce', panelshopAdmin.ajaxNonce);
      const res = await fetch(panelshopAdmin.ajaxUrl, { method: 'POST', body });
      const data = await res.json();
      if (data.success) {
        panelshopAdmin.pages = data.data?.pages || panelshopAdmin.pages;
        renderPanels();
        showPanel('general');
        showMessage('صفحات با موفقیت ساخته شدند.', 'success');
      } else {
        showMessage(data.data?.message || 'خطا در ساخت صفحات', 'error');
      }
    } catch (e) {
      showMessage('خطا در ساخت صفحات', 'error');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.textContent = 'ساخت صفحات گم‌شده';
      }
    }
  }

  function showPanel(tab) {
    if (!tabLabels[tab]) {
      tab = 'general';
    }
    document.querySelectorAll('.ps-admin-tab').forEach((t) => t.classList.toggle('active', t.dataset.tab === tab));
    document.querySelectorAll('.ps-admin-panel').forEach((p) => p.classList.toggle('active', p.dataset.tab === tab));
    const panel = document.getElementById('ps-panel-' + tab);
    if (!panel) {
      ensureHeaderSettings();
      renderPanels();
      showPanel(tab);
      return;
    }
    document.getElementById('ps-admin-title').textContent = tabLabels[tab] || tab;
    if (tab === 'notifications') loadAdminNotifications();
  }

  async function loadAdminNotifications() {
    const container = document.getElementById('ps-notifications-admin-list');
    if (!container) return;

    try {
      const res = await fetch(panelshopAdmin.apiUrl + 'admin/notifications', {
        headers: { 'X-WP-Nonce': panelshopAdmin.nonce },
      });
      const data = await res.json();

      container.innerHTML = (data.notifications || []).map((n) => `
        <div class="ps-notif-admin-item type-${esc(n.type || 'info')}">
          <div>
            <strong>${esc(n.title)}</strong>
            <span class="ps-notif-meta">${esc(n.type)} · ${esc(n.target)} · ${n.is_active ? 'فعال' : 'غیرفعال'}</span>
            <p>${esc(n.message || '')}</p>
          </div>
          <div class="ps-method-item-actions">
            <button type="button" class="ps-btn-sm ps-edit-notif" data-id="${n.id}">ویرایش</button>
            <button type="button" class="ps-btn-sm danger ps-del-notif" data-id="${n.id}">حذف</button>
          </div>
        </div>
      `).join('') || `<p class="ps-muted">${esc(panelshopAdmin.i18n?.noNotifs || 'اعلانی ثبت نشده است')}</p>`;

      container.querySelectorAll('.ps-del-notif').forEach((btn) => {
        btn.addEventListener('click', async () => {
          await fetch(panelshopAdmin.apiUrl + 'admin/notifications/' + btn.dataset.id, {
            method: 'DELETE',
            headers: { 'X-WP-Nonce': panelshopAdmin.nonce },
          });
          loadAdminNotifications();
        });
      });

      container.querySelectorAll('.ps-edit-notif').forEach((btn) => {
        btn.addEventListener('click', () => {
          const n = (data.notifications || []).find((x) => String(x.id) === btn.dataset.id);
          if (n) openNotificationModal(n);
        });
      });
    } catch (e) {
      container.innerHTML = `<p class="ps-muted">${esc(panelshopAdmin.i18n?.loadNotifsError || 'خطا در بارگذاری اعلان‌ها')}</p>`;
    }
  }

  document.querySelectorAll('.ps-admin-tab').forEach((tab) => {
    tab.addEventListener('click', () => showPanel(tab.dataset.tab));
  });

  document.getElementById('ps-save-settings')?.addEventListener('click', async () => {
    const btn = document.getElementById('ps-save-settings');
    const defaultLabel = panelshopAdmin.i18n?.save || 'ذخیره تنظیمات';
    if (btn) {
      btn.disabled = true;
      btn.textContent = panelshopAdmin.i18n?.saving || 'در حال ذخیره…';
    }
    try {
      ensureHeaderSettings();
      if (!settings.cart) settings.cart = {};
      const res = await fetch(panelshopAdmin.apiUrl + 'admin/settings', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': panelshopAdmin.nonce },
        body: JSON.stringify(settings),
      });
      const data = await res.json();
      showMessage(data.success !== false ? panelshopAdmin.i18n.saved : panelshopAdmin.i18n.error, data.success !== false ? 'success' : 'error');
    } catch (e) {
      showMessage(panelshopAdmin.i18n.error, 'error');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.textContent = defaultLabel;
      }
    }
  });

  document.getElementById('ps-reset-settings')?.addEventListener('click', () => {
    if (confirm(panelshopAdmin.i18n.confirm)) {
      settings = JSON.parse(JSON.stringify(panelshopAdmin.settings));
      ensureHeaderSettings();
      renderPanels();
      showPanel('general');
    }
  });

  function showMessage(msg, type) {
    const el = document.getElementById('ps-admin-message');
    if (!el) return;
    el.textContent = msg;
    el.className = 'ps-admin-message ' + type;
    el.hidden = false;
    clearTimeout(el._timer);
    el._timer = setTimeout(() => {
      el.hidden = true;
    }, 4000);
  }

  renderPanels();
  showPanel('general');
});

/**
 * PanelShop — Header & mobile product search.
 */
(function () {
  const cfg = () => window.panelshopHeaderSearch || {};
  let debounceTimer = null;

  function normalizeQuery(value) {
    if (typeof PanelShop !== 'undefined' && PanelShop.normalizeDigits) {
      return PanelShop.normalizeDigits(String(value || '').trim());
    }
    return String(value || '').trim();
  }

  async function fetchResults(query) {
    const limit = cfg().limit || 6;
    try {
      return await PanelShop.ajax('panelshop_header_search', { q: query, limit });
    } catch (e) {
      return PanelShop.api('GET', `search?q=${encodeURIComponent(query)}&limit=${limit}`);
    }
  }

  function highlightName(name, query) {
    if (!query || !name) return name;
    const escaped = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return name.replace(new RegExp(`(${escaped})`, 'gi'), '<mark>$1</mark>');
  }

  function renderResults(container, data) {
    const items = data?.items || [];
    const query = data?.query || '';

    if (!items.length) {
      container.innerHTML = '<p class="ps-search-msg ps-search-empty">محصولی یافت نشد</p>';
      container.removeAttribute('hidden');
      return;
    }

    const rows = items.map((item) => {
      const thumb = item.image
        ? `<span class="ps-search-item-thumb-wrap"><img class="ps-search-item-thumb" src="${item.image}" alt="" loading="lazy"></span>`
        : '<span class="ps-search-item-thumb-wrap ps-search-thumb-ph"></span>';
      const stock = item.in_stock === false
        ? '<span class="ps-search-stock">ناموجود</span>'
        : '';
      return `
        <a href="${item.url}" class="ps-search-item" role="option">
          ${thumb}
          <span class="ps-search-item-body">
            <strong>${highlightName(item.name, query)}</strong>
            <span class="ps-search-item-price">${PanelShop.formatPriceHtml(item.price)}</span>
            ${stock}
          </span>
        </a>
      `;
    }).join('');

    const allLink = data.all_url && data.total > items.length
      ? `<a href="${data.all_url}" class="ps-search-all">مشاهده همه (${PanelShop.formatNumber(data.total)} محصول)</a>`
      : '';

    container.innerHTML = rows + allLink;
    container.removeAttribute('hidden');
  }

  function bindSearchInput(input, results, options) {
    const minChars = options.minChars || cfg().minChars || 2;

    input?.addEventListener('input', () => {
      clearTimeout(debounceTimer);
      const query = normalizeQuery(input.value);
      if (options.onInput) options.onInput(query);
      if (query.length < minChars) {
        if (results) {
          results.innerHTML = '';
          results.setAttribute('hidden', '');
        }
        return;
      }
      debounceTimer = setTimeout(async () => {
        if (!results) return;
        results.innerHTML = '<p class="ps-search-msg ps-search-loading">در حال جستجو...</p>';
        results.removeAttribute('hidden');
        try {
          const data = await fetchResults(query);
          renderResults(results, data);
        } catch (err) {
          results.innerHTML = '<p class="ps-search-msg ps-search-empty">خطا در جستجو</p>';
        }
      }, 280);
    });
  }

  function initHeaderSearch(root) {
    if (root.dataset.psHeaderSearchInit === '1') return;
    root.dataset.psHeaderSearchInit = '1';

    const trigger = root.querySelector('.ps-header-search-trigger');
    const fieldWrap = root.querySelector('.ps-header-search-field-wrap');
    const input = root.querySelector('.ps-header-search-input');
    const closeBtn = root.querySelector('.ps-header-search-close');
    const results = root.querySelector('.ps-header-search-results');

    function setExpanded(expanded) {
      root.classList.toggle('is-expanded', expanded);
      if (trigger) trigger.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      if (fieldWrap) {
        if (expanded) fieldWrap.removeAttribute('hidden');
        else fieldWrap.setAttribute('hidden', '');
      }
      if (closeBtn) {
        if (expanded) closeBtn.removeAttribute('hidden');
        else closeBtn.setAttribute('hidden', '');
      }
      if (!expanded) {
        if (input) input.value = '';
        if (results) {
          results.innerHTML = '';
          results.setAttribute('hidden', '');
        }
      }
    }

    function openSearch() {
      setExpanded(true);
      window.setTimeout(() => input?.focus(), 80);
    }

    function closeSearch() {
      setExpanded(false);
    }

    trigger?.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      if (root.classList.contains('is-expanded')) {
        input?.focus();
      } else {
        openSearch();
      }
    });

    closeBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      closeSearch();
    });

    bindSearchInput(input, results, {});

    input?.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        e.preventDefault();
        closeSearch();
      }
    });

    document.addEventListener('click', (e) => {
      if (!root.contains(e.target)) closeSearch();
    });
  }

  function initMobileSearch(root) {
    if (root.dataset.psMobileSearchInit === '1') return;
    root.dataset.psMobileSearchInit = '1';

    const input = root.querySelector('.ps-mobile-search-input');
    const clearBtn = root.querySelector('.ps-mobile-search-clear');
    const results = root.querySelector('.ps-mobile-search-results');

    function syncClear() {
      if (!clearBtn || !input) return;
      const hasValue = input.value.trim().length > 0;
      if (hasValue) clearBtn.removeAttribute('hidden');
      else clearBtn.setAttribute('hidden', '');
    }

    bindSearchInput(input, results, { onInput: syncClear });

    clearBtn?.addEventListener('click', (e) => {
      e.preventDefault();
      if (input) {
        input.value = '';
        input.focus();
      }
      syncClear();
      if (results) {
        results.innerHTML = '';
        results.setAttribute('hidden', '');
      }
    });

    input?.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && input) {
        input.value = '';
        syncClear();
        if (results) {
          results.innerHTML = '';
          results.setAttribute('hidden', '');
        }
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.panelshop-header-search').forEach(initHeaderSearch);
    document.querySelectorAll('.panelshop-mobile-search').forEach(initMobileSearch);
  });
})();

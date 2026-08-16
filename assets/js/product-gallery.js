/**
 * PanelShop — Product gallery (desktop thumbs, mobile slider, lightbox).
 */
(function () {
  const i18n = () => window.panelshopGalleryI18n || {};
  const MOBILE_BP = 768;

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.panelshop-product-gallery').forEach(initGallery);
  });

  function clamp(n, min, max) {
    return Math.max(min, Math.min(max, n));
  }

  function parseImages(root) {
    try {
      const raw = root.dataset.psGalleryImages || '[]';
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? parsed : [];
    } catch (e) {
      return [];
    }
  }

  function isRtl(root) {
    const dir = root.getAttribute('dir') || getComputedStyle(root).direction;
    return dir === 'rtl';
  }

  function formatCounter(index, total) {
    const tpl = i18n().counter || '%1$s از %2$s';
    return tpl
      .replace('%1$s', PanelShop.toPersianDigits(String(index + 1)))
      .replace('%2$s', PanelShop.toPersianDigits(String(total)));
  }

  function initGallery(root) {
    if (root.dataset.psGalleryInit === '1') return;
    root.dataset.psGalleryInit = '1';

    const images = parseImages(root);
    if (!images.length) return;

    const maxThumbs = clamp(parseInt(root.dataset.psMaxThumbs || '5', 10), 3, 8);
    const groupId = root.dataset.psProductGroup || '';
    const rtl = isRtl(root);

    const heroBtn = root.querySelector('.ps-gallery-hero');
    const heroImg = root.querySelector('.ps-gallery-hero-img');
    const thumbsWrap = root.querySelector('.ps-gallery-thumbs');
    const sliderTrack = root.querySelector('.ps-gallery-slider-track');
    const mobileCounter = root.querySelector('.ps-gallery-mobile-counter');
    const openFullBtn = root.querySelector('.ps-gallery-open-full');

    let activeIndex = 0;
    let lightbox = null;

    function setActive(index, opts = {}) {
      activeIndex = clamp(index, 0, images.length - 1);
      const img = images[activeIndex];

      if (heroImg && img) {
        heroImg.src = img.large || img.full;
        heroImg.alt = img.alt || '';
      }

      updateThumbStates();
      syncMobileCounter();
      syncMobileScroll();

      if (opts.openLightbox) {
        openLightbox(activeIndex);
      }
    }

    function updateThumbStates() {
      if (!thumbsWrap) return;
      thumbsWrap.querySelectorAll('.ps-gallery-thumb[data-index]').forEach((btn) => {
        const idx = parseInt(btn.dataset.index || '0', 10);
        const isActive = idx === activeIndex;
        btn.classList.toggle('is-active', isActive);
        btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
      });
    }

    function syncMobileCounter() {
      if (!mobileCounter) return;
      mobileCounter.textContent = formatCounter(activeIndex, images.length);
    }

    function syncMobileScroll() {
      if (!sliderTrack) return;
      const slide = sliderTrack.children[activeIndex];
      if (slide) {
        slide.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
      }
    }

    function renderThumbs() {
      if (!thumbsWrap || images.length <= 1) return;

      thumbsWrap.innerHTML = '';
      const total = images.length;
      const showMore = total > maxThumbs;
      const imageThumbCount = showMore ? maxThumbs - 1 : total;
      const moreCount = showMore ? total - imageThumbCount : 0;

      for (let i = 0; i < imageThumbCount; i += 1) {
        thumbsWrap.appendChild(createThumbButton(i, images[i], false));
      }

      if (showMore) {
        const moreBtn = document.createElement('button');
        moreBtn.type = 'button';
        moreBtn.className = 'ps-gallery-thumb ps-gallery-thumb--more';
        moreBtn.setAttribute('aria-label', i18n().zoom || 'مشاهده گالری کامل');
        const tpl = i18n().moreImages || '+%d';
        moreBtn.textContent = tpl.replace('%d', PanelShop.toPersianDigits(String(moreCount)));
        moreBtn.addEventListener('click', () => openLightbox(imageThumbCount));
        thumbsWrap.appendChild(moreBtn);
      }
    }

    function createThumbButton(index, img, isLightbox, onSelect) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'ps-gallery-thumb' + (isLightbox ? ' ps-gallery-lightbox-thumb' : '');
      btn.dataset.index = String(index);
      btn.setAttribute('role', isLightbox ? 'button' : 'tab');
      btn.setAttribute('aria-label', img.alt || `تصویر ${index + 1}`);

      const thumbImg = document.createElement('img');
      thumbImg.src = img.thumb || img.large || img.full;
      thumbImg.alt = '';
      thumbImg.loading = 'lazy';
      thumbImg.decoding = 'async';
      btn.appendChild(thumbImg);

      btn.addEventListener('click', () => {
        if (typeof onSelect === 'function') {
          onSelect(index);
        } else {
          setActive(index);
        }
      });

      return btn;
    }

    function renderMobileSlides() {
      if (!sliderTrack) return;

      sliderTrack.innerHTML = '';
      images.forEach((img, index) => {
        const slide = document.createElement('div');
        slide.className = 'ps-gallery-slide';
        slide.dataset.index = String(index);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.setAttribute('aria-label', img.alt || `تصویر ${index + 1}`);

        const slideImg = document.createElement('img');
        slideImg.src = img.large || img.full;
        slideImg.alt = img.alt || '';
        slideImg.loading = index === 0 ? 'eager' : 'lazy';
        slideImg.decoding = 'async';

        btn.appendChild(slideImg);
        btn.addEventListener('click', () => openLightbox(index));
        slide.appendChild(btn);
        sliderTrack.appendChild(slide);
      });

      observeMobileSlides();
    }

    function observeMobileSlides() {
      if (!sliderTrack || !('IntersectionObserver' in window)) return;

      const observer = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (!entry.isIntersecting || entry.intersectionRatio < 0.55) return;
            const idx = parseInt(entry.target.dataset.index || '0', 10);
            if (idx !== activeIndex) {
              activeIndex = idx;
              updateThumbStates();
              syncMobileCounter();
            }
          });
        },
        { root: sliderTrack, threshold: [0.55, 0.75] }
      );

      sliderTrack.querySelectorAll('.ps-gallery-slide').forEach((slide) => observer.observe(slide));
    }

    function ensureLightbox() {
      if (lightbox) return lightbox;

      const el = document.createElement('div');
      el.className = 'ps-gallery-lightbox';
      el.hidden = true;
      el.setAttribute('role', 'dialog');
      el.setAttribute('aria-modal', 'true');
      el.setAttribute('aria-label', i18n().openGallery || 'باز کردن گالری');

      el.innerHTML = `
        <div class="ps-gallery-lightbox-top">
          <span class="ps-gallery-lightbox-counter"></span>
          <button type="button" class="ps-gallery-lightbox-close" aria-label="${i18n().close || 'بستن'}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </button>
        </div>
        <div class="ps-gallery-lightbox-stage">
          <button type="button" class="ps-gallery-lightbox-nav ps-gallery-lightbox-nav--prev" aria-label="${i18n().prev || 'تصویر قبلی'}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
          </button>
          <img class="ps-gallery-lightbox-img" alt="" decoding="async">
          <button type="button" class="ps-gallery-lightbox-nav ps-gallery-lightbox-nav--next" aria-label="${i18n().next || 'تصویر بعدی'}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
          </button>
        </div>
        <div class="ps-gallery-lightbox-thumbs"></div>
      `;

      document.body.appendChild(el);

      const lbImg = el.querySelector('.ps-gallery-lightbox-img');
      const lbCounter = el.querySelector('.ps-gallery-lightbox-counter');
      const lbThumbs = el.querySelector('.ps-gallery-lightbox-thumbs');
      const btnClose = el.querySelector('.ps-gallery-lightbox-close');
      const btnPrev = el.querySelector('.ps-gallery-lightbox-nav--prev');
      const btnNext = el.querySelector('.ps-gallery-lightbox-nav--next');

      let lbIndex = 0;
      let touchStartX = 0;
      let keyHandler = null;

      function renderLbThumbs() {
        if (!lbThumbs) return;
        lbThumbs.innerHTML = '';
        if (images.length <= 1) {
          lbThumbs.hidden = true;
          return;
        }
        lbThumbs.hidden = false;
        images.forEach((img, index) => {
          lbThumbs.appendChild(
            createThumbButton(index, img, true, (idx) => setLbIndex(idx))
          );
        });
      }

      function updateLbThumbs() {
        if (!lbThumbs) return;
        lbThumbs.querySelectorAll('.ps-gallery-lightbox-thumb').forEach((btn) => {
          const idx = parseInt(btn.dataset.index || '0', 10);
          btn.classList.toggle('is-active', idx === lbIndex);
        });

        const activeThumb = lbThumbs.querySelector('.ps-gallery-lightbox-thumb.is-active');
        if (activeThumb) {
          activeThumb.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        }
      }

      function setLbIndex(index) {
        lbIndex = clamp(index, 0, images.length - 1);
        const img = images[lbIndex];
        el.classList.remove('is-ready');

        if (lbImg && img) {
          lbImg.src = img.full || img.large;
          lbImg.alt = img.alt || '';
          if (lbImg.complete) {
            el.classList.add('is-ready');
          } else {
            lbImg.onload = () => el.classList.add('is-ready');
          }
        }

        if (lbCounter) {
          const tpl = i18n().counter || '%1$s از %2$s';
          lbCounter.textContent = tpl
            .replace('%1$s', PanelShop.toPersianDigits(String(lbIndex + 1)))
            .replace('%2$s', PanelShop.toPersianDigits(String(images.length)));
        }

        if (btnPrev) btnPrev.disabled = lbIndex <= 0;
        if (btnNext) btnNext.disabled = lbIndex >= images.length - 1;
        updateLbThumbs();
        setActive(lbIndex);
      }

      function open(index) {
        lbIndex = clamp(index, 0, images.length - 1);
        el.hidden = false;
        requestAnimationFrame(() => {
          el.classList.add('is-open');
        });
        document.body.classList.add('ps-gallery-lightbox-open');
        renderLbThumbs();
        setLbIndex(lbIndex);
        btnClose?.focus();

        keyHandler = (e) => {
          if (!el.classList.contains('is-open')) return;
          if (e.key === 'Escape') {
            close();
            return;
          }
          const stepPrev = rtl ? 1 : -1;
          const stepNext = rtl ? -1 : 1;
          if (e.key === 'ArrowLeft') setLbIndex(lbIndex + stepPrev);
          if (e.key === 'ArrowRight') setLbIndex(lbIndex + stepNext);
        };
        document.addEventListener('keydown', keyHandler);
      }

      function close() {
        el.classList.remove('is-open', 'is-ready');
        el.hidden = true;
        document.body.classList.remove('ps-gallery-lightbox-open');
        if (keyHandler) {
          document.removeEventListener('keydown', keyHandler);
          keyHandler = null;
        }
      }

      btnClose?.addEventListener('click', close);
      btnPrev?.addEventListener('click', () => setLbIndex(lbIndex - 1));
      btnNext?.addEventListener('click', () => setLbIndex(lbIndex + 1));

      el.addEventListener('click', (e) => {
        if (e.target === el) close();
      });

      el.addEventListener(
        'touchstart',
        (e) => {
          touchStartX = e.changedTouches?.[0]?.clientX || 0;
        },
        { passive: true }
      );

      el.addEventListener(
        'touchend',
        (e) => {
          const touchEndX = e.changedTouches?.[0]?.clientX || 0;
          const diff = touchStartX - touchEndX;
          if (Math.abs(diff) < 40) return;
          if (diff > 0) setLbIndex(lbIndex + 1);
          else setLbIndex(lbIndex - 1);
        },
        { passive: true }
      );

      lightbox = { open, close, setIndex: setLbIndex };
      return lightbox;
    }

    function openLightbox(index) {
      ensureLightbox().open(index);
    }

    heroBtn?.addEventListener('click', () => openLightbox(activeIndex));
    renderThumbs();
    updateThumbStates();
    renderMobileSlides();
    syncMobileCounter();
    openFullBtn?.addEventListener('click', () => openLightbox(activeIndex));

    if (groupId) {
      document.addEventListener('panelshop:variation-change', (e) => {
        if (String(e.detail?.productGroup) !== String(groupId)) return;
        const variationImage = e.detail?.image;
        if (!variationImage) return;

        if (heroImg) {
          heroImg.src = variationImage;
        }

        if (sliderTrack) {
          const activeSlideImg = sliderTrack.querySelector(
            `.ps-gallery-slide[data-index="${activeIndex}"] img`
          );
          if (activeSlideImg) activeSlideImg.src = variationImage;
        }
      });
    }

    setActive(0);
  }
})();

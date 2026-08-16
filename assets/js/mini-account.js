/**
 * PanelShop — Header mini account.
 */
(function () {
  const MOBILE_BP = 768;
  const HOVER_OPEN_DELAY = 120;
  const HOVER_CLOSE_DELAY = 280;

  function isMobile() {
    return window.matchMedia(`(max-width: ${MOBILE_BP}px)`).matches;
  }

  function initMiniAccount(root) {
    if (root.dataset.psMiniAccountInit === '1') return;
    root.dataset.psMiniAccountInit = '1';

    const trigger = root.querySelector('.ps-mini-account-trigger');
    const dropdown = root.querySelector('.ps-mini-account-dropdown');
    const backdrop = root.querySelector('.ps-mini-account-backdrop');
    let isOpen = false;
    let openTimer = null;
    let closeTimer = null;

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
      document.body.classList.toggle('ps-mini-account-open', next && isMobile());
    }

    function clearTimers() {
      clearTimeout(openTimer);
      clearTimeout(closeTimer);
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

    trigger?.addEventListener('click', (e) => {
      e.preventDefault();
      if (isMobile()) {
        setOpen(!isOpen);
        return;
      }
      setOpen(!isOpen);
    });

    backdrop?.addEventListener('click', () => setOpen(false));

    root.addEventListener('mouseenter', scheduleOpen);
    root.addEventListener('mouseleave', scheduleClose);
    root.addEventListener('focusin', () => {
      if (!isMobile()) setOpen(true);
    });
    root.addEventListener('focusout', (e) => {
      if (!isMobile() && !root.contains(e.relatedTarget)) scheduleClose();
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && isOpen) setOpen(false);
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.panelshop-mini-account').forEach(initMiniAccount);
  });
})();

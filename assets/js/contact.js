/**
 * PanelShop contact form (public).
 */
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('ps-contact-form');
  if (!form || typeof panelshopContact === 'undefined') return;

  const feedback = document.getElementById('ps-contact-form-feedback');
  const submitBtn = document.getElementById('ps-contact-submit');

  const showFeedback = (message, type) => {
    if (!feedback) return;
    feedback.hidden = false;
    feedback.textContent = message;
    feedback.className = 'ps-contact-feedback ps-contact-feedback--' + type;
  };

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const name = form.querySelector('[name="name"]')?.value.trim() || '';
    const phone = form.querySelector('[name="phone"]')?.value.trim() || '';
    const email = form.querySelector('[name="email"]')?.value.trim() || '';
    const subject = form.querySelector('[name="subject"]')?.value.trim() || '';
    const message = form.querySelector('[name="message"]')?.value.trim() || '';
    const honeypot = form.querySelector('[name="ps_website"]')?.value || '';

    if (!name || !phone || !subject || !message) {
      showFeedback('لطفاً فیلدهای ضروری را تکمیل کنید.', 'error');
      return;
    }

    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = panelshopContact.i18n?.sending || 'در حال ارسال…';
    }

    const body = new FormData();
    body.append('action', 'panelshop_contact_form');
    body.append('nonce', panelshopContact.nonce);
    body.append('name', name);
    body.append('phone', phone);
    body.append('email', email);
    body.append('subject', subject);
    body.append('message', message);
    body.append('ps_website', honeypot);

    try {
      const res = await fetch(panelshopContact.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body,
      });
      const data = await res.json();
      if (data?.success) {
        showFeedback(data.data?.message || 'پیام ارسال شد.', 'success');
        form.reset();
      } else {
        showFeedback(data?.data?.message || panelshopContact.i18n?.error || 'ارسال ناموفق بود.', 'error');
      }
    } catch (err) {
      showFeedback(panelshopContact.i18n?.error || 'ارسال ناموفق بود.', 'error');
    } finally {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = panelshopContact.i18n?.send || 'ارسال پیام';
      }
    }
  });
});

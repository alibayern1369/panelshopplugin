/**
 * PanelShop Auth Flow
 */
document.addEventListener('DOMContentLoaded', () => {
  const auth = document.getElementById('panelshop-auth');
  if (!auth) return;

  let phone = '';
  let isNewUser = false;
  let sessionToken = '';
  let otpInstance = null;
  let countdownTimer = null;
  let verifyingOtp = false;
  let otpAbortController = null;
  let otpLength = panelshopData.otpLength || 5;
  const resendSeconds = panelshopData.otpExpiry || 120;

  const steps = {
    phone: document.getElementById('ps-step-phone'),
    otp: document.getElementById('ps-step-otp'),
    register: document.getElementById('ps-step-register'),
    success: document.getElementById('ps-step-success'),
  };

  function getActiveStepId() {
    for (const [key, el] of Object.entries(steps)) {
      if (el && (el.classList.contains('is-active') || el.style.display === 'block')) {
        return key;
      }
    }
    return 'phone';
  }

  function showError(message) {
    const stepId = getActiveStepId();
    let box = null;

    if (stepId === 'otp') box = document.getElementById('ps-otp-error');
    else if (stepId === 'register') box = document.getElementById('ps-register-error');
    else box = document.getElementById('ps-auth-error');

    if (!box) {
      box = document.querySelector('#ps-auth-error, #ps-otp-error, #ps-register-error');
    }

    if (box) {
      box.textContent = message;
      box.style.display = 'block';
    } else {
      alert(message);
    }
  }

  function showStep(name) {
    Object.entries(steps).forEach(([key, el]) => {
      if (!el) return;
      const active = key === name;
      el.style.display = active ? 'block' : 'none';
      el.classList.toggle('is-active', active);
    });
    updateStepIndicators(name);
  }

  function updateStepIndicators(current) {
    const stepOrder = isNewUser ? ['phone', 'otp', 'register'] : ['phone', 'otp'];
    const currentIdx = stepOrder.indexOf(current);

    document.querySelectorAll('.ps-step').forEach((el) => {
      const step = el.dataset.step;
      const idx = stepOrder.indexOf(step);
      el.classList.remove('active', 'done');
      if (idx >= 0 && idx < currentIdx) el.classList.add('done');
      if (step === current) el.classList.add('active');
      if (step === 'register') {
        el.style.display = isNewUser ? 'flex' : 'none';
      }
    });

    document.querySelectorAll('.ps-step-line').forEach((line, i) => {
      line.classList.toggle('done', i < currentIdx);
    });

    const regLine = document.querySelector('.ps-step-register-line');
    if (regLine) regLine.style.display = isNewUser ? 'block' : 'none';
  }

  function startCountdown() {
    let seconds = resendSeconds;
    const timerEl = document.getElementById('ps-countdown');
    const timerWrap = document.getElementById('ps-resend-timer');
    const resendBtn = document.getElementById('ps-resend-btn');

    if (timerWrap) timerWrap.style.display = 'block';
    if (resendBtn) resendBtn.style.display = 'none';

    clearInterval(countdownTimer);
    countdownTimer = setInterval(() => {
      seconds--;
      const m = Math.floor(seconds / 60);
      const s = seconds % 60;
      if (timerEl) timerEl.textContent = `${m}:${s.toString().padStart(2, '0')}`;

      if (seconds <= 0) {
        clearInterval(countdownTimer);
        if (timerWrap) timerWrap.style.display = 'none';
        if (resendBtn) resendBtn.style.display = 'inline-flex';
      }
    }, 1000);
  }

  function showDevCode(code) {
    const el = document.getElementById('ps-dev-code');
    if (el && code) {
      el.textContent = `کد تست (حالت توسعه): ${code}`;
      el.style.display = 'block';
    }
  }

  function updateOtpHint() {
    const hint = document.getElementById('ps-otp-hint');
    if (hint) {
      hint.textContent = `کد ${otpLength} رقمی به شماره `;
    }
  }

  function stopWebOtp() {
    if (otpAbortController) {
      try {
        otpAbortController.abort();
      } catch (e) {
        /* ignore */
      }
      otpAbortController = null;
    }
  }

  function startWebOtp() {
    stopWebOtp();

    if (!window.isSecureContext || !navigator.credentials || typeof navigator.credentials.get !== 'function') {
      return;
    }

    // Web OTP API (Chrome Android + compatible browsers). Never requests SMS permissions.
    otpAbortController = new AbortController();

    let request;
    try {
      request = navigator.credentials.get({
        otp: { transport: ['sms'] },
        signal: otpAbortController.signal,
      });
    } catch (e) {
      stopWebOtp();
      return;
    }

    if (!request || typeof request.then !== 'function') {
      stopWebOtp();
      return;
    }

    request
      .then((credential) => {
        const code = PanelShop.digitsOnly(credential?.code || '');
        if (!code || code.length < otpLength) return;
        if (otpInstance) {
          otpInstance.fillDigits(code.slice(0, otpLength));
        } else {
          handleVerifyOTP(code.slice(0, otpLength));
        }
      })
      .catch(() => {
        /* Abort / unsupported / user dismiss — keep manual entry */
      });
  }

  function syncHiddenOtpAttrs() {
    const hiddenOtp = document.getElementById('ps-otp-hidden');
    if (!hiddenOtp) return;
    hiddenOtp.setAttribute('maxlength', String(otpLength));
    hiddenOtp.setAttribute('autocomplete', 'one-time-code');
    hiddenOtp.setAttribute('inputmode', 'numeric');
    hiddenOtp.setAttribute('pattern', '[0-9]*');
  }

  function initOTP() {
    const container = document.getElementById('ps-otp-inputs');
    if (!container) return;

    otpInstance = new PanelShopOTP(container, {
      length: otpLength,
      onComplete: handleVerifyOTP,
    });
    syncHiddenOtpAttrs();
    startWebOtp();
  }

  function finishLogin(data, firstName) {
    const redirect = data.redirect || panelshopData.redirectTo || panelshopData.dashboardUrl || '/';
    showSuccess(false, redirect, firstName || data.user?.first_name);
    window.setTimeout(() => {
      window.location.href = redirect;
    }, 400);
  }

  async function handlePhoneSubmit() {
    const phoneInput = document.getElementById('ps-phone');
    phone = PanelShop.digitsOnly(phoneInput?.value || '');

    if (phone.length < 10) {
      showError(panelshopData.i18n?.invalidPhone || 'شماره موبایل نامعتبر است');
      return;
    }

    const btn = document.getElementById('ps-phone-submit');
    btn.disabled = true;
    btn.innerHTML = '<span class="ps-spinner"></span> در حال بررسی...';

    try {
      const recaptcha_token = await PanelShop.getRecaptchaToken('otp_send');
      if (panelshopData.recaptcha?.enabled && !recaptcha_token) {
        showError('بارگذاری تأیید امنیتی (reCAPTCHA) ناموفق بود. اتصال یا VPN را بررسی کنید و صفحه را رفرش کنید.');
        return;
      }
      const data = await PanelShop.api('POST', 'auth/check-phone', { phone, recaptcha_token });
      isNewUser = false;
      sessionToken = '';
      phone = data.phone || phone;
      otpLength = data.otp_length || otpLength;

      document.getElementById('ps-otp-phone').textContent = phone;
      const badge = document.getElementById('ps-new-user-badge');
      if (badge) badge.style.display = 'none';

      const devEl = document.getElementById('ps-dev-code');
      if (devEl) devEl.style.display = 'none';
      if (data.dev_code) showDevCode(data.dev_code);

      const otpError = document.getElementById('ps-otp-error');
      if (otpError) otpError.style.display = 'none';

      updateOtpHint();
      showStep('otp');
      initOTP();
      startCountdown();

      const hiddenOtp = document.getElementById('ps-otp-hidden');
      if (hiddenOtp) {
        hiddenOtp.value = '';
        hiddenOtp.focus({ preventScroll: true });
        window.setTimeout(() => otpInstance?.inputs?.[0]?.focus(), 300);
      }
    } catch (err) {
      showError(err.message);
    } finally {
      btn.disabled = false;
      btn.textContent = 'ادامه';
    }
  }

  async function handleVerifyOTP(code) {
    if (verifyingOtp) return;

    const normalizedCode = PanelShop.digitsOnly(code);
    if (!normalizedCode || normalizedCode.length !== otpLength) {
      if (otpInstance) otpInstance.completed = false;
      return;
    }

    verifyingOtp = true;
    const loading = document.getElementById('ps-otp-loading');
    if (loading) loading.style.display = 'flex';

    try {
      const payload = { phone, code: normalizedCode };
      if (panelshopData.redirectTo) payload.redirect_to = panelshopData.redirectTo;

      const data = await PanelShop.api('POST', 'auth/verify-otp', payload);
      sessionToken = data.session_token || '';
      isNewUser = !!data.is_new;
      phone = data.phone || phone;

      const badge = document.getElementById('ps-new-user-badge');
      if (badge) badge.style.display = isNewUser ? 'inline-block' : 'none';

      if (data.logged_in || data.success) {
        stopWebOtp();
        finishLogin(data, data.user?.first_name);
        return;
      }

      if (isNewUser) {
        stopWebOtp();
        showStep('register');
      } else {
        const loginPayload = { phone, session_token: sessionToken };
        if (panelshopData.redirectTo) loginPayload.redirect_to = panelshopData.redirectTo;
        const loginData = await PanelShop.api('POST', 'auth/login', loginPayload);
        stopWebOtp();
        finishLogin(loginData, loginData.user?.first_name);
      }
    } catch (err) {
      if (otpInstance) otpInstance.reset();
      showError(err.message || panelshopData.i18n?.invalidCode || 'کد تأیید نامعتبر است');
    } finally {
      verifyingOtp = false;
      if (loading) loading.style.display = 'none';
    }
  }

  async function handleRegister() {
    const firstName = document.getElementById('ps-first-name')?.value.trim();
    const lastName = document.getElementById('ps-last-name')?.value.trim();

    if (!firstName || !lastName) {
      showError('لطفاً نام و نام خانوادگی را وارد کنید');
      return;
    }

    const btn = document.getElementById('ps-register-submit');
    btn.disabled = true;
    btn.innerHTML = '<span class="ps-spinner"></span> در حال ثبت‌نام...';

    try {
      const payload = {
        phone,
        session_token: sessionToken,
        first_name: firstName,
        last_name: lastName,
      };
      if (panelshopData.redirectTo) payload.redirect_to = panelshopData.redirectTo;

      const data = await PanelShop.api('POST', 'auth/register', payload);
      showSuccess(true, data.redirect, firstName);
      window.setTimeout(() => {
        window.location.href = data.redirect || panelshopData.redirectTo || panelshopData.dashboardUrl || '/';
      }, 400);
    } catch (err) {
      showError(err.message);
    } finally {
      btn.disabled = false;
      btn.textContent = 'تکمیل ثبت‌نام و ورود';
    }
  }

  function showSuccess(isNew, redirect, firstName) {
    showStep('success');
    document.getElementById('ps-success-phone-value').textContent = phone;

    const title = document.getElementById('ps-success-title');
    const msg = document.getElementById('ps-success-message');

    if (isNew) {
      title.textContent = 'ثبت‌نام موفق!';
      msg.textContent = `سلام ${firstName}! حساب شما با موفقیت ایجاد شد.`;
    } else {
      title.textContent = 'ورود موفق!';
      msg.textContent = firstName
        ? `سلام ${firstName}! در حال انتقال...`
        : 'خوش آمدید! در حال انتقال...';
    }
  }

  document.getElementById('ps-phone-submit')?.addEventListener('click', handlePhoneSubmit);
  document.getElementById('ps-phone')?.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') handlePhoneSubmit();
  });

  document.getElementById('ps-otp-back')?.addEventListener('click', () => {
    sessionToken = '';
    verifyingOtp = false;
    stopWebOtp();
    showStep('phone');
  });
  document.getElementById('ps-register-back')?.addEventListener('click', () => showStep('otp'));
  document.getElementById('ps-register-submit')?.addEventListener('click', handleRegister);
  document.getElementById('ps-clear-otp')?.addEventListener('click', () => {
    verifyingOtp = false;
    otpInstance?.reset();
  });

  document.getElementById('ps-resend-btn')?.addEventListener('click', async () => {
    try {
      const recaptcha_token = await PanelShop.getRecaptchaToken('otp_resend');
      if (panelshopData.recaptcha?.enabled && !recaptcha_token) {
        showError('بارگذاری تأیید امنیتی (reCAPTCHA) ناموفق بود. صفحه را رفرش کنید.');
        return;
      }
      const data = await PanelShop.api('POST', 'otp/resend', {
        phone,
        type: isNewUser ? 'register' : 'login',
        recaptcha_token,
      });
      if (data.dev_code) showDevCode(data.dev_code);
      verifyingOtp = false;
      if (otpInstance) otpInstance.reset();
      startCountdown();
      startWebOtp();
    } catch (err) {
      showError(err.message);
    }
  });

  const hiddenOtp = document.getElementById('ps-otp-hidden');
  if (hiddenOtp) {
    syncHiddenOtpAttrs();
    hiddenOtp.addEventListener('input', () => {
      const code = PanelShop.digitsOnly(hiddenOtp.value);
      if (code.length === otpLength) {
        if (otpInstance) {
          otpInstance.fillDigits(code);
        } else {
          handleVerifyOTP(code);
        }
        hiddenOtp.value = '';
      }
    });
  }

  updateOtpHint();
});

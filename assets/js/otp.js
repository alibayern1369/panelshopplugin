/**
 * PanelShop OTP Input Component
 */
class PanelShopOTP {
  constructor(container, options = {}) {
    this.container = container;
    this.length = options.length || 5;
    this.onComplete = options.onComplete || (() => {});
    this.completed = false;
    this.inputs = [];
    this.render();
  }

  digits(value) {
    if (window.PanelShop?.digitsOnly) {
      return PanelShop.digitsOnly(value);
    }
    return String(value || '').replace(/\D/g, '');
  }

  render() {
    this.container.innerHTML = '';
    this.inputs = [];
    this.completed = false;

    for (let i = 0; i < this.length; i++) {
      const input = document.createElement('input');
      input.type = 'text';
      input.inputMode = 'numeric';
      input.maxLength = 1;
      input.className = 'ps-otp-input';
      input.dataset.index = i;
      input.setAttribute('autocomplete', i === 0 ? 'one-time-code' : 'off');
      input.setAttribute('autocapitalize', 'off');
      input.setAttribute('autocorrect', 'off');
      input.setAttribute('spellcheck', 'false');
      input.setAttribute('pattern', '[0-9]*');
      input.setAttribute('enterkeyhint', i === this.length - 1 ? 'done' : 'next');
      input.setAttribute('aria-label', `رقم ${i + 1} از ${this.length} کد تأیید`);

      input.addEventListener('input', (e) => this.handleInput(e, i));
      input.addEventListener('keyup', () => this.tryComplete());
      input.addEventListener('keydown', (e) => this.handleKeydown(e, i));
      input.addEventListener('paste', (e) => this.handlePaste(e));

      this.container.appendChild(input);
      this.inputs.push(input);
    }

    this.inputs[0]?.focus();
  }

  fillDigits(digits) {
    const chars = digits.slice(0, this.length).split('');
    chars.forEach((char, i) => {
      if (this.inputs[i]) {
        this.inputs[i].value = char;
        this.inputs[i].classList.toggle('filled', !!char);
      }
    });
    this.tryComplete();
  }

  handleInput(e, index) {
    const digits = this.digits(e.target.value);

    if (digits.length > 1) {
      this.fillDigits(digits);
      e.target.value = this.inputs[index]?.value || '';
      return;
    }

    const val = digits.slice(-1);
    e.target.value = val;
    e.target.classList.toggle('filled', !!val);

    if (val && index < this.length - 1) {
      this.inputs[index + 1].focus();
    }

    this.tryComplete();
  }

  handleKeydown(e, index) {
    if (e.key === 'Backspace' && !e.target.value && index > 0) {
      this.inputs[index - 1].focus();
    }
  }

  handlePaste(e) {
    e.preventDefault();
    const pasted = this.digits(e.clipboardData.getData('text') || '');
    if (pasted) {
      this.fillDigits(pasted);
    }
  }

  getValue() {
    return this.inputs.map((i) => i.value).join('');
  }

  tryComplete() {
    if (this.completed) return;

    const code = this.getValue();
    if (code.length !== this.length) return;

    this.completed = true;
    this.onComplete(code);
  }

  reset() {
    this.completed = false;
    this.inputs.forEach((i) => {
      i.value = '';
      i.classList.remove('filled');
    });
    this.inputs[0]?.focus();
  }
}

window.PanelShopOTP = PanelShopOTP;

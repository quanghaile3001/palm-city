(function () {
  'use strict';

  function digits(value) {
    const text = String(value ?? '').trim().replace(/[\u00a0\u202f]/g, ' ');
    if (/^\d*$/.test(text)) return text;
    if (!/^\d{1,3}([., ])\d{3}(?:\1\d{3})*$/.test(text)) return null;
    return text.replace(/[., ]/g, '');
  }

  function group(value) {
    return value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function display(value) {
    const number = digits(value);
    return number === null ? String(value ?? '') : group(number);
  }

  function bind(form) {
    const prior = new WeakMap();
    form.addEventListener('beforeinput', event => {
      const field = event.target;
      if (!field.matches('[data-admin-money]') || event.isComposing) return;
      const clean = digits(field.value);
      prior.set(field, clean);
      const at = field.selectionStart;
      if (clean === null || at !== field.selectionEnd) return;
      const backward = event.inputType === 'deleteContentBackward' && field.value[at-1] === '.';
      const forward = event.inputType === 'deleteContentForward' && field.value[at] === '.';
      if (!backward && !forward) return;
      event.preventDefault();
      field.setRangeText('', backward ? at-2 : at, backward ? at : at+2, 'start');
      field.dispatchEvent(new InputEvent('input', {bubbles:true, inputType:event.inputType}));
    });
    form.addEventListener('input', event => {
      const field = event.target;
      if (!field.matches('[data-admin-money]') || event.isComposing) return;
      const raw = field.value;
      let clean = digits(raw);
      // Editing digits inside a formatted value can temporarily leave a short group.
      const editsDigits = event.inputType?.startsWith('delete')
        || (event.inputType === 'insertText' && /^\d$/.test(event.data ?? ''));
      if (clean === null && prior.get(field) != null && editsDigits && /^[\d.]*$/.test(raw)) {
        clean = raw.replaceAll('.', '');
      }
      prior.delete(field);
      if (clean === null) return;
      const formatted = group(clean);
      if (formatted === raw) return;
      let preceding = raw.slice(0, field.selectionStart ?? raw.length).replace(/\D/g, '').length;
      let caret = 0;
      while (preceding > 0 && caret < formatted.length) {
        if (formatted[caret] !== '.') preceding--;
        caret++;
      }
      field.value = formatted;
      field.setSelectionRange(caret, caret);
    }, true);
  }

  window.PalmAdminMoney = {digits, display, bind};
})();

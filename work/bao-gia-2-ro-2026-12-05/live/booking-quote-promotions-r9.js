(function () {
  'use strict';
  const adminMoney = window.PalmAdminMoney;
  const selected = yes => yes ? ' selected' : '';
  const active = enabled => `<select data-field="enabled"><option value="1"${selected(enabled)}>Bật</option><option value="0"${selected(!enabled)}>Tắt</option></select>`;
  const dates = (item, esc) => `<label>Bắt đầu<input data-field="start" type="date" value="${esc(item.start)}"></label>
    <label>Kết thúc<input data-field="end" type="date" value="${esc(item.end)}"></label>`;

  function discountFields(rule) {
    const percent = rule.kind === 'percent';
    return `<label>Cách giảm<select data-field="kind"><option value="vnd"${selected(!percent)}>Số tiền (đ)</option>
      <option value="percent"${selected(percent)}>Tỷ lệ (%)</option></select></label>
    <label>Mức giảm<input data-field="value" inputmode="${percent ? 'decimal' : 'numeric'}" ${percent ? '' : 'data-admin-money'} maxlength="24" required
      value="${rule.value ? percent ? String(rule.value / 100).replace('.', ',') : adminMoney.display(rule.value) : ''}"></label>`;
  }

  function ruleMarkup(rule, esc) {
    return `<fieldset class="promo-rule" data-rule="${esc(rule.id)}">
      <legend>${esc(rule.label)}</legend>
      <div class="bk-grid">
        <label>Loại căn<input data-field="label" maxlength="100" required value="${esc(rule.label)}"></label>
        ${discountFields(rule)}
        <label>Trạng thái mức giảm${active(rule.enabled)}</label>${dates(rule, esc)}
      </div>
    </fieldset>`;
  }

  function programMarkup(program, esc, open, draft = false) {
    const early3 = program.id === 'early3';
    const tiered = program.id === 'opening-event';
    const title = program.title || 'Chương trình mới';
    return `<div class="promo-program-row"><details class="promo-program" data-program="${esc(program.id)}" ${open ? 'open' : ''}>
      <summary><strong>${esc(title)}</strong></summary>
      <div class="promo-program-content">
        <div class="bk-grid promo-fields">
          <label${tiered ? ' class="promo-full-row"' : ''}>Tên chương trình<input data-field="title" required maxlength="100" value="${esc(program.title)}"></label>
          <input type="hidden" data-field="enabled" value="${program.enabled ? 1 : 0}">
          ${early3 ? `<label>Mức giảm (đ)<input data-field="amount" required inputmode="numeric" data-admin-money value="${adminMoney.display(program.amount)}"></label>`
            : tiered ? '' : `<div class="promo-discount" data-rule="${esc(program.rules[0].id)}">${discountFields(program.rules[0])}</div>`}
          ${early3 ? `
          <label>Booking từ ngày<input data-field="start" type="date" required value="${esc(program.start)}"></label>
          <label>Booking đến ngày<input data-field="end" type="date" required value="${esc(program.end)}"></label>` : dates(program, esc)}
        </div>
        ${tiered ? `<div class="promo-rules">${program.rules.map(rule => ruleMarkup(rule, esc)).join('')}</div>` : ''}
        ${draft ? '<button type="button" class="secondary" data-discard-draft>Bỏ bản nháp</button>' : ''}
      </div>
    </details><button type="button" role="switch" class="secondary promo-toggle" data-toggle-program
      aria-label="Hiện trên báo giá: ${esc(title)}" aria-checked="${program.enabled}">${program.enabled ? 'Bật' : 'Tắt'}</button></div>`;
  }

  function readDates(field) {
    const start = field('start').value;
    const end = field('end').value;
    field('end').setCustomValidity(start && end && start > end ? 'Ngày kết thúc phải từ ngày bắt đầu trở đi.' : '');
    return {start, end};
  }

  function readRule(rule, tiered) {
    const field = key => rule.querySelector('[data-field="' + key + '"]');
    const kind = field('kind').value;
    const input = field('value');
    input.inputMode = kind === 'percent' ? 'decimal' : 'numeric';
    input.toggleAttribute('data-admin-money', kind === 'vnd');
    const raw = input.value.trim();
    const digits = kind === 'vnd' ? adminMoney.digits(raw) : null;
    const amount = kind === 'percent' && /^\d+(?:[.,]\d{1,2})?$/.test(raw)
      ? Math.round(Number(raw.replace(',', '.')) * 100) : digits ? Number(digits) : NaN;
    field('value').setCustomValidity(Number.isSafeInteger(amount) && amount > 0 && (kind !== 'percent' || amount < 10000)
      ? '' : kind === 'percent' ? 'Nhập tỷ lệ từ 0,01 đến 99,99.' : 'Nhập số tiền nguyên dương.');
    return {id:rule.dataset.rule, label:tiered ? field('label').value.trim() : 'Mức áp dụng',
      kind, value:amount, enabled:tiered ? field('enabled').value === '1' : true,
      ...(tiered ? readDates(field) : {start:'',end:''})};
  }

  function readProgram(card) {
    const field = key => card.querySelector('.promo-fields [data-field="' + key + '"]');
    field('title').setCustomValidity(field('title').value.trim() ? '' : 'Nhập tên chương trình.');
    const config = {id:card.dataset.program, title:field('title').value.trim(), enabled:field('enabled').value === '1',
      ...readDates(field)};
    if (config.id === 'early3') {
      config.amount = Number(adminMoney.digits(field('amount').value));
      field('amount').setCustomValidity(Number.isSafeInteger(config.amount) && config.amount > 0 ? '' : 'Nhập mức giảm nguyên dương.');
    } else config.rules = [...card.querySelectorAll('[data-rule]')].map(rule=>readRule(rule, config.id === 'opening-event'));
    return config;
  }

  function bind(form, state, request, watchForm, message, esc) {
    const settings = form.querySelector('#promo-settings');
    const list = form.querySelector('#promo-programs');
    const campaigns = form.querySelector('#promo-campaigns');
    const info = form.querySelector('#promo-published');
    const feedback = form.querySelector('#promo-message');
    const apply = form.querySelector('button[type="submit"]');
    const add = form.querySelector('#promo-add');
    let revision = state.revision;
    const showPublished = value => {
      info.textContent = value.updated_at
        ? 'Áp dụng lúc ' + new Date(value.updated_at * 1000).toLocaleString('vi-VN', {timeZone:'Asia/Ho_Chi_Minh'}) + ' · ' + value.updated_by
        : 'Đang dùng các mức ban đầu đã xác nhận.';
    };
    showPublished(state);
    watchForm(settings);
    adminMoney.bind(form);
    function readPrograms() {
      add.disabled = campaigns.children.length >= 24;
      return [...list.querySelectorAll('details[data-program]')].map(card => {
        const config = readProgram(card);
        const title = config.title || 'Chương trình mới';
        card.querySelector('summary strong').textContent = title;
        const toggle = card.parentElement.querySelector('[data-toggle-program]');
        toggle.textContent = config.enabled ? 'Bật' : 'Tắt';
        toggle.setAttribute('aria-label', `Hiện trên báo giá: ${title}`);
        toggle.setAttribute('aria-checked',config.enabled);
        card.querySelectorAll('[data-rule] legend').forEach((legend, i) => {
          legend.textContent = config.rules[i].label || 'Loại căn';
        });
        return config;
      });
    }

    form.addEventListener('input', readPrograms);
    form.addEventListener('change', readPrograms);
    form.addEventListener('focusout', event => {
      const input = event.target;
      if (!input.matches('[data-field="value"],[data-field="amount"]')) return;
      if (input.hasAttribute('data-admin-money')) input.value = adminMoney.display(input.value);
      else if (/^\d+(?:[.,]\d{1,2})?$/.test(input.value.trim())) input.value = input.value.trim().replace('.', ',');
    });
    form.addEventListener('invalid', event => {
      const details = event.target.closest('details');
      if (details) details.open = true;
    }, true);
    add.onclick = () => {
      const draft = {id:'p-' + crypto.randomUUID().replaceAll('-', ''), title:'', enabled:true, start:'', end:'',
        rules:[{id:'discount', kind:'vnd', value:0, enabled:true, start:'', end:''}]};
      campaigns.insertAdjacentHTML('beforeend', programMarkup(draft, esc, true, true));
      settings.dataset.dirty = '1';
      readPrograms();
      campaigns.lastElementChild.querySelector('input').focus();
    };
    list.onclick = event => {
      const button = event.target.closest('[data-toggle-program],[data-discard-draft]');
      if (!button) return;
      const row = button.closest('.promo-program-row');
      if (button.hasAttribute('data-toggle-program')) {
        const enabled = row.querySelector('.promo-fields [data-field="enabled"]');
        enabled.value = enabled.value === '1' ? '0' : '1';
      } else {
        row.remove();
      }
      settings.dataset.dirty = '1';
      readPrograms();
      if (!row.isConnected) add.focus();
      message(feedback,'Bấm Áp dụng để lưu thay đổi.');
    };
    form.onsubmit = async event => {
      event.preventDefault();
      if (apply.disabled) return;
      const [early, ...programs] = readPrograms();
      const {title:label,amount,start,end,enabled} = early;
      const early3 = {label,amount,start,end,enabled};
      if (!form.reportValidity() || !confirm('Áp dụng các chương trình này cho bảng báo giá Palm River?')) return;
      settings.disabled = true;
      apply.disabled = true;
      message(feedback,'Đang áp dụng...');
      try {
        const result = await request('apply_quote_programs',{revision,programs,early3});
        revision = result.state.revision;
        form.querySelectorAll('[data-discard-draft]').forEach(button=>button.remove());
        delete settings.dataset.dirty;
        showPublished(result.state);
        message(feedback,'Đã áp dụng cho bảng báo giá.');
      } catch (error) {
        message(feedback,error.message,true);
      } finally {
        settings.disabled = false;
        apply.disabled = false;
      }
    };
    readPrograms();
  }

  async function render({overlay, request, watchForm, message, esc}) {
    overlay('Quản lý ưu đãi','<p id="promo-loading" role="status">Đang tải ưu đãi...</p>');
    const loading = document.querySelector('#promo-loading');
    try {
      const {state} = await request('quote_programs');
      if (!loading.isConnected) return;
      overlay('Quản lý ưu đãi', `<form id="promo-form" class="bk-unit-form" novalidate>
        <fieldset id="promo-settings" class="bk-field-section"><legend>Chương trình ưu đãi</legend>
          <p class="bk-meta">Ưu đãi đã tắt vẫn xuất hiện trong danh sách.</p>
          <div id="promo-programs">
            <section class="promo-group" aria-labelledby="promo-booking-title">
              <h2 id="promo-booking-title">Ưu đãi theo kỳ booking</h2>
              <p class="bk-meta">Đối chiếu ngày khách đã booking để chọn GĐ3 trong Early Birds trên báo giá.</p>
              ${programMarkup({...state.early3,id:'early3',title:state.early3.label},esc,false)}
            </section>
            <section class="promo-group" aria-labelledby="promo-campaign-title">
              <h2 id="promo-campaign-title">Ưu đãi theo thời hạn</h2>
              <p class="bk-meta">Ngày hiệu lực theo giờ Việt Nam. Để trống nếu không giới hạn.</p>
              <div id="promo-campaigns">${state.programs.map(program=>programMarkup(program, esc, false)).join('')}</div>
              <button type="button" class="secondary" id="promo-add">+ Thêm chương trình</button>
            </section>
          </div>
        </fieldset>
        <div class="bk-form-footer">
          <div><p id="promo-published" class="bk-meta"></p><div id="promo-message" role="status"></div></div>
          <button type="submit">Áp dụng</button>
        </div>
      </form>`, '<a class="bk-link secondary" href="bao-gia.html" target="_blank" rel="noopener">Xem bảng báo giá</a>');
      bind(document.querySelector('#promo-form'), state, request, watchForm, message, esc);
    } catch (error) {
      if (loading.isConnected) message(loading,error.message,true);
    }
  }
  window.PalmQuotePromotions = {render};
})();

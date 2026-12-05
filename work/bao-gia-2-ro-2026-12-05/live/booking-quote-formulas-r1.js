(function () {
  'use strict';
  const title = 'Quản lý công thức giá';
  const money = window.PalmAdminMoney;
  const number = new Intl.NumberFormat('vi-VN', {maximumFractionDigits:0});
  const variableNames = {
    gia_niem_yet:'Giá niêm yết', giam_iphone:'Mức giảm iPhone', gia_co_so:'Giá cơ sở',
    tong_uu_dai:'Tổng ưu đãi đã chọn', gia_thuan:'Giá thuần', tien_vat:'Tiền VAT trước làm tròn',
    ty_le_vat:'Tỷ lệ VAT mặc định', ty_le_bao_tri:'Tỷ lệ bảo trì mặc định'
  };
  const amountInput = (name, label, value) => `<label>${label}<input name="${name}" inputmode="numeric" maxlength="24" data-admin-money value="${value}" required></label>`;

  function markup(state, fields, esc) {
    return `<form id="quote-formula-form" class="bk-unit-form">
      <fieldset class="bk-field-section" id="quote-formula-settings">
        <legend>Công thức báo giá</legend>
        <p class="bk-meta">Dùng các biến bên dưới với +, -, *, /, dấu ngoặc và %. Ví dụ: <code>gia_thuan * 10%</code>.</p>
        <div class="bk-grid">${Object.entries(fields).map(([key,[label,,variables]]) => `
          <label>${esc(label)}
            <input name="${key}" value="${esc(state.expressions[key])}" maxlength="256" required spellcheck="false"
              autocapitalize="none" autocomplete="off" aria-describedby="formula-vars-${key}">
            <small class="bk-meta formula-vars" id="formula-vars-${key}">${variables.map(variable =>
              `<code title="${esc(variableNames[variable])}">${esc(variable)}</code>`).join(' · ')}</small>
          </label>`).join('')}</div>
        <details class="formula-glossary"><summary>Ý nghĩa các biến</summary><dl>${Object.entries(variableNames)
          .map(([key,label])=>`<dt><code>${key}</code></dt><dd>${label}</dd>`).join('')}</dl></details>
        <button type="button" class="secondary" id="formula-defaults">Điền công thức mặc định</button>
      </fieldset>
      <fieldset class="bk-field-section">
        <legend>Tính thử</legend>
        <div class="bk-grid">
          ${amountInput('price','Giá niêm yết (đ)','10.000.000.000')}
          ${amountInput('iphone','Giảm iPhone (đ)','65.000.000')}
          ${amountInput('fixed','Ưu đãi cố định khác (đ)','368.000.000')}
          <label>Tổng mức chiết khấu theo %<input name="rate" inputmode="decimal" maxlength="5" value="12" required></label>
        </div>
        <button type="button" class="secondary" id="formula-preview">Tính thử</button>
        <dl id="formula-result" class="formula-result" aria-live="polite" hidden></dl>
        <p class="bk-meta">Công thức áp dụng cho báo giá hợp đồng. Văn bản thỏa thuận và lịch thanh toán dùng quy tắc của phương án tài chính.</p>
      </fieldset>
      <div class="bk-form-footer">
        <div><p id="formula-version" class="bk-meta"></p><div id="formula-message" role="status"></div></div>
        <button type="submit" disabled>Áp dụng công thức</button>
      </div>
    </form>`;
  }

  function bind(form, initialState, fields, request, watchForm, message) {
    const settings = form.querySelector('#quote-formula-settings');
    const previewButton = form.querySelector('#formula-preview');
    const apply = form.querySelector('button[type="submit"]');
    const feedback = form.querySelector('#formula-message');
    const resultList = form.querySelector('#formula-result');
    let state = initialState;
    let previewed = '';
    let busy = false;
    const input = key => form.elements.namedItem(key);
    const expressions = () => Object.fromEntries(Object.keys(fields).map(key => [key,input(key).value.trim()]));
    const showVersion = () => {
      form.querySelector('#formula-version').textContent = state.updated_at
        ? 'Phiên bản '+state.revision+' · '+new Date(state.updated_at * 1000).toLocaleString('vi-VN',{timeZone:'Asia/Ho_Chi_Minh'})+' · '+state.updated_by
        : 'Đang dùng công thức mặc định.';
    };
    const resetPreview = () => {
      previewed = '';
      resultList.hidden = true;
      apply.disabled = true;
      message(feedback,'');
    };
    const readSample = () => {
      const sample = {};
      for (const key of ['price','iphone','fixed']) {
        const digits = money.digits(input(key).value);
        sample[key] = digits ? Number(digits) : NaN;
        input(key).setCustomValidity(Number.isSafeInteger(sample[key]) ? '' : 'Nhập số tiền nguyên bằng đồng.');
      }
      const raw = input('rate').value.trim();
      sample.rate = /^\d{1,2}(?:[.,]\d{1,2})?$/.test(raw) ? Math.round(Number(raw.replace(',','.')) * 100) : NaN;
      input('rate').setCustomValidity(Number.isInteger(sample.rate) ? '' : 'Nhập tỷ lệ từ 0 đến 99,99.');
      return sample;
    };
    async function calculate(save) {
      if (busy) return;
      const payload = {expressions:expressions(),sample:readSample(),revision:state.revision};
      const signature = JSON.stringify(payload);
      if (!form.reportValidity()) return;
      if (save && (previewed !== signature || !confirm('Áp dụng công thức này cho các báo giá hợp đồng Palm River?'))) return;
      busy = true;
      for (const fieldset of form.querySelectorAll('fieldset')) fieldset.disabled = true;
      apply.disabled = true;
      message(feedback,save?'Đang áp dụng...':'Đang tính thử...');
      try {
        const result = await request(save?'apply_quote_formulas':'preview_quote_formulas',payload);
        if (!form.isConnected) return;
        const labels = {base:'Giá cơ sở',discount:'Tổng ưu đãi đã chọn',net:'Giá thuần',vat:'VAT',
          gross:'Giá gồm VAT',maintenance:'Phí bảo trì',total:'Tổng gồm VAT và bảo trì'};
        resultList.replaceChildren(...Object.entries(labels).flatMap(([key,label]) => {
          const term = document.createElement('dt'), value = document.createElement('dd');
          term.textContent = label;
          value.textContent = number.format(result.preview[key])+' đ';
          return [term,value];
        }));
        resultList.hidden = false;
        if (save) {
          state = result.state;
          delete settings.dataset.dirty;
          showVersion();
        }
        previewed = save?'':signature;
        message(feedback,save?'Công thức đã được áp dụng.':'Đã tính thử. Kiểm tra kết quả trước khi áp dụng.');
      } catch (error) {
        resetPreview();
        message(feedback,error.message,true);
      } finally {
        busy = false;
        for (const fieldset of form.querySelectorAll('fieldset')) fieldset.disabled = false;
        apply.disabled = !previewed || JSON.stringify(expressions()) === JSON.stringify(state.expressions);
      }
    }
    watchForm(settings);
    money.bind(form);
    form.addEventListener('input',event => {
      event.target.setCustomValidity('');
      resetPreview();
    });
    previewButton.onclick = () => calculate(false);
    form.onsubmit = event => {event.preventDefault(); calculate(true);};
    form.querySelector('#formula-defaults').onclick = () => {
      for (const [key,[,expression]] of Object.entries(fields)) input(key).value = expression;
      settings.dataset.dirty = '1';
      resetPreview();
    };
    showVersion();
  }

  window.PalmQuoteFormulas = {
    async render({overlay,request,watchForm,message,esc}) {
      overlay(title,'<p id="formula-loading" role="status">Đang tải công thức...</p>');
      const loading = document.querySelector('#formula-loading');
      try {
        const {state,fields} = await request('quote_formulas');
        if (!loading.isConnected) return;
        overlay(title,markup(state,fields,esc),'<a class="bk-link secondary" href="bao-gia.html" target="_blank" rel="noopener">Xem bảng báo giá</a>');
        bind(document.querySelector('#quote-formula-form'),state,fields,request,watchForm,message);
      } catch (error) {
        if (loading.isConnected) message(loading,error.message,true);
      }
    }
  };
})();

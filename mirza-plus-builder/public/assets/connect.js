(() => {
  'use strict';
  const API_URL = 'api/index.php';
  const form = document.getElementById('connect-form');
  const fields = document.getElementById('connect-fields');
  const button = document.getElementById('connect-submit');
  const preview = document.getElementById('connect-preview');
  const success = document.getElementById('connect-success');
  const errorBox = document.getElementById('connect-error');
  let csrf = '';

  async function request(action, method = 'GET', body = null) {
    const url = new URL(API_URL, window.location.href);
    url.searchParams.set('action', action);
    const headers = { Accept: 'application/json' };
    if (body !== null) headers['Content-Type'] = 'application/json';
    if (method !== 'GET' && csrf) headers['X-CSRF-Token'] = csrf;
    const response = await fetch(url, { method, headers, credentials: 'same-origin', body: body === null ? undefined : JSON.stringify(body) });
    let payload;
    try { payload = await response.json(); } catch (_) { throw new Error('پاسخ سرور قابل خواندن نیست.'); }
    if (!response.ok || !payload.ok) throw new Error(payload.error || 'درخواست ناموفق بود.');
    return payload.data;
  }
  function showError(message) {
    errorBox.textContent = message;
    errorBox.classList.remove('hidden');
    success.classList.add('hidden');
  }
  function normalizeUsername(value) { return String(value || '').trim().replace(/^@/, '').replace(/[^A-Za-z0-9_]/g, '').slice(0, 64); }
  async function init() {
    try {
      const health = await request('health');
      if (!health?.installed) throw new Error('API در دسترس نیست.');
      const csrfData = await request('public-csrf');
      csrf = csrfData.csrf_token || '';
      if (!csrf) throw new Error('توکن امنیتی دریافت نشد.');
    } catch (_) {
      preview.classList.remove('hidden');
      fields.disabled = true;
    }
  }
  document.getElementById('token-toggle').addEventListener('click', event => {
    const input = form.elements.bot_token;
    input.type = input.type === 'password' ? 'text' : 'password';
    event.currentTarget.textContent = input.type === 'password' ? 'نمایش' : 'پنهان';
  });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    errorBox.classList.add('hidden'); success.classList.add('hidden');
    const data = new FormData(form);
    const telegramId = String(data.get('telegram_id') || '').trim();
    const fullName = String(data.get('full_name') || '').trim();
    const token = String(data.get('bot_token') || '').trim();
    if (!/^\d{5,16}$/.test(telegramId)) { showError('شناسهٔ عددی تلگرام باید بین ۵ تا ۱۶ رقم باشد.'); return; }
    if (!fullName || fullName.length > 120) { showError('نام مالک را وارد کن.'); return; }
    if (!/^\d{5,14}:[A-Za-z0-9_-]{20,200}$/.test(token)) { showError('ساختار توکن BotFather معتبر نیست.'); return; }
    button.disabled = true;
    button.querySelector('span').textContent = 'در حال بررسی امن توکن…';
    try {
      const result = await request('public-register-bot', 'POST', {
        telegram_id: telegramId,
        full_name: fullName,
        username: normalizeUsername(data.get('username')),
        bot_token: token,
        allow_webhook_replace: data.has('allow_webhook_replace'),
        website: data.get('website') || ''
      });
      form.reset();
      success.innerHTML = `<strong>درخواست ثبت شد.</strong> ربات <bdi dir="ltr">@${escapeHtml(result.username || '')}</bdi> را در تلگرام باز کن و <code>/start</code> بفرست؛ مراحل تأیید مالکیت همان‌جا نمایش داده می‌شود. پس از تأیید، برای شارژ کیف پول دستور <code>/topup</code> را بفرست.`;
      success.classList.remove('hidden');
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (error) {
      showError(error.message || 'اتصال انجام نشد. دوباره تلاش کن.');
    } finally {
      form.elements.bot_token.value = '';
      button.disabled = false;
      button.querySelector('span').textContent = 'اتصال و بررسی ربات';
    }
  });
  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
  }
  init();
})();

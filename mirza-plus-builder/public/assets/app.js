(() => {
  'use strict';

  const STORAGE_KEY = 'mirza-plus-builder-demo.v1';
  const API_URL = 'api/index.php';
  const currencyScale = code => ['EUR', 'USD', 'GBP'].includes(code) ? 100 : 1;
  const currencyWords = { EUR: 'یورو', USD: 'دلار', GBP: 'پوند', IRR: 'ریال', IRT: 'تومان' };
  const dateNow = new Date();
  const isoDaysAgo = days => { const d = new Date(); d.setDate(d.getDate() - days); return d.toISOString().slice(0, 10); };
  const id = () => `demo-${Date.now()}-${Math.random().toString(16).slice(2, 7)}`;
  const demoSeed = () => ({
    settings: {
      currency: 'EUR', wise_holder: 'MIRZA PLUS', wise_account_reference: '', wise_payment_link: '',
      wise_instructions: 'پس از واریز، شناسهٔ تراکنش را برای بررسی مدیر ارسال کنید. پس از تأیید، موجودی کیف پول شما شارژ می‌شود.',
      platform_name: 'MIRZA PLUS', support_email: '', app_url: ''
    },
    products: [
      { id: 1, name: 'MIRZA PLUS', slug: 'mirza-plus', description: 'دسترسی به ربات فروش MIRZA PLUS؛ قیمت و مدت اشتراک را از تنظیمات محصول مشخص کن.', price_minor: 0, currency: 'EUR', duration_days: 30, is_active: 0, created_at: isoDaysAgo(12) }
    ],
    customers: [
      { id: 1, telegram_id: '685120034', username: 'ali_vpn', full_name: 'علی رضایی', wallet_minor: 8490, status: 'active', created_at: isoDaysAgo(22), bot_count: 2 },
      { id: 2, telegram_id: '731204568', username: 'sara_net', full_name: 'سارا محمدی', wallet_minor: 4200, status: 'active', created_at: isoDaysAgo(17), bot_count: 1 },
      { id: 3, telegram_id: '590321478', username: 'reza_plus', full_name: 'رضا کریمی', wallet_minor: 0, status: 'active', created_at: isoDaysAgo(9), bot_count: 1 },
      { id: 4, telegram_id: '820145367', username: 'nima_bot', full_name: 'نیما احمدی', wallet_minor: 12000, status: 'suspended', created_at: isoDaysAgo(4), bot_count: 0 }
    ],
    bots: [
      { id: 1, customer_id: 1, customer_name: 'علی رضایی', telegram_id: '685120034', username: 'mirza_alivpn_bot', display_name: 'MIRZA | فروش VPN', product_name: 'MIRZA PLUS', status: 'active', created_at: isoDaysAgo(18), expires_at: isoDaysAgo(-22), verified: 1 },
      { id: 2, customer_id: 1, telegram_id: '685120034', customer_name: 'علی رضایی', username: 'alivpn_support_bot', display_name: 'پشتیبانی علی', product_name: 'MIRZA PLUS', status: 'active', created_at: isoDaysAgo(11), expires_at: isoDaysAgo(-19), verified: 1 },
      { id: 3, customer_id: 2, telegram_id: '731204568', customer_name: 'سارا محمدی', username: 'sara_plus_store_bot', display_name: 'فروشگاه سارا', product_name: 'MIRZA PLUS', status: 'pending_verification', created_at: isoDaysAgo(1), expires_at: null, verified: 0 },
      { id: 4, customer_id: 3, telegram_id: '590321478', customer_name: 'رضا کریمی', username: 'rezanet_bot', display_name: 'RezaNet', product_name: 'MIRZA PLUS', status: 'suspended', created_at: isoDaysAgo(28), expires_at: isoDaysAgo(2), verified: 1 }
    ],
    payments: [
      { id: 'MP-1048', customer_id: 1, customer_name: 'علی رضایی', telegram_id: '685120034', method: 'wise', reference: 'TRX-88419', amount_minor: 12900, currency: 'EUR', status: 'approved', created_at: new Date(Date.now() - 2 * 3600e3).toISOString(), note: '' },
      { id: 'MP-1047', customer_id: 2, customer_name: 'سارا محمدی', telegram_id: '731204568', method: 'wise', reference: 'W-663402', amount_minor: 8500, currency: 'EUR', status: 'pending', created_at: new Date(Date.now() - 5 * 3600e3).toISOString(), note: '' },
      { id: 'MP-1046', customer_id: 3, customer_name: 'رضا کریمی', telegram_id: '590321478', method: 'manual', reference: 'رسید ۴۱۷', amount_minor: 5000, currency: 'EUR', status: 'pending', created_at: new Date(Date.now() - 18 * 3600e3).toISOString(), note: 'ارسال رسید در تلگرام' },
      { id: 'MP-1045', customer_id: 1, customer_name: 'علی رضایی', telegram_id: '685120034', method: 'wise', reference: 'TRX-88102', amount_minor: 6000, currency: 'EUR', status: 'approved', created_at: new Date(Date.now() - 2 * 86400e3).toISOString(), note: '' },
      { id: 'MP-1044', customer_id: 4, customer_name: 'نیما احمدی', telegram_id: '820145367', method: 'wise', reference: 'W-602117', amount_minor: 3000, currency: 'EUR', status: 'rejected', created_at: new Date(Date.now() - 4 * 86400e3).toISOString(), note: 'مرجع پرداخت نامعتبر بود' }
    ],
    transactions: [
      { id: 1, customer_id: 1, customer_name: 'علی رضایی', description: 'شارژ کیف پول · MP-1048', type: 'credit', amount_minor: 12900, balance_after: 21390, currency: 'EUR', created_at: new Date(Date.now() - 2 * 3600e3).toISOString() },
      { id: 2, customer_id: 2, customer_name: 'سارا محمدی', description: 'خرید اشتراک · MIRZA PLUS', type: 'debit', amount_minor: -12500, balance_after: 4200, currency: 'EUR', created_at: new Date(Date.now() - 3 * 86400e3).toISOString() },
      { id: 3, customer_id: 1, customer_name: 'علی رضایی', description: 'شارژ کیف پول · MP-1045', type: 'credit', amount_minor: 6000, balance_after: 8490, currency: 'EUR', created_at: new Date(Date.now() - 2 * 86400e3).toISOString() },
      { id: 4, customer_id: 4, customer_name: 'نیما احمدی', description: 'اصلاح موجودی توسط مدیر', type: 'adjustment', amount_minor: 12000, balance_after: 12000, currency: 'EUR', created_at: new Date(Date.now() - 4 * 86400e3).toISOString() }
    ]
  });

  let state = loadDemo();
  let apiMode = false;
  let backendError = false;
  let csrfToken = '';
  let currentAdmin = null;
  let activeModal = null;
  let lastFocused = null;
  const filters = { bots: '', customers: '', payments: '', transactions: '' };
  const statusFilters = { bots: 'all', customers: 'all', payments: 'all' };

  function loadDemo() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (raw) {
        const saved = JSON.parse(raw);
        const seed = demoSeed();
        return { ...seed, ...saved, settings: { ...seed.settings, ...(saved.settings || {}) } };
      }
    } catch (_) {}
    return demoSeed();
  }
  function persistDemo() { if (!apiMode) localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); }
  function esc(value) {
    return String(value ?? '').replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
  }
  function digits(value) { return String(value ?? '').replace(/[0-9]/g, n => '۰۱۲۳۴۵۶۷۸۹'[Number(n)]); }
  function number(value) { return new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 0 }).format(Number(value || 0)); }
  function money(minor, currency = state.settings.currency) {
    const scale = currencyScale(currency);
    const amount = Number(minor || 0) / scale;
    if (currency === 'IRR' || currency === 'IRT') return `${new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 0 }).format(amount)} ${currencyWords[currency]}`;
    try { return new Intl.NumberFormat('fa-IR', { style: 'currency', currency, maximumFractionDigits: 2, minimumFractionDigits: 0 }).format(amount); }
    catch (_) { return `${number(amount)} ${currencyWords[currency] || currency}`; }
  }
  function parseAmount(value, currency) {
    const normalized = String(value || '').trim().replace(/[۰-۹]/g, d => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d))).replace(/[٬،]/g, '').replace(',', '.');
    if (!/^\d+(\.\d{1,2})?$/.test(normalized)) return NaN;
    const scale = currencyScale(currency);
    return Math.round(Number(normalized) * scale);
  }
  function getCustomer(customerId) { return state.customers.find(c => String(c.id) === String(customerId)); }
  function customerLabel(customer) { return customer?.full_name || (customer?.username ? `@${customer.username}` : `مشتری ${customer?.telegram_id || ''}`); }
  function safeDate(value, opts = {}) {
    if (!value) return '—';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return esc(value);
    return new Intl.DateTimeFormat('fa-IR', { year: 'numeric', month: 'short', day: 'numeric', ...opts }).format(date);
  }
  function safeDateTime(value) {
    if (!value) return '—';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return esc(value);
    return new Intl.DateTimeFormat('fa-IR', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date);
  }
  function botStatus(status) {
    if (status === 'active') return '<span class="pill active">فعال</span>';
    if (status === 'pending_verification' || status === 'pending' || status === 'pending_payment') return '<span class="pill pending">در انتظار تأیید</span>';
    if (status === 'expired') return '<span class="pill pending">اشتراک پایان‌یافته</span>';
    if (status === 'failed') return '<span class="pill failed">خطای نصب</span>';
    return '<span class="pill suspended">تعلیق‌شده</span>';
  }
  function paymentStatus(status) {
    if (status === 'approved' || status === 'paid') return '<span class="pill approved">تأییدشده</span>';
    if (status === 'pending') return '<span class="pill pending">در انتظار</span>';
    return '<span class="pill rejected">ردشده</span>';
  }
  function statusText(status) {
    return status === 'active' ? 'فعال' : status === 'suspended' ? 'مسدود' : status === 'pending_verification' ? 'در انتظار تأیید' : status;
  }
  function initials(name) { return String(name || '؟').trim().slice(0, 1); }
  function customerAvatar(name, username) {
    return `<span class="avatar">${esc(initials(name || username))}</span>`;
  }
  function formatMethod(method) {
    const map = { wise: ['W', 'wise', 'Wise'], manual: ['↗', 'cash', 'واریز دستی'], wallet: ['◈', 'cash', 'کیف پول'], card: ['C', 'cash', 'کارت‌به‌کارت'] };
    const [mark, cls, label] = map[method] || ['·', 'cash', method || '—'];
    return `<span class="payment-method"><span class="method-mark ${cls}">${esc(mark)}</span>${esc(label)}</span>`;
  }
  function demoBanner() { document.getElementById('demo-banner')?.classList.toggle('hidden', apiMode || backendError); }
  function showBackendError(message) {
    backendError = true;
    document.getElementById('demo-banner')?.classList.add('hidden');
    document.getElementById('backend-error-text').textContent = message || 'اتصال سرور یا پایگاه‌داده برقرار نشد.';
    document.getElementById('backend-error-overlay').classList.remove('hidden');
  }

  async function apiRequest(action, method = 'GET', body = null, extra = {}) {
    const url = new URL(API_URL, window.location.href);
    url.searchParams.set('action', action);
    if (extra.id != null) url.searchParams.set('id', String(extra.id));
    if (extra.query) for (const [key, val] of Object.entries(extra.query)) if (val != null) url.searchParams.set(key, String(val));
    const headers = { 'Accept': 'application/json' };
    if (body != null) headers['Content-Type'] = 'application/json';
    if (method !== 'GET' && csrfToken) headers['X-CSRF-Token'] = csrfToken;
    const response = await fetch(url, { method, headers, credentials: 'same-origin', body: body == null ? undefined : JSON.stringify(body) });
    let payload;
    try { payload = await response.json(); } catch (_) { throw new Error('پاسخ سرور قابل خواندن نیست.'); }
    if (!response.ok || !payload.ok) {
      if (response.status === 401) throw new Error('برای ادامه دوباره وارد شوید.');
      throw new Error(payload.error || 'درخواست ناموفق بود.');
    }
    return payload.data;
  }
  async function detectApi() {
    let response;
    let payload;
    try {
      const url = new URL(API_URL, window.location.href);
      url.searchParams.set('action', 'health');
      response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      payload = await response.json();
    } catch (_) {
      showBackendError('به سرور ربات‌ساز دسترسی نیست. اتصال را بررسی کنید و دوباره تلاش کنید.');
      return true;
    }
    if (payload?.ok && payload?.data?.installed === false) return false;
    if (!response.ok || !payload?.ok) {
      showBackendError(payload?.error || 'پایگاه‌داده در دسترس نیست.');
      return true;
    }
    if (payload?.data?.installed !== true) {
      showBackendError('پاسخ سلامت سرور معتبر نیست؛ پیکربندی API را بررسی کنید.');
      return true;
    }
    if (!payload.data.setup_complete) {
      showBackendError('ساختار دیتابیس یا حساب مدیر هنوز آماده نشده است. اسکریپت نصب را کامل اجرا کنید.');
      return true;
    }
    apiMode = true;
    try {
      const session = await apiRequest('session');
      currentAdmin = session.admin || null;
      csrfToken = session.csrf_token || '';
      if (!currentAdmin) await showLogin();
      else await refreshRemote();
    } catch (error) {
      if (/ورود|وارد شوید/.test(error.message)) await showLogin();
      else showBackendError(error.message || 'دریافت اطلاعات پنل ناموفق بود.');
    }
    demoBanner();
    return true;
  }
  async function refreshRemote() {
    const [products, customers, bots, payments, transactions, settings] = await Promise.all([
      apiRequest('products'), apiRequest('customers'), apiRequest('bots'), apiRequest('payments'), apiRequest('transactions'), apiRequest('settings')
    ]);
    state = {
      ...state,
      products: products.items || products,
      customers: customers.items || customers,
      bots: bots.items || bots,
      payments: payments.items || payments,
      transactions: transactions.items || transactions,
      settings: settings.settings || settings
    };
    persistDemo();
    renderAll();
  }
  async function getCsrf() {
    const data = await apiRequest('csrf');
    csrfToken = data.csrf_token || '';
    return csrfToken;
  }
  async function showLogin() {
    try { await getCsrf(); } catch (_) {}
    document.getElementById('demo-banner')?.classList.add('hidden');
    document.getElementById('modal-kicker').textContent = 'MIRZA PLUS · ADMIN';
    document.getElementById('modal-title').textContent = 'ورود به پنل مدیریت';
    document.querySelector('.close-modal').classList.add('hidden');
    document.getElementById('modal-body').innerHTML = `<form class="modal-form" id="login-form" autocomplete="on"><div class="form-hint">برای ورود، نام کاربری مدیر و رمز عبور نصب را وارد کن.</div><label class="field"><span>نام کاربری</span><input name="username" autocomplete="username" required maxlength="80" autofocus></label><label class="field"><span>رمز عبور</span><input name="password" type="password" autocomplete="current-password" required maxlength="200"></label><div class="form-error hidden" id="login-error"></div><div class="modal-footer"><button class="button button-primary" type="submit">ورود امن</button></div></form>`;
    document.getElementById('modal-backdrop').classList.add('open');
    document.getElementById('modal-backdrop').setAttribute('aria-hidden', 'false');
    document.getElementById('login-form').addEventListener('submit', async event => {
      event.preventDefault();
      const form = new FormData(event.currentTarget);
      const err = document.getElementById('login-error');
      const button = event.currentTarget.querySelector('button[type=submit]');
      button.disabled = true; button.textContent = 'در حال بررسی…';
      try {
        await apiRequest('login', 'POST', { username: form.get('username'), password: form.get('password') });
        const session = await apiRequest('session'); currentAdmin = session.admin; csrfToken = session.csrf_token;
        document.querySelector('.close-modal').classList.remove('hidden');
        closeModal(false); document.getElementById('admin-name').textContent = currentAdmin.username || 'مدیر سیستم';
        await refreshRemote(); toast('با موفقیت وارد شدید.');
      } catch (e) { err.textContent = e.message; err.classList.remove('hidden'); button.disabled = false; button.textContent = 'ورود امن'; }
    });
    document.querySelector('#login-form input')?.focus();
  }

  function renderAll() {
    demoBanner();
    renderOverview(); renderBots(); renderCustomers(); renderProducts(); renderPayments(); renderTransactions(); renderSettings();
    const pending = state.payments.filter(p => p.status === 'pending').length;
    document.getElementById('bot-nav-count').textContent = digits(state.bots.length);
    document.getElementById('payment-nav-dot').classList.toggle('hidden', pending === 0);
    document.getElementById('notification-dot').classList.toggle('hidden', pending === 0);
    if (currentAdmin) document.getElementById('admin-name').textContent = currentAdmin.username || 'مدیر سیستم';
  }
  function renderOverview() {
    const activeBots = state.bots.filter(b => b.status === 'active').length;
    const pendingBots = state.bots.filter(b => ['pending', 'pending_verification', 'pending_payment'].includes(b.status)).length;
    const approved = state.payments.filter(p => ['approved', 'paid'].includes(p.status));
    const revenue = approved.reduce((sum, p) => sum + Number(p.amount_minor || 0), 0);
    const pendingPayments = state.payments.filter(p => p.status === 'pending').length;
    document.getElementById('stat-bots').textContent = number(activeBots);
    document.getElementById('stat-pending-bots').textContent = `${number(pendingBots)} ربات در انتظار راه‌اندازی`;
    document.getElementById('bots-trend').textContent = `${number(state.bots.length)} ربات`;
    document.getElementById('stat-customers').textContent = number(state.customers.length);
    document.getElementById('stat-revenue').textContent = money(revenue);
    document.getElementById('stat-pending').textContent = number(pendingPayments);
    document.getElementById('pending-count').textContent = `${number(pendingPayments)} مورد`;
    document.getElementById('chart-total').textContent = money(revenue);
    document.getElementById('chart-caption').textContent = `${number(approved.length)} پرداخت تأییدشده`;
    document.getElementById('recent-payments').innerHTML = state.payments.slice().sort(byDateDesc).slice(0, 4).map(p => `<tr><td>${customerCell(p.customer_name || customerLabel(getCustomer(p.customer_id)), getCustomer(p.customer_id)?.username, p.telegram_id || getCustomer(p.customer_id)?.telegram_id)}</td><td>${formatMethod(p.method)}</td><td class="date-cell">${safeDateTime(p.created_at)}</td><td class="amount-cell">${money(p.amount_minor, p.currency || state.settings.currency)}</td><td>${paymentStatus(p.status)}</td></tr>`).join('');
    document.getElementById('payments-empty').classList.toggle('hidden', state.payments.length > 0);
    renderFeaturedProduct(); renderChart();
  }
  function byDateDesc(a, b) { return new Date(b.created_at || 0) - new Date(a.created_at || 0); }
  function customerCell(name, username, telegramId) {
    return `<div class="customer-cell">${customerAvatar(name, username)}<span><strong>${esc(name || 'مشتری')}</strong><small>${username ? '@' + esc(username) : (telegramId ? esc(telegramId) : '—')}</small></span></div>`;
  }
  function renderFeaturedProduct() {
    const product = state.products.find(p => String(p.slug || '').toLowerCase() === 'mirza-plus') || state.products[0];
    const el = document.getElementById('featured-product');
    if (!product) { el.innerHTML = '<div class="empty-inline">محصولی ثبت نشده است.</div>'; return; }
    const configured = Number(product.price_minor || 0) > 0 && Number(product.duration_days || 0) > 0;
    el.innerHTML = `<div class="featured-product"><div class="featured-top"><span class="product-logo">M</span><span class="product-active-label">${product.is_active && configured ? 'فعال' : 'نیازمند تنظیم'}</span></div><h4>${esc(product.name)}</h4><p>${esc(product.description || 'محصول پایهٔ ربات‌ساز MIRZA PLUS')}</p><div class="featured-meta"><div><span>قیمت</span><strong>${configured ? money(product.price_minor, product.currency || state.settings.currency) : 'تنظیم نشده'}</strong></div><div><span>مدت</span><strong>${number(product.duration_days || 30)} روز</strong></div></div></div>`;
  }
  function renderChart() {
    const host = document.getElementById('chart-bars');
    const labels = document.getElementById('chart-labels');
    const days = Number(document.getElementById('chart-range')?.value || 30);
    const bars = days === 7 ? 7 : days === 90 ? 12 : 10;
    const values = new Array(bars).fill(0);
    const now = Date.now();
    const periodMs = days * 86400000;
    state.payments.filter(p => ['approved', 'paid'].includes(p.status)).forEach(p => {
      const time = new Date(p.created_at).getTime();
      if (!Number.isFinite(time) || time < now - periodMs) return;
      const index = Math.min(bars - 1, Math.floor(((time - (now - periodMs)) / periodMs) * bars));
      values[index] += Number(p.amount_minor || 0);
    });
    const max = Math.max(1, ...values);
    const activeIndex = values.lastIndexOf(max);
    host.innerHTML = values.map((value, i) => `<div class="chart-bar-wrap"><div class="chart-bar ${i === activeIndex && value > 0 ? 'active' : ''}" style="height:${Math.max(3, value / max * 88)}%" data-value="${esc(money(value))}"></div></div>`).join('');
    const shortLabels = days === 7 ? ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'] : days === 90 ? ['هفته ۱', 'هفته ۲', 'هفته ۳', 'هفته ۴', 'هفته ۵', 'هفته ۶', 'هفته ۷', 'هفته ۸', 'هفته ۹', 'هفته ۱۰', 'هفته ۱۱', 'هفته ۱۲'] : ['۱', '۴', '۷', '۱۰', '۱۳', '۱۶', '۱۹', '۲۲', '۲۵', '۳۰'];
    labels.innerHTML = shortLabels.map(l => `<span>${l}</span>`).join('');
    document.getElementById('chart-y-1').textContent = money(max);
    document.getElementById('chart-y-2').textContent = money(Math.round(max * .66));
    document.getElementById('chart-y-3').textContent = money(Math.round(max * .33));
  }
  function renderBots() {
    const active = state.bots.filter(b => b.status === 'active').length;
    const pending = state.bots.filter(b => ['pending', 'pending_verification', 'pending_payment'].includes(b.status)).length;
    const suspended = state.bots.filter(b => ['suspended', 'failed'].includes(b.status)).length;
    document.getElementById('bots-total-page').textContent = number(state.bots.length);
    document.getElementById('bots-active-page').textContent = number(active);
    document.getElementById('bots-pending-page').textContent = number(pending);
    document.getElementById('bots-paused-page').textContent = number(suspended);
    const query = (filters.bots || '').toLowerCase();
    const status = statusFilters.bots;
    const rows = state.bots.filter(b => {
      const hay = `${b.username} ${b.display_name} ${b.customer_name} ${b.telegram_id}`.toLowerCase();
      const matchStatus = status === 'all' || (status === 'pending' ? ['pending', 'pending_verification', 'pending_payment'].includes(b.status) : b.status === status);
      return hay.includes(query) && matchStatus;
    });
    document.getElementById('bots-table').innerHTML = rows.map(b => `<tr><td><div class="bot-name-cell"><span class="bot-icon"><svg><use href="#i-bot"/></svg></span><span><strong>${esc(b.display_name || b.username || 'ربات جدید')}</strong><small>@${esc((b.username || 'unknown').replace(/^@/, ''))}</small></span></div></td><td>${customerCell(b.customer_name || customerLabel(getCustomer(b.customer_id)), getCustomer(b.customer_id)?.username, b.telegram_id)}</td><td>${esc(b.product_name || 'MIRZA PLUS')}</td><td class="date-cell">${safeDate(b.created_at)}</td><td class="date-cell">${b.expires_at ? safeDate(b.expires_at) : '—'}</td><td>${botStatus(b.status)}</td><td><div class="row-actions">${Number(b.verified) && b.status !== 'suspended' ? `<button class="row-action" data-action="activate-bot" data-id="${esc(b.id)}" title="فعال‌سازی یا تمدید اشتراک">↻</button>` : ''}${b.status === 'active' ? `<button class="row-action" data-action="toggle-bot" data-id="${esc(b.id)}" title="تعلیق ربات">⏸</button>` : b.status === 'suspended' ? `<button class="row-action" data-action="toggle-bot" data-id="${esc(b.id)}" title="فعال‌سازی">▶</button>` : ''}<button class="row-action" data-action="bot-details" data-id="${esc(b.id)}" title="جزئیات"><svg><use href="#i-more"/></svg></button></div></td></tr>`).join('');
    document.getElementById('bots-empty').classList.toggle('hidden', rows.length > 0);
  }
  function renderCustomers() {
    const sum = state.customers.reduce((a, c) => a + Number(c.wallet_minor || 0), 0);
    const active = state.customers.filter(c => c.status === 'active').length;
    const bots = state.bots.length;
    document.getElementById('customers-total-page').textContent = number(state.customers.length);
    document.getElementById('customers-wallet-total').textContent = money(sum);
    document.getElementById('customers-active-page').textContent = number(active);
    document.getElementById('customers-average-bots').textContent = number(state.customers.length ? (bots / state.customers.length).toFixed(1) : 0);
    const query = (filters.customers || '').toLowerCase();
    const status = statusFilters.customers;
    const rows = state.customers.filter(c => `${c.full_name} ${c.username} ${c.telegram_id}`.toLowerCase().includes(query) && (status === 'all' || c.status === status));
    document.getElementById('customers-table').innerHTML = rows.map(c => `<tr><td>${customerCell(c.full_name, c.username, c.telegram_id)}</td><td class="payment-id">${esc(c.telegram_id)}</td><td class="date-cell">${safeDate(c.created_at)}</td><td>${number(c.bot_count ?? state.bots.filter(b => String(b.customer_id) === String(c.id)).length)} ربات</td><td class="amount-cell">${money(c.wallet_minor || 0)}</td><td><span class="pill ${c.status === 'active' ? 'active' : 'suspended'}">${c.status === 'active' ? 'فعال' : 'مسدود'}</span></td><td><div class="row-actions"><button class="row-action" data-action="wallet-adjust" data-customer-id="${esc(c.id)}" title="تغییر موجودی">＋</button><button class="row-action" data-action="customer-details" data-id="${esc(c.id)}" title="جزئیات"><svg><use href="#i-more"/></svg></button></div></td></tr>`).join('');
    document.getElementById('customers-empty').classList.toggle('hidden', rows.length > 0);
  }
  function renderProducts() {
    const host = document.getElementById('products-grid');
    host.innerHTML = state.products.map(p => {
      const configured = Number(p.price_minor || 0) > 0 && Number(p.duration_days || 0) > 0;
      const isActive = !!Number(p.is_active) && configured;
      return `<article class="product-card"><div class="product-card-top"><span class="product-card-icon">M</span><div class="product-card-actions"><button class="icon-button small" data-action="edit-product" data-id="${esc(p.id)}" title="ویرایش"><svg><use href="#i-settings"/></svg></button><button class="icon-button small" data-action="toggle-product" data-id="${esc(p.id)}" title="${isActive ? 'غیرفعال‌کردن' : 'فعال‌کردن'}"><svg><use href="#i-more"/></svg></button></div></div><h3>${esc(p.name)}</h3><p>${esc(p.description || 'محصول پایهٔ ربات‌ساز MIRZA PLUS')}</p><div class="product-card-stats"><div><span>مدت اعتبار</span><strong>${number(p.duration_days || 0)} روز</strong></div><div><span>وضعیت</span><strong>${isActive ? '<span class="pill active">فعال</span>' : '<span class="pill pending">نیازمند تنظیم</span>'}</strong></div></div><div class="product-card-bottom"><span class="product-price">${Number(p.price_minor || 0) > 0 ? money(p.price_minor, p.currency || state.settings.currency) : '—'}<small>${Number(p.price_minor || 0) > 0 ? 'برای هر دوره' : 'قیمت تنظیم نشده'}</small></span><button class="button button-secondary" data-action="edit-product" data-id="${esc(p.id)}">ویرایش محصول</button></div></article>`;
    }).join('');
  }
  function renderPayments() {
    const approved = state.payments.filter(p => ['approved', 'paid'].includes(p.status));
    const pending = state.payments.filter(p => p.status === 'pending');
    const rejected = state.payments.filter(p => ['rejected', 'refunded'].includes(p.status));
    document.getElementById('payments-approved-total').textContent = number(approved.length);
    document.getElementById('payments-approved-sum').textContent = money(approved.reduce((a, p) => a + Number(p.amount_minor || 0), 0));
    document.getElementById('payments-pending-total').textContent = number(pending.length);
    document.getElementById('payments-rejected-total').textContent = number(rejected.length);
    const query = (filters.payments || '').toLowerCase();
    const status = statusFilters.payments;
    const rows = state.payments.filter(p => {
      const hay = `${p.id} ${p.customer_name} ${p.reference} ${p.telegram_id}`.toLowerCase();
      return hay.includes(query) && (status === 'all' || p.status === status);
    }).sort(byDateDesc);
    document.getElementById('payments-table').innerHTML = rows.map(p => `<tr><td class="payment-id">${esc(p.id)}</td><td>${customerCell(p.customer_name || customerLabel(getCustomer(p.customer_id)), getCustomer(p.customer_id)?.username, p.telegram_id || getCustomer(p.customer_id)?.telegram_id)}</td><td>${formatMethod(p.method)}</td><td class="date-cell">${safeDateTime(p.created_at)}</td><td class="amount-cell">${money(p.amount_minor, p.currency || state.settings.currency)}</td><td>${paymentStatus(p.status)}</td><td>${p.status === 'pending' ? `<div class="action-review"><button class="action-approve" data-action="review-payment" data-status="approved" data-id="${esc(p.id)}">تأیید</button><button class="action-reject" data-action="review-payment" data-status="rejected" data-id="${esc(p.id)}">رد</button></div>` : `<button class="row-action" data-action="payment-details" data-id="${esc(p.id)}" title="جزئیات"><svg><use href="#i-more"/></svg></button>`}</td></tr>`).join('');
    document.getElementById('payments-page-empty').classList.toggle('hidden', rows.length > 0);
  }
  function renderTransactions() {
    const total = state.customers.reduce((a, c) => a + Number(c.wallet_minor || 0), 0);
    const monthStart = new Date(); monthStart.setDate(1); monthStart.setHours(0, 0, 0, 0);
    const monthTx = state.transactions.filter(t => new Date(t.created_at || 0) >= monthStart);
    const inAmount = monthTx.filter(t => Number(t.amount_minor) > 0).reduce((a, t) => a + Number(t.amount_minor), 0);
    const outAmount = monthTx.filter(t => Number(t.amount_minor) < 0).reduce((a, t) => a + Math.abs(Number(t.amount_minor)), 0);
    document.getElementById('wallet-total-value').textContent = money(total);
    document.getElementById('wallet-month-in').textContent = money(inAmount);
    document.getElementById('wallet-month-out').textContent = money(outAmount);
    const customerFilter = document.getElementById('wallet-customer-filter');
    if (customerFilter) {
      const current = customerFilter.value || 'all';
      customerFilter.innerHTML = '<option value="all">همهٔ مشتریان</option>' + state.customers.map(c => `<option value="${esc(c.id)}">${esc(c.full_name || c.username || c.telegram_id)}</option>`).join('');
      customerFilter.value = state.customers.some(c => String(c.id) === current) ? current : 'all';
    }
    const filterCustomer = customerFilter?.value || 'all';
    const query = (filters.transactions || '').toLowerCase();
    const rows = state.transactions.filter(t => (filterCustomer === 'all' || String(t.customer_id) === filterCustomer) && `${t.customer_name} ${t.description} ${t.type}`.toLowerCase().includes(query)).sort(byDateDesc);
    document.getElementById('transactions-table').innerHTML = rows.map(t => `<tr><td>${customerCell(t.customer_name || customerLabel(getCustomer(t.customer_id)), getCustomer(t.customer_id)?.username, getCustomer(t.customer_id)?.telegram_id)}</td><td>${esc(t.description || 'تراکنش کیف پول')}</td><td><span class="pill ${Number(t.amount_minor) >= 0 ? 'approved' : 'rejected'}">${Number(t.amount_minor) >= 0 ? 'افزایش موجودی' : 'کاهش موجودی'}</span></td><td class="date-cell">${safeDateTime(t.created_at)}</td><td class="amount-cell ${Number(t.amount_minor) >= 0 ? 'amount-positive' : 'amount-negative'}">${Number(t.amount_minor) >= 0 ? '+' : '−'} ${money(Math.abs(Number(t.amount_minor)), t.currency || state.settings.currency)}</td><td class="amount-cell">${money(t.balance_after ?? 0, t.currency || state.settings.currency)}</td></tr>`).join('');
    document.getElementById('transactions-empty').classList.toggle('hidden', rows.length > 0);
  }
  function renderSettings() {
    const settings = state.settings || {};
    const map = { 'wise-holder': 'wise_holder', 'wise-account': 'wise_account_reference', 'wise-link': 'wise_payment_link', 'wise-instructions': 'wise_instructions', 'default-currency': 'currency', 'platform-name': 'platform_name', 'support-email': 'support_email', 'app-url': 'app_url' };
    Object.entries(map).forEach(([elId, key]) => { const el = document.getElementById(elId); if (el && document.activeElement !== el) el.value = settings[key] || (key === 'platform_name' ? 'MIRZA PLUS' : ''); });
  }
  function renderPageFilters() { renderBots(); renderCustomers(); renderPayments(); renderTransactions(); }
  function goToPage(name) {
    const target = document.getElementById(`page-${name}`);
    if (!target) return;
    document.querySelectorAll('.page').forEach(p => p.classList.toggle('active', p === target));
    document.querySelectorAll('.nav-item[data-page]').forEach(b => b.classList.toggle('active', b.dataset.page === name));
    const title = target.dataset.title || 'نمای کلی';
    document.getElementById('breadcrumb-title').textContent = title;
    document.title = `${title} | ربات‌ساز MIRZA PLUS`;
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('mobile-overlay').classList.remove('show');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function field(label, name, type = 'text', value = '', attrs = '') {
    return `<label class="field"><span>${label}</span><input name="${esc(name)}" type="${esc(type)}" value="${esc(value)}" ${attrs}></label>`;
  }
  function customerOptions(selected = '') {
    return state.customers.map(c => `<option value="${esc(c.id)}" ${String(c.id) === String(selected) ? 'selected' : ''}>${esc(c.full_name || c.username || c.telegram_id)} · ${esc(c.telegram_id)}</option>`).join('');
  }
  function openModal(type, data = {}) {
    lastFocused = document.activeElement;
    activeModal = { type, data };
    const body = document.getElementById('modal-body');
    const title = document.getElementById('modal-title');
    document.getElementById('modal-kicker').textContent = 'MIRZA PLUS · مدیریت';
    document.querySelector('.close-modal').classList.remove('hidden');
    const footer = cancel => `<div class="modal-footer"><button class="button button-primary" type="submit">${cancel}</button><button class="button button-secondary" type="button" data-action="close-modal">انصراف</button></div>`;
    if (type === 'bot') {
      title.textContent = 'ثبت ربات جدید';
      body.innerHTML = `<form class="modal-form" id="modal-form"><div class="form-hint warning-hint">توکن فقط روی HTTPS به سرور ارسال می‌شود و رمزگذاری‌شده نگهداری خواهد شد. اگر ربات وب‌هوک دیگری داشته باشد، جایگزینی آن بدون تأیید صریح انجام نمی‌شود.</div>${field('شناسهٔ عددی تلگرام مالک', 'telegram_id', 'text', '', 'inputmode="numeric" pattern="[0-9]{5,16}" required maxlength="16" placeholder="مثلاً 123456789" dir="ltr"')}${field('نام مالک', 'full_name', 'text', '', 'maxlength="120" required placeholder="نام و نام خانوادگی"')}${field('نام کاربری تلگرام <small>اختیاری</small>', 'username', 'text', '', 'maxlength="64" placeholder="@username" dir="ltr"')}<label class="field"><span>توکن ربات از BotFather</span><div class="token-input-wrap"><input name="bot_token" type="password" required autocomplete="off" minlength="20" maxlength="200" placeholder="123456789:AA..." dir="ltr"><button type="button" class="token-toggle" data-action="toggle-token">نمایش</button></div></label><label class="checkbox-row"><input type="checkbox" name="allow_webhook_replace"> اجازه می‌دهم وب‌هوک قبلی این ربات جایگزین شود (اگر قبلاً روی سروری فعال بوده)</label><div class="form-error hidden" id="modal-error"></div>${footer('بررسی و ثبت ربات')}</form>`;
    } else if (type === 'product') {
      title.textContent = data.id ? 'ویرایش محصول' : 'افزودن محصول';
      const product = data.product || { name: '', description: '', price_minor: 0, currency: state.settings.currency, duration_days: 30, is_active: 0, slug: '' };
      const amount = Number(product.price_minor || 0) / currencyScale(product.currency || state.settings.currency);
      body.innerHTML = `<form class="modal-form" id="modal-form"><div class="form-columns">${field('نام محصول', 'name', 'text', product.name, 'required maxlength="80" placeholder="مثلاً MIRZA PLUS"')}${field('کد محصول <small>اختیاری</small>', 'slug', 'text', product.slug, 'maxlength="80" dir="ltr" placeholder="mirza-plus"')}</div><label class="field"><span>توضیحات</span><textarea name="description" rows="3" maxlength="600" placeholder="توضیح کوتاه برای محصول">${esc(product.description || '')}</textarea></label><div class="form-columns">${field(`قیمت (${esc(currencyWords[product.currency || state.settings.currency] || 'واحد')})`, 'price', 'text', amount ? String(amount) : '', 'required inputmode="decimal" placeholder="مثلاً 19.90" dir="ltr"')}${field('مدت اعتبار (روز)', 'duration_days', 'number', product.duration_days || 30, 'min="1" max="3650" required')}</div>${field('واحد پول پلتفرم', 'currency', 'text', product.currency || state.settings.currency, 'readonly dir="ltr"')}<label class="checkbox-row"><input type="checkbox" name="is_active" ${Number(product.is_active) ? 'checked' : ''}> محصول پس از ذخیره فعال باشد</label><div class="form-error hidden" id="modal-error"></div>${footer('ذخیرهٔ محصول')}</form>`;
    } else if (type === 'customer') {
      title.textContent = 'افزودن مشتری';
      body.innerHTML = `<form class="modal-form" id="modal-form"><div class="form-hint">شناسهٔ عددی تلگرام را از خود کاربر بگیر؛ نام کاربری به‌تنهایی شناسهٔ یکتا نیست.</div>${field('شناسهٔ عددی تلگرام', 'telegram_id', 'text', '', 'inputmode="numeric" pattern="[0-9]{5,16}" required maxlength="16" dir="ltr" placeholder="مثلاً 123456789"')}${field('نام مشتری', 'full_name', 'text', '', 'maxlength="120" required')}${field('نام کاربری تلگرام <small>اختیاری</small>', 'username', 'text', '', 'maxlength="64" dir="ltr" placeholder="@username"')}<div class="form-error hidden" id="modal-error"></div>${footer('ثبت مشتری')}</form>`;
    } else if (type === 'payment') {
      title.textContent = 'ثبت پرداخت';
      body.innerHTML = `<form class="modal-form" id="modal-form"><div class="form-hint">پرداخت ابتدا در وضعیت «در انتظار» ثبت می‌شود. پس از تأیید، مبلغ با تراکنش یکتا به کیف پول مشتری اضافه خواهد شد.</div><label class="field"><span>مشتری</span><select name="customer_id" required><option value="">انتخاب مشتری…</option>${customerOptions(data.customerId || '')}</select></label><div class="form-columns">${field('مبلغ', 'amount', 'text', '', 'required inputmode="decimal" placeholder="مثلاً 25.00" dir="ltr"')}<label class="field"><span>روش پرداخت</span><select name="method"><option value="wise">Wise</option><option value="manual">واریز دستی</option><option value="card">کارت‌به‌کارت</option></select></label></div>${field('شناسه / مرجع پرداخت', 'reference', 'text', '', 'maxlength="120" placeholder="شماره رسید یا مرجع انتقال"') }<label class="field"><span>یادداشت مدیر <small>اختیاری</small></span><textarea name="note" rows="2" maxlength="500" placeholder="توضیح داخلی"></textarea></label><div class="form-error hidden" id="modal-error"></div>${footer('ثبت برای بررسی')}</form>`;
    } else if (type === 'wallet') {
      title.textContent = 'تراکنش دستی کیف پول';
      body.innerHTML = `<form class="modal-form" id="modal-form"><div class="form-hint warning-hint">تراکنش دستی مستقیماً موجودی را تغییر می‌دهد و همراه با دلیل در دفتر کل ذخیره می‌شود.</div><label class="field"><span>مشتری</span><select name="customer_id" required><option value="">انتخاب مشتری…</option>${customerOptions(data.customerId || '')}</select></label><div class="form-columns"><label class="field"><span>نوع تراکنش</span><select name="direction"><option value="credit">شارژ کیف پول</option><option value="debit">کاهش موجودی</option></select></label>${field('مبلغ', 'amount', 'text', '', 'required inputmode="decimal" placeholder="مثلاً 10.00" dir="ltr"')}</div><label class="field"><span>دلیل / توضیح</span><textarea name="description" rows="2" maxlength="250" required placeholder="دلیل تغییر موجودی را بنویس"></textarea></label><div class="form-error hidden" id="modal-error"></div>${footer('ثبت تراکنش')}</form>`;
    } else if (type === 'order') {
      title.textContent = 'فعال‌سازی یا تمدید اشتراک';
      const bot = data.bot || {};
      const available = state.products.filter(p => Number(p.is_active) && Number(p.price_minor) > 0);
      const options = available.map(p => `<option value="${esc(p.id)}">${esc(p.name)} · ${money(p.price_minor, p.currency || state.settings.currency)} · ${number(p.duration_days)} روز</option>`).join('');
      const customer = getCustomer(bot.customer_id);
      body.innerHTML = `<form class="modal-form" id="modal-form"><div class="form-hint">اشتراک از کیف پول مشتری کسر می‌شود. اگر اعتبار فعلی هنوز تمام نشده باشد، روزهای جدید به انتهای آن اضافه می‌شود.</div><div class="readonly-setting"><span class="status-indicator green"></span><span>${esc(bot.display_name || bot.username || 'ربات')} · ${esc(customer?.full_name || bot.customer_name || 'مشتری')} · موجودی ${money(customer?.wallet_minor || 0)}</span></div><input type="hidden" name="bot_id" value="${esc(bot.id)}"><label class="field"><span>محصول فعال</span><select name="product_id" required ${available.length ? '' : 'disabled'}><option value="">${available.length ? 'انتخاب محصول…' : 'محصول فعال و قیمت‌گذاری‌شده نداریم'}</option>${options}</select></label><div class="form-error hidden" id="modal-error"></div>${footer('کسر از کیف پول و فعال‌سازی')}</form>`;
    } else if (type === 'details') {
      title.textContent = data.title || 'جزئیات';
      body.innerHTML = `<div class="details-card">${data.content || ''}</div><div class="modal-footer"><button class="button button-secondary" type="button" data-action="close-modal">بستن</button></div>`;
    }
    document.getElementById('modal-backdrop').classList.add('open');
    document.getElementById('modal-backdrop').setAttribute('aria-hidden', 'false');
    document.getElementById('modal').focus();
    document.getElementById('modal-form')?.addEventListener('submit', handleModalSubmit);
  }
  function closeModal(restore = true) {
    document.getElementById('modal-backdrop').classList.remove('open');
    document.getElementById('modal-backdrop').setAttribute('aria-hidden', 'true');
    document.querySelector('.close-modal').classList.remove('hidden');
    activeModal = null;
    if (restore) lastFocused?.focus?.();
  }
  function showError(message) {
    const el = document.getElementById('modal-error');
    if (el) { el.textContent = message; el.classList.remove('hidden'); }
    else toast(message, true);
  }
  function toast(message, error = false) {
    const region = document.getElementById('toast-region');
    const el = document.createElement('div'); el.className = `toast${error ? ' error' : ''}`; el.innerHTML = `<i></i><span>${esc(message)}</span>`;
    region.append(el); window.setTimeout(() => el.remove(), 3900);
  }
  function normalizedUsername(value) { return String(value || '').trim().replace(/^@/, '').replace(/[^A-Za-z0-9_]/g, '').slice(0, 64); }

  async function handleModalSubmit(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const modalType = activeModal?.type;
    const fd = new FormData(form);
    const submit = form.querySelector('button[type="submit"]');
    submit.disabled = true; const oldText = submit.textContent; submit.textContent = 'در حال ذخیره…';
    try {
      if (activeModal.type === 'bot') await saveBot(fd);
      if (activeModal.type === 'product') await saveProduct(fd, activeModal.data);
      if (activeModal.type === 'customer') await saveCustomer(fd);
      if (activeModal.type === 'payment') await savePayment(fd);
      if (activeModal.type === 'wallet') await saveWalletAdjustment(fd);
      if (activeModal.type === 'order') await saveOrder(fd);
      if (!apiMode) persistDemo();
      closeModal(); renderAll();
    } catch (error) {
      showError(error.message || 'ذخیره انجام نشد.'); submit.disabled = false; submit.textContent = oldText;
    } finally {
      if (modalType === 'bot' && form.elements.bot_token) form.elements.bot_token.value = '';
    }
  }
  async function saveBot(fd) {
    const telegramId = String(fd.get('telegram_id') || '').trim();
    const token = String(fd.get('bot_token') || '').trim();
    if (!/^\d{5,16}$/.test(telegramId)) throw new Error('شناسهٔ عددی تلگرام معتبر نیست.');
    if (token.length < 20 || !/^\d+:[A-Za-z0-9_-]{20,}$/.test(token)) throw new Error('ساختار توکن ربات معتبر نیست.');
    const payload = { telegram_id: telegramId, full_name: String(fd.get('full_name') || '').trim(), username: normalizedUsername(fd.get('username')), bot_token: token, allow_webhook_replace: fd.has('allow_webhook_replace') };
    if (apiMode) {
      const data = await apiRequest('bots', 'POST', payload);
      const code = data.verification_code || '';
      toast(code ? `ربات ثبت شد؛ کد تأیید ${code} را به مالک بده.` : 'ربات ثبت شد و برای تأیید مالک آماده است.');
      await refreshRemote(); return;
    }
    let customer = state.customers.find(c => String(c.telegram_id) === telegramId);
    if (!customer) {
      customer = { id: Math.max(0, ...state.customers.map(c => Number(c.id) || 0)) + 1, telegram_id: telegramId, full_name: payload.full_name, username: payload.username, wallet_minor: 0, status: 'active', created_at: new Date().toISOString(), bot_count: 0 };
      state.customers.unshift(customer);
    } else { customer.full_name = payload.full_name || customer.full_name; customer.username = payload.username || customer.username; }
    const bot = { id: id(), customer_id: customer.id, customer_name: customer.full_name, telegram_id: telegramId, username: payload.username ? `${payload.username}_bot` : `mirza_${telegramId.slice(-5)}_bot`, display_name: `MIRZA PLUS · ${customer.full_name}`, product_name: 'MIRZA PLUS', status: 'pending_verification', created_at: new Date().toISOString(), expires_at: null, verified: 0 };
    state.bots.unshift(bot); customer.bot_count = (Number(customer.bot_count) || 0) + 1;
    toast('ربات در صف تأیید قرار گرفت. در نسخهٔ سرور، توکن با رمزگذاری ذخیره و وب‌هوک ثبت می‌شود.');
  }
  async function saveProduct(fd, meta) {
    const currency = String(fd.get('currency') || state.settings.currency);
    const price = parseAmount(fd.get('price'), currency);
    const duration = Number(fd.get('duration_days'));
    const name = String(fd.get('name') || '').trim();
    if (!name) throw new Error('نام محصول را وارد کن.');
    if (!Number.isSafeInteger(price) || price < 0) throw new Error('قیمت معتبر وارد کن؛ برای اعشار از نقطه استفاده شود.');
    if (!Number.isInteger(duration) || duration < 1 || duration > 3650) throw new Error('مدت باید بین ۱ تا ۳۶۵۰ روز باشد.');
    const product = { name, slug: String(fd.get('slug') || '').trim() || name.toLowerCase().replace(/[^a-z0-9]+/g, '-'), description: String(fd.get('description') || '').trim(), price_minor: price, currency, duration_days: duration, is_active: fd.has('is_active') ? 1 : 0 };
    if (apiMode) {
      if (meta.id) await apiRequest('product', 'PUT', product, { id: meta.id });
      else await apiRequest('products', 'POST', product);
      await refreshRemote(); toast('محصول ذخیره شد.'); return;
    }
    if (meta.id) {
      const current = state.products.find(p => String(p.id) === String(meta.id));
      if (current) Object.assign(current, product);
    } else state.products.push({ id: Math.max(0, ...state.products.map(p => Number(p.id) || 0)) + 1, ...product, created_at: new Date().toISOString() });
    toast('محصول ذخیره شد.');
  }
  async function saveCustomer(fd) {
    const telegramId = String(fd.get('telegram_id') || '').trim();
    if (!/^\d{5,16}$/.test(telegramId)) throw new Error('شناسهٔ عددی تلگرام معتبر نیست.');
    const customer = { telegram_id: telegramId, full_name: String(fd.get('full_name') || '').trim(), username: normalizedUsername(fd.get('username')) };
    if (apiMode) { await apiRequest('customers', 'POST', customer); await refreshRemote(); toast('مشتری ثبت شد.'); return; }
    if (state.customers.some(c => String(c.telegram_id) === telegramId)) throw new Error('این شناسه از قبل ثبت شده است.');
    state.customers.unshift({ id: Math.max(0, ...state.customers.map(c => Number(c.id) || 0)) + 1, ...customer, wallet_minor: 0, status: 'active', created_at: new Date().toISOString(), bot_count: 0 });
    toast('مشتری ثبت شد.');
  }
  async function savePayment(fd) {
    const customerId = String(fd.get('customer_id') || '');
    const customer = getCustomer(customerId);
    if (!customer) throw new Error('یک مشتری انتخاب کن.');
    const amount = parseAmount(fd.get('amount'), state.settings.currency);
    if (!Number.isSafeInteger(amount) || amount <= 0) throw new Error('مبلغ باید بزرگ‌تر از صفر باشد.');
    const payload = { customer_id: Number(customer.id), amount_minor: amount, currency: state.settings.currency, method: String(fd.get('method') || 'wise'), reference: String(fd.get('reference') || '').trim(), note: String(fd.get('note') || '').trim() };
    if (apiMode) { await apiRequest('payments', 'POST', payload); await refreshRemote(); toast('پرداخت برای بررسی ثبت شد.'); return; }
    state.payments.unshift({ id: `MP-${1049 + state.payments.length}`, ...payload, customer_name: customerLabel(customer), telegram_id: customer.telegram_id, status: 'pending', created_at: new Date().toISOString() });
    toast('پرداخت برای بررسی ثبت شد.');
  }
  async function saveWalletAdjustment(fd) {
    const customerId = String(fd.get('customer_id') || '');
    const customer = getCustomer(customerId);
    if (!customer) throw new Error('یک مشتری انتخاب کن.');
    const amount = parseAmount(fd.get('amount'), state.settings.currency);
    if (!Number.isSafeInteger(amount) || amount <= 0) throw new Error('مبلغ باید بزرگ‌تر از صفر باشد.');
    const direction = String(fd.get('direction'));
    const signed = direction === 'debit' ? -amount : amount;
    if (Number(customer.wallet_minor || 0) + signed < 0) throw new Error('موجودی کیف پول برای این کاهش کافی نیست.');
    const description = String(fd.get('description') || '').trim();
    const payload = { customer_id: Number(customer.id), amount_minor: signed, currency: state.settings.currency, description };
    if (apiMode) { await apiRequest('wallet-adjust', 'POST', payload); await refreshRemote(); toast('تراکنش کیف پول ثبت شد.'); return; }
    customer.wallet_minor = Number(customer.wallet_minor || 0) + signed;
    state.transactions.unshift({ id: id(), customer_id: customer.id, customer_name: customerLabel(customer), description, type: 'adjustment', amount_minor: signed, balance_after: customer.wallet_minor, currency: state.settings.currency, created_at: new Date().toISOString() });
    toast('تراکنش کیف پول ثبت شد.');
  }
  async function saveOrder(fd) {
    const botId = String(fd.get('bot_id') || '');
    const productId = String(fd.get('product_id') || '');
    const bot = state.bots.find(b => String(b.id) === botId);
    const product = state.products.find(p => String(p.id) === productId);
    if (!bot || !product || !Number(product.is_active) || Number(product.price_minor) <= 0) throw new Error('ربات یا محصول فعال معتبر نیست.');
    if (!Number(bot.verified)) throw new Error('ابتدا مالکیت ربات باید تأیید شود.');
    const customer = getCustomer(bot.customer_id);
    if (!customer) throw new Error('مشتری ربات پیدا نشد.');
    if (Number(customer.wallet_minor || 0) < Number(product.price_minor)) throw new Error('موجودی کیف پول مشتری برای این اشتراک کافی نیست.');
    if (apiMode) {
      await apiRequest('activate-order', 'POST', { bot_id: Number(bot.id), product_id: Number(product.id) });
      await refreshRemote(); toast('اشتراک فعال و مبلغ از کیف پول کسر شد.'); return;
    }
    customer.wallet_minor = Number(customer.wallet_minor || 0) - Number(product.price_minor);
    const now = new Date();
    const oldExpiry = bot.expires_at ? new Date(bot.expires_at) : null;
    const start = oldExpiry && oldExpiry > now ? oldExpiry : now;
    const expires = new Date(start.getTime() + Number(product.duration_days) * 86400000);
    bot.product_name = product.name; bot.product_id = product.id; bot.expires_at = expires.toISOString(); bot.status = 'active'; bot.verified = 1;
    state.transactions.unshift({ id: id(), customer_id: customer.id, customer_name: customerLabel(customer), description: `اشتراک ${product.name} · تمدید ربات`, type: 'order', amount_minor: -Number(product.price_minor), balance_after: customer.wallet_minor, currency: product.currency || state.settings.currency, created_at: new Date().toISOString() });
    toast(`اشتراک ${product.name} فعال شد.`);
  }
  async function reviewPayment(paymentId, status) {
    const payment = state.payments.find(p => String(p.id) === String(paymentId));
    if (!payment || payment.status !== 'pending') return;
    if (status === 'rejected' && !window.confirm('این پرداخت رد شود؟ موجودی کیف پول تغییر نمی‌کند.')) return;
    try {
      if (apiMode) { await apiRequest('payment-review', 'POST', { status }, { id: paymentId }); await refreshRemote(); }
      else {
        payment.status = status;
        payment.reviewed_at = new Date().toISOString();
        if (status === 'approved') {
          const customer = getCustomer(payment.customer_id);
          if (!customer) throw new Error('مشتری پرداخت پیدا نشد.');
          customer.wallet_minor = Number(customer.wallet_minor || 0) + Number(payment.amount_minor || 0);
          state.transactions.unshift({ id: id(), customer_id: customer.id, customer_name: customerLabel(customer), description: `شارژ کیف پول · ${payment.id}`, type: 'credit', amount_minor: Number(payment.amount_minor || 0), balance_after: customer.wallet_minor, currency: payment.currency || state.settings.currency, created_at: new Date().toISOString() });
        }
        persistDemo(); renderAll();
      }
      toast(status === 'approved' ? 'پرداخت تأیید و کیف پول شارژ شد.' : 'پرداخت رد شد.');
    } catch (error) { toast(error.message, true); }
  }
  async function toggleProduct(productId) {
    const product = state.products.find(p => String(p.id) === String(productId)); if (!product) return;
    const configured = Number(product.price_minor || 0) > 0 && Number(product.duration_days || 0) > 0;
    if (!Number(product.is_active) && !configured) { toast('ابتدا قیمت معتبر محصول را وارد کن.', true); openModal('product', { id: product.id, product }); return; }
    const next = Number(product.is_active) ? 0 : 1;
    try {
      if (apiMode) await apiRequest('product', 'PUT', { ...product, is_active: next }, { id: product.id });
      else product.is_active = next;
      await afterMutation(); toast(next ? 'محصول فعال شد.' : 'محصول غیرفعال شد.');
    } catch (error) { toast(error.message, true); }
  }
  async function toggleBot(botId) {
    const bot = state.bots.find(b => String(b.id) === String(botId)); if (!bot) return;
    const status = bot.status === 'active' ? 'suspended' : 'active';
    try {
      if (apiMode) await apiRequest('bot-status', 'POST', { status }, { id: bot.id });
      else bot.status = status;
      await afterMutation(); toast(status === 'active' ? 'ربات فعال شد.' : 'ربات تعلیق شد.');
    } catch (error) { toast(error.message, true); }
  }
  async function afterMutation() { if (apiMode) await refreshRemote(); else { persistDemo(); renderAll(); } }
  async function saveSettings() {
    const settings = {
      wise_holder: document.getElementById('wise-holder').value.trim(),
      wise_account_reference: document.getElementById('wise-account').value.trim(),
      wise_payment_link: document.getElementById('wise-link').value.trim(),
      wise_instructions: document.getElementById('wise-instructions').value.trim(),
      currency: document.getElementById('default-currency').value,
      platform_name: document.getElementById('platform-name').value.trim() || 'MIRZA PLUS',
      support_email: document.getElementById('support-email').value.trim()
    };
    if (settings.wise_payment_link && !/^https:\/\//i.test(settings.wise_payment_link)) { toast('لینک Wise باید با https:// شروع شود.', true); return; }
    if (settings.currency !== state.settings.currency && (state.transactions.length || state.payments.length)) { toast('پس از ثبت اولین پرداخت یا تراکنش، واحد پول برای حفظ دقت دفتر کل قابل تغییر نیست.', true); return; }
    try {
      if (apiMode) await apiRequest('settings', 'PUT', settings);
      else {
        if (settings.currency !== state.settings.currency) state.products.forEach(product => { product.currency = settings.currency; });
        state.settings = { ...state.settings, ...settings };
      }
      if (!apiMode) persistDemo(); renderAll();
      document.getElementById('settings-save-status').textContent = 'ذخیره شد';
      document.getElementById('platform-save-status').textContent = 'ذخیره شد';
      toast('تنظیمات ذخیره شد.');
      setTimeout(() => { document.querySelectorAll('.save-status').forEach(el => el.textContent = ''); }, 2500);
    } catch (error) { toast(error.message, true); }
  }
  function showBotDetails(botId) {
    const bot = state.bots.find(b => String(b.id) === String(botId)); if (!bot) return;
    const verifyHint = !Number(bot.verified) ? '<div class="form-hint warning-hint">مالک باید ربات را باز کند و /start سپس /verify را ارسال کند. این پیش‌نمایش تأیید واقعی تلگرام انجام نمی‌دهد.</div>' : '';
    const actions = !Number(bot.verified)
      ? (!apiMode ? `<button class="button button-secondary" type="button" data-action="demo-verify-bot" data-id="${esc(bot.id)}">شبیه‌سازی تأیید مالک</button>` : '')
      : (bot.status !== 'suspended' ? `<button class="button button-primary" type="button" data-action="activate-bot" data-id="${esc(bot.id)}">فعال‌سازی / تمدید اشتراک</button>` : '');
    openModal('details', { title: 'جزئیات ربات', content: `<div class="detail-row"><span>نام ربات</span><strong>${esc(bot.display_name || bot.username)}</strong></div><div class="detail-row"><span>شناسهٔ تلگرام مالک</span><strong dir="ltr">${esc(bot.telegram_id)}</strong></div><div class="detail-row"><span>نام کاربری ربات</span><strong dir="ltr">@${esc((bot.username || '').replace(/^@/, ''))}</strong></div><div class="detail-row"><span>محصول</span><strong>${esc(bot.product_name || 'MIRZA PLUS')}</strong></div><div class="detail-row"><span>وضعیت</span>${botStatus(bot.status)}</div><div class="detail-row"><span>تاریخ ثبت</span><strong>${safeDateTime(bot.created_at)}</strong></div><div class="detail-row"><span>پایان اشتراک</span><strong>${safeDate(bot.expires_at)}</strong></div>${verifyHint}<div class="detail-actions">${actions}</div>` });
  }
  function showCustomerDetails(customerId) {
    const c = getCustomer(customerId); if (!c) return;
    const bots = state.bots.filter(b => String(b.customer_id) === String(c.id));
    const pays = state.payments.filter(p => String(p.customer_id) === String(c.id));
    openModal('details', { title: 'پروندهٔ مشتری', content: `<div class="detail-row"><span>نام</span><strong>${esc(c.full_name || '—')}</strong></div><div class="detail-row"><span>شناسهٔ تلگرام</span><strong dir="ltr">${esc(c.telegram_id)}</strong></div><div class="detail-row"><span>نام کاربری</span><strong dir="ltr">${c.username ? '@' + esc(c.username) : '—'}</strong></div><div class="detail-row"><span>موجودی کیف پول</span><strong>${money(c.wallet_minor || 0)}</strong></div><div class="detail-row"><span>ربات‌ها</span><strong>${number(bots.length)}</strong></div><div class="detail-row"><span>پرداخت‌ها</span><strong>${number(pays.length)}</strong></div><div class="detail-row"><span>عضویت</span><strong>${safeDate(c.created_at)}</strong></div>` });
  }
  function showPaymentDetails(paymentId) {
    const p = state.payments.find(x => String(x.id) === String(paymentId)); if (!p) return;
    openModal('details', { title: `پرداخت ${p.id}`, content: `<div class="detail-row"><span>مشتری</span><strong>${esc(p.customer_name || customerLabel(getCustomer(p.customer_id)))}</strong></div><div class="detail-row"><span>مبلغ</span><strong>${money(p.amount_minor, p.currency || state.settings.currency)}</strong></div><div class="detail-row"><span>روش</span><strong>${esc(p.method || '—')}</strong></div><div class="detail-row"><span>مرجع</span><strong>${esc(p.reference || '—')}</strong></div><div class="detail-row"><span>وضعیت</span>${paymentStatus(p.status)}</div><div class="detail-row"><span>زمان ثبت</span><strong>${safeDateTime(p.created_at)}</strong></div>${p.note ? `<div class="detail-row"><span>یادداشت</span><strong>${esc(p.note)}</strong></div>` : ''}` });
  }

  async function copyRegisterLink() {
    const url = new URL('connect.html', window.location.href).toString();
    try {
      await navigator.clipboard.writeText(url);
      toast('لینک ثبت مشتری کپی شد.');
    } catch (_) {
      openModal('details', { title: 'لینک ثبت مشتری', content: `<div class="form-hint">این لینک را برای مشتری‌ها بفرست تا توکن رباتشان را فقط از فرم HTTPS ثبت کنند.</div><div class="detail-row"><span>لینک</span><strong dir="ltr">${esc(url)}</strong></div>` });
    }
  }
  function handleAction(button) {
    const action = button.dataset.action;
    if (action === 'new-bot') openModal('bot');
    else if (action === 'new-product') openModal('product');
    else if (action === 'edit-product') openModal('product', { id: button.dataset.id, product: state.products.find(p => String(p.id) === button.dataset.id) });
    else if (action === 'toggle-product') toggleProduct(button.dataset.id);
    else if (action === 'new-customer') openModal('customer');
    else if (action === 'new-payment') openModal('payment');
    else if (action === 'wallet-adjust') openModal('wallet', { customerId: button.dataset.customerId || '' });
    else if (action === 'review-payment') reviewPayment(button.dataset.id, button.dataset.status);
    else if (action === 'toggle-bot') toggleBot(button.dataset.id);
    else if (action === 'activate-bot') { const bot = state.bots.find(b => String(b.id) === button.dataset.id); if (bot) openModal('order', { bot }); }
    else if (action === 'demo-verify-bot') {
      if (!apiMode) {
        const bot = state.bots.find(b => String(b.id) === button.dataset.id);
        if (bot) { bot.verified = 1; bot.status = 'pending_payment'; persistDemo(); renderAll(); closeModal(false); showBotDetails(bot.id); toast('تأیید مالک در حالت نمونه شبیه‌سازی شد.'); }
      }
    }
    else if (action === 'bot-details') showBotDetails(button.dataset.id);
    else if (action === 'customer-details') showCustomerDetails(button.dataset.id);
    else if (action === 'payment-details') showPaymentDetails(button.dataset.id);
    else if (action === 'close-modal') closeModal();
    else if (action === 'save-settings') saveSettings();
    else if (action === 'toggle-token') {
      const input = document.querySelector('[name="bot_token"]'); if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password'; button.textContent = input.type === 'password' ? 'نمایش' : 'پنهان';
    } else if (action === 'copy-register-link') copyRegisterLink();
    else if (action === 'reset-demo') resetDemo();
  }
  function resetDemo() {
    if (!window.confirm('داده‌های نمونه و تغییرهای همین مرورگر بازنشانی شوند؟')) return;
    localStorage.removeItem(STORAGE_KEY); state = demoSeed(); renderAll(); toast('اطلاعات نمونه بازنشانی شد.');
  }
  function setSettingsTab(tab) {
    document.querySelectorAll('.settings-tab').forEach(b => b.classList.toggle('active', b.dataset.settingsTab === tab));
    document.querySelectorAll('.settings-panel').forEach(p => p.classList.toggle('active', p.id === `settings-${tab}`));
  }
  function wireEvents() {
    document.addEventListener('click', event => {
      const action = event.target.closest('[data-action]'); if (action) { event.preventDefault(); handleAction(action); return; }
      const pageLink = event.target.closest('[data-page-link]'); if (pageLink) { event.preventDefault(); goToPage(pageLink.dataset.pageLink); return; }
      const nav = event.target.closest('.nav-item[data-page]'); if (nav) { goToPage(nav.dataset.page); return; }
      const tab = event.target.closest('[data-settings-tab]'); if (tab) { setSettingsTab(tab.dataset.settingsTab); return; }
      if (event.target.id === 'modal-backdrop') closeModal();
    });
    document.addEventListener('input', event => {
      const filter = event.target.dataset.filter;
      if (filter) { filters[filter] = event.target.value.trim(); renderPageFilters(); }
    });
    document.addEventListener('change', event => {
      const status = event.target.dataset.statusFilter;
      if (status) { statusFilters[status] = event.target.value; renderPageFilters(); }
      if (event.target.id === 'wallet-customer-filter') renderTransactions();
      if (event.target.id === 'chart-range') renderChart();
    });
    document.getElementById('backend-retry').addEventListener('click', () => window.location.reload());
    document.getElementById('menu-toggle').addEventListener('click', () => {
      document.getElementById('sidebar').classList.add('open'); document.getElementById('mobile-overlay').classList.add('show');
    });
    document.getElementById('mobile-overlay').addEventListener('click', () => {
      document.getElementById('sidebar').classList.remove('open'); document.getElementById('mobile-overlay').classList.remove('show');
    });
    document.getElementById('modal').addEventListener('keydown', event => { if (event.key === 'Escape' && activeModal?.type !== 'login') closeModal(); });
    document.addEventListener('keydown', event => {
      if (event.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) { event.preventDefault(); document.getElementById('global-search').focus(); }
      if (event.key === 'Escape' && activeModal) closeModal();
    });
    document.getElementById('global-search').addEventListener('input', event => {
      const value = event.target.value.trim();
      if (!value) return;
      const page = document.querySelector('.page.active')?.id.replace('page-', '') || 'overview';
      if (['bots', 'customers', 'payments'].includes(page)) { filters[page] = value; const target = document.querySelector(`[data-filter="${page}"]`); if (target) target.value = value; renderPageFilters(); }
    });
    document.getElementById('notifications-btn').addEventListener('click', () => {
      const pending = state.payments.filter(p => p.status === 'pending').length;
      if (pending) { goToPage('payments'); toast(`${number(pending)} پرداخت در انتظار بررسی است.`); }
      else toast('اعلان جدیدی ندارید.');
    });
    document.getElementById('logout-btn').addEventListener('click', async () => {
      if (!apiMode) { toast('حالت پیش‌نمایش نیاز به ورود ندارد.'); return; }
      try { await apiRequest('logout', 'POST', {}); currentAdmin = null; await showLogin(); } catch (e) { toast(e.message, true); }
    });
  }
  function initDate() {
    document.getElementById('today-date').textContent = new Intl.DateTimeFormat('fa-IR', { weekday: 'short', month: 'short', day: 'numeric' }).format(dateNow);
  }
  function init() {
    initDate(); wireEvents(); renderAll();
    detectApi().then(found => {
      if (!found) { demoBanner(); renderAll(); }
    }).catch(error => { showBackendError(error?.message || 'بررسی اتصال سامانه ناموفق بود.'); });
    window.setInterval(() => {
      if (apiMode && currentAdmin && !activeModal && document.visibilityState === 'visible') {
        refreshRemote().catch(error => {
          if (/وارد شوید/.test(error?.message || '')) {
            currentAdmin = null;
            showLogin();
          } else {
            showBackendError(error?.message || 'به‌روزرسانی اطلاعات پنل ناموفق بود.');
          }
        });
      }
    }, 60000);
  }
  init();
})();

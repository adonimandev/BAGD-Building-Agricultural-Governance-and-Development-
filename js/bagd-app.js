/* js/bagd-app.js
   BAGD shared front-end behavior:
   - branding to BAGD
   - persistent theme toggle
   - language selector (data-i18n) + data-lang attribute for layout/font changes
   - chat UI that POSTS to window.CHAT_PROXY (/api/chat) and displays replies
   - calls initCharts() if present
*/

(function(){
  'use strict';

  const LS_THEME_KEY = 'bagd_theme';
  const LS_LANG_KEY = 'bagd_lang';
  window.CHAT_PROXY = window.CHAT_PROXY || 'chat.php';

  // helper
  const $ = (s, r=document) => r.querySelector(s);
  const $$ = (s, r=document) => Array.from(r.querySelectorAll(s));
  const create = (tag, attrs={}) => {
    const el = document.createElement(tag);
    for (const k in attrs) {
      if (k === 'text') el.textContent = attrs[k];
      else if (k === 'html') el.innerHTML = attrs[k];
      else el.setAttribute(k, attrs[k]);
    }
    return el;
  };

  /* ---------------- Branding ---------------- */
  function ensureBrand() {
    if (!/bagd/i.test(document.title)) document.title = 'BAGD — Market';
    $$('.brand-text').forEach(el => el.textContent = 'BAGD');
  }

  /* ---------------- Theme ---------------- */
  function ensureTheme() {
    let themeToggle = $('#themeToggle');
    if (!themeToggle) {
      // create and append to nav if missing
      const nav = $('nav.nav') || $('nav') || create('nav');
      themeToggle = create('button', { id: 'themeToggle', class: 'icon-btn', type: 'button', text: '🌙', 'aria-label': 'Toggle theme' });
      if (!document.body.contains(nav)) {
        const header = $('.site-header') || document.body;
        header.appendChild(nav);
      }
      nav.appendChild(themeToggle);
    }

    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    let theme = localStorage.getItem(LS_THEME_KEY) || (prefersDark ? 'dark' : 'light');

    function apply(t) {
      document.documentElement.setAttribute('data-theme', t);
      localStorage.setItem(LS_THEME_KEY, t);
      themeToggle.textContent = t === 'dark' ? '🌙' : '☀️';
      themeToggle.setAttribute('aria-label', t === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
    }
    apply(theme);

    themeToggle.addEventListener('click', () => {
      theme = theme === 'dark' ? 'light' : 'dark';
      apply(theme);
    });
  }

  /* ---------------- i18n / language selector ---------------- */
  const translations = {
    en: {
      brand: 'BAGD',
      hero_title: 'Fresh from the farm, fairly priced',
      hero_desc: 'Discover nearby crops, compare prices, and request delivery.',
      start_buying: 'Start buying',
      i_am_farmer: 'I am a farmer',
      active_listings: 'Active listings',
      avg_price_today: 'Avg price today',
      pickups_near_you: 'Pickups near you',
      market_analytics: 'Market analytics',
      quick_stats: 'Quick stats',
      filter_products: 'Filter products',
      chat_title: 'BAGD Assistant',
      chat_placeholder: 'Ask me about crop prices...'
    },
    am: {
      brand: 'BAGD',
      hero_title: 'ከእርሻ እየወጣ በፍትሕ ዋጋ',
      hero_desc: 'ቅርብ ያሉ ምርቶችን ይፈልጉ፣ ዋጋዎችን ይነጻጸሩ፣ እና አቅርቦት ይጠይቁ።',
      start_buying: 'ግዢን ጀምር',
      i_am_farmer: 'እኔ እርሻ ነኝ',
      active_listings: 'ንግድ ዝርያዎች',
      avg_price_today: 'የዛሬ አማካይ ዋጋ',
      pickups_near_you: 'ለማድረስ በአካባቢዎ'
    },
    om: {
      brand: 'BAGD',
      hero_title: 'Irree haaraa, gatii sirrii',
      hero_desc: 'Midhaan dhihoo argadhu, gatii walbira qabi, geejjiba gaafadhu.',
      start_buying: 'Gurgurtaa jalqabi',
      i_am_farmer: 'Ani qotiyyoo dha',
      active_listings: 'Tarreewwan hojii',
      avg_price_today: 'Gatii giddugaleessa har\'aa',
      pickups_near_you: 'Gara teessoo keetti dhiyaatan'
    },
    ti: {
      brand: 'BAGD',
      hero_title: 'ካብ እርሻ ናብ ገበያ ተወሲዱ ዋጋ',
      hero_desc: 'ቅርብ ኣለዎ ምርታት ይፈልጉ፣ ዋጋታት ይመልከቱ፣ እንተለይ ኣቅራብ ጠይቑ።',
      start_buying: 'ጀምር ግዚኦም',
      i_am_farmer: 'ኣነ ኣብ እርሻ እየ',
      active_listings: 'ኣተሓሳስባታት',
      avg_price_today: 'መንገዲ ዋጋ ሎሚ',
      pickups_near_you: 'ናብ ክልተኻ ተራከቡ'
    }
  };

  function ensureLang() {
    let select = $('#langSelect');
    const nav = $('nav.nav') || $('nav') || create('nav');

    if (!select) {
      select = create('select', { id: 'langSelect', 'aria-label': 'Language selector' });
      const opts = [
        { v: 'en', t: 'English' },
        { v: 'am', t: 'አማርኛ (Amharic)' },
        { v: 'om', t: 'Afaan Oromoo (Oromo)' },
        { v: 'ti', t: 'ትግርኛ (Tigrinya)' }
      ];
      opts.forEach(o => {
        const op = create('option', { value: o.v, text: o.t });
        select.appendChild(op);
      });
      if (!document.body.contains(nav)) {
        const header = $('.site-header') || document.body;
        header.appendChild(nav);
      }
      nav.appendChild(select);
    }

    const current = localStorage.getItem(LS_LANG_KEY) || 'en';
    select.value = current;
    applyLang(current);

    select.addEventListener('change', (e) => applyLang(e.target.value));
  }

  function applyLang(lang) {
    localStorage.setItem(LS_LANG_KEY, lang);
    // mark html for CSS targeting
    document.documentElement.setAttribute('data-lang', lang);
    document.documentElement.lang = lang;

    // set text nodes
    $$('[data-i18n]').forEach(el => {
      const k = el.getAttribute('data-i18n');
      if (translations[lang] && translations[lang][k]) el.textContent = translations[lang][k];
      else if (translations['en'][k]) el.textContent = translations['en'][k];
    });

    // patch brand text if present
    $$('.brand-text').forEach(b => b.textContent = translations[lang] && translations[lang].brand ? translations[lang].brand : 'BAGD');

    // chat input placeholder if exists
    const ci = $('#chatInput');
    if (ci && translations[lang] && translations[lang].chat_placeholder) ci.placeholder = translations[lang].chat_placeholder;
  }

  /* ---------------- Chat widget ---------------- */
  function ensureChat() {
    // create floating button if not present
    let openBtn = $('#openChat');
    if (!openBtn) {
      openBtn = create('button', { id: 'openChat', class: 'chatbot-icon', 'aria-label': 'Open chat', text: '💬' });
      openBtn.style.position = 'fixed'; openBtn.style.bottom = '20px'; openBtn.style.right = '20px'; openBtn.style.zIndex = '1000';
      document.body.appendChild(openBtn);
    }

    // modal
    let modal = $('#chatModal');
    if (!modal) {
      modal = create('div', { id: 'chatModal', 'aria-hidden': 'true' });
      modal.style.display = 'none'; modal.style.position = 'fixed'; modal.style.right = '20px'; modal.style.bottom = '100px'; modal.style.width = '360px'; modal.style.maxWidth = '94vw'; modal.style.zIndex = '2000';
      const glass = create('div', { class: 'glass' }); glass.style.padding = '8px';
      const header = create('div'); header.style.display = 'flex'; header.style.justifyContent = 'space-between'; header.style.alignItems = 'center';
      const title = create('strong', { 'data-i18n': 'chat_title', text: 'BAGD Assistant' });
      const close = create('button', { id: 'closeChat', class: 'icon-btn', 'aria-label': 'Close chat', text: '✕' }); close.style.padding = '6px 8px';
      header.appendChild(title); header.appendChild(close);
      const chatLog = create('div', { id: 'chatLog' });
      chatLog.style.height = '300px'; chatLog.style.overflow = 'auto'; chatLog.style.marginTop = '8px'; chatLog.style.border = '1px solid rgba(255,255,255,0.06)'; chatLog.style.borderRadius = '8px'; chatLog.style.padding = '8px'; chatLog.style.background = 'var(--input-bg)';
      const form = create('form', { id: 'chatForm', style: 'display:flex; gap:8px; margin-top:8px;' });
      const input = create('input', { id: 'chatInput', type: 'text', placeholder: 'Ask me about crop prices...', style: 'flex:1; padding:8px; border-radius:8px; border:1px solid var(--border); background:var(--input-bg); color:var(--input-text)' });
      const send = create('button', { class: 'btn', id: 'chatSend', type: 'submit', text: 'Send' });
      form.appendChild(input); form.appendChild(send);

      glass.appendChild(header); glass.appendChild(chatLog); glass.appendChild(form);
      modal.appendChild(glass);
      document.body.appendChild(modal);
    }

    const chatLog = $('#chatLog');
    const chatForm = $('#chatForm');
    const chatInput = $('#chatInput');
    const closeBtn = $('#closeChat');

    function show() { modal.style.display = 'block'; modal.setAttribute('aria-hidden','false'); chatInput && chatInput.focus(); }
    function hide() { modal.style.display = 'none'; modal.setAttribute('aria-hidden','true'); }

    openBtn.addEventListener('click', show);
    closeBtn && closeBtn.addEventListener('click', hide);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') hide(); });

    function appendMessage(text, who='bot') {
      if (!chatLog) return;
      const wrapper = create('div');
      wrapper.style.margin = '6px 0';
      wrapper.innerHTML = `<div style="font-size:.95rem; ${who==='user' ? 'text-align:right' : ''}"><div style="display:inline-block; max-width:85%;">${escapeHtml(text)}</div></div>`;
      chatLog.appendChild(wrapper);
      chatLog.scrollTop = chatLog.scrollHeight;
    }
    function escapeHtml(s) { return String(s).replace(/[&<>"']/g, (m) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }

    async function sendToProxy(prompt) {
      appendMessage('…', 'bot'); // thinking indicator
      try {
        const resp = await fetch(CHAT_PROXY, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ prompt, model: 'llama3' })
        });
        // remove thinking indicator (last child)
        if (chatLog && chatLog.lastChild && chatLog.lastChild.textContent && chatLog.lastChild.textContent.trim() === '…') {
          chatLog.lastChild.remove();
        }
        if (!resp.ok) {
          const t = await resp.text();
          appendMessage(`Error contacting server: ${resp.status}`, 'bot');
          console.error('server error', t);
          return;
        }
        const data = await resp.json();
        // data: { id, prompt, reply, model, created_at }
        appendMessage(data.reply || 'No reply', 'bot');
      } catch (err) {
        console.error('sendToProxy error', err);
        appendMessage('Network error contacting assistant.', 'bot');
      }
    }

    if (chatForm) {
      chatForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const text = (chatInput.value || '').trim();
        if (!text) return;
        appendMessage(text, 'user');
        chatInput.value = '';
        sendToProxy(text);
      });
    }
  }

  /* ---------------- Charts ---------------- */
  function initChartsIfPresent() {
    if (typeof window.initCharts === 'function') {
      try { window.initCharts(); } catch (e) { console.warn('initCharts error', e); }
    } else {
      // optional fallback demo not necessary
    }
  }

  /* ---------------- Init ---------------- */
  function init() {
    ensureBrand();
    ensureTheme();
    ensureLang();
    ensureChat();
    initChartsIfPresent();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else setTimeout(init, 10);

})();

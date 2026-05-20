const i18n = {
  en: {
    "hero.title": "Fresh from the farm, fairly priced",
    "hero.subtitle": "Discover nearby crops, compare prices, and request delivery.",
    "hero.ctaBuyer": "Start buying",
    "hero.ctaFarmer": "I am a farmer",
    "stats.products": "Active listings",
    "stats.avgPrice": "Avg price today",
    "stats.nearby": "Pickups near you",
    "filters.crop": "Crop",
    "filters.region": "Region",
    "filters.price": "Max price/kg",
    "filters.unit": "Unit",
    "filters.apply": "Apply",
    "legend.pickups": "Pickups",
    "legend.density": "Density"
  },
  am: {
    "hero.title": "ቀጥታ ከእርሻ ፣ በእውነተኛ ዋጋ",
    "hero.subtitle": "ቅርብ ሰፈሮች ምርቶችን ፈልጉ፣ ዋጋ አውጣጡ፣ መላኪያ ጠይቁ።",
    "hero.ctaBuyer": "ግዢ ጀምር",
    "hero.ctaFarmer": "እኔ ገበሬ ነኝ",
    "stats.products": "ንቁ ምርቶች",
    "stats.avgPrice": "የዛሬ አማካይ ዋጋ",
    "stats.nearby": "ቅርብ መሰብሰቢያዎች",
    "filters.crop": "ተክል",
    "filters.region": "ክልል",
    "filters.price": "ከፍተኛ ዋጋ/ኪ.ግ",
    "filters.unit": "መለኪያ",
    "filters.apply": "ተግብር",
    "legend.pickups": "መሰብሰቢያ",
    "legend.density": "እምቅ መጠን"
  }
};

const langToggle = document.getElementById('langToggle');


function setLanguage(lang){
  const dict = i18n[lang] || i18n.en;
  document.querySelectorAll('[data-i18n]')
    .forEach(el => {
      const key = el.getAttribute('data-i18n');
      if(dict[key]) el.textContent = dict[key];
    });
  localStorage.setItem('lang', lang);
  document.documentElement.lang = lang === 'am' ? 'am' : 'en';
}

function toggleLanguage(){
  const current = localStorage.getItem('lang') || 'en';
  setLanguage(current === 'en' ? 'am' : 'en');
}

function setTheme(mode){
  document.documentElement.dataset.theme = mode;
  localStorage.setItem('theme', mode);
}

function toggleTheme(){
  const current = localStorage.getItem('theme') || 'dark';
  setTheme(current === 'dark' ? 'light' : 'dark');
}

function updateAvgPrice(){
  const node = document.getElementById('statAvgPrice');
  if(!node) return;
  // Mock: random average price
  const price = 20 + Math.floor(Math.random()*40);
  node.textContent = `ETB ${price}`;
}

document.addEventListener('DOMContentLoaded', () => {
  const savedLang = localStorage.getItem('lang') || 'en';
  setLanguage(savedLang);
  const savedTheme = localStorage.getItem('theme') || 'dark';
  setTheme(savedTheme);
  updateAvgPrice();
  setInterval(updateAvgPrice, 8000);

  if(langToggle) langToggle.addEventListener('click', toggleLanguage);
  if(themeToggle) themeToggle.addEventListener('click', toggleTheme);
  document.getElementById('langToggle2')?.addEventListener('click', toggleLanguage);

  // Reveal on scroll
  const observer = new IntersectionObserver((entries)=>{
    entries.forEach(e=>{ if(e.isIntersecting){ e.target.classList.add('in'); observer.unobserve(e.target);} });
  },{threshold:.08});
  document.querySelectorAll('.reveal, .card, .stat, .map-panel').forEach(el=>observer.observe(el));

  // Custom cursor (desktop)
  if(matchMedia('(pointer:fine)').matches){
    const cursor = document.createElement('div');
    cursor.id = 'cursor';
    document.body.appendChild(cursor);
    const move = (e)=>{ cursor.style.left = e.clientX+'px'; cursor.style.top = e.clientY+'px'; };
    window.addEventListener('mousemove', move);
    document.querySelectorAll('a,button,.btn').forEach(el=>{
      el.addEventListener('mouseenter', ()=>document.documentElement.classList.add('cursor-hover'));
      el.addEventListener('mouseleave', ()=>document.documentElement.classList.remove('cursor-hover'));
    });
  }

  // Simple mock charts (sparkline-like) using SVG
  function drawGraph(id){
    const el = document.getElementById(id);
    if(!el) return;
    const w = el.clientWidth || 300; const h = el.clientHeight || 200;
    const pts = Array.from({length: 20}, (_,i)=>{
      const x = (i/(20-1))*w; const y = (Math.sin(i*.6)+1)/2; return [x, (1-y)*(h-20)+10];
    });
    const d = pts.map((p,i)=> (i? 'L':'M')+p[0].toFixed(1)+','+p[1].toFixed(1)).join(' ');
    el.innerHTML = '<svg width="'+w+'" height="'+h+'" viewBox="0 0 '+w+' '+h+'" preserveAspectRatio="none">\
      <defs><linearGradient id="lg" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#36d399"/><stop offset="100%" stop-color="#0288d1"/></linearGradient></defs>\
      <path d="'+d+'" fill="none" stroke="url(#lg)" stroke-width="3" stroke-linecap="round"/>\
    </svg>';
  }
  drawGraph('graphPrices');
  drawGraph('graphSupply');

  // Messaging drawer
  const drawer = document.getElementById('drawer');
  const drawerClose = document.getElementById('drawerClose');
  const toasts = document.getElementById('toasts');
  function toast(msg){
    if(!toasts) return;
    const t = document.createElement('div'); t.className='toast'; t.textContent = msg; toasts.appendChild(t);
    setTimeout(()=> t.remove(), 3000);
  }
  // Open drawer when pressing 'm'
  window.addEventListener('keydown', (e)=>{ if(e.key==='m' && drawer){ drawer.classList.add('open'); }});
  drawerClose?.addEventListener('click', ()=> drawer.classList.remove('open'));
  const msgInput = document.getElementById('msgInput');
  const msgSend = document.getElementById('msgSend');
  msgSend?.addEventListener('click', ()=>{
    if(!msgInput?.value) return; const box = document.getElementById('messages');
    const m = document.createElement('div'); m.className='message me'; m.textContent = msgInput.value; box.appendChild(m); msgInput.value=''; box.scrollTop = box.scrollHeight; toast('Message sent');
  });

  // Buyer modals
  function openModal(id){ const m = document.getElementById(id); if(m) m.classList.add('open'); }
  function closeModal(id){ const m = document.getElementById(id); if(m) m.classList.remove('open'); }
  document.querySelectorAll('[data-close]').forEach(btn=> btn.addEventListener('click', (e)=> closeModal(btn.getAttribute('data-close'))));
  document.getElementById('openTrack')?.addEventListener('click', ()=> openModal('modalTrack'));
  document.getElementById('confirmCheckout')?.addEventListener('click', ()=> toast('Order placed!'));
  document.getElementById('openCheckout')?.addEventListener('click', ()=> openModal('modalCheckout'));

  // Buyer tabs
  const tabButtons = document.querySelectorAll('.tabs .tab');
  tabButtons.forEach(btn=>{
    btn.addEventListener('click', ()=>{
      tabButtons.forEach(b=> b.classList.remove('active'));
      btn.classList.add('active');
      const ids = ['ordersPending','ordersTransit','ordersDone'];
      ids.forEach(id=>{ const el = document.getElementById(id); if(el) el.style.display = (btn.getAttribute('data-tab')===id)?'block':'none'; });
    });
  });

  // Buyer: order details modal trigger
  document.querySelectorAll('table .btn.btn-secondary').forEach(b=>{
    if(b.textContent?.trim()==='Track') return; // separate track
    b.addEventListener('click', ()=> openModal('modalOrderDetails'));
  });

  // Buyer: review modal and stars
  document.getElementById('openReview')?.addEventListener('click', ()=> openModal('modalReview'));
  const reviewStars = document.getElementById('reviewStars');
  let reviewVal = 0;
  reviewStars?.querySelectorAll('.star').forEach(s=>{
    s.addEventListener('click', ()=>{
      reviewVal = Number(s.getAttribute('data-v')) || 0;
      reviewStars.querySelectorAll('.star').forEach((t,i)=> t.style.opacity = (i < reviewVal)?'1':'.4');
    });
  });
  document.getElementById('reviewSubmit')?.addEventListener('click', ()=>{
    toast(reviewVal?`Thanks for your ${reviewVal}★ review!`:'Please select a rating');
    closeModal('modalReview');
  });

  // Mini cart drawer on Buyer page
  const openCartBtn = document.getElementById('openCart');
  const closeCartBtn = document.getElementById('closeCart');
  const cart = document.getElementById('cart');
  const checkoutBtn = document.getElementById('checkoutBtn');
  openCartBtn?.addEventListener('click', ()=> cart?.classList.add('open'));
  closeCartBtn?.addEventListener('click', ()=> cart?.classList.remove('open'));
  checkoutBtn?.addEventListener('click', ()=> openModal('modalCheckout'));

  // Buyer: add to cart buttons increment count
  if(openCartBtn){
    let count = 1; // initial item in demo cart
    const updateLabel = ()=> openCartBtn.textContent = `Cart (${count})`;
    updateLabel();
    document.querySelectorAll('.cards .card .btn.btn-primary').forEach(btn=>{
      btn.addEventListener('click', ()=>{ count++; updateLabel(); toast('Added to cart'); });
    });
  }

  // Ratings UI
  const starsWrap = document.getElementById('ratingStars');
  const ratingSubmit = document.getElementById('ratingSubmit');
  let ratingVal = 0;
  starsWrap?.querySelectorAll('.star').forEach(s=>{
    s.addEventListener('click', ()=>{
      ratingVal = Number(s.getAttribute('data-v')) || 0;
      starsWrap.querySelectorAll('.star').forEach((t,i)=>{ t.style.opacity = (i < ratingVal) ? '1' : '.4'; });
    });
  });
  ratingSubmit?.addEventListener('click', ()=>{
    const comment = document.getElementById('ratingComment')?.value || '';
    toast(ratingVal ? `Thanks for rating ${ratingVal}★` : 'Please select rating');
  });

  // Farmer page: accept/cancel order actions
  document.querySelectorAll('table .btn').forEach(b=>{
    b.addEventListener('click', ()=> toast(`Action: ${b.textContent}`));
  });

  // Farmer: modals and actions
  const openAddProduct = document.getElementById('openAddProduct');
  const addProductConfirm = document.getElementById('addProductConfirm');
  openAddProduct?.addEventListener('click', ()=> openModal('modalAddProduct'));
  addProductConfirm?.addEventListener('click', ()=>{ closeModal('modalAddProduct'); toast('Product added'); });

  const openRequestPickup = document.getElementById('openRequestPickup');
  const requestPickupConfirm = document.getElementById('requestPickupConfirm');
  openRequestPickup?.addEventListener('click', ()=> openModal('modalRequestPickup'));
  requestPickupConfirm?.addEventListener('click', ()=>{ closeModal('modalRequestPickup'); toast('Pickup requested'); });

  const openWithdraw = document.getElementById('openWithdraw');
  const withdrawConfirm = document.getElementById('withdrawConfirm');
  openWithdraw?.addEventListener('click', ()=> openModal('modalWithdraw'));
  withdrawConfirm?.addEventListener('click', ()=>{ closeModal('modalWithdraw'); toast('Withdrawal submitted'); });

  // Farmer analytics graphs
  drawGraph?.('farmerSalesGraph');
  drawGraph?.('farmerMarketCompareGraph');
  drawGraph?.('farmerDemandGraph');

  // Hauler: availability and jobs
  const haulerStatusToggle = document.getElementById('statusToggle');
  const haulerStatusText = document.getElementById('statusText');
  haulerStatusToggle?.addEventListener('click', ()=>{
    if(!haulerStatusText) return;
    const next = haulerStatusText.textContent === 'Available' ? 'Away' : 'Available';
    haulerStatusText.textContent = next; toast(`Status: ${next}`);
  });
  document.querySelectorAll('.acceptJob').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      const job = btn.getAttribute('data-job');
      const info = document.getElementById('activeJobInfo');
      if(info){ info.textContent = `Job ${job} — Oromia → Addis Ababa • ETA 18 min`; toast('Job accepted'); }
    });
  });
  document.getElementById('startJob')?.addEventListener('click', ()=> toast('Job started: on the way'));
  document.getElementById('completeJob')?.addEventListener('click', ()=> toast('Job completed: delivered'));
  document.getElementById('openEarnings')?.addEventListener('click', ()=> openModal('modalEarnings'));
});


const chatbot = document.getElementById('chatbot');
const chatbotToggle = document.getElementById('chatbotToggle');
const chatbotClose = document.getElementById('chatbotClose');
const chatbotClear = document.getElementById('chatbotClear');
const chatbotMessages = document.getElementById('chatbotMessages');
const chatbotInput = document.getElementById('chatbotInput');
const chatbotSend = document.getElementById('chatbotSend');
const chatbotTyping = document.getElementById('chatbotTyping');

// Toggle chatbot visibility
chatbotToggle.addEventListener('click', () => {
  chatbot.style.bottom = '20px';
  chatbotToggle.style.display = 'none'; // hide button
});

// Close button
chatbotClose.addEventListener('click', () => {
  chatbot.style.bottom = '-100%';
  chatbotToggle.style.display = 'block'; // show button
});

// Clear chat
chatbotClear.addEventListener('click', () => chatbotMessages.innerHTML='');

// Send message
function sendChatMessage(){
  const msg = chatbotInput.value.trim();
  if(!msg) return;

  const time = new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});

  // User message
  const userMsg = document.createElement('div');
  userMsg.className = 'message me';
  userMsg.textContent = msg;
  userMsg.setAttribute('data-time', time);
  chatbotMessages.appendChild(userMsg);
  chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
  chatbotInput.value = '';

  // Show typing
  chatbotTyping.style.display = 'block';

  // Bot response
  setTimeout(() => {
    chatbotTyping.style.display = 'none';
    const botMsg = document.createElement('div');
    botMsg.className = 'message bot';
    botMsg.setAttribute('data-time', new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}));

    const lower = msg.toLowerCase();

    // Smart bot responses
    if(lower.includes('price')) botMsg.textContent = 'Prices vary by crop and region. Which crop are you interested in?';
    else if(lower.includes('delivery')) botMsg.textContent = 'We provide delivery services for all registered buyers.';
    else if(lower.includes('maize')) botMsg.textContent = 'Maize is available in Oromia at ETB 24/kg.';
    else if(lower.includes('teff')) botMsg.textContent = 'Teff is available in Amhara at ETB 52/kg.';
    else if(lower.includes('coffee')) botMsg.textContent = 'Coffee (Arabica) is available in Sidama at ETB 180/kg.';
    else botMsg.textContent = 'I’m here to help with crop info, prices, and delivery questions!';

    chatbotMessages.appendChild(botMsg);
    chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
  }, 800);
}

// Event listeners
chatbotSend.addEventListener('click', sendChatMessage);
chatbotInput.addEventListener('keydown', (e) => { if(e.key==='Enter') sendChatMessage(); });

// Auto-close chatbot after 2 minutes of inactivity
let inactivityTimer;
function resetInactivity() {
  clearTimeout(inactivityTimer);
  inactivityTimer = setTimeout(() => {
    chatbot.style.bottom='-100%';
    chatbotToggle.style.display = 'block';
  }, 120000); // 2 minutes
}
document.addEventListener('mousemove', resetInactivity);
document.addEventListener('keydown', resetInactivity);
// Theme toggle button (you can put it in header)
const themeToggle = document.getElementById('themeToggle');

function setTheme(mode) {
  document.documentElement.dataset.theme = mode;
  localStorage.setItem('theme', mode);

  if (themeToggle) {
    themeToggle.textContent = mode === 'dark' ? '🌙' : '☀️';
  }
}

function toggleTheme() {
  const current = localStorage.getItem('theme') || 'dark';
  setTheme(current === 'dark' ? 'light' : 'dark');
}

document.addEventListener('DOMContentLoaded', () => {
  const saved = localStorage.getItem('theme') || 'dark';
  setTheme(saved);

  if (themeToggle) {
    themeToggle.addEventListener('click', toggleTheme);
  }
});

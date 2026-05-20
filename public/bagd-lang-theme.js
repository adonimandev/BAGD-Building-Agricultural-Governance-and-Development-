// bagd-lang-theme.js
// Shared language and theme sync for all pages
(function() {
  // Supported translations
  const translations = {
    en: {
      nav_home: "Home",
      nav_buyer: "Buyer",
      nav_farmer: "Farmer",
      nav_hauler: "Hauler",
      nav_land_empower: "Land Empowerment",
      nav_login: "Login",
      nav_register: "Register",
      buyer_dashboard: "Buyer dashboard",
      browse_pay: "Browse, pay, track deliveries, and review farmers/haulers.",
      back_to_market: "Back to Market",
      view_cart: "View Cart",
      filters: "Filters",
      available_products: "Available Products",
      my_orders_pending: "My Orders — Pending",
      my_orders_transit: "In-transit",
      my_orders_delivered: "Delivered",
      saved_farmers: "Saved farmers",
      leave_rating: "Leave a rating",
      submit: "Submit",
      cart: "Cart",
      proceed_checkout: "Proceed to Checkout",
      complete_payment: "Complete Payment",
      checkout: "Checkout",
      order_details: "Order details",
      leave_review: "Leave a review",
      rating_comment: "Your feedback",
      full_name: "Full Name *",
      phone_number: "Phone Number *",
      email_address: "Email Address",
      delivery_address: "Delivery Address *",
      delivery_instructions: "Delivery Instructions",
      payment_method: "Payment Method *",
      telebirr_phone: "Telebirr Phone Number *",
      bank_name: "Bank Name *",
      bank_account: "Account Number *",
      login_title: "Hauler Login",
      login_id_label: "Hauler ID",
      login_password_label: "Password",
      login_button: "Login",
      login_error: "Invalid credentials",
      login_signin_link: "Sign in with Email",
      login_forgot_link: "Forgot password?",
      signin_title: "Hauler Sign In",
      signin_email_label: "Email",
      signin_password_label: "Password",
      signin_button: "Sign In",
      signin_error: "Invalid email or password",
      signin_login_link: "Login with Hauler ID",
      signin_forgot_link: "Forgot password?"
    },
    am: {
      nav_home: "መነሻ",
      nav_buyer: "ገዢ",
      nav_farmer: "ገበሬ",
      nav_hauler: "መላኪያ",
      nav_land_empower: "መሬት ማበረታቻ",
      nav_login: "ግባ",
      nav_register: "ይመዝገቡ",
      login_title: "የመላኪያ መግቢያ",
      login_id_label: "የመላኪያ መለያ",
      login_password_label: "የይለፍ ቃል",
      login_button: "ግባ",
      login_error: "የተሳሳተ መረጃ",
      login_signin_link: "በኢሜይል ይግቡ",
      login_forgot_link: "የይለፍ ቃል ረሳዎት?",
      signin_title: "የመላኪያ መመዝገቢያ",
      signin_email_label: "ኢሜይል",
      signin_password_label: "የይለፍ ቃል",
      signin_button: "ግባ",
      signin_error: "የተሳሳተ መረጃ",
      signin_login_link: "በመላኪያ መለያ ይግቡ",
      signin_forgot_link: "የይለፍ ቃል ረሳዎት?",
      buyer_dashboard: "የገዢ ዳሽቦርድ",
      browse_pay: "ይመልከቱ፣ ይክፈሉ፣ የመላኪያን ይከታተሉ፣ እና ገበሬዎችን/መላኪያን ይገምግሙ።",
      view_cart: "ግዢ ይመልከቱ",
      filters: "ማጣሪያዎች",
      available_products: "የሚገኙ ምርቶች",
      my_orders_pending: "የኔ ትዕዛዞች — በመጠባበቅ ላይ",
      my_orders_transit: "በመንቀሳቀስ ላይ",
      my_orders_delivered: "የተደረሱ",
      saved_farmers: "የተቀመጡ ገበሬዎች",
      leave_rating: "ደረጃ ይስጡ",
      submit: "አስገባ",
      cart: "ግዢ",
      proceed_checkout: "ወደ ክፍያ ይቀጥሉ",
      complete_payment: "ክፍያ ያከናውኑ",
      checkout: "ክፍያ",
      track_delivery: "መላኪያን ይከታተሉ",
      order_details: "ዝርዝር ትዕዛዝ",
      leave_review: "ግምገማ ይስጡ",
      rating_comment: "አስተያየትዎ",
      full_name: "ሙሉ ስም *",
      phone_number: "ስልክ ቁጥር *",
      email_address: "ኢሜይል አድራሻ",
      delivery_address: "የመላኪያ አድራሻ *",
      delivery_instructions: "የመላኪያ መመሪያዎች",
      payment_method: "የክፍያ ዘዴ *",
      telebirr_phone: "የቴሌቢርር ስልክ ቁጥር *",
      bank_name: "የባንክ ስም *",
      bank_account: "የመለያ ቁጥር *"
    },
    om: {
      nav_home: "Mana",
      nav_buyer: "Bitaa",
      nav_farmer: "Qonnaan bultaa",
      nav_hauler: "Geejjibaa",
      nav_land_empower: "Humna Lafaa",
      nav_login: "Seeni",
      nav_register: "Galmaa'i",
      login_title: "Seensa Geejiibtoota",
      login_id_label: "ID Geejiibtoota",
      login_password_label: "Jecha iccitii",
      login_button: "Seeni",
      login_error: "Dogoggora galmee",
      login_signin_link: "Emailiin seeni",
      login_forgot_link: "Jecha iccitii dagatte?",
      signin_title: "Galmee Geejiibtoota",
      signin_email_label: "Email",
      signin_password_label: "Jecha iccitii",
      signin_button: "Seeni",
      signin_error: "Dogoggora galmee",
      signin_login_link: "ID Geejiibtoota waliin seeni",
  signin_forgot_link: "Jecha iccitii dagatte?",
  buyer_dashboard: "Boqonnaa Gurgurtaa",
  browse_pay: "Dubbisi, kaffali, geejjiba hordofi, fi qonnaan bultoota/geejiibtoota madaali.",
  view_cart: "Kaarraa ilaali",
      filters: "Filannoo",
      available_products: "Meeshaalee argaman",
      my_orders_pending: "Ajajni koo — Eeggachaa",
      my_orders_transit: "Imala keessa",
      my_orders_delivered: "Gahuuf",
      saved_farmers: "Qonnaan bultoota kuufaman",
      leave_rating: "Sadarkaa kenni",
      submit: "Ergi",
      cart: "Kaarraa",
      proceed_checkout: "Check Out itti fufi",
      complete_payment: "Kaffaltii xumuri",
      checkout: "Check Out",
      track_delivery: "Geejjiba hordofi",
      order_details: "Ajaja bal'ina",
      leave_review: "Yaada kenni",
      rating_comment: "Yaada kee",
      full_name: "Maqaa guutuu *",
      phone_number: "Lakkoofsa bilbila *",
      email_address: "Teessoo Email",
      delivery_address: "Teessoo Geejjiba *",
      delivery_instructions: "Qajeelfama Geejjiba",
      payment_method: "Fakkii Kaffaltii *",
      telebirr_phone: "Lakkoofsa Telebirr *",
      bank_name: "Maqaa Baankii *",
      bank_account: "Lakkoofsa Herregaa *"
    },
    ti: {
      nav_home: "መበገሲ",
      nav_buyer: "ገዛኢ",
      nav_farmer: "ሓረስታይ",
      nav_hauler: "መላኪያ",
      nav_land_empower: "ምትሕብባር መሬት",
      nav_login: "ኣብቅል",
      nav_register: "መዝግብ",
      login_title: "መእተዊ መላኪያ",
      login_id_label: "መለያ መላኪያ",
      login_password_label: "መሕለፊ ቃል",
      login_button: "ኣብቅል",
      login_error: "የተሳሳተ መረጃ",
      login_signin_link: "ናይ ኢሜይል ኣብቅል",
      login_forgot_link: "መሕለፊ ቃል ረሳዎት?",
      signin_title: "መላኪያ መመዝገቢያ",
      signin_email_label: "ኢሜይል",
      signin_password_label: "መሕለፊ ቃል",
      signin_button: "ኣብቅል",
      signin_error: "የተሳሳተ መረጃ",
      signin_login_link: "መለያ መላኪያ ኣብቅል",
  signin_forgot_link: "መሕለፊ ቃል ረሳዎት?",
      buyer_dashboard: "የገዢ መስተዋት",
      browse_pay: "ተመልከት፣ ክፈል፣ መላኪያን ከታተል፣ ገበሬዎችን/መላኪያን አስተውሉ።",
      back_to_market: "ወደ ገበያ ተመለስ",
      view_cart: "ግዢ ኣይተው",
      filters: "ማጣሪያዎች",
      available_products: "ዝርዝር ምርቶች",
      my_orders_pending: "የኔ ትዕዛዞች — በመጠባበቅ ላይ",
      my_orders_transit: "በመንቀሳቀስ ላይ",
      my_orders_delivered: "የተደረሱ",
      saved_farmers: "የተቀመጡ ገበሬዎች",
      leave_rating: "ደረጃ ስጥ",
      submit: "ኣስገባ",
      cart: "ግዢ",
      proceed_checkout: "ወደ ክፍያ ቀጥል",
      complete_payment: "ክፍያ ኣከናውን",
      checkout: "ክፍያ",
      track_delivery: "መላኪያን ከታተል",
      order_details: "ዝርዝር ትዕዛዝ",
      leave_review: "ግምገማ ስጥ",
      rating_comment: "ኣስተያየትካ",
      full_name: "ሙሉ ስም *",
      phone_number: "ስልክ ቁጥር *",
      email_address: "ኢሜይል ኣድራሻ",
      delivery_address: "የመላኪያ ኣድራሻ *",
      delivery_instructions: "የመላኪያ መመሪያዎች",
      payment_method: "የክፍያ ዘዴ *",
      telebirr_phone: "የቴሌቢርር ስልክ ቁጥር *",
      bank_name: "የባንክ ስም *",
      bank_account: "የመለያ ቁጥር *"
    }
  };

  // Add extra languages (fallback to English for now).
  // 23 total (15 Ethiopia + 8 international). Some are content-fallback until you add full strings.
  const extraLangs = [
    // Ethiopia
    'so','aa','sid','wal','gur','har','slt','gam','had','kmb','kon','awi',
    // International
    'ar','fr','es','de','it','pt','zh'
  ];
  extraLangs.forEach(code => {
    if (!translations[code]) translations[code] = Object.assign({}, translations.en);
  });

  // Sync language and theme across tabs/pages
  function syncLangTheme() {
    // Language
    const lang = localStorage.getItem('bagd_lang') || 'en';
    const langSelect = document.getElementById('langSelect');
    if (langSelect) langSelect.value = lang;
    // If Google Translate is active for this language, avoid overwriting translated text.
    // For unsupported languages, fall back to manual strings.
    const googleSupported = Array.isArray(window.BAGD_GOOGLE_SUPPORTED_LANGS) && window.BAGD_GOOGLE_SUPPORTED_LANGS.includes(lang);
    if (!(window.BAGD_USE_GOOGLE_TRANSLATE && googleSupported)) {
      window.setLanguage && window.setLanguage(lang);
    }
    // Theme
    const theme = localStorage.getItem('bagd_theme') || '';
    if (theme === 'light') {
      document.documentElement.setAttribute('data-theme', 'light');
      const themeToggle = document.getElementById('themeToggle');
      if (themeToggle) themeToggle.textContent = '🌞';
    } else {
      document.documentElement.removeAttribute('data-theme');
      const themeToggle = document.getElementById('themeToggle');
      if (themeToggle) themeToggle.textContent = '🌙';
    }
    // Sync modal theme
    document.querySelectorAll('.modal').forEach(function(modal) {
      if (theme === 'light') {
        modal.style.background = '#fff';
        modal.style.color = '#222';
        modal.querySelectorAll('.stat-num, .stat-label').forEach(function(el) {
          el.style.color = '#222';
        });
      } else {
        modal.style.background = '#222';
        modal.style.color = '#eee';
        modal.querySelectorAll('.stat-num, .stat-label').forEach(function(el) {
          el.style.color = '#eee';
        });
      }
    });
  }

  // Listen for changes in localStorage from other tabs
  window.addEventListener('storage', function(e) {
    if (e.key === 'bagd_lang' || e.key === 'bagd_theme') {
      syncLangTheme();
    }
  });

  // Setup language selector (optional; may be absent when using Google Translate UI)
  document.addEventListener('DOMContentLoaded', function() {
    const langSelect = document.getElementById('langSelect');
    if (langSelect) {
      langSelect.addEventListener('change', function() {
        localStorage.setItem('bagd_lang', langSelect.value);
        syncLangTheme();
      });
    }
    // Setup theme toggle
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
      themeToggle.addEventListener('click', function() {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        if (currentTheme === 'light') {
          localStorage.setItem('bagd_theme', 'dark');
        } else {
          localStorage.setItem('bagd_theme', 'light');
        }
        syncLangTheme();
      });
    }
    syncLangTheme();
  });

  // Expose translations and setLanguage for page-specific UI updates
  window.bagdTranslations = translations;
  window.setTheme = function(theme) {
    if (theme === 'light') {
      document.documentElement.setAttribute('data-theme', 'light');
      var themeToggle = document.getElementById('themeToggle');
      if (themeToggle) themeToggle.textContent = '🌞';
      localStorage.setItem('bagd_theme', 'light');
    } else {
      document.documentElement.removeAttribute('data-theme');
      var themeToggle = document.getElementById('themeToggle');
      if (themeToggle) themeToggle.textContent = '🌙';
      localStorage.setItem('bagd_theme', 'dark');
    }
  };
  window.setLanguage = function(lang) {
    const t = translations[lang] || translations['en'];

    // Navbar links
    document.querySelectorAll('[data-i18n]').forEach(function (el) {
      const key = el.getAttribute('data-i18n');
      if (key && t[key]) el.textContent = t[key];
    });

    // Login/Sign-in page translations
  var loginTitle = document.querySelector('.login-card h1');
  if (loginTitle) loginTitle.textContent = t.login_title;
  var loginIdLabel = document.querySelector('label[for="haulerId"]');
  if (loginIdLabel) loginIdLabel.textContent = t.login_id_label;
  var loginPwLabel = document.querySelector('label[for="haulerPassword"]');
  if (loginPwLabel) loginPwLabel.textContent = t.login_password_label;
  var loginBtn = document.querySelector('.login-card button[type="submit"]');
  if (loginBtn) loginBtn.textContent = t.login_button;
  var loginError = document.getElementById('loginError');
  if (loginError) loginError.textContent = t.login_error;
  var loginSigninLink = document.querySelector('.login-card .links a[href="hauler-signin.html"]');
  if (loginSigninLink) loginSigninLink.textContent = t.login_signin_link;
  var loginForgotLink = document.querySelector('.login-card .links a[href="#"]');
  if (loginForgotLink) loginForgotLink.textContent = t.login_forgot_link;
  // Sign-in page translations
  var signinTitle = document.querySelector('.signin-card h1');
  if (signinTitle) signinTitle.textContent = t.signin_title;
  var signinEmailLabel = document.querySelector('label[for="signinEmail"]');
  if (signinEmailLabel) signinEmailLabel.textContent = t.signin_email_label;
  var signinPwLabel = document.querySelector('label[for="signinPassword"]');
  if (signinPwLabel) signinPwLabel.textContent = t.signin_password_label;
  var signinBtn = document.querySelector('.signin-card button[type="submit"]');
  if (signinBtn) signinBtn.textContent = t.signin_button;
  var signinError = document.getElementById('signinError');
  if (signinError) signinError.textContent = t.signin_error;
  var signinLoginLink = document.querySelector('.signin-card .links a[href="hauler-login.html"]');
  if (signinLoginLink) signinLoginLink.textContent = t.signin_login_link;
  var signinForgotLink = document.querySelector('.signin-card .links a[href="#"]');
  if (signinForgotLink) signinForgotLink.textContent = t.signin_forgot_link;
    // Example: update dashboard title and hero text
    const dashboardTitle = document.querySelector('.hero-text h1');
    if (dashboardTitle) dashboardTitle.textContent = t.buyer_dashboard;
    const dashboardDesc = document.querySelector('.hero-text .muted');
    if (dashboardDesc) dashboardDesc.textContent = t.browse_pay;
    const backBtn = document.querySelector('.hero-cta .btn-outline');
    if (backBtn) backBtn.textContent = t.back_to_market;
    const viewCartBtn = document.getElementById('openCartHero');
    if (viewCartBtn) viewCartBtn.textContent = t.view_cart;
    // Filters
    const filtersTitle = document.querySelector('aside.glass h2');
    if (filtersTitle) filtersTitle.textContent = t.filters;
    // Products
    const productsTitle = document.querySelector('section > h2');
    if (productsTitle) productsTitle.textContent = t.available_products;
    // Tabs
    const tabPending = document.querySelector('.tab[data-tab="ordersPending"]');
    if (tabPending) tabPending.textContent = t.my_orders_pending;
    const tabTransit = document.querySelector('.tab[data-tab="ordersTransit"]');
    if (tabTransit) tabTransit.textContent = t.my_orders_transit;
    const tabDone = document.querySelector('.tab[data-tab="ordersDone"]');
    if (tabDone) tabDone.textContent = t.my_orders_delivered;
    // Saved farmers
    const savedFarmersTitle = document.querySelectorAll('.glass h2')[1];
    if (savedFarmersTitle) savedFarmersTitle.textContent = t.saved_farmers;
    // Leave rating
    const leaveRatingTitle = document.querySelectorAll('.glass h2')[2];
    if (leaveRatingTitle) leaveRatingTitle.textContent = t.leave_rating;
    const ratingSubmitBtn = document.getElementById('ratingSubmit');
    if (ratingSubmitBtn) ratingSubmitBtn.textContent = t.submit;
    // Cart drawer
    const cartDrawerTitle = document.querySelector('.cart-header strong');
    if (cartDrawerTitle) cartDrawerTitle.textContent = t.cart;
    const checkoutBtn = document.getElementById('checkoutBtn');
    if (checkoutBtn) checkoutBtn.textContent = t.proceed_checkout;
    // Checkout modal
    const checkoutModalTitle = document.querySelector('#modalCheckout .modal-header strong');
    if (checkoutModalTitle) checkoutModalTitle.textContent = t.checkout;
    const completePaymentBtn = document.getElementById('confirmCheckout');
    if (completePaymentBtn) completePaymentBtn.textContent = t.complete_payment;
    // Tracking modal
    const trackModalTitle = document.querySelector('#modalTrack .modal-header strong');
    if (trackModalTitle) trackModalTitle.textContent = t.track_delivery;
    // Order details modal
    const orderDetailsTitle = document.querySelector('#modalOrderDetails .modal-header strong');
    if (orderDetailsTitle) orderDetailsTitle.textContent = t.order_details;
    // Review modal
    const reviewModalTitle = document.querySelector('#modalReview .modal-header strong');
    if (reviewModalTitle) reviewModalTitle.textContent = t.leave_review;
    const reviewSubmitBtn = document.getElementById('reviewSubmit');
    if (reviewSubmitBtn) reviewSubmitBtn.textContent = t.submit;
    // Rating comment placeholder
    const ratingComment = document.getElementById('ratingComment');
    if (ratingComment) ratingComment.placeholder = t.rating_comment;
    // Checkout form labels
    if (document.getElementById('customer-name')) document.getElementById('customer-name').previousElementSibling.textContent = t.full_name;
    if (document.getElementById('customer-phone')) document.getElementById('customer-phone').previousElementSibling.textContent = t.phone_number;
    if (document.getElementById('customer-email')) document.getElementById('customer-email').previousElementSibling.textContent = t.email_address;
    if (document.getElementById('delivery-address')) document.getElementById('delivery-address').previousElementSibling.textContent = t.delivery_address;
    if (document.getElementById('delivery-instructions')) document.getElementById('delivery-instructions').previousElementSibling.textContent = t.delivery_instructions;
    if (document.getElementById('payment-method')) document.getElementById('payment-method').previousElementSibling.textContent = t.payment_method;
    if (document.getElementById('telebirr-phone')) document.getElementById('telebirr-phone').previousElementSibling.textContent = t.telebirr_phone;
    if (document.getElementById('bank-name')) document.getElementById('bank-name').previousElementSibling.textContent = t.bank_name;
    if (document.getElementById('bank-account')) document.getElementById('bank-account').previousElementSibling.textContent = t.bank_account;
  };
})();

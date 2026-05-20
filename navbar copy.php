<?php
// navbar.php
if (file_exists('config/session.php')) {
    require_once 'config/session.php';
    // $currentUser is already set in session.php
} else {
    $currentUser = null;
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
/* ========= Navigation Styles ========= */
.nav {
  display: flex;
  align-items: center;
  gap: 4px;
  flex-wrap: wrap;
  background: var(--surface);
  padding: 4px;
  border-radius: 50px;
  border: 1px solid var(--border);
  backdrop-filter: blur(10px);
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
  overflow-y: visible;
}

.nav {
  position: relative;
}

.nav::-webkit-scrollbar {
  display: none;
}

.nav {
  -ms-overflow-style: none;
  scrollbar-width: none;
}

.nav-link {
  padding: 8px 12px;
  border-radius: 40px;
  font-weight: 500;
  font-size: 0.9rem;
  color: var(--fg);
  text-decoration: none;
  transition: all 0.3s ease;
  opacity: 0.8;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  white-space: nowrap;
  flex-shrink: 0;
}

.nav-link:hover {
  opacity: 1;
  background: var(--primary-light);
  color: var(--primary);
  transform: translateY(-2px);
}

.nav-link.active {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: white;
  opacity: 1;
  box-shadow: 0 4px 15px var(--primary-glow);
}

.nav-link.land-empower {
  background: linear-gradient(135deg, #ffd966, #ffb347);
  color: #1a2e1f;
}

.nav-link.land-empower:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 20px rgba(255, 179, 71, 0.4);
}

.icon-btn {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--surface);
  border: 1px solid var(--border);
  color: var(--fg);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
  font-size: 1.1rem;
  padding: 0;
  flex-shrink: 0;
}

.icon-btn:hover {
  background: var(--surface-hover);
  border-color: var(--border-hover);
  transform: rotate(15deg) scale(1.1);
  box-shadow: var(--shadow-glow);
}

/* Language menu (no Google Translate) */

/* Google Translate: hide injected UI (keep translations working) */
#google_translate_element {
  position: absolute;
  left: -9999px;
  top: -9999px;
  height: 1px;
  width: 1px;
  overflow: hidden;
}
.goog-te-banner-frame.skiptranslate,
.goog-te-banner-frame,
.goog-te-balloon-frame,
iframe.goog-te-banner-frame {
  display: none !important;
}
body {
  top: 0 !important;
}

.lang-menu {
  position: relative;
  flex-shrink: 0;
}

.lang-btn {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--surface);
  border: 1px solid var(--border);
  color: var(--fg);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
  font-size: 1.1rem;
  padding: 0;
}

.lang-btn:hover {
  background: var(--surface-hover);
  border-color: var(--border-hover);
  transform: rotate(8deg) scale(1.05);
  box-shadow: var(--shadow-glow);
}

.lang-panel {
  position: absolute;
  top: 45px;       /* 👈 add this */
  right: 0;        /* 👈 add this */
  width: min(300px, 70vw);
  max-height: min(60vh, 420px);
  overflow: auto;
  background: rgba(10, 26, 18, 0.96);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 10px;
  box-shadow: var(--shadow-lg);
  display: none;
  z-index: 99999;
}

.lang-menu.open .lang-panel {
  display: block;
}

.lang-list {
  display: grid;
  grid-template-columns: 1fr;
  gap: 6px;
}

.lang-group-title {
  margin: 10px 6px 2px 6px;
  font-size: 0.78rem;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  opacity: 0.75;
}

.lang-item {
  width: 100%;
  text-align: left;
  padding: 10px 10px;
  border-radius: 12px;
  border: 1px solid transparent;
  background: transparent;
  color: var(--fg);
  cursor: pointer;
  font-size: 0.92rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.lang-item:hover,
.lang-item:focus-visible {
  outline: none;
  background: var(--primary-light);
  border-color: var(--border-hover);
}

@media (max-width: 1200px) {
  .nav-link {
    padding: 6px 10px;
    font-size: 0.85rem;
  }
  
  .icon-btn {
    width: 34px;
    height: 34px;
  }
}

@media (max-width: 992px) {
  .header-inner {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }
  
  .search {
    max-width: 100%;
  }
  
  .nav {
    width: 100%;
    justify-content: flex-start;
  }
}

@media (max-width: 768px) {
  .nav-link {
    padding: 5px 8px;
    font-size: 0.8rem;
  }
  
  .icon-btn {
    width: 32px;
    height: 32px;
    font-size: 1rem;
  }
}
</style>

<header class="site-header">
  <div class="container header-inner">
    <a href="index.php" class="brand">
      <span class="brand-mark" aria-hidden="true">⚜</span>
      <span class="brand-text">BAGD</span>
    </a>

    <form role="search" class="search" aria-label="Search market">
      <input type="search" placeholder="Search crops, variety, region" aria-label="Search" />
    </form>

    <!-- Navigation -->
<nav class="nav">
  <a href="index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>" data-i18n="nav_home">Home</a>
  <a href="buyer.php" class="nav-link <?php echo $current_page == 'buyer.php' ? 'active' : ''; ?>" data-i18n="nav_buyer">Buyer</a>
  <a href="farmer.php" class="nav-link <?php echo $current_page == 'farmer.php' ? 'active' : ''; ?>" data-i18n="nav_farmer">Farmer</a>
  <a href="hauler.php" class="nav-link <?php echo $current_page == 'hauler.php' ? 'active' : ''; ?>" data-i18n="nav_hauler">Hauler</a>
  <a href="land_empower.php" class="nav-link land-empower <?php echo $current_page == 'land_empower.php' ? 'active' : ''; ?>" data-i18n="nav_land_empower">Land Empowerment</a>
  
  <?php if($currentUser && is_array($currentUser)): ?>
    <a href="profile.php" class="nav-link" style="background: var(--primary-light);">
      👤 <?php echo htmlspecialchars($currentUser['full_name'] ?? $currentUser['username'] ?? 'User'); ?>
    </a> 
    <a href="logout.php" class="icon-btn" title="Logout">🚪</a>
  <?php else: ?>
    <a href="login.php" class="nav-link" data-i18n="nav_login">Login</a>
    <a href="register.php" class="nav-link" style="background: var(--primary); color: white;" data-i18n="nav_register">Register</a>
  <?php endif; ?>
  
  <button id="themeToggle" class="icon-btn" aria-label="Toggle theme">🌙</button>

  <!-- Hidden Google translate mount (logic only) -->
  <div id="google_translate_element" aria-hidden="true"></div>

  <!-- Custom language menu -->
  <div class="lang-menu" id="langMenu">
    <button type="button" class="lang-btn" id="langBtn" aria-label="Language">🌐</button>
    <div class="lang-panel" id="langPanel" role="menu" aria-label="Languages">
      <div class="lang-list" id="langList"></div>
    </div>
  </div>
  
  <a href="cart.php" class="icon-btn" aria-label="Cart">🛒</a>
</nav>
  </div>
</header>

<!-- Google Translate init (hidden UI; controlled by our menu) -->
<script type="text/javascript">
  window.BAGD_USE_GOOGLE_TRANSLATE = true;
  window.BAGD_GOOGLE_SUPPORTED_LANGS = ['en','am','om','ti','so','aa','ar','fr','es','de','it','pt','zh'];
  function googleTranslateElementInit() {
  try {
    new google.translate.TranslateElement({
      pageLanguage: 'en',
      includedLanguages: window.BAGD_GOOGLE_SUPPORTED_LANGS.join(','),
      layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
      autoDisplay: false,
      multilanguagePage: true
    }, 'google_translate_element');

    console.log("✅ Google Translate initialized");

  } catch (e) {
    console.error("❌ Google Translate failed", e);
  }
}
</script>
<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

<script>
  (function () {
    try {
    window.BAGD_USE_GOOGLE_TRANSLATE = true;

    const LANG_GROUPS = [
      {
        title: 'Ethiopia',
        langs: [
          // 15 Ethiopian languages (some fall back to manual if not supported by Google)
          { code: 'am', label: 'አማርኛ (Amharic)', google: true },
          { code: 'om', label: 'Afaan Oromoo (Oromo)', google: true },
          { code: 'ti', label: 'ትግርኛ (Tigrinya)', google: true },
          { code: 'so', label: 'Soomaali (Somali)', google: true },
          { code: 'aa', label: 'Qafar (Afar)', google: true },
          { code: 'sid', label: 'Sidama', google: false },
          { code: 'wal', label: 'Wolaytta', google: false },
          { code: 'gur', label: 'Gurage', google: false },
          { code: 'har', label: 'Harari', google: false },
          { code: 'slt', label: "Silt'e", google: false },
          { code: 'gam', label: 'Gamo', google: false },
          { code: 'had', label: 'Hadiyya', google: false },
          { code: 'kmb', label: 'Kambaata', google: false },
          { code: 'kon', label: 'Konso', google: false },
          { code: 'awi', label: 'Awngi (Agew)', google: false }
        ]
      },
      {
        title: 'International',
        langs: [
          // 8 international languages
          { code: 'en', label: 'English', google: true },
          { code: 'ar', label: 'العربية (Arabic)', google: true },
          { code: 'fr', label: 'Français', google: true },
          { code: 'es', label: 'Español', google: true },
          { code: 'de', label: 'Deutsch', google: true },
          { code: 'it', label: 'Italiano', google: true },
          { code: 'pt', label: 'Português', google: true },
          { code: 'zh', label: '中文 (Chinese)', google: true }
        ]
      }
    ];

    function currentLang() {
      return localStorage.getItem('bagd_lang') || 'en';
    }

    function getCombo() {
      return document.querySelector('.goog-te-combo');
    }

    
    function setLang(code) {
  localStorage.setItem('bagd_lang', code);

  const googleSupported =
    Array.isArray(window.BAGD_GOOGLE_SUPPORTED_LANGS) &&
    window.BAGD_GOOGLE_SUPPORTED_LANGS.includes(code);

  if (googleSupported) {
    let tries = 0;

    const interval = setInterval(() => {
      const combo = document.querySelector('.goog-te-combo');

      if (combo) {
        combo.value = code;
        combo.dispatchEvent(new Event('change'));
        clearInterval(interval);
      }

      tries++;
      if (tries > 30) { // 🔥 increased tries
        console.warn("Google Translate not ready");
        clearInterval(interval);
      }
    }, 300);

  } else {
    if (typeof window.setLanguage === 'function') {
      window.setLanguage(code);
    }
  }

  return code;
}
    function renderList() {
      const list = document.getElementById('langList');
      if (!list) return;
      list.innerHTML = '';
      const selected = currentLang();

      LANG_GROUPS.forEach(group => {
        const title = document.createElement('div');
        title.className = 'lang-group-title';
        title.textContent = group.title;
        list.appendChild(title);

        group.langs.forEach(l => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'lang-item';
          const left = document.createElement('span');
          left.textContent = l.label;
          const right = document.createElement('span');
          right.textContent = l.code === selected ? '✓' : (l.google === false ? 'manual' : '');
          right.style.opacity = l.code === selected ? '0.95' : (l.google === false ? '0.65' : '0');
          btn.appendChild(left);
          btn.appendChild(right);
          btn.addEventListener('click', function () {
            setLang(l.code);
            closeMenu();
            const panel = document.getElementById('langPanel');
            if (panel) panel.__bagdRendered = false;
          });
          list.appendChild(btn);
        });
      });
    }

    function openMenu() {
  const m = document.getElementById('langMenu');
  const panel = document.getElementById('langPanel');

  if (m) m.classList.add('open');

  if (panel && !panel.__bagdRendered) {
    renderList();
    panel.__bagdRendered = true;
  }
}

function closeMenu() {
  const m = document.getElementById('langMenu');
  const panel = document.getElementById('langPanel');

  if (m) m.classList.remove('open');
  if (panel) {
    panel.style.display = '';
  }
}

    function bindMenu() {
      const menu = document.getElementById('langMenu');
      const btn = document.getElementById('langBtn');
      const panel = document.getElementById('langPanel');
      if (!menu || !btn || !panel) return false;

      // Render options if not already rendered
      if (!panel.__bagdRendered) {
        renderList();
        panel.__bagdRendered = true;
      }

      // Bind once
      if (!btn.__bagdBound) {
        btn.__bagdBound = true;
        btn.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();
          if (menu.classList.contains('open')) closeMenu();
          else openMenu();
        }, { passive: false });
      }

      if (!document.__bagdLangOutsideBound) {
        document.__bagdLangOutsideBound = true;
        document.addEventListener('click', function (e) {
          if (!menu.contains(e.target) && !panel.contains(e.target)) closeMenu();
        }, { passive: true });
      }

      return true;
    }

    // Expose a global toggle for pages with unusual JS/CSS
    window.BAGD_toggleLangMenu = function (e) {
      const menu = document.getElementById('langMenu');
      if (!menu) return;
      if (e && e.preventDefault) e.preventDefault();
      if (e && e.stopPropagation) e.stopPropagation();
      if (menu.classList.contains('open')) closeMenu();
      else openMenu();
    };

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeMenu();
    });

    // Apply saved language immediately
    setLang(currentLang());
    // fallback if Google not applied
setTimeout(() => {
  const combo = document.querySelector('.goog-te-combo');
  if (!combo && typeof window.setLanguage === 'function') {
    window.setLanguage(currentLang());
  }
}, 2000);

    // Bind now and again after DOM ready (some pages inject late)
    bindMenu();
    document.addEventListener('DOMContentLoaded', function () { bindMenu(); });

    } catch (err) {
      // If anything goes wrong, don't break the page.
      console && console.warn && console.warn('Language menu init failed', err);
    }
  })();
</script>
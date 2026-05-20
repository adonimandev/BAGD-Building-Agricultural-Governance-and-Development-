<?php
// navbar.php - Integrated version with COMPLETE Google Translate UI hiding
// Combines both navigation files using the translation method from the first code
if (file_exists('config/session.php')) {
    require_once 'config/session.php';
    // $currentUser is already set in session.php
} else {
    $currentUser = null;
}
$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
/* ========= Navigation Styles - Integrated ========= */
.nav {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
  background: var(--surface);
  padding: 6px;
  border-radius: 50px;
  border: 1px solid var(--border);
  backdrop-filter: blur(10px);
  position: relative;
  overflow: visible;
}

.nav-link {
  padding: 8px 12px;
  border-radius: 30px;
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

/* ICON BUTTON */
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

/* ===== LANGUAGE MENU ===== */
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
  top: 45px;
  right: 0;
  width: 280px;
  max-height: 400px;
  overflow-y: auto;
  background: rgba(10, 26, 18, 0.97);
  backdrop-filter: blur(12px);
  border-radius: 16px;
  padding: 10px;
  border: 1px solid var(--border);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
  display: none;
  z-index: 9999;
}

.lang-menu.open .lang-panel {
  display: block;
}

.lang-item {
  padding: 10px 12px;
  width: 100%;
  border: none;
  background: transparent;
  color: white;
  text-align: left;
  cursor: pointer;
  border-radius: 8px;
  font-size: 0.9rem;
  transition: background 0.2s ease;
}

.lang-item:hover {
  background: rgba(255, 255, 255, 0.1);
}

/* ===== COMPLETE GOOGLE TRANSLATE UI HIDING ===== */
/* Hide the Google Translate element itself */
#google_translate_element {
  position: absolute;
  left: -9999px;
  top: -9999px;
  height: 1px;
  width: 1px;
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
}

/* Hide the Google Translate banner/bar */
.goog-te-banner-frame,
.goog-te-banner,
.goog-te-banner-frame.skiptranslate,
iframe.goog-te-banner-frame,
.goog-te-balloon-frame,
.goog-te-tooltip,
.goog-te-menu-frame,
.goog-te-menu2,
.goog-te-menu2-frame,
.goog-te-menu-value {
  display: none !important;
  visibility: hidden !important;
  opacity: 0 !important;
  height: 0 !important;
  min-height: 0 !important;
  max-height: 0 !important;
  width: 0 !important;
  overflow: hidden !important;
  position: absolute !important;
  top: -9999px !important;
  left: -9999px !important;
}

/* Remove the top body offset Google Translate adds */
body {
  top: 0 !important;
  position: relative !important;
}

/* Hide any Google Translate notification bars */
.goog-te-spinner,
.goog-te-spinner-pos,
.goog-te-spinner-animation,
.goog-te-check2,
.goog-te-checkbox,
.goog-te-balloon,
.goog-te-balloon-frame {
  display: none !important;
}

/* Hide the "Translate" notification that sometimes appears */
.skiptranslate,
.goog-te-gadget-simple,
.goog-te-gadget {
  display: none !important;
}

/* Remove any extra space at top of body */
body > .skiptranslate {
  display: none !important;
}

/* Responsive */
@media (max-width: 992px) {
  .header-inner {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }
  
  .nav {
    width: 100%;
    justify-content: flex-start;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }
  
  .nav::-webkit-scrollbar {
    display: none;
  }
}

@media (max-width: 768px) {
  .nav-link {
    padding: 6px 10px;
    font-size: 0.85rem;
  }
  
  .icon-btn, .lang-btn {
    width: 34px;
    height: 34px;
    font-size: 1rem;
  }
  
  .lang-panel {
    width: 260px;
    right: -10px;
  }
}

@media (max-width: 576px) {
  .nav-link {
    padding: 5px 8px;
    font-size: 0.8rem;
  }
  
  .icon-btn, .lang-btn {
    width: 32px;
    height: 32px;
  }
}
</style>

<header class="site-header">
<div class="container header-inner">

<a href="index.php" class="brand">
  <span class="brand-mark" aria-hidden="true">⚜</span>
  <span class="brand-text">BAGD</span>
</a>

<nav class="nav">
  <!-- Main navigation links -->
  <a href="index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">Home</a>
  <a href="buyer.php" class="nav-link <?php echo $current_page == 'buyer.php' ? 'active' : ''; ?>">Buyer</a>
  <a href="farmer.php" class="nav-link <?php echo $current_page == 'farmer.php' ? 'active' : ''; ?>">Farmer</a>
  <a href="hauler.php" class="nav-link <?php echo $current_page == 'hauler.php' ? 'active' : ''; ?>">Hauler</a>
  <a href="land_empower.php" class="nav-link land-empower <?php echo $current_page == 'land_empower.php' ? 'active' : ''; ?>">Land Empowerment</a>

  <?php if($currentUser && is_array($currentUser)): ?>
    <a href="profile.php" class="nav-link" style="background: var(--primary-light);">
      👤 <?php echo htmlspecialchars($currentUser['full_name'] ?? $currentUser['username'] ?? 'User'); ?>
    </a>
    <a href="logout.php" class="icon-btn" title="Logout">🚪</a>
  <?php else: ?>
    <a href="login.php" class="nav-link">Login</a>
    <a href="register.php" class="nav-link" style="background: var(--primary); color: white;">Register</a>
  <?php endif; ?>

  <!-- Theme Toggle -->
  <button id="themeToggle" class="icon-btn" aria-label="Toggle theme">🌙</button>

  <!-- Hidden Google Translate Element -->
  <div id="google_translate_element"></div>

  <!-- Language Menu (using method from first code) -->
  <div class="lang-menu" id="langMenu">
    <button class="lang-btn" id="langBtn" aria-label="Language">🌐</button>
    <div class="lang-panel">
      <button class="lang-item" data-lang="en">English</button>
      <button class="lang-item" data-lang="am">አማርኛ (Amharic)</button>
      <button class="lang-item" data-lang="om">Afaan Oromoo (Oromo)</button>
      <button class="lang-item" data-lang="ti">ትግርኛ (Tigrinya)</button>
      <button class="lang-item" data-lang="so">Soomaali (Somali)</button>
      <button class="lang-item" data-lang="aa">Qafar (Afar)</button>
      <button class="lang-item" data-lang="ar">العربية (Arabic)</button>
      <button class="lang-item" data-lang="fr">Français</button>
      <button class="lang-item" data-lang="es">Español</button>
    </div>
  </div>

  <!-- Cart -->
  <a href="cart.php" class="icon-btn" aria-label="Cart">🛒</a>
</nav>
</div>
</header>

<!-- Google Translate Script -->
<script src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

<script>
// ========== TRANSLATION SYSTEM (from first code - clean and reliable) ==========
function googleTranslateElementInit() {
  new google.translate.TranslateElement({
    pageLanguage: 'en',
    autoDisplay: false
  }, 'google_translate_element');
}

// Core translate function
function setLanguage(lang) {
  localStorage.setItem('bagd_lang', lang);
  
  let interval = setInterval(() => {
    let combo = document.querySelector(".goog-te-combo");
    if (combo) {
      combo.value = lang;
      combo.dispatchEvent(new Event("change"));
      clearInterval(interval);
    }
  }, 300);
}

// Get saved language
function getSavedLanguage() {
  return localStorage.getItem('bagd_lang') || 'en';
}

// ========== LANGUAGE MENU TOGGLE ==========
const langBtn = document.getElementById("langBtn");
const langMenu = document.getElementById("langMenu");

if (langBtn && langMenu) {
  langBtn.onclick = (e) => {
    e.stopPropagation();
    langMenu.classList.toggle("open");
  };

  // Close when clicking outside
  document.addEventListener("click", function(e) {
    if (langMenu && !langMenu.contains(e.target)) {
      langMenu.classList.remove("open");
    }
  });
}

// ========== LANGUAGE BUTTON HANDLERS ==========
// Set up language buttons after DOM loads
document.addEventListener('DOMContentLoaded', function() {
  // Apply saved language on page load
  const savedLang = getSavedLanguage();
  setLanguage(savedLang);
  
  // Attach click handlers to all language buttons
  const langItems = document.querySelectorAll('.lang-item');
  langItems.forEach(function(btn) {
    btn.addEventListener('click', function() {
      const langCode = this.getAttribute('data-lang');
      if (langCode) {
        setLanguage(langCode);
        // Close the menu after selection
        if (langMenu) langMenu.classList.remove('open');
      }
    });
  });
});

// ========== THEME TOGGLE ==========
const themeToggle = document.getElementById('themeToggle');
if (themeToggle) {
  // Check for saved theme preference or use system preference
  const savedTheme = localStorage.getItem('theme');
  if (savedTheme === 'dark') {
    document.body.classList.add('dark-theme');
    themeToggle.textContent = '☀️';
  } else if (savedTheme === 'light') {
    document.body.classList.remove('dark-theme');
    themeToggle.textContent = '🌙';
  } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
    document.body.classList.add('dark-theme');
    themeToggle.textContent = '☀️';
  }
  
  themeToggle.addEventListener('click', function() {
    document.body.classList.toggle('dark-theme');
    const isDark = document.body.classList.contains('dark-theme');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
    themeToggle.textContent = isDark ? '☀️' : '🌙';
  });
}

// ========== SIMPLE DARK THEME STYLES (if not already defined) ==========
// Add dark theme styles if not present in main CSS
(function addDarkThemeStyles() {
  if (!document.querySelector('#dark-theme-styles')) {
    const style = document.createElement('style');
    style.id = 'dark-theme-styles';
    style.textContent = `
      body.dark-theme {
        --bg: #0a1a12;
        --surface: #1a2e1f;
        --surface-hover: #2a3e2f;
        --fg: #e8f0e8;
        --border: #2a4a2f;
        --border-hover: #3a6a3f;
        --primary: #4caf50;
        --primary-dark: #388e3c;
        --primary-light: rgba(76, 175, 80, 0.2);
        --primary-glow: rgba(76, 175, 80, 0.3);
        --shadow-glow: 0 0 10px rgba(76, 175, 80, 0.2);
        --shadow-lg: 0 8px 32px rgba(0, 0, 0, 0.3);
      }
      body:not(.dark-theme) {
        --bg: #f5faf5;
        --surface: #ffffff;
        --surface-hover: #f0f4f0;
        --fg: #1a2e1f;
        --border: #d0e0d0;
        --border-hover: #b0d0b0;
        --primary: #2e7d32;
        --primary-dark: #1b5e20;
        --primary-light: rgba(46, 125, 50, 0.1);
        --primary-glow: rgba(46, 125, 50, 0.2);
        --shadow-glow: 0 0 10px rgba(46, 125, 50, 0.15);
        --shadow-lg: 0 8px 32px rgba(0, 0, 0, 0.1);
      }
      body {
        background: var(--bg);
        color: var(--fg);
        transition: background 0.3s ease, color 0.3s ease;
      }
      .site-header {
        background: var(--surface);
        border-bottom: 1px solid var(--border);
      }
    `;
    document.head.appendChild(style);
  }
})();

// Additional function to remove any Google Translate elements that appear after page load
function removeGoogleTranslateUI() {
  // Remove any Google Translate banners or frames that might appear
  const googleFrames = document.querySelectorAll('.goog-te-banner-frame, .goog-te-balloon-frame, .skiptranslate');
  googleFrames.forEach(frame => {
    if (frame) {
      frame.style.display = 'none';
      frame.style.visibility = 'hidden';
      frame.style.height = '0';
      frame.style.width = '0';
    }
  });
  
  // Remove any body padding that Google might have added
  document.body.style.top = '0';
  document.body.style.position = 'relative';
}

// Run removal periodically to catch dynamically added elements
setInterval(removeGoogleTranslateUI, 500);
</script>
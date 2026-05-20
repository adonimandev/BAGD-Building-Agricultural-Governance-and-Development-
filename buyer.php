  <?php
  // buyer.php
  require_once 'config/session.php';

  // Check if user is logged in and is a buyer
  if(!$user->isLoggedIn()) {
      header('Location: login.php');
      exit();
  }

  $currentUser = $user->getCurrentUser();
  if($currentUser['user_type'] != 'buyer') {
      header('Location: ' . $currentUser['user_type'] . '.php');
      exit();
  }
  ?>
  <!DOCTYPE html>
  <html lang="en">
  <head>
    <meta charset="utf-8" />
    <script src="public/bagd-lang-theme.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#0b1b13" />
    <title>BAGD — Buyer</title>
    
    <style>
      /* ========= Default (Dark Mode) ========= */
    /* ========= Default (Dark Mode) ========= */
  :root {
    /* Core colors - refined palette */
    --bg: #0a1a12;
    --bg-gradient: linear-gradient(135deg, #0b1b13 0%, #0f251a 100%);
    --fg: #ffffff;
    --surface: rgba(22, 41, 31, 0.8);
    --surface-hover: rgba(32, 56, 40, 0.95);
    --border: rgba(54, 211, 153, 0.15);
    --border-hover: rgba(54, 211, 153, 0.3);

    /* Brand colors */
    --primary: #36d399;
    --primary-dark: #2bb87f;
    --primary-glow: rgba(54, 211, 153, 0.3);
    --primary-light: rgba(54, 211, 153, 0.1);
    --btn-text: #ffffff;

    /* Interactive elements */
    --input-bg: rgba(30, 51, 39, 0.8);
    --input-text: #ffffff;
    --placeholder: rgba(255, 255, 255, 0.5);

    /* Accent colors */
    --accent-blue: #5dd6ff;
    --accent-purple: #b794f4;
    --accent-yellow: #ffd966;
    --accent-coral: #ff8a7a;

    /* Status colors */
    --success: #36d399;
    --warning: #ffb347;
    --error: #ff6b6b;

    /* Shadows */
    --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.2);
    --shadow-md: 0 8px 24px rgba(0, 0, 0, 0.25);
    --shadow-lg: 0 16px 32px rgba(0, 0, 0, 0.3);
    --shadow-glow: 0 0 20px var(--primary-glow);

    /* Typography */
    --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    
    /* Spacing */
    --space-xs: 4px;
    --space-sm: 8px;
    --space-md: 16px;
    --space-lg: 24px;
    --space-xl: 32px;
    --space-2xl: 48px;

    /* Animations */
    --transition-fast: 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    --transition-base: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    --transition-bounce: 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
  }

  /* ========= Light Mode ========= */
  [data-theme="light"] {
    --bg: #f8faf8;
    --bg-gradient: linear-gradient(135deg, #f5f9f5 0%, #f0f7f0 100%);
    --fg: #1a2e1f;
    --surface: rgba(255, 255, 255, 0.9);
    --surface-hover: #ffffff;
    --border: rgba(54, 211, 153, 0.2);
    --border-hover: rgba(54, 211, 153, 0.4);

    --primary: #2a9d8f;
    --primary-dark: #21867a;
    --primary-glow: rgba(42, 157, 143, 0.2);
    --primary-light: rgba(42, 157, 143, 0.1);
    --btn-text: #ffffff;

    --input-bg: #ffffff;
    --input-text: #1a2e1f;
    --placeholder: rgba(26, 46, 31, 0.5);

    --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.05);
    --shadow-md: 0 8px 24px rgba(0, 0, 0, 0.08);
    --shadow-lg: 0 16px 32px rgba(0, 0, 0, 0.1);
  }

  /* ========= Base Styles ========= */
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    transition: background-color 0.3s ease, 
                color 0.3s ease, 
                border-color 0.3s ease,
                box-shadow 0.3s ease,
                transform 0.3s ease;
  }

  body {
    font-family: var(--font-sans);
    background: var(--bg-gradient);
    color: var(--fg);
    line-height: 1.6;
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    top: 0px !important;
  }

  /* ========= Typography ========= */
  h1, h2, h3, h4, h5, h6 {
    font-weight: 600;
    line-height: 1.3;
    letter-spacing: -0.02em;
    margin-bottom: var(--space-md);
  }

  h1 {
    font-size: clamp(2.5rem, 5vw, 3.5rem);
    background: linear-gradient(135deg, var(--fg) 0%, var(--primary) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
  }

  h2 {
    font-size: clamp(1.8rem, 3vw, 2.2rem);
    position: relative;
    display: inline-block;
  }

  h2::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 60px;
    height: 4px;
    background: var(--primary);
    border-radius: 4px;
  }

  /* ========= Layout ========= */
  .container {
    width: min(1400px, 92%);
    margin: 0 auto;
    padding: 0 var(--space-md);
  }

  /* ========= Enhanced Header & Navbar ========= */
  .site-header {
    background: var(--surface);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid var(--border);
    padding: var(--space-sm) 0;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: var(--shadow-sm);
  }

  .header-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--space-lg);
    flex-wrap: wrap;
    width: min(1400px, 92%);
    margin: 0 auto;
    padding: 0 var(--space-md);
  }

  .brand {
    font-size: 1.5rem;
    font-weight: 700;
    text-decoration: none;
    color: var(--fg);
    display: flex;
    align-items: center;
    gap: var(--space-xs);
    position: relative;
    padding: var(--space-xs) var(--space-sm);
    border-radius: 12px;
    background: linear-gradient(135deg, var(--primary-light), transparent);
    transition: var(--transition-base);
  }

  .brand:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-glow);
  }

  .brand-mark {
    font-size: 2rem;
    filter: drop-shadow(0 0 10px var(--primary-glow));
    animation: float 3s ease-in-out infinite;
  }

  @keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-5px); }
  }

  /* ========= Enhanced Navigation ========= */
  .nav {
    display: flex;
    align-items: center;
    gap: var(--space-xs);
    flex-wrap: wrap;
    background: var(--surface);
    padding: var(--space-xs);
    border-radius: 50px;
    border: 1px solid var(--border);
    backdrop-filter: blur(10px);
  }

  .nav-link {
    padding: var(--space-sm) var(--space-lg);
    border-radius: 40px;
    font-weight: 500;
    font-size: 0.9rem;
    color: var(--fg);
    text-decoration: none;
    transition: var(--transition-base);
    position: relative;
    opacity: 0.8;
    display: flex;
    align-items: center;
    gap: var(--space-xs);
    background: transparent;
    border: none;
    cursor: pointer;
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

  /* ========= Icon Button ========= */
  .icon-btn {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: var(--surface);
    border: 1px solid var(--border);
    color: var(--fg);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: var(--transition-base);
    font-size: 1.1rem;
    padding: 0;
  }

  .icon-btn:hover {
    background: var(--surface-hover);
    border-color: var(--border-hover);
    transform: rotate(15deg) scale(1.1);
    box-shadow: var(--shadow-glow);
  }

  /* ========= Google Translate Styling ========= */
  #google_translate_element {
    margin: 0 var(--space-xs);
  }

  .goog-te-gadget {
    font-family: var(--font-sans) !important;
    color: var(--fg) !important;
    display: flex !important;
    align-items: center !important;
  }

  .goog-te-gadget-simple {
    background: var(--surface) !important;
    border: 1px solid var(--border) !important;
    border-radius: 30px !important;
    padding: 6px 12px !important;
    font-size: 0.9rem !important;
    line-height: 1.5 !important;
    transition: var(--transition-base) !important;
    display: flex !important;
    align-items: center !important;
    cursor: pointer !important;
  }

  .goog-te-gadget-simple:hover {
    border-color: var(--primary) !important;
    box-shadow: 0 0 15px var(--primary-glow) !important;
    transform: translateY(-2px) !important;
    background: var(--surface-hover) !important;
  }

  .goog-te-gadget-simple img {
    display: none !important;
  }

  .goog-te-gadget-simple span {
    color: var(--fg) !important;
  }

  .goog-te-menu-value {
    color: var(--fg) !important;
    text-decoration: none !important;
    display: flex !important;
    align-items: center !important;
    gap: 4px !important;
  }

  .goog-te-menu-value span {
    color: var(--primary) !important;
    margin-left: 4px !important;
  }

  .goog-te-menu-value:before {
    content: '🌐';
    margin-right: 6px;
    font-size: 1rem;
  }

  /* Hide the default Google Translate notifications and toolbar */
  .goog-te-banner-frame.skiptranslate {
    display: none !important;
  }

  .goog-te-gadget-icon {
    display: none !important;
  }

  /* Style the dropdown menu */
  .goog-te-menu-frame {
    box-shadow: var(--shadow-lg) !important;
    border-radius: 12px !important;
    overflow: hidden !important;
    border: 1px solid var(--border) !important;
  }

  .goog-te-menu2 {
    background: var(--surface) !important;
    border: none !important;
    border-radius: 12px !important;
    padding: 8px !important;
    max-height: 300px !important;
    overflow-y: auto !important;
  }

  .goog-te-menu2 table tr td {
    color: var(--fg) !important;
    background: transparent !important;
    padding: 8px 16px !important;
    border-radius: 6px !important;
    transition: var(--transition-base) !important;
    font-family: var(--font-sans) !important;
    font-size: 0.9rem !important;
    cursor: pointer !important;
  }

  .goog-te-menu2 table tr td:hover {
    background: var(--primary-light) !important;
    color: var(--primary) !important;
  }

  .goog-te-menu2 table tr td .text {
    color: var(--fg) !important;
  }

  .goog-te-menu2 table tr td:hover .text {
    color: var(--primary) !important;
  }

  .goog-te-menu2::-webkit-scrollbar {
    width: 6px;
  }

  .goog-te-menu2::-webkit-scrollbar-track {
    background: var(--surface);
    border-radius: 3px;
  }

  .goog-te-menu2::-webkit-scrollbar-thumb {
    background: var(--primary);
    border-radius: 3px;
  }

  /* ========= Buttons ========= */
  .btn {
    padding: var(--space-sm) var(--space-lg);
    border-radius: 40px;
    font-weight: 500;
    font-size: 0.95rem;
    cursor: pointer;
    transition: var(--transition-base);
    border: none;
    display: inline-flex;
    align-items: center;
    gap: var(--space-sm);
    text-decoration: none;
    position: relative;
    overflow: hidden;
    background: var(--primary);
    color: var(--btn-text);
  }

  .btn::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    transform: translate(-50%, -50%);
    transition: width 0.6s, height 0.6s;
  }

  .btn:hover::before {
    width: 300px;
    height: 300px;
  }

  .btn:hover {
    background: var(--primary-hover);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px var(--primary-glow);
  }

  .btn-secondary {
    background: var(--surface);
    border: 1px solid var(--border);
    color: var(--fg);
    backdrop-filter: blur(10px);
  }

  .btn-secondary:hover {
    background: var(--surface-hover);
    border-color: var(--border-hover);
  }

  .btn-outline {
    background: transparent;
    border: 2px solid var(--primary);
    color: var(--primary);
  }

  .btn-outline:hover {
    background: var(--primary);
    color: var(--btn-text);
  }

  /* ========= Glass Cards ========= */
  .glass {
    background: var(--surface);
    backdrop-filter: blur(12px);
    border: 1px solid var(--border);
    border-radius: 24px;
    padding: var(--space-xl);
    box-shadow: var(--shadow-md);
    transition: var(--transition-base);
    margin-bottom: var(--space-xl);
  }

  .glass:hover {
    box-shadow: var(--shadow-lg);
    border-color: var(--border-hover);
    transform: translateY(-2px);
  }

  /* ========= Hero Section ========= */
  .hero {
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: var(--space-2xl);
    align-items: center;
    padding: var(--space-2xl) 0;
  }

  .hero-text {
    animation: slideInLeft 0.8s ease-out;
  }

  @keyframes slideInLeft {
    from {
      opacity: 0;
      transform: translateX(-30px);
    }
    to {
      opacity: 1;
      transform: translateX(0);
    }
  }

  .hero-text p {
    font-size: 1.2rem;
    opacity: 0.9;
    margin-bottom: var(--space-xl);
    line-height: 1.8;
  }

  .hero-cta {
    display: flex;
    gap: var(--space-md);
    flex-wrap: wrap;
  }

  .hero-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: var(--space-lg);
    animation: slideInRight 0.8s ease-out;
  }

  @keyframes slideInRight {
    from {
      opacity: 0;
      transform: translateX(30px);
    }
    to {
      opacity: 1;
      transform: translateX(0);
    }
  }

  .stat {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: var(--space-xl) var(--space-md);
    text-align: center;
    transition: var(--transition-base);
    position: relative;
    overflow: hidden;
  }

  .stat::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, var(--primary), var(--accent-blue));
  }

  .stat:hover {
    transform: translateY(-5px) scale(1.02);
    box-shadow: var(--shadow-glow);
  }

  .stat-num {
    font-size: 2.5rem;
    font-weight: 700;
    background: linear-gradient(135deg, var(--fg), var(--primary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: var(--space-xs);
  }

  .stat-label {
    font-size: 0.95rem;
    opacity: 0.8;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  /* ========= Content Grid ========= */
  .content-grid {
    display: grid;
    grid-template-columns: 320px 1fr;
    gap: var(--space-xl);
    margin: var(--space-2xl) 0;
  }

  /* ========= Form Elements ========= */
  label {
    display: flex;
    flex-direction: column;
    gap: var(--space-xs);
    font-size: 0.9rem;
    font-weight: 500;
    color: var(--fg);
    margin-bottom: var(--space-md);
  }

  input, select, textarea {
    padding: var(--space-md);
    border-radius: 12px;
    border: 2px solid var(--border);
    background: var(--input-bg);
    color: var(--input-text);
    font-size: 0.95rem;
    transition: var(--transition-base);
    width: 100%;
    font-family: var(--font-sans);
  }

  input:hover, select:hover, textarea:hover {
    border-color: var(--border-hover);
  }

  input:focus, select:focus, textarea:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px var(--primary-glow);
    outline: none;
  }

  select {
    appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: right 1rem center;
    background-size: 1em;
  }

  /* ========= Cards ========= */
  .cards {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: var(--space-xl);
  }

  .card {
    border: 1px solid var(--border);
    border-radius: 20px;
    overflow: hidden;
    background: var(--surface);
    transition: var(--transition-bounce);
    position: relative;
  }

  .card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: var(--shadow-lg), var(--shadow-glow);
    border-color: var(--primary);
  }

  .card-body {
    padding: var(--space-lg);
  }

  .card-body h3 {
    font-size: 1.2rem;
    margin-bottom: var(--space-sm);
  }

  .price {
    font-weight: bold;
    color: var(--primary);
    margin-bottom: var(--space-md);
    font-size: 1.2rem;
  }

  .muted {
    opacity: 0.7;
    font-size: 0.9rem;
    margin: 0 0 var(--space-md) 0;
  }

  .actions {
    display: flex;
    gap: var(--space-sm);
    margin-top: var(--space-md);
  }

  /* ========= Tables ========= */
  .table {
    width: 100%;
    border-collapse: collapse;
  }

  .table th, .table td {
    padding: var(--space-md);
    text-align: left;
    border-bottom: 1px solid var(--border);
  }

  .table th {
    font-weight: 600;
    background: var(--input-bg);
  }

  /* ========= Tabs ========= */
  .tabs {
    display: flex;
    border-bottom: 1px solid var(--border);
    margin-bottom: var(--space-lg);
  }

  .tab {
    padding: var(--space-sm) var(--space-lg);
    background: none;
    border: none;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    color: var(--fg);
    font-weight: 500;
    font-size: 1rem;
  }

  .tab.active {
    border-bottom-color: var(--primary);
    color: var(--primary);
  }

  /* ========= Stars ========= */
  .stars {
    color: #ffc107;
    margin-bottom: var(--space-sm);
  }

  .star {
    font-size: 1.2rem;
    cursor: pointer;
  }

  /* ========= Chips ========= */
  .chip {
    display: inline-block;
    padding: var(--space-xs) var(--space-md);
    background: var(--input-bg);
    border-radius: 16px;
    margin-right: var(--space-xs);
    margin-bottom: var(--space-xs);
    font-size: 0.9rem;
  }

  /* ========= Modals ========= */
  .modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    padding: var(--space-lg);
  }

  .modal-card {
    background: var(--surface);
    border-radius: 24px;
    width: 100%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: var(--shadow-lg);
  }

  .modal-header {
    padding: var(--space-lg);
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .modal-body {
    padding: var(--space-lg);
  }

  .close-btn {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: var(--fg);
    opacity: 0.7;
    padding: var(--space-xs);
    border-radius: 50%;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .close-btn:hover {
    opacity: 1;
    background: rgba(255, 255, 255, 0.1);
  }

  /* ========= Cart Drawer ========= */
  .cart-drawer {
    position: fixed;
    top: 0;
    right: -400px;
    width: 380px;
    height: 100%;
    background: var(--surface);
    box-shadow: -4px 0 16px rgba(0, 0, 0, 0.1);
    transition: right 0.3s ease;
    z-index: 1001;
    display: flex;
    flex-direction: column;
    border-left: 1px solid var(--border);
  }

  .cart-drawer.open {
    right: 0;
  }

  .cart-header {
    padding: var(--space-lg);
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .cart-items {
    flex: 1;
    overflow-y: auto;
    padding: var(--space-lg);
  }

  .cart-item {
    display: flex;
    justify-content: space-between;
    padding: var(--space-md) 0;
    border-bottom: 1px solid var(--border);
  }

  .cart-footer {
    padding: var(--space-lg);
    border-top: 1px solid var(--border);
  }

  /* ========= Map Panel ========= */
  .map-panel {
    margin-bottom: var(--space-md);
  }

  .map-placeholder {
    height: 200px;
    background: linear-gradient(45deg, var(--primary) 0%, var(--primary-hover) 100%);
    border-radius: 12px;
    opacity: 0.7;
  }

  /* ========= Notification ========= */
  .notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: var(--space-md) var(--space-lg);
    border-radius: 12px;
    background: var(--surface);
    box-shadow: var(--shadow-lg);
    display: flex;
    align-items: center;
    gap: var(--space-sm);
    z-index: 1001;
    transform: translateX(100%);
    transition: transform 0.3s ease;
    border-left: 4px solid var(--primary);
    max-width: 400px;
  }

  .notification.show {
    transform: translateX(0);
  }

  .notification.success {
    border-left-color: var(--success);
  }

  .notification.error {
    border-left-color: var(--error);
  }

  .notification-icon {
    font-size: 1.5rem;
  }

  /* ========= Payment Breakdown ========= */
  .payment-breakdown {
    background: var(--input-bg);
    border-radius: 16px;
    padding: var(--space-lg);
    margin-bottom: var(--space-lg);
  }

  .payment-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: var(--space-sm);
    padding-bottom: var(--space-sm);
    border-bottom: 1px solid var(--border);
  }

  .payment-total {
    border-top: 2px solid var(--border);
    padding-top: var(--space-md);
    font-weight: bold;
    font-size: 1.2rem;
    margin-top: var(--space-sm);
  }

  /* ========= Loading State ========= */
  .loading {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 200px;
    font-size: 1.2rem;
    opacity: 0.7;
  }

  .loading::after {
    content: '';
    width: 30px;
    height: 30px;
    margin-left: var(--space-sm);
    border: 3px solid var(--border);
    border-top-color: var(--primary);
    border-radius: 50%;
    animation: spinner 1s linear infinite;
  }

  @keyframes spinner {
    to { transform: rotate(360deg); }
  }

  /* ========= Skip Link ========= */
  .skip-link {
    position: absolute;
    top: -40px;
    left: 0;
    background: var(--primary);
    color: var(--btn-text);
    padding: var(--space-sm) var(--space-md);
    z-index: 1000;
    transition: top 0.3s;
    border-radius: 0 0 8px 0;
  }

  .skip-link:focus {
    top: 0;
  }

  /* ========= Custom Scrollbar ========= */
  ::-webkit-scrollbar {
    width: 10px;
    height: 10px;
  }

  ::-webkit-scrollbar-track {
    background: var(--surface);
  }

  ::-webkit-scrollbar-thumb {
    background: var(--primary);
    border-radius: 5px;
    border: 2px solid var(--surface);
  }

  ::-webkit-scrollbar-thumb:hover {
    background: var(--primary-dark);
  }

  /* ========= Selection ========= */
  ::selection {
    background: var(--primary);
    color: var(--btn-text);
  }

  /* ========= Responsive Design ========= */
  @media (max-width: 1024px) {
    .hero {
      grid-template-columns: 1fr;
      text-align: center;
    }
    
    .hero-text h1 {
      text-align: center;
    }
    
    h2::after {
      left: 50%;
      transform: translateX(-50%);
    }
    
    .hero-cta {
      justify-content: center;
    }
    
    .content-grid {
      grid-template-columns: 1fr;
    }
  }

  @media (max-width: 768px) {
    .header-inner {
      flex-direction: column;
      align-items: stretch;
    }
    
    .nav {
      justify-content: center;
      flex-wrap: wrap;
      width: 100%;
    }
    
    .hero-stats {
      grid-template-columns: 1fr;
    }
    
    .cards {
      grid-template-columns: 1fr;
    }
    
    .cart-drawer {
      width: 100%;
      max-width: 380px;
    }
    
    #google_translate_element {
      margin: var(--space-xs) 0;
    }
  }

  @media (max-width: 480px) {
    .glass {
      padding: var(--space-lg);
    }
    
    .hero-cta {
      flex-direction: column;
    }
    
    .hero-cta .btn {
      width: 100%;
      justify-content: center;
    }
    
    .modal {
      padding: var(--space-sm);
    }
    
    .modal-card {
      border-radius: 16px;
    }
  }
    </style>
  </head>
  <body>
    <a class="skip-link" href="#main">Skip to content</a>

  <?php include 'navbar.php'; ?>
    <main id="main" class="container">
      <section class="hero">
        <div class="hero-text">
          <h1>Buyer dashboard</h1>
          <p class="muted">Browse, pay, track deliveries, and review farmers/haulers.</p>
          <div class="hero-cta">
            <a href="index.html" class="btn btn-outline">Back to Market</a>
            <button class="btn btn-primary" id="openCartHero">View Cart</button>
          </div>
        </div>

        <div class="hero-stats">
          <div class="stat">
            <div class="stat-num" id="cart-items-count">0</div>
            <div class="stat-label">Items in Cart</div>
          </div>
          <div class="stat">
            <div class="stat-num" id="cart-total-amount">ETB 0</div>
            <div class="stat-label">Cart Total</div>
          </div>
          <div class="stat">
            <div class="stat-num" id="orders-count">0</div>
            <div class="stat-label">Active Orders</div>
          </div>
        </div>
      </section>

      <section class="content-grid">
        <aside class="glass" style="padding:12px">
          <h2 style="margin:0 0 10px 0">Filters</h2>
          <form id="filterForm">
            <label><span>Crop</span>
              <select id="filterCrop">
                <option value="">All crops</option>
                <option value="Maize">Maize</option>
                <option value="Teff">Teff</option>
                <option value="Wheat">Wheat</option>
                <option value="Coffee">Coffee</option>
                <option value="Barley">Barley</option>
                <option value="Sorghum">Sorghum</option>
                <option value="Chickpea">Chickpea</option>
              </select>
            </label>
            <div style="height:12px"></div>
            <label><span>Region</span>
              <select id="filterRegion">
                <option value="">All regions</option>
                <option value="Addis Ababa">Addis Ababa</option>
                <option value="Oromia">Oromia</option>
                <option value="Amhara">Amhara</option>
                <option value="Tigray">Tigray</option>
                <option value="Sidama">Sidama</option>
                <option value="SNNPR">SNNPR</option>
              </select>
            </label>
            <div style="height:12px"></div>
            <label><span>Max price (ETB)</span><input type="number" id="filterPrice" placeholder="Max price" /></label>
            <div style="height:12px"></div>
            <button type="button" class="btn btn-primary" id="applyFilters">Apply</button>
            <button type="button" class="btn btn-secondary" id="resetFilters">Reset</button>
          </form>
        </aside>
        
        <section>
          <h2>Available Products</h2>
          <div class="cards" id="products-container">
            <div class="loading">Loading products...</div>
          </div>
        </section>
      </section>

      <section class="glass" style="padding:12px; margin-top:24px">
        <div class="tabs">
          <button class="tab active" data-tab="ordersPending">Pending</button>
          <button class="tab" data-tab="ordersTransit">In-transit</button>
          <button class="tab" data-tab="ordersDone">Delivered</button>
        </div>
        <div id="ordersPending">
          <h2 style="margin:0 0 10px 0">My Orders — Pending</h2>
          <table class="table">
            <thead><tr><th>Order</th><th>Farmer</th><th>Qty</th><th>Total</th><th>Action</th></tr></thead>
            <tbody id="pendingOrdersBody">
              <tr><td colspan="5" style="text-align:center">No pending orders</td></tr>
            </tbody>
          </table>
        </div>
        <div id="ordersTransit" style="display:none">
          <h2 style="margin:0 0 10px 0">My Orders — In-transit</h2>
          <table class="table">
            <thead><tr><th>Order</th><th>Hauler</th><th>ETA</th><th>Action</th></tr></thead>
            <tbody id="transitOrdersBody">
              <tr><td colspan="4" style="text-align:center">No orders in transit</td></tr>
            </tbody>
          </table>
        </div>
        <div id="ordersDone" style="display:none">
          <h2 style="margin:0 0 10px 0">My Orders — Delivered</h2>
          <table class="table">
            <thead><tr><th>Order</th><th>Farmer</th><th>Qty</th><th>Total</th><th>Review</th></tr></thead>
            <tbody id="deliveredOrdersBody">
              <tr><td colspan="5" style="text-align:center">No delivered orders</td></tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="glass" style="padding:12px; margin-top:24px">
        <h2 style="margin:0 0 10px 0">Saved farmers</h2>
        <div class="cards" id="savedFarmersContainer">
          <div class="card"><div class="card-body"><h3>Abebe Farm</h3><p class="muted">Oromia • Maize, Teff</p><div class="stars"><span class="star">★</span><span class="star">★</span><span class="star">★</span><span class="star">★</span><span class="star" style="opacity:.4">★</span></div></div></div>
          <div class="card"><div class="card-body"><h3>Selam Coffee</h3><p class="muted">Sidama • Coffee</p><div class="stars"><span class="star">★</span><span class="star">★</span><span class="star">★</span><span class="star">★</span><span class="star">★</span></div></div></div>
        </div>
      </section>

      <section class="glass" style="padding:12px; margin-top:24px">
        <h2 style="margin:0 0 10px 0">Leave a rating</h2>
        <form id="ratingForm">
          <div class="stars" id="ratingStars" aria-label="Select rating">
            <span class="star" data-v="1">★</span>
            <span class="star" data-v="2">★</span>
            <span class="star" data-v="3">★</span>
            <span class="star" data-v="4">★</span>
            <span class="star" data-v="5">★</span>
          </div>
          <div style="height:8px"></div>
          <label><span>Comment</span><input type="text" id="ratingComment" placeholder="Your feedback" /></label>
          <div style="height:10px"></div>
          <button class="btn btn-primary" type="button" id="ratingSubmit">Submit</button>
        </form>
      </section>
    </main>

    <!-- Checkout Modal with Split Payment -->
    <div class="modal" id="modalCheckout" aria-hidden="true">
      <div class="modal-card">
        <div class="modal-header">
          <strong>Checkout</strong>
          <button class="close-btn" data-close="modalCheckout">Close</button>
        </div>
        <div class="modal-body">
          <div class="payment-breakdown">
            <h3 style="margin-top: 0;">Payment Breakdown</h3>
            <div class="payment-row">
              <span>Products Total:</span>
              <span id="payment-products-total">ETB 0</span>
            </div>
            <div class="payment-row">
              <span>Delivery Fee:</span>
              <span id="payment-delivery-fee">ETB 150</span>
            </div>
            <div class="payment-row">
              <span>Tax (15%):</span>
              <span id="payment-tax">ETB 0</span>
            </div>
            <div class="payment-row payment-total">
              <span>Total Amount:</span>
              <span id="payment-total">ETB 0</span>
            </div>
          </div>

          <h3>Customer Information</h3>
          <label><span>Full Name *</span><input type="text" id="customer-name" placeholder="Your full name" required /></label>
          <div style="height:8px"></div>
          <label><span>Phone Number *</span><input type="tel" id="customer-phone" placeholder="Your phone number" required /></label>
          <div style="height:8px"></div>
          <label><span>Email Address</span><input type="email" id="customer-email" placeholder="Your email (optional)" /></label>
          
          <div style="height:16px"></div>
          
          <h3>Delivery Information</h3>
          <label><span>Delivery Address *</span><textarea id="delivery-address" placeholder="Your complete delivery address" rows="3" required></textarea></label>
          <div style="height:8px"></div>
          <label><span>Delivery Instructions</span><textarea id="delivery-instructions" placeholder="Any special delivery instructions" rows="2"></textarea></label>
          
          <div style="height:16px"></div>
          
          <h3>Payment Method</h3>
          <label><span>Payment Method *</span>
            <select id="payment-method">
              <option value="telebirr">Telebirr</option>
              <option value="bank">Bank Transfer</option>
              <option value="cash">Cash on Delivery</option>
            </select>
          </label>
          
          <div id="telebirr-details" style="display:none; margin-top:8px;">
            <label><span>Telebirr Phone Number *</span><input type="tel" id="telebirr-phone" placeholder="Your Telebirr number" /></label>
          </div>
          
          <div id="bank-details" style="display:none; margin-top:8px;">
            <label><span>Bank Name *</span><input type="text" id="bank-name" placeholder="Bank name" /></label>
            <div style="height:8px"></div>
            <label><span>Account Number *</span><input type="text" id="bank-account" placeholder="Account number" /></label>
          </div>
          
          <div style="height:16px"></div>
          <button class="btn btn-primary" id="confirmCheckout" style="width:100%;">Complete Payment</button>
        </div>
      </div>
    </div>

    <!-- Tracking Modal -->
    <div class="modal" id="modalTrack" aria-hidden="true">
      <div class="modal-card">
        <div class="modal-header">
          <strong>Track delivery</strong>
          <button class="close-btn" data-close="modalTrack">Close</button>
        </div>
        <div class="modal-body">
          <div id="trackSummary" class="glass" style="padding:12px; margin-bottom:12px;">
            <div class="muted">Loading tracking…</div>
          </div>
          <div class="glass" style="padding:12px;">
            <h3 style="margin:0 0 10px 0;">Timeline</h3>
            <div id="trackTimeline" style="display:flex; flex-direction:column; gap:10px;"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Offer Modal -->
    <div class="modal" id="modalOffer" aria-hidden="true">
      <div class="modal-card">
        <div class="modal-header">
          <strong>Make an offer</strong>
          <button class="close-btn" data-close="modalOffer">Close</button>
        </div>
        <div class="modal-body">
          <div id="offerProductInfo" class="chip">Product</div>
          <div style="height:8px"></div>
          <label><span>Quantity (kg)</span><input type="number" id="offerQty" min="1" placeholder="e.g. 20"></label>
          <div style="height:8px"></div>
          <label><span>Offer price per kg (ETB)</span><input type="number" id="offerPrice" min="1" placeholder="e.g. 32"></label>
          <div style="height:8px"></div>
          <label><span>Delivery date (optional)</span><input type="date" id="offerDate"></label>
          <div style="height:8px"></div>
          <label><span>Message (optional)</span><textarea id="offerMsg" rows="3" placeholder="Add a short note"></textarea></label>
          <div style="height:12px"></div>
          <button class="btn btn-primary" id="sendOfferBtn" style="width:100%;">Send offer</button>
        </div>
      </div>
    </div>

    <!-- Order Details Modal -->
    <div class="modal" id="modalOrderDetails" aria-hidden="true">
      <div class="modal-card">
        <div class="modal-header"><strong>Order details</strong><button class="close-btn" data-close="modalOrderDetails">Close</button></div>
        <div class="modal-body">
          <div class="chip">Farmer: Abebe Farm</div>
          <div class="chip">Qty: 20 kg</div>
          <div class="chip">Price: ETB 480</div>
        </div>
      </div>
    </div>

    <!-- Review Modal -->
    <div class="modal" id="modalReview" aria-hidden="true">
      <div class="modal-card">
        <div class="modal-header"><strong>Leave a review</strong><button class="close-btn" data-close="modalReview">Close</button></div>
        <div class="modal-body">
          <div class="stars" id="reviewStars"><span class="star" data-v="1">★</span><span class="star" data-v="2">★</span><span class="star" data-v="3">★</span><span class="star" data-v="4">★</span><span class="star" data-v="5">★</span></div>
          <div style="height:8px"></div>
          <label><span>Comment</span><input type="text" id="reviewComment" placeholder="Your feedback"/></label>
          <div style="height:12px"></div>
          <button class="btn btn-primary" id="reviewSubmit">Submit</button>
        </div>
      </div>
    </div>

    <!-- Mini Cart Drawer -->
    <aside class="cart-drawer" id="cart">
      <div class="cart-header"><strong>Cart</strong><button class="close-btn" id="closeCart">Close</button></div>
      <div class="cart-items" id="cartItems">
        <div class="cart-item"><span>Your cart is empty</span></div>
      </div>
      <div class="cart-footer">
        <div style="display:flex;align-items:center;justify-content:space-between"><span>Subtotal</span><strong id="cartSubtotal">ETB 0</strong></div>
        <div style="display:flex;align-items:center;justify-content:space-between"><span>Delivery</span><strong>ETB 150</strong></div>
        <div style="display:flex;align-items:center;justify-content:space-between"><span>Tax</span><strong id="cartTax">ETB 0</strong></div>
        <div style="display:flex;align-items:center;justify-content:space-between; margin-top:8px; border-top:1px solid var(--border); padding-top:8px;">
          <span>Total</span><strong id="cartTotal">ETB 0</strong>
        </div>
        <div style="height:8px"></div>
        <button class="btn btn-primary" id="checkoutBtn" style="width:100%;">Proceed to Checkout</button>
      </div>
    </aside>

    <!-- Notification -->
    <div class="notification" id="notification">
      <span class="notification-icon" id="notificationIcon">ℹ️</span>
      <span id="notificationMessage">Notification message</span>
    </div>

    <script>
      // Global variables
      let allProducts = [];
      let cartItems = JSON.parse(localStorage.getItem('bagd_cart')) || [];

      // Translations are handled globally in `public/bagd-lang-theme.js`

      // DOM Content Loaded
      document.addEventListener('DOMContentLoaded', function() {
        // Load products
        loadProducts();
        
        // Update cart count
        updateCartCount();
        
        // Setup event listeners
        setupEventListeners();
        
        // Load orders
        loadOrders();
      });

      // Function to load products
      function loadProducts() {
        fetch('get_products.php')
          .then(response => response.json())
          .then(data => {
            const container = document.getElementById('products-container');
            
            if (data.success && data.products.length > 0) {
              allProducts = data.products;
              displayProducts(allProducts);
            } else {
              container.innerHTML = '<div class="glass" style="padding:20px; text-align:center;">No products available at the moment.</div>';
            }
          })
          .catch(error => {
            console.error('Error loading products:', error);
            document.getElementById('products-container').innerHTML = 
              '<div class="glass" style="padding:20px; text-align:center; color: #dc3545;">Error loading products. Please try again later.</div>';
          });
      }

      // Function to display products
      function displayProducts(products) {
        const container = document.getElementById('products-container');
        container.innerHTML = '';
        
        products.forEach(product => {
          const card = createProductCard(product);
          container.appendChild(card);
        });
      }

      // Function to create product card
      function createProductCard(product) {
        const article = document.createElement('article');
        article.className = 'card';
        
        // Generate gradient background based on crop type
        const gradient = getGradientForCrop(product.crop);
        
        article.innerHTML = `
          <div style="height:160px; background: ${gradient};"></div>
          <div class="card-body">
            <h3>${product.crop} (${product.variety})</h3>
            <p class="muted">${product.storage_location} • ${product.weight} kg available</p>
            <div class="price">ETB ${product.price} / kg</div>
            <div class="actions">
              <button class="btn btn-secondary" onclick="viewProduct(${product.id})">View</button>
              <button class="btn btn-primary" onclick="addToCart(${product.id})">Add to cart</button>
            </div>
          </div>
        `;
        
        return article;
      }

      // Function to get gradient for crop
      function getGradientForCrop(crop) {
        const gradients = {
          'Maize': 'linear-gradient(45deg, #4caf50, #8bc34a)',
          'Teff': 'linear-gradient(45deg, #795548, #9e9e9e)',
          'Wheat': 'linear-gradient(45deg, #ffd54f, #fff176)',
          'Coffee': 'linear-gradient(45deg, #6d4c41, #a1887f)',
          'Barley': 'linear-gradient(45deg, #d7ccc8, #bcaaa4)',
          'Sorghum': 'linear-gradient(45deg, #8d6e63, #bdbdbd)',
          'Chickpea': 'linear-gradient(45deg, #ffb74d, #ffcc80)'
        };
        
        return gradients[crop] || 'linear-gradient(45deg, #36d399, #28a07f)';
      }

      // Function to view product is overridden later (offers modal)

      // Function to add product to cart
      // Replace your existing addToCart function with this:
function addToCart(productId) {
    const product = allProducts.find(p => p.id == productId);
    
    if (!product) {
        showNotification('Product not found', 'error');
        return;
    }
    
    // Show loading state
    const addToCartBtn = event.target;
    const originalText = addToCartBtn.textContent;
    addToCartBtn.textContent = 'Adding...';
    addToCartBtn.disabled = true;
    
    fetch('add_to_cart.php', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            product_id: productId,
            quantity: 1
        })
    })
    .then(async response => {
        const text = await response.text();
        try {
            return JSON.parse(text);
        } catch (e) {
            console.error('Invalid JSON response:', text);
            throw new Error('Server returned invalid response');
        }
    })
    .then(data => {
        if (data.success) {
            showNotification(`${data.product || product.crop} added to cart!`, 'success');
            // Update cart count in navbar
            const cartCountElements = document.querySelectorAll('#cart-count');
            cartCountElements.forEach(el => {
                if (el) el.textContent = data.cart_count || 
                    (parseInt(el.textContent || '0') + 1);
            });
            // Refresh cart data
            updateCartCount();
        } else {
            showNotification(data.message || 'Failed to add to cart', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Network error. Please try again.', 'error');
    })
    .finally(() => {
        // Restore button state
        addToCartBtn.textContent = originalText;
        addToCartBtn.disabled = false;
    });
}

// Update the updateCartCount function
function updateCartCount() {
    fetch('get_cart.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update cart count in navbar
                const cartCountElements = document.querySelectorAll('#cart-count');
                cartCountElements.forEach(el => {
                    if (el) el.textContent = data.count || 0;
                });
                
                // Update hero stats
                const itemsCountEl = document.getElementById('cart-items-count');
                if (itemsCountEl) itemsCountEl.textContent = data.count || 0;
                
                const totalAmountEl = document.getElementById('cart-total-amount');
                if (totalAmountEl) totalAmountEl.textContent = `ETB ${(data.grand_total || 0).toFixed(2)}`;
                
                // Update cart drawer if open
                if (document.getElementById('cart').classList.contains('open')) {
                    updateCartDrawer(data);
                }
            }
        })
        .catch(error => console.error('Error updating cart count:', error));
}

      // Function to update cart count
      function updateCartCount() {
        const totalItems = cartItems.reduce((total, item) => total + item.quantity, 0);
        document.getElementById('cart-count').textContent = totalItems;
        document.getElementById('cart-items-count').textContent = totalItems;
        
        // Update cart total amount
        const subtotal = cartItems.reduce((total, item) => total + (item.price * item.quantity), 0);
        const tax = subtotal * 0.15;
        const deliveryFee = 150;
        const total = subtotal + tax + deliveryFee;
        
        document.getElementById('cart-total-amount').textContent = `ETB ${total.toFixed(2)}`;
      }

      // Function to update cart drawer
      function updateCartDrawer() {
        const cartItemsContainer = document.getElementById('cartItems');
        const cartSubtotalElement = document.getElementById('cartSubtotal');
        const cartTaxElement = document.getElementById('cartTax');
        const cartTotalElement = document.getElementById('cartTotal');
        
        if (cartItems.length === 0) {
          cartItemsContainer.innerHTML = '<div class="cart-item"><span>Your cart is empty</span></div>';
          cartSubtotalElement.textContent = 'ETB 0';
          cartTaxElement.textContent = 'ETB 0';
          cartTotalElement.textContent = 'ETB 0';
          return;
        }
        
        let cartHTML = '';
        let subtotal = 0;
        
        cartItems.forEach(item => {
          const itemTotal = item.price * item.quantity;
          subtotal += itemTotal;
          cartHTML += `
            <div class="cart-item">
              <span>${item.crop} (${item.quantity} kg)</span>
              <strong>ETB ${itemTotal.toFixed(2)}</strong>
            </div>
          `;
        });
        
        const tax = subtotal * 0.15;
        const deliveryFee = 150;
        const total = subtotal + tax + deliveryFee;
        
        cartItemsContainer.innerHTML = cartHTML;
        cartSubtotalElement.textContent = `ETB ${subtotal.toFixed(2)}`;
        cartTaxElement.textContent = `ETB ${tax.toFixed(2)}`;
        cartTotalElement.textContent = `ETB ${total.toFixed(2)}`;
        
        // Update payment breakdown in checkout modal
        document.getElementById('payment-products-total').textContent = `ETB ${subtotal.toFixed(2)}`;
        document.getElementById('payment-tax').textContent = `ETB ${tax.toFixed(2)}`;
        document.getElementById('payment-total').textContent = `ETB ${total.toFixed(2)}`;
      }

      // Function to show notification
      function showNotification(message, type = 'info') {
        const notification = document.getElementById('notification');
        const icon = document.getElementById('notificationIcon');
        const messageEl = document.getElementById('notificationMessage');
        
        messageEl.textContent = message;
        notification.className = 'notification ' + type;
        
        notification.classList.add('show');
        
        setTimeout(() => {
          notification.classList.remove('show');
        }, 3000);
      }

      // Function to load orders
    // Function to load orders from database
  function loadOrders() {
      fetch('get_buyer_orders.php')
          .then(response => response.json())
          .then(data => {
              if (data.success) {
                  // Update orders count
                  const totalOrders = data.pending.length + data.transit.length;
                  document.getElementById('orders-count').textContent = totalOrders;
                  
                  // Render pending orders
                  const pendingBody = document.getElementById('pendingOrdersBody');
                  if (data.pending.length === 0) {
                      pendingBody.innerHTML = '<tr><td colspan="5" style="text-align:center">No pending orders</td></tr>';
                  } else {
                      pendingBody.innerHTML = data.pending.map(order => `
                          <tr>
                              <td>${order.order_number}</td>
                              <td>${order.farmer_name}</td>
                              <td>${order.quantity} kg</td>
                              <td>ETB ${order.total_amount.toFixed(2)}</td>
                              <td>
                                  <button class="btn btn-secondary" onclick="trackOrder(${order.id})">Track</button>
                              </td>
                          </tr>
                      `).join('');
                  }
                  
                  // Render transit orders
                  const transitBody = document.getElementById('transitOrdersBody');
                  if (data.transit.length === 0) {
                      transitBody.innerHTML = '<tr><td colspan="4" style="text-align:center">No orders in transit</td></tr>';
                  } else {
                      transitBody.innerHTML = data.transit.map(order => `
                          <tr>
                              <td>${order.order_number}</td>
                              <td>${order.hauler_name || '—'}</td>
                              <td>${order.tracking_label || (order.hauler_name ? 'In progress' : 'Pending hauler')}</td>
                              <td>
                                  <button class="btn btn-primary" onclick="trackDelivery(${order.id})">Track</button>
                              </td>
                          </tr>
                      `).join('');
                  }
                  
                  // Render delivered orders
                  const deliveredBody = document.getElementById('deliveredOrdersBody');
                  if (data.delivered.length === 0) {
                      deliveredBody.innerHTML = '<tr><td colspan="5" style="text-align:center">No delivered orders</td></tr>';
                  } else {
                      deliveredBody.innerHTML = data.delivered.map(order => `
                          <tr>
                              <td>${order.order_number}</td>
                              <td>${order.farmer_name}</td>
                              <td>${order.quantity} kg</td>
                              <td>ETB ${order.total_amount.toFixed(2)}</td>
                              <td>
                                  ${order.rating ? 
                                      `<span class="stars">${'★'.repeat(order.rating)}${'☆'.repeat(5-order.rating)}</span>` :
                                      `<button class="btn btn-secondary" onclick="openReview(${order.id})">Rate</button>`
                                  }
                              </td>
                          </tr>
                      `).join('');
                  }
              }
          })
          .catch(error => {
              console.error('Error loading orders:', error);
          });
  }

  // Function to track delivery
  function trackDelivery(orderId) {
      // In a real app, this would show tracking details
      document.getElementById('modalTrack').style.display = 'flex';
  }

  // Function to open review modal
  function openReview(orderId) {
      document.getElementById('modalReview').style.display = 'flex';
      document.getElementById('reviewSubmit').onclick = function() {
          submitReview(orderId);
      };
  }

  // Function to submit review
  function submitReview(orderId) {
      const rating = document.querySelector('#reviewStars .star.active')?.dataset.v || 5;
      const comment = document.getElementById('reviewComment').value;
      
      fetch('submit_review.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
              order_id: orderId,
              rating: rating,
              comment: comment
          })
      })
      .then(response => response.json())
      .then(data => {
          if (data.success) {
              showNotification('Review submitted successfully!', 'success');
              document.getElementById('modalReview').style.display = 'none';
              loadOrders();
          } else {
              showNotification('Error submitting review', 'error');
          }
      })
      .catch(error => {
          console.error('Error:', error);
          showNotification('Network error', 'error');
      });
  }

  // Load saved farmers
  function loadSavedFarmers() {
      fetch('get_saved_farmers.php')
          .then(response => response.json())
          .then(data => {
              if (data.success && data.farmers.length > 0) {
                  const container = document.getElementById('savedFarmersContainer');
                  container.innerHTML = data.farmers.map(farmer => `
                      <div class="card">
                          <div class="card-body">
                              <h3>${farmer.full_name}</h3>
                              <p class="muted">${farmer.location || 'Location not set'} • ${farmer.active_products} products</p>
                              <div class="stars">
                                  ${'★'.repeat(Math.floor(farmer.rating))}${'☆'.repeat(5-Math.floor(farmer.rating))}
                              </div>
                          </div>
                      </div>
                  `).join('');
              }
          })
          .catch(error => console.error('Error loading saved farmers:', error));
  }

  // Update the addToCart function to use database
  function addToCart(productId) {
      const product = allProducts.find(p => p.id == productId);
      
      fetch('add_to_cart.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
              product_id: productId,
              quantity: 1
          })
      })
      .then(response => response.json())
      .then(data => {
          if (data.success) {
              showNotification(`${product.crop} added to cart!`, 'success');
              updateCartCount();
          } else {
              showNotification(data.message, 'error');
          }
      })
      .catch(error => {
          console.error('Error:', error);
          showNotification('Network error', 'error');
      });
  }

  // Update cart count
  function updateCartCount() {
      fetch('get_cart.php')
          .then(response => response.json())
          .then(data => {
              if (data.success) {
                  document.getElementById('cart-count').textContent = data.items.length;
                  document.getElementById('cart-items-count').textContent = data.items.length;
                  document.getElementById('cart-total-amount').textContent = `ETB ${data.grand_total.toFixed(2)}`;
              }
          })
          .catch(error => console.error('Error:', error));
  }

      // Function to setup event listeners
      function setupEventListeners() {
        // Tab switching
        document.querySelectorAll('.tab').forEach(tab => {
          tab.addEventListener('click', function() {
            // Remove active class from all tabs
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            
            // Hide all content
            document.getElementById('ordersPending').style.display = 'none';
            document.getElementById('ordersTransit').style.display = 'none';
            document.getElementById('ordersDone').style.display = 'none';
            
            // Show selected content
            const tabId = this.getAttribute('data-tab');
            document.getElementById(tabId).style.display = 'block';
          });
        });
        
        // Cart drawer
        document.getElementById('openCart').addEventListener('click', function() {
          updateCartDrawer();
          document.getElementById('cart').classList.add('open');
        });
        
        document.getElementById('openCartHero').addEventListener('click', function() {
          updateCartDrawer();
          document.getElementById('cart').classList.add('open');
        });
        
        document.getElementById('closeCart').addEventListener('click', function() {
          document.getElementById('cart').classList.remove('open');
        });
        
        // Apply filters
        document.getElementById('applyFilters').addEventListener('click', function() {
          const cropValue = document.getElementById('filterCrop').value;
          const regionValue = document.getElementById('filterRegion').value;
          const priceValue = document.getElementById('filterPrice').value ? parseFloat(document.getElementById('filterPrice').value) : null;
          
          const filteredProducts = allProducts.filter(product => {
            if (cropValue && product.crop !== cropValue) return false;
            if (regionValue && product.storage_location !== regionValue) return false;
            if (priceValue && product.price > priceValue) return false;
            return true;
          });
          
          displayProducts(filteredProducts);
        });
        
        // Reset filters
        document.getElementById('resetFilters').addEventListener('click', function() {
          document.getElementById('filterCrop').value = '';
          document.getElementById('filterRegion').value = '';
          document.getElementById('filterPrice').value = '';
          displayProducts(allProducts);
        });
        
        // Modal close buttons
        document.querySelectorAll('[data-close]').forEach(button => {
          button.addEventListener('click', function() {
            const modalId = this.getAttribute('data-close');
            document.getElementById(modalId).style.display = 'none';
          });
        });
        
        // Checkout button
        document.getElementById('checkoutBtn').addEventListener('click', function() {
          if (cartItems.length === 0) {
            showNotification('Your cart is empty', 'error');
            return;
          }
          document.getElementById('modalCheckout').style.display = 'flex';
        });
        
        // Payment method change
      document.getElementById('payment-method').addEventListener('change', function() {
      const method = this.value;
      const telebirrDetails = document.getElementById('telebirr-details');
      const bankDetails = document.getElementById('bank-details');

      telebirrDetails.style.display = method === 'telebirr' ? 'block' : 'none';
      bankDetails.style.display = method === 'bank' ? 'block' : 'none';
  });

        
        // Confirm checkout
    document.getElementById('confirmCheckout').addEventListener('click', function() {
      // Collect all inputs, no validation
      const customerName = document.getElementById('customer-name').value;
      const customerPhone = document.getElementById('customer-phone').value;
      const customerEmail = document.getElementById('customer-email').value;
      const deliveryAddress = document.getElementById('delivery-address').value;
      const deliveryInstructions = document.getElementById('delivery-instructions').value;
      const paymentMethod = document.getElementById('payment-method').value;
      
      const telebirrPhone = document.getElementById('telebirr-phone').value;
      const bankName = document.getElementById('bank-name').value;
      const bankAccount = document.getElementById('bank-account').value;

      // Prepare payment data
      const paymentData = {
          customer_name: customerName,
          customer_phone: customerPhone,
          customer_email: customerEmail,
          delivery_address: deliveryAddress,
          delivery_instructions: deliveryInstructions,
          payment_method: paymentMethod,
          products_total: cartItems.reduce((total, item) => total + item.price * item.quantity, 0),
          delivery_fee: 150,
          tax: cartItems.reduce((total, item) => total + item.price * item.quantity, 0) * 0.15,
          total_amount: cartItems.reduce((total, item) => total + item.price * item.quantity, 0) * 1.15 + 150,
          cart_items: cartItems,
          telebirr_phone: telebirrPhone,
          bank_name: bankName,
          bank_account: bankAccount
      };

      // Send directly to server
      fetch('process_payment.php', {
          method: 'POST',
          headers: {
              'Content-Type': 'application/json',
          },
          body: JSON.stringify(paymentData)
      })
      .then(response => response.json())
      .then(data => {
          showNotification(data.message || 'Payment processed!', data.success ? 'success' : 'info');

          // Clear cart
          cartItems = [];
          localStorage.removeItem('bagd_cart');
          updateCartCount();
          updateCartDrawer();

          // Close modal
          document.getElementById('modalCheckout').style.display = 'none';
          document.getElementById('cart').classList.remove('open');

          // Reload orders
          loadOrders();
      })
      .catch(error => {
          console.error('Error:', error);
          showNotification('Network error. Payment may not be saved.', 'error');
      });
  });
      }

      // Function to process payment
      // Function to process payment
  function processPayment() {
      // Calculate amounts
      const subtotal = cartItems.reduce((total, item) => total + (item.price * item.quantity), 0);
      const tax = subtotal * 0.15;
      const deliveryFee = 150;
      const total = subtotal + tax + deliveryFee;
      
      // Get customer info
      const customerName = document.getElementById('customer-name').value;
      const customerPhone = document.getElementById('customer-phone').value;
      const customerEmail = document.getElementById('customer-email').value;
      const deliveryAddress = document.getElementById('delivery-address').value;
      const deliveryInstructions = document.getElementById('delivery-instructions').value;
      const paymentMethod = document.getElementById('payment-method').value;
      
      // Prepare payment data
      const paymentData = {
          customer_name: customerName,
          customer_phone: customerPhone,
          customer_email: customerEmail,
          delivery_address: deliveryAddress,
          delivery_instructions: deliveryInstructions,
          payment_method: paymentMethod,
          products_total: subtotal,
          delivery_fee: deliveryFee,
          tax: tax,
          total_amount: total,
          cart_items: cartItems,
          // Additional payment method details
          telebirr_phone: paymentMethod === 'telebirr' ? document.getElementById('telebirr-phone').value : null,
          bank_name: paymentMethod === 'bank' ? document.getElementById('bank-name').value : null,
          bank_account: paymentMethod === 'bank' ? document.getElementById('bank-account').value : null
      };
      
      // Show processing notification
      showNotification('Processing payment...', 'info');
      
      // Send payment data to server
      fetch('save_order.php', {
          method: 'POST',
          headers: {
              'Content-Type': 'application/json',
          },
          body: JSON.stringify(paymentData)
      })
      .then(async response => {
        const text = await response.text();
        try {
          const data = JSON.parse(text);
          if (data.success) {
            alert('Order placed successfully!');
            localStorage.removeItem('bagd_cart');
            window.location.href = 'index.html';
          } else {
            alert('Error saving order: ' + (data.message || 'Unknown error'));
          }
        } catch (err) {
          console.error('Invalid JSON from backend:', text);
          alert('Server error: ' + text);
        }
      })
      .catch(err => {
        console.error(err);
        alert('Something went wrong while placing your order.');
      });
  }

      // Modal functions
      function openCheckout() {
        document.getElementById('modalCheckout').style.display = 'flex';
      }
      
      // openTrack(orderId) is defined later (timeline)
      
      function openReview() {
        document.getElementById('modalReview').style.display = 'flex';
      }

      // Offer state
      let activeOfferProductId = null;
      function openOffer(productId) {
        const p = allProducts.find(x => String(x.id) === String(productId));
        activeOfferProductId = productId;
        const chip = document.getElementById('offerProductInfo');
        if (chip) chip.textContent = p ? `${p.crop} (${p.variety}) • ${p.storage_location}` : `Product #${productId}`;
        // prefill from product
        if (p) {
          const priceEl = document.getElementById('offerPrice');
          if (priceEl && (!priceEl.value || Number(priceEl.value) <= 0)) priceEl.value = p.price;
        }
        document.getElementById('modalOffer').style.display = 'flex';
      }

      const sendOfferBtn = document.getElementById('sendOfferBtn');
      if (sendOfferBtn) {
        sendOfferBtn.addEventListener('click', function () {
          const qty = Number(document.getElementById('offerQty').value || 0);
          const price = Number(document.getElementById('offerPrice').value || 0);
          const dd = document.getElementById('offerDate').value || '';
          const msg = (document.getElementById('offerMsg').value || '').trim();
          if (!activeOfferProductId || qty <= 0 || price <= 0) {
            showNotification('Enter quantity and offer price', 'error');
            return;
          }
          sendOfferBtn.disabled = true;
          sendOfferBtn.textContent = 'Sending…';
          fetch('offers/create_offer.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: activeOfferProductId, quantity: qty, offer_price: price, delivery_date: dd, message: msg })
          })
            .then(r => r.json())
            .then(d => {
              showNotification(d.success ? 'Offer sent!' : (d.message || 'Offer failed'), d.success ? 'success' : 'error');
              if (d.success) {
                document.getElementById('modalOffer').style.display = 'none';
                document.getElementById('offerQty').value = '';
                document.getElementById('offerMsg').value = '';
              }
            })
            .catch(() => showNotification('Network error', 'error'))
            .finally(() => {
              sendOfferBtn.disabled = false;
              sendOfferBtn.textContent = 'Send offer';
            });
        });
      }

      // Override viewProduct to open offer modal (still keeps "View" semantics in UI)
      function viewProduct(productId) {
        openOffer(productId);
      }

      // Tracking: openTrack(orderId)
      function openTrack(orderId) {
        document.getElementById('modalTrack').style.display = 'flex';
        const summary = document.getElementById('trackSummary');
        const tl = document.getElementById('trackTimeline');
        if (summary) summary.innerHTML = '<div class="muted">Loading tracking…</div>';
        if (tl) tl.innerHTML = '';
        fetch('orders/timeline.php?order_id=' + encodeURIComponent(String(orderId)))
          .then(r => r.json())
          .then(d => {
            if (!d.success) throw new Error(d.message || 'Failed');
            const o = d.order || {};
            const del = d.delivery || null;
            if (summary) {
              const chips = [];
              chips.push(`<div class="chip">Order: ${o.order_number || ('#' + o.id)}</div>`);
              chips.push(`<div class="chip">Status: ${(o.status || '').toString().replaceAll('_',' ')}</div>`);
              if (del && del.status) chips.push(`<div class="chip">Delivery: ${String(del.status).replaceAll('_',' ')}</div>`);
              if (del && del.hauler_id) chips.push(`<div class="chip">Hauler ID: ${del.hauler_id}</div>`);
              summary.innerHTML = chips.join(' ');
            }
            const events = d.events || [];
            if (tl) {
              if (!events.length) {
                tl.innerHTML = '<div class="muted">No timeline events yet.</div>';
              } else {
                tl.innerHTML = events.map(ev => {
                  const t = (ev.created_at || '').toString().replace('T',' ').slice(0,19);
                  const label = (ev.event_type || '').toString().replaceAll('_',' ');
                  const msg = ev.message ? String(ev.message) : '';
                  return `<div class="glass" style="padding:10px;">
                    <div style="display:flex; justify-content:space-between; gap:10px;">
                      <strong style="font-size:0.95rem;">${label}</strong>
                      <span class="muted" style="font-size:0.82rem;">${t}</span>
                    </div>
                    ${msg ? `<div class="muted" style="margin-top:6px;">${msg}</div>` : ''}
                  </div>`;
                }).join('');
              }
            }
          })
          .catch(err => {
            if (summary) summary.innerHTML = `<div style="color: var(--error);">Tracking error: ${err.message || err}</div>`;
          });
      }

    </script>
  </body>
  </html>
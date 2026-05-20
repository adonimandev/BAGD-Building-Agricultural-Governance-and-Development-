<?php
// cart.php
    require_once 'config/session.php';

if(!$user->isLoggedIn()) {
    header('Location: login.php');
    exit();
}
// Cart can be public - no authentication required
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <script src="public/bagd-lang-theme.js"></script>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="theme-color" content="#0b1b13" />
  <title>BAGD — Shopping Cart</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet" />

  <!-- Chapa Payment JavaScript (for production) -->
  <script src="https://checkout.chapa.co/embed/v2/assets/js/chapa.js"></script>

  <style>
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
      --font-ethiopic: 'Noto Sans Ethiopic', 'Inter', sans-serif;
      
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
      background: var(--primary-dark);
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
      grid-template-columns: 1fr 380px;
      gap: var(--space-xl);
      margin: var(--space-2xl) 0;
    }

    /* ========= Cart Items ========= */
    .cart-items {
      background: var(--surface);
    }

    .cart-item {
      display: flex;
      gap: var(--space-lg);
      padding: var(--space-lg);
      border-bottom: 1px solid var(--border);
      animation: fadeIn 0.5s ease-out;
    }

    .cart-item:last-child {
      border-bottom: none;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .cart-item-image {
      width: 100px;
      height: 100px;
      border-radius: 16px;
      overflow: hidden;
      flex-shrink: 0;
    }

    .cart-item-image div {
      width: 100%;
      height: 100%;
      transition: transform 0.3s ease;
    }

    .cart-item:hover .cart-item-image div {
      transform: scale(1.05);
    }

    .cart-item-details {
      flex: 1;
    }

    .cart-item-title {
      font-size: 1.2rem;
      margin: 0 0 var(--space-xs) 0;
      color: var(--primary);
    }

    .cart-item-price {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--fg);
      margin-bottom: var(--space-sm);
    }

    .cart-item-quantity {
      display: flex;
      align-items: center;
      gap: var(--space-sm);
      margin-top: var(--space-sm);
    }

    .quantity-btn {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: var(--input-bg);
      border: 1px solid var(--border);
      color: var(--fg);
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: var(--transition-base);
      font-size: 1.2rem;
    }

    .quantity-btn:hover {
      background: var(--primary);
      color: white;
      border-color: var(--primary);
      transform: scale(1.1);
    }

    .quantity-input {
      width: 60px;
      text-align: center;
      padding: var(--space-xs);
      border-radius: 30px;
      border: 1px solid var(--border);
      background: var(--input-bg);
      color: var(--input-text);
      font-size: 1rem;
    }

    .cart-item-remove {
      color: var(--error);
      background: none;
      border: none;
      cursor: pointer;
      font-size: 0.9rem;
      padding: var(--space-xs) var(--space-sm);
      border-radius: 20px;
      transition: var(--transition-base);
    }

    .cart-item-remove:hover {
      background: rgba(255, 107, 107, 0.1);
      transform: scale(1.05);
    }

    .cart-item-total {
      font-size: 1.2rem;
      font-weight: 700;
      color: var(--primary);
      min-width: 100px;
      text-align: right;
    }

    /* ========= Cart Summary ========= */
    .cart-summary {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 24px;
      padding: var(--space-xl);
      height: fit-content;
      position: sticky;
      top: 100px;
      animation: slideInRight 0.8s ease-out;
    }

    .summary-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: var(--space-md);
      padding-bottom: var(--space-sm);
      border-bottom: 1px dashed var(--border);
    }

    .summary-total {
      font-size: 1.3rem;
      font-weight: 700;
      color: var(--primary);
      border-top: 2px solid var(--border);
      padding-top: var(--space-lg);
      margin-top: var(--space-sm);
    }

    /* ========= Chapa Payment Section ========= */
    .chapa-payment-section {
      margin-top: var(--space-xl);
      padding: var(--space-lg);
      background: linear-gradient(135deg, var(--primary-light), transparent);
      border-radius: 16px;
      border: 1px solid var(--border);
    }

    .chapa-logo {
      display: flex;
      align-items: center;
      gap: var(--space-sm);
      margin-bottom: var(--space-md);
    }

    .chapa-logo span {
      font-size: 1.2rem;
      font-weight: 600;
      color: var(--primary);
    }

    .test-mode-badge {
      display: inline-block;
      padding: 4px 12px;
      background: var(--warning);
      color: #000;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 600;
      margin-left: var(--space-sm);
    }

    /* ========= Empty Cart ========= */
    .empty-cart {
      text-align: center;
      padding: var(--space-2xl);
    }

    .empty-cart-icon {
      font-size: 5rem;
      margin-bottom: var(--space-lg);
      animation: bounce 2s infinite;
    }

    @keyframes bounce {
      0%, 100% { transform: translateY(0); }
      50% { transform: translateY(-20px); }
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
      border-radius: 16px;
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

    /* ========= Footer ========= */
    .site-footer {
      margin-top: 80px;
      padding: 50px 0 30px;
      border-top: 1px solid var(--border);
      background: var(--surface);
      backdrop-filter: blur(10px);
    }

    .footer-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: var(--space-xl);
      align-items: start;
    }

    .footer-nav {
      display: flex;
      gap: var(--space-lg);
      flex-wrap: wrap;
    }

    .footer-nav a {
      color: var(--fg);
      opacity: 0.8;
      transition: var(--transition-base);
      position: relative;
      text-decoration: none;
    }

    .footer-nav a::after {
      content: '';
      position: absolute;
      bottom: -4px;
      left: 0;
      width: 0;
      height: 2px;
      background: var(--primary);
      transition: width 0.3s ease;
    }

    .footer-nav a:hover {
      opacity: 1;
    }

    .footer-nav a:hover::after {
      width: 100%;
    }

    /* ========= Chatbot Icon ========= */
    .chatbot-icon {
      position: fixed;
      bottom: 30px;
      right: 30px;
      width: 70px;
      height: 70px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: var(--btn-text);
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      box-shadow: var(--shadow-lg), 0 0 30px var(--primary-glow);
      z-index: 1000;
      font-size: 2rem;
      transition: var(--transition-bounce);
      border: 2px solid rgba(255, 255, 255, 0.2);
    }

    .chatbot-icon:hover {
      transform: scale(1.1) rotate(10deg);
      box-shadow: var(--shadow-lg), 0 0 50px var(--primary-glow);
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
      
      .cart-summary {
        position: static;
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
      
      .cart-item {
        flex-direction: column;
        text-align: center;
        align-items: center;
      }
      
      .cart-item-image {
        width: 100%;
        max-width: 200px;
        height: 200px;
      }
      
      .cart-item-quantity {
        justify-content: center;
      }
      
      .cart-item-total {
        text-align: center;
        margin-top: var(--space-sm);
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
      
      .cart-item-image {
        height: 150px;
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
        <h1>Your Shopping Cart</h1>
        <p>Review your selected products and proceed to checkout. Fresh produce from trusted farmers, delivered to your doorstep.</p>
        <div class="hero-cta">
          <a href="index.php" class="btn btn-outline">← Continue Shopping</a>
          <button class="btn btn-primary" id="checkout-btn">Proceed to Checkout</button>
        </div>
      </div>

      <div class="hero-stats">
        <div class="stat">
          <div class="stat-num" id="cart-count">0</div>
          <div class="stat-label">Items in Cart</div>
        </div>
        <div class="stat">
          <div class="stat-num" id="cart-total">ETB 0</div>
          <div class="stat-label">Subtotal</div>
        </div>
        <div class="stat">
          <div class="stat-num" id="delivery-cost">ETB 0</div>
          <div class="stat-label">Delivery</div>
        </div>
      </div>
    </section>

    <section class="content-grid">
      <div class="cart-items glass">
        <h2 style="margin-bottom: var(--space-xl);">Cart Items</h2>
        <div id="cart-items-container">
          <!-- Cart items will be loaded here -->
          <div class="empty-cart" id="empty-cart">
            <div class="empty-cart-icon">🛒</div>
            <h3>Your cart is empty</h3>
            <p style="margin-bottom: var(--space-lg);">Add fresh products from the market to see them here</p>
            <a href="index.php" class="btn btn-primary">Browse Products</a>
          </div>
        </div>
      </div>

      <div class="cart-summary">
        <h2 style="margin-bottom: var(--space-xl);">Order Summary</h2>
        
        <div class="summary-row">
          <span>Subtotal:</span>
          <span id="summary-subtotal" style="font-weight: 600;">ETB 0</span>
        </div>
        
        <div class="summary-row">
          <span>Delivery Fee:</span>
          <span id="summary-delivery" style="font-weight: 600;">ETB 0</span>
        </div>
        
        <div class="summary-row">
          <span>Tax (15%):</span>
          <span id="summary-tax" style="font-weight: 600;">ETB 0</span>
        </div>
        
        <div class="summary-row summary-total">
          <span>Total:</span>
          <span id="summary-total" style="font-size: 1.5rem;">ETB 0</span>
        </div>
        
        <div style="margin-top: var(--space-xl);">
          <h3 style="margin-bottom: var(--space-md);">Delivery Information</h3>
          <label>
            <span>Full Name *</span>
            <input type="text" id="customer-name" placeholder="Enter your full name" required>
          </label>
          
          <label>
            <span>Email Address *</span>
            <input type="email" id="customer-email" placeholder="Enter your email" required>
          </label>
          
          <label>
            <span>Phone Number *</span>
            <input type="tel" id="customer-phone" placeholder="Enter your phone number" required>
          </label>
          
          <label>
            <span>Delivery Address *</span>
            <textarea id="delivery-address" placeholder="Enter your complete delivery address" rows="3" required></textarea>
          </label>
          
          <!-- Chapa Payment Section -->
          <div class="chapa-payment-section">
            <div class="chapa-logo">
            </div>
            <p class="muted" style="margin-bottom: var(--space-md);">We accept: Telebirr, CBE Birr, Amole, and all major Ethiopian banks</p>
            
            <div style="display: grid; gap: var(--space-sm);">
              <button class="btn btn-primary" id="chapa-pay-btn" style="width: 100%; background: linear-gradient(135deg, #6b46c1, #9f7aea);">
                💳 Pay with Chapa (Test Mode)
              </button>
              
              <button class="btn btn-secondary" id="test-payment-btn" style="width: 100%;">
                🧪 Test Payment (No actual payment)
              </button>
            </div>
          </div>
          
          <p style="text-align: center; margin-top: var(--space-md); opacity: 0.7; font-size: 0.9rem;">
            By completing this order, you agree to our terms and conditions
          </p>
        </div>
      </div>
    </section>
  </main>

  <!-- Chat button -->
  <button class="chatbot-icon" aria-label="Open chatbot" id="openChat">💬</button>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div>
        <div class="brand" style="margin-bottom: var(--space-md);">
          <span class="brand-mark">⚜</span>
          <span class="brand-text">BAGD</span>
        </div>
        <p class="muted">Market access for farmers, fair prices for all. Connecting Ethiopian farmers directly to buyers.</p>
      </div>
      <div class="footer-nav">
        <a href="#">About Us</a>
        <a href="#">Contact</a>
        <a href="#">Privacy Policy</a>
        <a href="#">Terms of Service</a>
        <a href="#">FAQs</a>
      </div>
    </div>
  </footer>

  <!-- JavaScript for Cart Functionality with Local Testing -->
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // Load cart items from localStorage
      loadCartItems();
      
      // Theme toggle functionality
      const themeToggle = document.getElementById('themeToggle');
      const prefersDarkScheme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)');
      let currentTheme = localStorage.getItem('bagd_theme') || (prefersDarkScheme && prefersDarkScheme.matches ? 'dark' : 'light');

      function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('bagd_theme', theme);
        if (themeToggle) {
          themeToggle.textContent = theme === 'dark' ? '☀️' : '🌙';
        }
      }
      applyTheme(currentTheme);

      if (themeToggle) {
        themeToggle.addEventListener('click', function() {
          currentTheme = currentTheme === 'dark' ? 'light' : 'dark';
          applyTheme(currentTheme);
        });
      }
      
      // Payment buttons
      document.getElementById('chapa-pay-btn').addEventListener('click', initializeChapaPayment);
      document.getElementById('test-payment-btn').addEventListener('click', testPayment);
      
      // Original checkout button (for reference)
      document.getElementById('checkout-btn').addEventListener('click', function() {
        document.getElementById('chapa-pay-btn').scrollIntoView({ behavior: 'smooth' });
      });
      
      // Chat functionality
      const openChat = document.getElementById('openChat');
      if (openChat) {
        openChat.addEventListener('click', function() {
          alert('Chat support coming soon! For now, please email support@bagd.com');
        });
      }
    });

    // Function to load cart items
    function loadCartItems() {
      const cartItems = JSON.parse(localStorage.getItem('bagd_cart')) || [];
      const container = document.getElementById('cart-items-container');
      const emptyCart = document.getElementById('empty-cart');
      
      if (cartItems.length === 0) {
        emptyCart.style.display = 'block';
        container.innerHTML = '';
        container.appendChild(emptyCart);
        updateCartSummary([]);
        return;
      }
      
      emptyCart.style.display = 'none';
      container.innerHTML = '';
      
      cartItems.forEach((item, index) => {
        // Ensure each item has a unique ID for DOM operations
        if (!item.id) {
          item.id = `temp-${index}-${Date.now()}`;
        }
        const cartItemElement = createCartItemElement(item);
        container.appendChild(cartItemElement);
      });
      
      updateCartSummary(cartItems);
    }
    
    // Function to create cart item element
    function createCartItemElement(item) {
      const div = document.createElement('div');
      div.className = 'cart-item';
      div.id = `cart-item-${item.id}`;
      
      // Generate gradient background based on crop type
      const gradient = getGradientForCrop(item.crop);
      
      div.innerHTML = `
        <div class="cart-item-image">
          <div style="width:100%; height:100%; background: ${gradient};"></div>
        </div>
        <div class="cart-item-details">
          <h3 class="cart-item-title">${item.crop} <span style="opacity:0.7;">(${item.variety})</span></h3>
          <p class="muted">📍 ${item.storage_location}</p>
          <div class="cart-item-price">ETB ${item.price} / kg</div>
          <div class="cart-item-quantity">
            <button class="quantity-btn" onclick="updateQuantity('${item.id}', ${item.quantity - 1})">−</button>
            <input type="number" class="quantity-input" value="${item.quantity}" min="1" onchange="updateQuantityInput('${item.id}', this.value)">
            <button class="quantity-btn" onclick="updateQuantity('${item.id}', ${item.quantity + 1})">+</button>
            <span style="margin-left: var(--space-xs);">kg</span>
          </div>
        </div>
        <div class="cart-item-total">
          ETB ${(item.price * item.quantity).toFixed(2)}
          <div style="margin-top: var(--space-sm);">
            <button class="cart-item-remove" onclick="removeFromCart('${item.id}')">Remove</button>
          </div>
        </div>
      `;
      
      return div;
    }
    
    // Function to update cart summary
    function updateCartSummary(cartItems) {
      const subtotal = cartItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
      const deliveryFee = subtotal > 0 ? 150 : 0; // ETB 150 delivery fee
      const tax = subtotal * 0.15; // 15% tax
      const total = subtotal + deliveryFee + tax;
      
      document.getElementById('cart-count').textContent = cartItems.length;
      document.getElementById('cart-total').textContent = `ETB ${subtotal.toFixed(2)}`;
      document.getElementById('delivery-cost').textContent = `ETB ${deliveryFee.toFixed(2)}`;
      
      document.getElementById('summary-subtotal').textContent = `ETB ${subtotal.toFixed(2)}`;
      document.getElementById('summary-delivery').textContent = `ETB ${deliveryFee.toFixed(2)}`;
      document.getElementById('summary-tax').textContent = `ETB ${tax.toFixed(2)}`;
      document.getElementById('summary-total').textContent = `ETB ${total.toFixed(2)}`;
    }
    
    // Function to update quantity
    function updateQuantity(itemId, newQuantity) {
      if (newQuantity < 1) return;
      
      const cartItems = JSON.parse(localStorage.getItem('bagd_cart')) || [];
      const itemIndex = cartItems.findIndex(item => item.id == itemId);
      
      if (itemIndex !== -1) {
        cartItems[itemIndex].quantity = newQuantity;
        
        // Update localStorage
        localStorage.setItem('bagd_cart', JSON.stringify(cartItems));
        
        // Update the specific item in the UI
        const itemElement = document.getElementById(`cart-item-${itemId}`);
        if (itemElement) {
          const totalElement = itemElement.querySelector('.cart-item-total');
          if (totalElement) {
            totalElement.innerHTML = `
              ETB ${(cartItems[itemIndex].price * newQuantity).toFixed(2)}
              <div style="margin-top: var(--space-sm);">
                <button class="cart-item-remove" onclick="removeFromCart('${itemId}')">Remove</button>
              </div>
            `;
          }
          
          const quantityInput = itemElement.querySelector('.quantity-input');
          if (quantityInput) {
            quantityInput.value = newQuantity;
          }
        }
        
        // Update the summary
        updateCartSummary(cartItems);
      }
    }
    
    // Function to update quantity from input
    function updateQuantityInput(itemId, value) {
      const newQuantity = parseInt(value);
      if (isNaN(newQuantity) || newQuantity < 1) return;
      
      updateQuantity(itemId, newQuantity);
    }
    
    // Function to remove item from cart
    function removeFromCart(itemId) {
      const cartItems = JSON.parse(localStorage.getItem('bagd_cart')) || [];
      const updatedCart = cartItems.filter(item => item.id != itemId);
      
      localStorage.setItem('bagd_cart', JSON.stringify(updatedCart));
      loadCartItems();
      
      // Show notification
      showNotification('Item removed from cart', 'info');
    }
    
    // Function to initialize Chapa Payment (Test Mode - Local)
    function initializeChapaPayment() {
      const cartItems = JSON.parse(localStorage.getItem('bagd_cart')) || [];
      const customerName = document.getElementById('customer-name').value;
      const customerEmail = document.getElementById('customer-email').value;
      const customerPhone = document.getElementById('customer-phone').value;
      const address = document.getElementById('delivery-address').value;

      // Validate required fields
      if (cartItems.length === 0) {
        showNotification('Your cart is empty. Add products before checkout.', 'error');
        return;
      }

      if (!customerName.trim() || !customerEmail.trim() || !customerPhone.trim() || !address.trim()) {
        showNotification('Please fill in all required fields.', 'error');
        return;
      }

      // Validate email format
      if (!isValidEmail(customerEmail)) {
        showNotification('Please enter a valid email address.', 'error');
        return;
      }

      // Validate phone number (Ethiopian format - simple validation)
      if (!isValidPhone(customerPhone)) {
        showNotification('Please enter a valid Ethiopian phone number (09xxxxxxxx).', 'error');
        return;
      }

      // Calculate totals
      const subtotal = cartItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
      const deliveryFee = 150;
      const tax = subtotal * 0.15;
      const totalAmount = subtotal + deliveryFee + tax;

      // Generate unique transaction reference
      const txRef = 'BAGD-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);

      // Prepare items for display
      const itemsList = cartItems.map(item => 
        `${item.quantity}kg of ${item.crop} (${item.variety})`
      ).join(', ');

      showNotification('⚠️ LOCAL TEST MODE: Chapa payment simulation', 'warning');
      
      // For local testing, we'll simulate the payment flow
      setTimeout(() => {
        // Show a dialog that simulates payment
        if (confirm(`🔒 LOCAL TEST MODE\n\nThis is a simulation of Chapa payment.\n\nAmount: ETB ${totalAmount.toFixed(2)}\nReference: ${txRef}\n\nClick OK to simulate successful payment, or Cancel to simulate failed payment.`)) {
          // Simulate successful payment
          simulateSuccessfulPayment(txRef, customerName, customerEmail, customerPhone, address, cartItems, subtotal, deliveryFee, tax, totalAmount);
        } else {
          // Simulate failed payment
          showNotification('Payment cancelled by user', 'error');
        }
      }, 500);
    }

    // Function to simulate successful payment
    function simulateSuccessfulPayment(txRef, customerName, customerEmail, customerPhone, address, cartItems, subtotal, deliveryFee, tax, totalAmount) {
      showNotification('✅ Payment successful! Processing your order...', 'success');
      
      // Prepare order data
      const orderData = {
        tx_ref: txRef,
        customer_name: customerName,
        customer_email: customerEmail,
        customer_phone: customerPhone,
        delivery_address: address,
        cart_items: cartItems,
        subtotal: subtotal,
        delivery_fee: deliveryFee,
        tax: tax,
        total: totalAmount,
        status: 'paid',
        payment_method: 'chapa_test',
        order_date: new Date().toISOString()
      };

      // Save order to localStorage (simulating database)
      saveOrderToLocalStorage(orderData);

      // Clear cart
      localStorage.removeItem('bagd_cart');
      
      // Show success message
      showNotification('🎉 Order placed successfully! Thank you for shopping with BAGD.', 'success');
      
      // Redirect to success page after delay
      setTimeout(() => {
        window.location.href = 'payment_success.html?tx_ref=' + txRef + '&test_mode=true';
      }, 2000);
    }

    // Function for test payment (bypasses Chapa completely)
    function testPayment() {
      const cartItems = JSON.parse(localStorage.getItem('bagd_cart')) || [];
      const customerName = document.getElementById('customer-name').value;
      const customerEmail = document.getElementById('customer-email').value;
      const customerPhone = document.getElementById('customer-phone').value;
      const address = document.getElementById('delivery-address').value;

      // Validate required fields
      if (cartItems.length === 0) {
        showNotification('Your cart is empty. Add products before checkout.', 'error');
        return;
      }

      if (!customerName.trim() || !customerEmail.trim() || !customerPhone.trim() || !address.trim()) {
        showNotification('Please fill in all required fields.', 'error');
        return;
      }

      // Calculate totals
      const subtotal = cartItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
      const deliveryFee = 150;
      const tax = subtotal * 0.15;
      const totalAmount = subtotal + deliveryFee + tax;

      // Generate unique transaction reference
      const txRef = 'TEST-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);

      // Prepare order data
      const orderData = {
        tx_ref: txRef,
        customer_name: customerName,
        customer_email: customerEmail,
        customer_phone: customerPhone,
        delivery_address: address,
        cart_items: cartItems,
        subtotal: subtotal,
        delivery_fee: deliveryFee,
        tax: tax,
        total: totalAmount,
        status: 'paid',
        payment_method: 'test_mode',
        order_date: new Date().toISOString()
      };

      // Save order to localStorage
      saveOrderToLocalStorage(orderData);

      // Clear cart
      localStorage.removeItem('bagd_cart');
      
      showNotification('✅ TEST MODE: Order placed successfully!', 'success');
      
      setTimeout(() => {
        window.location.href = 'payment_success.html?tx_ref=' + txRef + '&test_mode=true';
      }, 1500);
    }

    // Function to save order to localStorage (simulating database)
    function saveOrderToLocalStorage(orderData) {
      let orders = JSON.parse(localStorage.getItem('bagd_orders')) || [];
      orders.push(orderData);
      localStorage.setItem('bagd_orders', JSON.stringify(orders));
      console.log('Order saved to localStorage:', orderData);
    }

    // Helper function to validate email
    function isValidEmail(email) {
      const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      return re.test(email);
    }
    
    // Helper function to validate Ethiopian phone numbers
    function isValidPhone(phone) {
      const re = /^(09|07)\d{8}$/;
      return re.test(phone);
    }
    
    // Notification function
    function showNotification(message, type = 'info') {
      // Check if notification container exists
      let notification = document.getElementById('dynamic-notification');
      
      if (!notification) {
        notification = document.createElement('div');
        notification.id = 'dynamic-notification';
        notification.style.cssText = `
          position: fixed;
          top: 20px;
          right: 20px;
          padding: 16px 24px;
          border-radius: 12px;
          background: var(--surface);
          color: var(--fg);
          border-left: 4px solid var(--primary);
          box-shadow: var(--shadow-lg);
          z-index: 2000;
          transform: translateX(400px);
          transition: transform 0.3s ease;
          max-width: 400px;
          backdrop-filter: blur(10px);
        `;
        document.body.appendChild(notification);
      }
      
      // Set color based on type
      if (type === 'success') {
        notification.style.borderLeftColor = 'var(--success)';
      } else if (type === 'error') {
        notification.style.borderLeftColor = 'var(--error)';
      } else if (type === 'warning') {
        notification.style.borderLeftColor = 'var(--warning)';
      } else {
        notification.style.borderLeftColor = 'var(--primary)';
      }
      
      notification.textContent = message;
      notification.style.transform = 'translateX(0)';
      
      setTimeout(() => {
        notification.style.transform = 'translateX(400px)';
      }, 3000);
    }
    
    // Helper function to generate gradients based on crop type
    function getGradientForCrop(crop) {
      const gradients = {
        'Maize': 'linear-gradient(135deg, #4caf50, #8bc34a)',
        'Teff': 'linear-gradient(135deg, #795548, #9e9e9e)',
        'Wheat': 'linear-gradient(135deg, #ffd54f, #fff176)',
        'Coffee': 'linear-gradient(135deg, #6d4c41, #a1887f)',
        'Barley': 'linear-gradient(135deg, #d7ccc8, #bcaaa4)',
        'Sorghum': 'linear-gradient(135deg, #8d6e63, #bdbdbd)',
        'Chickpea': 'linear-gradient(135deg, #ffb74d, #ffcc80)'
      };
      
      return gradients[crop] || 'linear-gradient(135deg, #36d399, #28a07f)';
    }
  </script>
</body>
</html>
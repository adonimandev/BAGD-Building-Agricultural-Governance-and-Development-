<?php
// land_empower.php
if (file_exists('config/session.php')) {
    require_once 'config/session.php';
}
$lePublicListings = [];
$leDbOk = false;
try {
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/le_query_helpers.php';
    $leDb = new Database();
    $leConn = $leDb->getConnection();
    $lePublicListings = le_fetch_public_listings($leConn);
    $leDbOk = true;
} catch (Throwable $e) {
    $lePublicListings = [];
}
$leFarmerLogged = false;
if (isset($user) && $user->isLoggedIn()) {
    $cu = $user->getCurrentUser();
    $leFarmerLogged = ($cu['user_type'] ?? '') === 'farmer';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <script src="public/bagd-lang-theme.js"></script>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="theme-color" content="#0b1b13" />
  <title>BAGD — Land Empowerment Platform</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700;1,9..144,500&family=Inter:wght@300;400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
      --font-display: 'Fraunces', 'Noto Sans Ethiopic', Georgia, serif;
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
      
      /* Land specific */
      --success-bg: rgba(54, 211, 153, 0.1);
      --accent-soft: rgba(54, 211, 153, 0.05);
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
      
      --success-bg: rgba(42, 157, 143, 0.1);
      --accent-soft: rgba(42, 157, 143, 0.05);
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
      font-family: var(--font-display);
      font-size: clamp(2.5rem, 5vw, 3.75rem);
      font-weight: 600;
      letter-spacing: -0.03em;
      background: linear-gradient(135deg, var(--fg) 0%, var(--primary) 55%, var(--accent-blue) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .muted {
      opacity: 0.82;
      color: var(--fg);
    }

    .le-hero-visual {
      position: relative;
      border-radius: 28px;
      min-height: 300px;
      padding: var(--space-xl);
      background:
        radial-gradient(ellipse 80% 60% at 20% 30%, rgba(54, 211, 153, 0.28), transparent 55%),
        radial-gradient(ellipse 70% 50% at 85% 70%, rgba(93, 214, 255, 0.18), transparent 50%),
        radial-gradient(ellipse 50% 40% at 50% 100%, rgba(183, 148, 244, 0.12), transparent 45%),
        linear-gradient(155deg, rgba(22, 41, 31, 0.92), rgba(10, 26, 18, 0.98));
      border: 1px solid var(--border);
      box-shadow: var(--shadow-lg), inset 0 1px 0 rgba(255, 255, 255, 0.06);
      overflow: hidden;
    }

    [data-theme="light"] .le-hero-visual {
      background:
        radial-gradient(ellipse 80% 60% at 20% 30%, rgba(42, 157, 143, 0.2), transparent 55%),
        radial-gradient(ellipse 70% 50% at 85% 70%, rgba(93, 214, 255, 0.15), transparent 50%),
        linear-gradient(155deg, #ffffff, #eef6f1);
    }

    .le-hero-visual::before {
      content: '';
      position: absolute;
      inset: -40%;
      background: url("data:image/svg+xml,%3Csvg width='60' height='60' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M60 0H0v60' fill='none' stroke='%2336d399' stroke-opacity='0.07'/%3E%3C/svg%3E");
      opacity: 0.9;
      pointer-events: none;
    }

    .le-hero-inner {
      position: relative;
      z-index: 1;
    }

    .le-flow {
      display: flex;
      align-items: stretch;
      justify-content: center;
      gap: var(--space-md);
      flex-wrap: wrap;
      margin: var(--space-2xl) 0;
    }

    .le-flow-card {
      flex: 1 1 220px;
      max-width: 320px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 22px;
      padding: var(--space-xl);
      text-align: center;
      transition: var(--transition-base);
      position: relative;
    }

    .le-flow-card:hover {
      transform: translateY(-6px);
      border-color: var(--primary);
      box-shadow: var(--shadow-glow);
    }

    .le-flow-card .emoji {
      font-size: 2.5rem;
      display: block;
      margin-bottom: var(--space-md);
    }

    .le-flow-arrow {
      align-self: center;
      font-size: 1.5rem;
      opacity: 0.5;
      user-select: none;
    }

    .filter-section label span {
      display: block;
      font-size: 0.85rem;
      font-weight: 600;
      margin-bottom: var(--space-xs);
      opacity: 0.9;
    }

    .filter-section select,
    .filter-section input[type="number"] {
      width: 100%;
      padding: 12px 16px;
      border-radius: 14px;
      border: 1px solid var(--border);
      background: var(--input-bg);
      color: var(--input-text);
      font-family: inherit;
      font-size: 0.95rem;
    }

    .filter-section select:focus,
    .filter-section input:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px var(--primary-glow);
    }

    .le-quote {
      font-family: var(--font-display);
      font-size: 1.15rem;
      font-style: italic;
      line-height: 1.5;
      margin: var(--space-lg) 0;
      padding-left: var(--space-lg);
      border-left: 4px solid var(--primary);
      opacity: 0.95;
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

    /* ========= Search ========= */
    .search {
      flex: 1;
      max-width: 400px;
      position: relative;
    }

    .search input {
      width: 100%;
      padding: var(--space-sm) var(--space-lg);
      padding-right: 40px;
      border-radius: 40px;
      border: 2px solid transparent;
      background: var(--input-bg);
      color: var(--input-text);
      font-size: 0.95rem;
      transition: var(--transition-base);
      box-shadow: var(--shadow-sm);
    }

    .search input:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 4px var(--primary-glow);
      outline: none;
    }

    .search::after {
      content: '🔍';
      position: absolute;
      right: var(--space-md);
      top: 50%;
      transform: translateY(-50%);
      opacity: 0.6;
      pointer-events: none;
      font-size: 1rem;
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

    .nav-link.land-empower {
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: white;
      opacity: 1;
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
    .empower-hero {
      display: grid;
      grid-template-columns: 1.2fr 0.8fr;
      gap: var(--space-2xl);
      align-items: center;
      padding: var(--space-2xl) 0;
    }

    .impact-badge {
      display: inline-block;
      padding: var(--space-xs) var(--space-lg);
      background: var(--primary-light);
      border: 1px solid var(--primary);
      border-radius: 40px;
      color: var(--primary);
      font-size: 0.9rem;
      font-weight: 600;
      margin-bottom: var(--space-lg);
      animation: fadeIn 0.8s ease-out;
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }

    .hero-stats-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: var(--space-md);
      margin-top: var(--space-xl);
      animation: slideInUp 0.8s ease-out;
    }

    @keyframes slideInUp {
      from {
        opacity: 0;
        transform: translateY(30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .stat-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: var(--space-lg);
      text-align: center;
      transition: var(--transition-base);
    }

    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--shadow-glow);
    }

    .stat-card-value {
      font-size: 2rem;
      font-weight: 700;
      background: linear-gradient(135deg, var(--fg), var(--primary));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      margin-bottom: var(--space-xs);
    }

    .stat-card-label {
      font-size: 0.9rem;
      opacity: 0.8;
    }

    /* ========= How It Works ========= */
    .how-it-works {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: var(--space-xl);
      margin: var(--space-2xl) 0;
    }

    .step-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 24px;
      padding: var(--space-xl);
      text-align: center;
      transition: var(--transition-bounce);
      position: relative;
      overflow: hidden;
    }

    .step-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 4px;
      background: linear-gradient(90deg, var(--primary), var(--accent-blue));
    }

    .step-card:hover {
      transform: translateY(-8px) scale(1.02);
      box-shadow: var(--shadow-lg), var(--shadow-glow);
    }

    .step-icon {
      font-size: 3rem;
      margin-bottom: var(--space-md);
      animation: float 3s ease-in-out infinite;
    }

    .step-title {
      font-size: 1.3rem;
      font-weight: 600;
      margin-bottom: var(--space-sm);
      color: var(--primary);
    }

    /* ========= Filter Section ========= */
    .filter-section {
      margin: var(--space-2xl) 0;
    }

    .filter-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: var(--space-lg);
      margin-top: var(--space-lg);
    }

    /* ========= Projects Grid ========= */
    .projects-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
      gap: var(--space-xl);
      margin: var(--space-xl) 0;
    }

    .project-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 24px;
      overflow: hidden;
      transition: var(--transition-bounce);
      position: relative;
    }

    .project-card:hover {
      transform: translateY(-8px) scale(1.02);
      box-shadow: var(--shadow-lg), var(--shadow-glow);
      border-color: var(--primary);
    }

    .project-image {
      height: 180px;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      position: relative;
      overflow: hidden;
    }

    .project-image::after {
      content: '🌱';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      font-size: 4rem;
      opacity: 0.2;
      animation: rotate 10s linear infinite;
    }

    @keyframes rotate {
      from { transform: translate(-50%, -50%) rotate(0deg); }
      to { transform: translate(-50%, -50%) rotate(360deg); }
    }

    .project-tag {
      position: absolute;
      top: var(--space-md);
      right: var(--space-md);
      background: var(--surface);
      backdrop-filter: blur(10px);
      padding: var(--space-xs) var(--space-md);
      border-radius: 40px;
      font-size: 0.8rem;
      font-weight: 600;
      border: 1px solid var(--border);
      z-index: 1;
    }

    .project-content {
      padding: var(--space-xl);
    }

    .project-title {
      font-size: 1.3rem;
      font-weight: 700;
      margin: 0 0 var(--space-xs);
      color: var(--primary);
    }

    .project-location {
      display: flex;
      gap: var(--space-md);
      opacity: 0.7;
      font-size: 0.9rem;
      margin-bottom: var(--space-lg);
    }

    .project-metrics {
      display: flex;
      justify-content: space-between;
      margin: var(--space-lg) 0;
      padding: var(--space-md) 0;
      border-top: 1px solid var(--border);
      border-bottom: 1px solid var(--border);
    }

    .metric-item {
      text-align: center;
    }

    .metric-value {
      font-weight: 700;
      font-size: 1.1rem;
      color: var(--primary);
    }

    .metric-label {
      font-size: 0.75rem;
      opacity: 0.7;
    }

    .funding-progress {
      margin: var(--space-lg) 0;
    }

    .progress-bar {
      width: 100%;
      height: 8px;
      background: var(--border);
      border-radius: 4px;
      overflow: hidden;
    }

    .progress-fill {
      height: 100%;
      background: linear-gradient(90deg, var(--primary), var(--accent-blue));
      border-radius: 4px;
      transition: width 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .progress-fill::after {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      animation: shimmer 2s infinite;
    }

    @keyframes shimmer {
      0% { transform: translateX(-100%); }
      100% { transform: translateX(100%); }
    }

    .funding-stats {
      display: flex;
      justify-content: space-between;
      margin-top: var(--space-xs);
      font-size: 0.9rem;
    }

    .invest-btn {
      width: 100%;
      justify-content: center;
      margin-top: var(--space-md);
      padding: var(--space-md);
    }

    /* ========= Impact Dashboard ========= */
    .impact-dashboard {
      display: grid;
      grid-template-columns: 2fr 1fr;
      gap: var(--space-xl);
      margin: var(--space-2xl) 0;
    }

    .impact-chart-container {
      height: 300px;
      padding: var(--space-md);
    }

    .impact-stats-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: var(--space-md);
    }

    .impact-stat {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: var(--space-lg);
      text-align: center;
      transition: var(--transition-base);
    }

    .impact-stat:hover {
      transform: translateY(-3px);
      box-shadow: var(--shadow-glow);
    }

    .impact-stat-value {
      font-size: 2rem;
      font-weight: 700;
      background: linear-gradient(135deg, var(--fg), var(--primary));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    /* ========= CTA Section ========= */
    .cta-section {
      background: linear-gradient(135deg, var(--primary-light), var(--surface));
      border: 1px solid var(--border);
      border-radius: 32px;
      padding: var(--space-2xl) var(--space-xl);
      text-align: center;
      margin: var(--space-2xl) 0;
      position: relative;
      overflow: hidden;
    }

    .cta-section::before {
      content: '🌱';
      position: absolute;
      top: -20px;
      right: -20px;
      font-size: 10rem;
      opacity: 0.1;
      transform: rotate(15deg);
    }

    .cta-title {
      font-size: 2.2rem;
      margin-bottom: var(--space-md);
      background: linear-gradient(135deg, var(--fg), var(--primary));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .cta-buttons {
      display: flex;
      gap: var(--space-md);
      justify-content: center;
      margin-top: var(--space-xl);
      flex-wrap: wrap;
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
      align-items: center;
    }

    .footer-nav {
      display: flex;
      gap: var(--space-lg);
      flex-wrap: wrap;
      justify-content: center;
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

    /* ========= Chatbot ========= */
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

    #chatModal {
      position: fixed;
      right: 30px;
      bottom: 120px;
      width: 380px;
      max-width: 94vw;
      z-index: 2000;
      animation: slideUp 0.3s ease-out;
    }

    @keyframes slideUp {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    #chatLog {
      height: 250px;
      overflow-y: auto;
      padding: var(--space-sm);
      border-radius: 12px;
      background: var(--input-bg);
      margin: var(--space-sm) 0;
      scroll-behavior: smooth;
    }

    /* ========= Mic Button ========= */
    .mic-btn {
      background: transparent;
      border: 2px solid var(--border);
      color: var(--fg);
      border-radius: 50%;
      width: 40px;
      height: 40px;
      padding: 0;
      cursor: pointer;
      font-size: 1.2rem;
      transition: var(--transition-base);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .mic-btn:hover {
      border-color: var(--primary);
      transform: scale(1.1);
      box-shadow: 0 0 15px var(--primary-glow);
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
      text-decoration: none;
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
      .empower-hero {
        grid-template-columns: 1fr;
        text-align: center;
      }
      
      h2::after {
        left: 50%;
        transform: translateX(-50%);
      }
      
      .how-it-works {
        grid-template-columns: 1fr;
      }
      
      .impact-dashboard {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 768px) {
      .header-inner {
        flex-direction: column;
        align-items: stretch;
      }
      
      .search {
        max-width: 100%;
      }
      
      .nav {
        justify-content: center;
        flex-wrap: wrap;
        width: 100%;
      }
      
      .hero-stats-grid {
        grid-template-columns: 1fr;
      }
      
      .impact-stats-grid {
        grid-template-columns: 1fr;
      }
      
      .filter-grid {
        grid-template-columns: 1fr;
      }
      
      .projects-grid {
        grid-template-columns: 1fr;
      }
      
      #google_translate_element {
        margin: var(--space-xs) 0;
      }
    }

    @media (max-width: 480px) {
      .glass {
        padding: var(--space-lg);
      }
      
      .cta-buttons {
        flex-direction: column;
      }
      
      .cta-buttons .btn {
        width: 100%;
      }
      
      .footer-grid {
        grid-template-columns: 1fr;
        text-align: center;
      }
    }
  </style>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <header class="site-header">
    <div class="header-inner">
      <a href="index.php" class="brand">
        <span class="brand-mark" aria-hidden="true">⚜</span>
        <span class="brand-text">BAGD</span>
      </a>

      <form role="search" class="search" aria-label="Search land projects">
        <input type="search" placeholder="Search region, crop, project..." aria-label="Search" />
      </form>

      <nav class="nav">
        <a href="index.php" class="nav-link">🏠 Home</a>
        <a href="buyer.php" class="nav-link">🛒 Buyer</a>
        <a href="farmer.php" class="nav-link">🌾 Farmer</a>
        <a href="hauler.php" class="nav-link">🚚 Hauler</a>
        <a href="land_empower.php" class="nav-link active land-empower">🌱 Land Empower</a>
        <button id="themeToggle" class="icon-btn" aria-label="Toggle theme">🌙</button>
        
        <!-- Google Translate Widget -->
        <div id="google_translate_element"></div>
        
        <a href="cart.php" class="icon-btn" aria-label="Cart">🛒</a>
      </nav>
    </div>
  </header>

  <main id="main" class="container">
    <!-- Hero Section -->
    <section class="empower-hero">
      <div>
        <span class="impact-badge">🌱 LAND EMPOWERMENT</span>
        <h1>Connect unused land with verified partners</h1>
        <p style="font-size: 1.2rem; opacity: 0.9; margin-bottom: var(--space-xl);">Farmers register and list underutilized land with location, soils, water, and photos. Verified NGOs, investors, and agricultural organizations discover opportunities, save bookmarks, and send proposals or messages—on a system that keeps farmer accounts separate from institution logins.</p>
        
        <div class="hero-stats-grid">
          <div class="stat-card">
            <div class="stat-card-value"><?php echo $leDbOk ? count($lePublicListings) : '—'; ?></div>
            <div class="stat-card-label">Live listings</div>
          </div>
          <div class="stat-card">
            <div class="stat-card-value">20</div>
            <div class="stat-card-label">Verified institutions</div>
          </div>
          <div class="stat-card">
            <div class="stat-card-value">100%</div>
            <div class="stat-card-label">Separated auth</div>
          </div>
        </div>
      </div>

      <div class="le-hero-visual">
        <div class="le-hero-inner">
        <h3 style="margin-top: 0; margin-bottom: var(--space-lg); font-family: var(--font-display);">🎯 Why invest in fallow land?</h3>
        <ul style="list-style: none; padding: 0;">
          <li style="margin: var(--space-md) 0; display: flex; gap: var(--space-sm);">
            <span style="color: var(--primary); font-size: 1.2rem;">✓</span>
            <span><strong>100% traceable impact</strong> – every hectare mapped and monitored</span>
          </li>
          <li style="margin: var(--space-md) 0; display: flex; gap: var(--space-sm);">
            <span style="color: var(--primary); font-size: 1.2rem;">✓</span>
            <span><strong>Match with vetted farmer cooperatives</strong> – immediate implementation</span>
          </li>
          <li style="margin: var(--space-md) 0; display: flex; gap: var(--space-sm);">
            <span style="color: var(--primary); font-size: 1.2rem;">✓</span>
            <span><strong>Tax incentives & ESG reporting</strong> – full documentation</span>
          </li>
          <li style="margin: var(--space-md) 0; display: flex; gap: var(--space-sm);">
            <span style="color: var(--primary); font-size: 1.2rem;">✓</span>
            <span><strong>Average IRR 12-18%</strong> + measurable social return</span>
          </li>
        </ul>
        
        <div class="funding-progress" style="margin-top: var(--space-lg);">
          <div class="progress-bar">
            <div class="progress-fill" style="width: 78%;"></div>
          </div>
          <div class="funding-stats">
            <span>78% of annual goal reached</span>
            <span>$2.8M / $3.6M</span>
          </div>
        </div>
        </div>
      </div>
    </section>

    <!-- How It Works -->
    <section class="how-it-works">
      <div class="step-card">
        <div class="step-icon">🗺️</div>
        <div class="step-title">1. Identify land</div>
        <p class="muted">Communities list fallow land with high agricultural potential</p>
      </div>
      <div class="step-card">
        <div class="step-icon">🤝</div>
        <div class="step-title">2. Fund & partner</div>
        <p class="muted">NGOs/investors provide capital, get repaid in kind or impact</p>
      </div>
      <div class="step-card">
        <div class="step-icon">🌾</div>
        <div class="step-title">3. Cultivate & prosper</div>
        <p class="muted">Farmer families produce, local economy grows sustainably</p>
      </div>
    </section>

    <section class="glass" style="margin-top: var(--space-2xl);">
      <h2 style="margin-top: 0;">Works alongside the BAGD marketplace</h2>
      <p class="muted" style="max-width: 720px; margin-bottom: var(--space-xl);">Land Empowerment is dedicated to parcel-level transparency: listings, imagery, and institution outreach. When production scales, buyers, farmers, and haulers continue to trade and move goods through the main BAGD flows.</p>
      <div class="le-flow">
        <div class="le-flow-card">
          <span class="emoji" aria-hidden="true">🛒</span>
          <strong style="color: var(--primary);">Buyers</strong>
          <p class="muted" style="margin: var(--space-sm) 0 0; font-size: 0.9rem;">Discover crops, pay securely, and track delivery to your door.</p>
        </div>
        <span class="le-flow-arrow" aria-hidden="true">→</span>
        <div class="le-flow-card">
          <span class="emoji" aria-hidden="true">🌾</span>
          <strong style="color: var(--primary);">Farmers</strong>
          <p class="muted" style="margin: var(--space-sm) 0 0; font-size: 0.9rem;">List produce, accept orders, and request verified haulers for pickup.</p>
        </div>
        <span class="le-flow-arrow" aria-hidden="true">→</span>
        <div class="le-flow-card">
          <span class="emoji" aria-hidden="true">🚚</span>
          <strong style="color: var(--primary);">Haulers</strong>
          <p class="muted" style="margin: var(--space-sm) 0 0; font-size: 0.9rem;">Accept open routes, confirm pickup, and complete transparent handoffs.</p>
        </div>
      </div>
      <p class="le-quote">“Fallow land becomes income. Income becomes community resilience.”</p>
    </section>

    <!-- Filters -->
    <section class="filter-section glass">
      <h3 style="margin-top: 0;">🔍 Explore land listings</h3>
      <p class="muted" style="margin-bottom: var(--space-lg); max-width: 720px;">Filter by geography, minimum size, or keywords in the land condition field. Institutions use the same filters inside their portal after admin-assigned login.</p>
      <div class="filter-grid">
        <label>
          <span>Region</span>
          <select id="region-filter">
            <option value="">All regions</option>
            <option value="Oromia">Oromia</option>
            <option value="Amhara">Amhara</option>
            <option value="Tigray">Tigray</option>
            <option value="Sidama">Sidama</option>
            <option value="SNNPR">SNNPR</option>
            <option value="Afar">Afar</option>
            <option value="Somali">Somali</option>
          </select>
        </label>
        
        <label>
          <span>Min. hectares</span>
          <input type="number" id="min-hectares" placeholder="e.g. 2" min="0" step="0.01" />
        </label>
        
        <label>
          <span>Condition (contains)</span>
          <input type="text" id="condition-filter" placeholder="e.g. fallow, irrigated" />
        </label>
        
        <button class="btn btn-primary" id="apply-filters" style="align-self: end;">Apply filters</button>
        <button class="btn btn-secondary" id="reset-filters" style="align-self: end;">Reset</button>
      </div>
    </section>

    <!-- Projects Grid -->
    <section>
      <div style="display: flex; justify-content: space-between; align-items: center; margin: var(--space-2xl) 0 var(--space-lg);">
        <h2 style="margin-bottom: 0;">🌱 Available land listings</h2>
        <span class="impact-badge" data-project-count-badge style="font-size: 1rem;">Loading…</span>
      </div>
      
      <div class="projects-grid" id="projects-container">
        <!-- Projects will be loaded here -->
      </div>
    </section>

    <!-- Impact Dashboard -->
    <section class="impact-dashboard">
      <div class="glass impact-chart-container">
        <h3 style="margin-top: 0;">📈 Impact growth</h3>
        <canvas id="impactChart" style="width: 100%; height: 200px;"></canvas>
      </div>
      
      <div class="impact-stats-grid">
        <div class="impact-stat">
          <div class="impact-stat-value">6,240</div>
          <div class="stat-label">tonnes produced</div>
        </div>
        <div class="impact-stat">
          <div class="impact-stat-value">184</div>
          <div class="stat-label">jobs created</div>
        </div>
        <div class="impact-stat">
          <div class="impact-stat-value">$2.8M</div>
          <div class="stat-label">total investment</div>
        </div>
        <div class="impact-stat">
          <div class="impact-stat-value">15</div>
          <div class="stat-label">partner NGOs</div>
        </div>
      </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
      <h2 class="cta-title">Be the catalyst for change</h2>
      <p style="font-size: 1.2rem; max-width: 600px; margin: 0 auto;">Your capital prepares land, buys seeds, and trains farmers. Receive impact reports and a share of harvest.</p>
      <div class="cta-buttons">
        <?php if ($leFarmerLogged): ?>
          <a href="le_farmer_dashboard.php" class="btn btn-primary" style="padding: var(--space-md) var(--space-xl);">🌾 My land dashboard</a>
        <?php else: ?>
          <a href="register.php" class="btn btn-primary" style="padding: var(--space-md) var(--space-xl);">🌾 Register as farmer</a>
          <a href="login.php" class="btn btn-outline" style="padding: var(--space-md) var(--space-xl);">Farmer login</a>
        <?php endif; ?>
        <a href="le_institution_login.php" class="btn btn-outline" style="padding: var(--space-md) var(--space-xl);">Institution login</a>
      </div>
    </section>
  </main>

  <!-- Chatbot -->
  <button class="chatbot-icon" id="openChat">💬</button>
  
  <div id="chatModal" aria-hidden="true" style="display:none;">
    <div class="glass" style="padding: var(--space-md);">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: var(--space-sm);">
        <strong style="font-size: 1.1rem;">🤖 Land Empowerment Assistant</strong>
        <button id="closeChat" class="icon-btn" style="width: 32px; height: 32px;">✕</button>
      </div>
      <div id="chatLog" style="height: 250px; overflow-y: auto; border: 1px solid var(--border); border-radius: 12px; padding: var(--space-sm); background: var(--input-bg); margin-bottom: var(--space-sm);"></div>
      <form id="chatForm" style="display:flex; gap: var(--space-xs);">
        <button type="button" id="micBtn" class="mic-btn">🎤</button>
        <input id="chatInput" type="text" placeholder="Ask about land projects..." style="flex:1; padding: var(--space-sm) var(--space-md); border-radius: 30px; border: 1px solid var(--border); background: var(--input-bg); color: var(--input-text);" />
        <button class="btn btn-primary" type="submit" style="padding: var(--space-sm) var(--space-md);">Send</button>
      </form>
    </div>
  </div>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div>
        <div class="brand" style="margin-bottom: var(--space-sm);">
          <span class="brand-mark">⚜</span>
          <span class="brand-text">BAGD</span>
        </div>
        <p class="muted">Fallow to fertile – with your support.</p>
      </div>
      <div class="footer-nav">
        <a href="#">About</a>
        <a href="#">Contact</a>
        <a href="#">Privacy</a>
        <a href="#">Terms</a>
      </div>
      <div class="muted">© 2026 BAGD</div>
    </div>
  </footer>

  <script>
    // Theme Toggle
    (function() {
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

      themeToggle?.addEventListener('click', () => {
        currentTheme = currentTheme === 'dark' ? 'light' : 'dark';
        applyTheme(currentTheme);
      });
    })();

    const projects = <?php echo json_encode(array_map(function ($L) {
        return [
            'id' => (int) $L['id'],
            'title' => $L['title'],
            'location' => $L['region'],
            'woreda' => $L['woreda'],
            'hectares' => (float) $L['land_size_hectares'],
            'soil' => $L['soil_type'],
            'water' => $L['water_availability'],
            'condition' => $L['land_condition'],
            'description' => $L['description'],
            'images' => $L['images'] ?? [],
            'gps_lat' => $L['gps_lat'],
            'gps_lng' => $L['gps_lng'],
        ];
    }, $lePublicListings), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    function renderProjects(projectsToRender) {
      const container = document.getElementById('projects-container');
      if (!container) return;

      if (!projectsToRender.length) {
        container.innerHTML = `
          <div class="glass" style="grid-column: 1 / -1; text-align: center; padding: var(--space-2xl);">
            <p style="margin:0; opacity: 0.85;">No listings yet. Farmers can publish land from the farmer dashboard after registering.</p>
            <p style="margin-top: 12px;"><a class="btn btn-primary" href="register.php">Create a farmer account</a></p>
          </div>`;
        return;
      }

      container.innerHTML = projectsToRender.map((project) => {
        const img = (project.images && project.images[0]) ? project.images[0] : '';
        const bg = img ? `style="background-image:url(${img.replace(/"/g, '&quot;')}); background-size:cover; background-position:center;"` : '';
        const gps = (project.gps_lat != null && project.gps_lng != null && project.gps_lat !== '' && project.gps_lng !== '')
          ? `<span>📌 GPS: ${Number(project.gps_lat).toFixed(4)}, ${Number(project.gps_lng).toFixed(4)}</span>` : '';
        const desc = (project.description || '').slice(0, 220) + ((project.description || '').length > 220 ? '…' : '');
        return `
          <div class="project-card">
            <div class="project-image" ${bg}>
              <span class="project-tag">${project.condition ? escapeHtml(project.condition) : 'Land'}</span>
            </div>
            <div class="project-content">
              <h3 class="project-title">${escapeHtml(project.title)}</h3>
              <div class="project-location">
                <span>📍 ${escapeHtml(project.location)}${project.woreda ? ' · ' + escapeHtml(project.woreda) : ''}</span>
                <span>🌾 ${project.hectares} ha</span>
              </div>
              ${gps ? `<div class="project-location">${gps}</div>` : ''}
              <div class="project-metrics">
                <div class="metric-item">
                  <div class="metric-value">${escapeHtml(project.soil || '—')}</div>
                  <div class="metric-label">Soil</div>
                </div>
                <div class="metric-item">
                  <div class="metric-value">${escapeHtml(project.water || '—')}</div>
                  <div class="metric-label">Water</div>
                </div>
                <div class="metric-item">
                  <div class="metric-value">Verified</div>
                  <div class="metric-label">Farmer</div>
                </div>
              </div>
              <p class="muted" style="font-size:0.9rem; margin: var(--space-md) 0;">${escapeHtml(desc)}</p>
              <a href="le_institution_login.php" class="btn btn-primary invest-btn">Institution access</a>
            </div>
          </div>`;
      }).join('');
    }

    function escapeHtml(s) {
      return String(s)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    // Initialize projects
    document.addEventListener('DOMContentLoaded', () => {
      renderProjects(projects);
      const initialBadge = document.querySelector('[data-project-count-badge]');
      if (initialBadge) initialBadge.textContent = `${projects.length} listing${projects.length === 1 ? '' : 's'} published`;

      // Impact chart — colors follow theme
      const ctx = document.getElementById('impactChart')?.getContext('2d');
      if (ctx) {
        const styles = getComputedStyle(document.documentElement);
        const primary = (styles.getPropertyValue('--primary') || '#36d399').trim();
        const fg = (styles.getPropertyValue('--fg') || '#fff').trim();
        const grid = document.documentElement.getAttribute('data-theme') === 'light'
          ? 'rgba(0,0,0,0.08)' : 'rgba(255, 255, 255, 0.1)';

        const chart = new Chart(ctx, {
          type: 'line',
          data: {
            labels: ['2022', '2023', '2024', '2025', '2026'],
            datasets: [
              {
                label: 'Hectares funded',
                data: [2100, 4950, 8600, 12500, 13800],
                borderColor: primary,
                backgroundColor: primary + '22',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: primary,
                pointBorderColor: document.documentElement.getAttribute('data-theme') === 'light' ? '#fff' : '#0a1a12',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
              }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
              tooltip: {
                backgroundColor: styles.getPropertyValue('--surface').trim() || '#16291f',
                titleColor: fg,
                bodyColor: fg,
                borderColor: styles.getPropertyValue('--border').trim(),
                borderWidth: 1
              }
            },
            scales: {
              y: {
                beginAtZero: true,
                grid: { color: grid },
                ticks: { color: fg }
              },
              x: {
                grid: { display: false },
                ticks: { color: fg }
              }
            }
          }
        });

        document.getElementById('themeToggle')?.addEventListener('click', () => {
          setTimeout(() => {
            const s = getComputedStyle(document.documentElement);
            const p = (s.getPropertyValue('--primary') || '#36d399').trim();
            const f = (s.getPropertyValue('--fg') || '#fff').trim();
            const g = document.documentElement.getAttribute('data-theme') === 'light'
              ? 'rgba(0,0,0,0.08)' : 'rgba(255, 255, 255, 0.1)';
            chart.data.datasets[0].borderColor = p;
            chart.data.datasets[0].backgroundColor = p + '22';
            chart.data.datasets[0].pointBackgroundColor = p;
            chart.data.datasets[0].pointBorderColor = document.documentElement.getAttribute('data-theme') === 'light' ? '#fff' : '#0a1a12';
            chart.options.scales.y.grid.color = g;
            chart.options.scales.y.ticks.color = f;
            chart.options.scales.x.ticks.color = f;
            chart.update();
          }, 50);
        });
      }
    });

    function filterProjects(list) {
      const region = document.getElementById('region-filter')?.value || '';
      const minHa = parseFloat(document.getElementById('min-hectares')?.value || '0') || 0;
      const cond = (document.getElementById('condition-filter')?.value || '').trim().toLowerCase();

      return list.filter((p) => {
        if (region && p.location !== region) return false;
        if (minHa > 0 && p.hectares < minHa) return false;
        if (cond) {
          const c = (p.condition || '').toLowerCase();
          if (!c.includes(cond)) return false;
        }
        return true;
      });
    }

    const projectCountBadge = () => document.querySelector('[data-project-count-badge]');

    document.getElementById('apply-filters')?.addEventListener('click', () => {
      const filtered = filterProjects(projects);
      renderProjects(filtered);
      const b = projectCountBadge();
      if (b) b.textContent = `${filtered.length} listing${filtered.length === 1 ? '' : 's'} shown`;
    });

    document.getElementById('reset-filters')?.addEventListener('click', () => {
      document.getElementById('region-filter').value = '';
      document.getElementById('min-hectares').value = '';
      const cf = document.getElementById('condition-filter');
      if (cf) cf.value = '';
      renderProjects(projects);
      const b = projectCountBadge();
      if (b) b.textContent = `${projects.length} listing${projects.length === 1 ? '' : 's'} published`;
    });

    // Chat functionality
    (function() {
      const openChat = document.getElementById('openChat');
      const chatModal = document.getElementById('chatModal');
      const closeChat = document.getElementById('closeChat');
      const chatForm = document.getElementById('chatForm');
      const chatInput = document.getElementById('chatInput');
      const chatLog = document.getElementById('chatLog');
      
      openChat?.addEventListener('click', () => {
        chatModal.style.display = 'block';
      });
      
      closeChat?.addEventListener('click', () => {
        chatModal.style.display = 'none';
      });
      
      function appendMessage(msg, sender) {
        const msgDiv = document.createElement('div');
        msgDiv.style.margin = '8px 0';
        msgDiv.style.textAlign = sender === 'user' ? 'right' : 'left';
        msgDiv.innerHTML = `
          <div style="display: inline-block; max-width: 85%; padding: 8px 12px; border-radius: 12px; background: ${sender === 'user' ? 'var(--primary)' : 'var(--surface)'}; color: ${sender === 'user' ? '#000' : 'var(--fg)'};">
            ${msg}
          </div>
        `;
        chatLog.appendChild(msgDiv);
        chatLog.scrollTop = chatLog.scrollHeight;
      }
      
      chatForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const msg = chatInput.value.trim();
        if (!msg) return;
        
        appendMessage(msg, 'user');
        chatInput.value = '';
        
        // Simulate response
        setTimeout(() => {
          appendMessage('Thank you for your interest. A land empowerment specialist will respond within 24 hours. For immediate assistance, please email land@bagd.com', 'bot');
        }, 1000);
      });
      
      // Microphone button
      document.getElementById('micBtn')?.addEventListener('click', () => {
        alert('Voice input would start here. This is a demo feature.');
      });
    })();
  </script>
</body>
</html>
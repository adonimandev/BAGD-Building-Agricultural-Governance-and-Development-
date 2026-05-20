<?php
// hauler.php
require_once 'config/session.php';

// Check if user is logged in and is a hauler
if(!$user->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$currentUser = $user->getCurrentUser();
if($currentUser['user_type'] != 'hauler') {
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
  <title>BAGD — Hauler(Rider)</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

  <!-- Leaflet CSS for maps -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  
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
      padding: var(--space-xl) 0;
      margin-bottom: var(--space-xl);
    }

    /* ========= Content Grid ========= */
    .content-grid {
      display: grid;
      grid-template-columns: 320px 1fr;
      gap: var(--space-xl);
      margin: var(--space-2xl) 0;
    }

    /* ========= Stats ========= */
    .stat {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: var(--space-lg);
      text-align: center;
      transition: var(--transition-base);
    }

    .stat:hover {
      transform: translateY(-3px);
      box-shadow: var(--shadow-glow);
    }

    .stat-num {
      font-size: 1.8rem;
      font-weight: 700;
      color: var(--primary);
      margin-bottom: var(--space-xs);
    }

    .stat-label {
      font-size: 0.9rem;
      opacity: 0.8;
    }

    /* ========= Map Panel ========= */
    .map-panel {
      border-radius: 24px;
      overflow: hidden;
      transition: var(--transition-base);
      cursor: pointer;
    }

    .map-panel:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-lg), var(--shadow-glow);
    }

    #map {
      height: 400px;
      width: 100%;
      z-index: 1;
    }

    .map-legend {
      display: flex;
      gap: var(--space-lg);
      margin-top: var(--space-md);
      padding: var(--space-md);
      background: var(--surface);
      border-radius: 12px;
      border: 1px solid var(--border);
    }

    .dot {
      display: inline-block;
      width: 12px;
      height: 12px;
      border-radius: 50%;
      margin-right: var(--space-xs);
      animation: pulse 2s infinite;
    }

    .dot.green {
      background: var(--primary);
      box-shadow: 0 0 10px var(--primary);
    }

    .dot.blue {
      background: var(--accent-blue);
      box-shadow: 0 0 10px var(--accent-blue);
    }

    @keyframes pulse {
      0%, 100% { transform: scale(1); opacity: 1; }
      50% { transform: scale(1.2); opacity: 0.8; }
    }

    /* ========= Jobs Cards ========= */
    .jobs-container {
      display: grid;
      gap: var(--space-md);
      margin-top: var(--space-md);
    }

    .job-card {
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: var(--space-lg);
      background: var(--surface);
      transition: var(--transition-base);
    }

    .job-card:hover {
      transform: translateY(-3px);
      box-shadow: var(--shadow-md);
      border-color: var(--primary);
    }

    .job-card h3 {
      margin-bottom: var(--space-xs);
      color: var(--primary);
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

    .modal-card.large {
      max-width: 900px;
      width: 95vw;
      height: 80vh;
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

    .modal-body.full-height {
      height: calc(80vh - 60px);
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

    /* ========= Status Indicators ========= */
    .status-badge {
      display: inline-block;
      padding: var(--space-xs) var(--space-sm);
      border-radius: 20px;
      font-size: 0.85rem;
      font-weight: 500;
    }

    .status-badge.available {
      background: var(--success);
      color: white;
    }

    .status-badge.busy {
      background: var(--warning);
      color: #000;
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
      .content-grid {
        grid-template-columns: 1fr;
      }
      
      h2::after {
        left: 50%;
        transform: translateX(-50%);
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
      
      #google_translate_element {
        margin: var(--space-xs) 0;
      }
      
      #map {
        height: 300px;
      }
    }

    @media (max-width: 480px) {
      .glass {
        padding: var(--space-lg);
      }
      
      .modal {
        padding: var(--space-sm);
      }
      
      .modal-card {
        border-radius: 16px;
      }
      
      .table {
        font-size: 0.9rem;
      }
      
      .table th, .table td {
        padding: var(--space-sm);
      }
    }
  </style>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <?php include 'navbar.php'; ?>

  <main id="main" class="container">
    <section class="hero glass">
      <h1 style="margin:0 0 8px 0" id="haulerDashboardTitle">Hauler dashboard</h1>
      <p class="muted" style="margin:0" id="haulerDashboardDesc">Toggle availability, see nearby jobs, and navigate.</p>
    </section>

    <!-- Modal for full map -->
    <div class="modal" id="modalFullMap" aria-hidden="true" style="display:none;">
      <div class="modal-card large">
        <div class="modal-header">
          <strong>Full Route Map</strong>
          <button class="close-btn" onclick="document.getElementById('modalFullMap').style.display='none'">Close</button>
        </div>
        <div class="modal-body full-height">
          <div id="fullMap" style="height:100%; width:100%; border-radius:12px;"></div>
        </div>
      </div>
    </div>

    <section class="content-grid">
      <aside class="glass">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:var(--space-lg);">
          <div>
            <div class="muted" id="statusLabel">Status</div>
            <div class="stat-num" id="statusText" style="font-size:1.5rem;">Available</div>
          </div>
          <button class="btn btn-primary" id="statusToggle">Toggle</button>
        </div>

        <div class="stat" id="earningsStatBox" style="margin-bottom:var(--space-md);">
          <div class="stat-num" id="earningsStatNum">ETB 3,260</div>
          <div class="stat-label" id="earningsLabel">Total Earnings</div>
        </div>

        <button class="btn btn-secondary" id="openEarnings" style="width:100%;">View Earnings History</button>
      </aside>

      <section>
        <div class="map-panel glass" id="embeddedMapPanel">
          <div id="map"></div>
          <div class="map-legend">
            <span><span class="dot green"></span> Pickup Points</span>
            <span><span class="dot blue"></span> Delivery Routes</span>
          </div>
        </div>

        <div class="glass" id="availableJobs">
          <h2 style="margin-bottom:var(--space-lg);">Available Jobs</h2>
          <div class="jobs-container" id="jobsContainer">
            <div class="loading">Loading jobs...</div>
          </div>
        </div>

        <div class="glass">
          <h2 style="margin:0 0 var(--space-lg) 0" id="activeJobTitle">Active Job</h2>
          <div id="activeJobContent">
            <p class="muted" id="activeJobInfo">No active job</p>
            <div class="actions" style="margin-top:var(--space-md);">
              <button class="btn btn-primary" id="startJob" disabled>Start</button>
              <button class="btn btn-secondary" id="completeJob" disabled>Complete</button>
            </div>
          </div>
        </div>
      </section>
    </section>
  </main>

  <!-- Earnings Modal -->
  <div class="modal" id="modalEarnings" aria-hidden="true">
    <div class="modal-card">
      <div class="modal-header">
        <strong>Earnings History</strong>
        <button class="close-btn" data-close="modalEarnings">Close</button>
      </div>
      <div class="modal-body">
        <div class="stat" style="margin-bottom:var(--space-lg);">
          <div class="stat-num">ETB 3,260</div>
          <div class="stat-label">Total Earnings</div>
        </div>
        
        <h3 style="margin-bottom:var(--space-md);">Recent Transactions</h3>
        <table class="table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Route</th>
              <th>Fare</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>2025-06-01</td>
              <td>Oromia → Addis</td>
              <td>ETB 320</td>
            </tr>
            <tr>
              <td>2025-05-30</td>
              <td>Amhara → Addis</td>
              <td>ETB 450</td>
            </tr>
            <tr>
              <td>2025-05-28</td>
              <td>Sidama → Addis</td>
              <td>ETB 380</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Leaflet JavaScript -->
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  
  <script>
    // ===========================
    // Global Variables
    // ===========================
    let map, fullMap;
    let currentPosition = [9.0, 38.7]; // Default to Addis Ababa
    let marker, fullMarker;
    let availableStatus = true;
    let activeJob = null;
    let allJobs = [];

    // Get current user info from PHP (passed via data attribute)
    const haulerId = <?php echo $currentUser['id']; ?>;
    const haulerName = "<?php echo $currentUser['full_name']; ?>";

    // ===========================
    // Initialize Maps
    // ===========================
    function initMaps() {
        // Main map
        if (document.getElementById('map') && !map) {
            map = L.map('map').setView(currentPosition, 7);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Add current position marker
            marker = L.marker(currentPosition, {
                icon: L.divIcon({
                    className: 'custom-marker',
                    html: '📍',
                    iconSize: [30, 30]
                })
            }).addTo(map).bindPopup('Your current location');
        }

        // Full map in modal
        if (document.getElementById('fullMap') && !fullMap) {
            fullMap = L.map('fullMap').setView(currentPosition, 7);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(fullMap);

            // Add current position marker
            fullMarker = L.marker(currentPosition, {
                icon: L.divIcon({
                    className: 'custom-marker',
                    html: '📍',
                    iconSize: [30, 30]
                })
            }).addTo(fullMap).bindPopup('Your current location');
        }
    }

    // ===========================
    // Update Map with Job Markers
    // ===========================
    function updateMapWithJobs(jobs) {
        if (!map) return;
        
        // Clear existing markers (except current position)
        map.eachLayer((layer) => {
            if (layer instanceof L.Marker && layer !== marker) {
                map.removeLayer(layer);
            }
            if (layer instanceof L.Polyline) {
                map.removeLayer(layer);
            }
        });

        // Add job markers
        jobs.forEach(job => {
            if (job.pickup_coords) {
                const pickupCoords = job.pickup_coords.split(',').map(Number);
                // Pickup marker
                L.marker(pickupCoords, {
                    icon: L.divIcon({
                        className: 'pickup-marker',
                        html: '📦',
                        iconSize: [25, 25]
                    })
                }).addTo(map).bindPopup(`
                    <b>Pickup:</b> ${job.pickup_location}<br>
                    <b>Order:</b> ${job.order_number}<br>
                    <b>Product:</b> ${job.product_name} (${job.quantity}kg)<br>
                    <b>Farmer:</b> ${job.farmer_name}
                `);
            }

            if (job.dropoff_coords) {
                const dropoffCoords = job.dropoff_coords.split(',').map(Number);
                // Dropoff marker
                L.marker(dropoffCoords, {
                    icon: L.divIcon({
                        className: 'dropoff-marker',
                        html: '🏠',
                        iconSize: [25, 25]
                    })
                }).addTo(map).bindPopup(`
                    <b>Dropoff:</b> ${job.dropoff_location}<br>
                    <b>Order:</b> ${job.order_number}<br>
                    <b>Buyer:</b> ${job.buyer_name}<br>
                    <b>Phone:</b> ${job.buyer_phone}
                `);
            }

            // Draw route line if both coordinates exist
            if (job.pickup_coords && job.dropoff_coords) {
                const pickupCoords = job.pickup_coords.split(',').map(Number);
                const dropoffCoords = job.dropoff_coords.split(',').map(Number);
                
                L.polyline([pickupCoords, dropoffCoords], {
                    color: '#36d399',
                    weight: 3,
                    opacity: 0.7,
                    dashArray: '5, 5'
                }).addTo(map);
            }
        });
    }

    // ===========================
    // Load Jobs Function (from database)
    // ===========================
    function loadJobs() {
        fetch('get_hauler_jobs.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    allJobs = data.jobs;
                    const container = document.getElementById('jobsContainer');
                    
                    // Update available jobs
                    if (data.jobs.length > 0) {
                        container.innerHTML = '';
                        data.jobs.forEach(job => {
                            const fare = job.estimated_fare || calculateFare(job.pickup_location, job.dropoff_location);
                            const card = document.createElement('div');
                            card.className = 'job-card';
                            card.innerHTML = `
                                <h3>${job.pickup_location} → ${job.dropoff_location}</h3>
                                <p class="muted">
                                    Order: ${job.order_number} | 
                                    Product: ${job.product_name} (${job.quantity}kg) | 
                                    Fare: ETB ${fare}
                                </p>
                                <p class="muted">Farmer: ${job.farmer_name}</p>
                                <div class="actions" style="margin-top:var(--space-sm);">
                                    <button class="btn btn-primary acceptJob" data-delivery="${job.id}">Accept Job</button>
                                    <button class="btn btn-secondary viewOnMap" data-pickup="${job.pickup_location}" data-dropoff="${job.dropoff_location}">View Route</button>
                                </div>
                            `;
                            container.appendChild(card);
                        });
                        
                        // Update map with jobs
                        updateMapWithJobs(data.jobs);
                    } else {
                        container.innerHTML = '<p class="muted" style="text-align:center;">No jobs available at the moment</p>';
                    }
                    
                    // Update active job
                    if (data.active_job) {
                        activeJob = data.active_job;
                        const fare = activeJob.estimated_fare || calculateFare(activeJob.pickup_location, activeJob.dropoff_location);
                        document.getElementById('activeJobInfo').innerHTML = `
                            <strong>Order:</strong> ${activeJob.order_number}<br>
                            <strong>Route:</strong> ${activeJob.pickup_location} → ${activeJob.dropoff_location}<br>
                            <strong>Status:</strong> ${activeJob.status.replace(/_/g, ' ')}<br>
                            <strong>Product:</strong> ${activeJob.product_name} (${activeJob.quantity}kg)<br>
                            <strong>Fare:</strong> ETB ${fare}
                        `;
                        
                        // Enable/disable buttons based on status
                        if (activeJob.status === 'accepted') {
                            document.getElementById('startJob').disabled = false;
                            document.getElementById('completeJob').disabled = true;
                            document.getElementById('startJob').textContent = 'Confirm Pickup';
                        } else if (activeJob.status === 'picked_up') {
                            document.getElementById('startJob').disabled = true;
                            document.getElementById('completeJob').disabled = false;
                            document.getElementById('completeJob').textContent = 'Complete Delivery';
                        } else {
                            document.getElementById('startJob').disabled = true;
                            document.getElementById('completeJob').disabled = true;
                        }
                    } else {
                        document.getElementById('activeJobInfo').textContent = 'No active job';
                        document.getElementById('startJob').disabled = true;
                        document.getElementById('completeJob').disabled = true;
                        document.getElementById('startJob').textContent = 'Start';
                        document.getElementById('completeJob').textContent = 'Complete';
                    }
                }
            })
            .catch(error => {
                console.error('Error loading jobs:', error);
                document.getElementById('jobsContainer').innerHTML = 
                    '<p class="muted" style="text-align:center; color: var(--error);">Error loading jobs</p>';
            });
    }

    // Helper function to calculate fare (simplified)
    function calculateFare(pickup, dropoff) {
        // This is a simplified calculation - in production, use actual distance
        const baseFare = 150;
        const locations = {
            'Addis Ababa': 0,
            'Oromia': 100,
            'Amhara': 150,
            'Tigray': 200,
            'Sidama': 120,
            'SNNPR': 130
        };
        
        const pickupDist = locations[pickup] || 100;
        const dropoffDist = locations[dropoff] || 0;
        return baseFare + Math.abs(pickupDist - dropoffDist) * 2;
    }

    // ===========================
    // Theme Toggle
    // ===========================
    const themeToggle = document.getElementById('themeToggle');
    const prefersDarkScheme = window.matchMedia('(prefers-color-scheme: dark)');
    let currentTheme = localStorage.getItem('bagd_theme') || (prefersDarkScheme.matches ? 'dark' : 'light');

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('bagd_theme', theme);
        if (themeToggle) {
            themeToggle.textContent = theme === 'dark' ? '☀️' : '🌙';
        }
        syncEarningsStatColor();
    }
    applyTheme(currentTheme);

    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            currentTheme = currentTheme === 'dark' ? 'light' : 'dark';
            applyTheme(currentTheme);
        });
    }

    function syncEarningsStatColor() {
        const theme = document.documentElement.getAttribute('data-theme');
        const statNum = document.getElementById('earningsStatNum');
        const statLabel = document.getElementById('earningsLabel');
        const statBox = document.getElementById('earningsStatBox');
        
        if (statNum) statNum.style.color = '';
        if (statLabel) statLabel.style.color = '';
        if (statBox) statBox.style.background = '';
    }

    // ===========================
    // Event Listeners
    // ===========================
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize maps
        initMaps();
        
        // Load jobs from database
        loadJobs();

        // Map panel click to open full map
        const mapPanel = document.getElementById('embeddedMapPanel');
        if (mapPanel) {
            mapPanel.addEventListener('click', function() {
                document.getElementById('modalFullMap').style.display = 'flex';
                setTimeout(() => {
                    if (fullMap) {
                        fullMap.invalidateSize();
                        // Copy markers to full map
                        if (allJobs.length > 0) {
                            allJobs.forEach(job => {
                                if (job.pickup_coords) {
                                    const coords = job.pickup_coords.split(',').map(Number);
                                    L.marker(coords, {
                                        icon: L.divIcon({
                                            className: 'pickup-marker',
                                            html: '📦',
                                            iconSize: [25, 25]
                                        })
                                    }).addTo(fullMap).bindPopup(`Pickup: ${job.pickup_location}`);
                                }
                                if (job.dropoff_coords) {
                                    const coords = job.dropoff_coords.split(',').map(Number);
                                    L.marker(coords, {
                                        icon: L.divIcon({
                                            className: 'dropoff-marker',
                                            html: '🏠',
                                            iconSize: [25, 25]
                                        })
                                    }).addTo(fullMap).bindPopup(`Dropoff: ${job.dropoff_location}`);
                                }
                            });
                        }
                    }
                }, 100);
            });
        }

        // Status toggle
        const statusToggle = document.getElementById('statusToggle');
        const statusText = document.getElementById('statusText');
        if (statusToggle) {
            statusToggle.addEventListener('click', function() {
                availableStatus = !availableStatus;
                statusText.textContent = availableStatus ? 'Available' : 'Busy';
                statusToggle.style.background = availableStatus ? 'var(--primary)' : 'var(--warning)';
                
                // Update availability in database (you can add this endpoint later)
                showNotification(`You are now ${availableStatus ? 'available' : 'busy'} for new jobs`, 'info');
            });
        }

        // Earnings modal
        const openEarnings = document.getElementById('openEarnings');
        const modalEarnings = document.getElementById('modalEarnings');
        if (openEarnings && modalEarnings) {
            openEarnings.addEventListener('click', () => {
                // Load earnings history
                fetch('get_hauler_earnings.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const tbody = modalEarnings.querySelector('tbody');
                            if (tbody) {
                                tbody.innerHTML = data.earnings.map(e => `
                                    <tr>
                                        <td>${e.date}</td>
                                        <td>${e.route}</td>
                                        <td>ETB ${e.fare}</td>
                                    </tr>
                                `).join('');
                            }
                        }
                    })
                    .catch(error => console.error('Error loading earnings:', error));
                
                modalEarnings.style.display = 'flex';
            });
        }

        // Accept job
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('acceptJob')) {
                const deliveryId = e.target.getAttribute('data-delivery');
                
                fetch('accept_delivery.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ delivery_id: deliveryId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Job accepted successfully!', 'success');
                        loadJobs(); // Reload jobs
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Network error', 'error');
                });
            }

            if (e.target.classList.contains('viewOnMap')) {
                const orderId = e.target.getAttribute('data-order');
                const job = allJobs.find(j => j.order_number === orderId) || activeJob;
                
                if (job && map && job.pickup_coords) {
                    const coords = job.pickup_coords.split(',').map(Number);
                    map.setView(coords, 9);
                    showNotification(`Showing route for order ${job.order_number}`, 'info');
                }
            }
        });

        // Start/Pickup job
        const startJob = document.getElementById('startJob');
        if (startJob) {
            startJob.addEventListener('click', function() {
                if (!activeJob) return;
                
                if (activeJob.status !== 'accepted') {
                    showNotification('Confirm pickup is only available after you accept the job.', 'error');
                    return;
                }

                fetch('update_delivery_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        delivery_id: activeJob.id,
                        status: 'picked_up'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                        loadJobs(); // Reload to get updated status
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Network error', 'error');
                });
            });
        }

        // Complete job
        const completeJob = document.getElementById('completeJob');
        if (completeJob) {
            completeJob.addEventListener('click', function() {
                if (!activeJob) return;
                
                fetch('update_delivery_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        delivery_id: activeJob.id,
                        status: 'delivered'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                        
                        // Update earnings
                        const fare = activeJob.estimated_fare || calculateFare(activeJob.pickup_location, activeJob.dropoff_location);
                        const currentEarnings = parseInt(document.getElementById('earningsStatNum').textContent.replace(/[^0-9]/g, ''));
                        const newEarnings = currentEarnings + fare;
                        document.getElementById('earningsStatNum').textContent = `ETB ${newEarnings.toLocaleString()}`;
                        
                        loadJobs(); // Reload to clear active job
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Network error', 'error');
                });
            });
        }

        // Modal close buttons
        document.querySelectorAll('[data-close]').forEach(button => {
            button.addEventListener('click', function() {
                const modalId = this.getAttribute('data-close');
                const modal = document.getElementById(modalId);
                if (modal) modal.style.display = 'none';
            });
        });

        // Close modals on outside click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) this.style.display = 'none';
            });
        });

        // Auto-refresh jobs every 30 seconds
        setInterval(loadJobs, 30000);
    });

    // ===========================
    // Notification Function
    // ===========================
    function showNotification(message, type = 'info') {
        let notification = document.getElementById('notification');
        
        if (!notification) {
            notification = document.createElement('div');
            notification.id = 'notification';
            notification.className = 'notification';
            notification.innerHTML = `
                <span class="notification-icon" id="notificationIcon">ℹ️</span>
                <span id="notificationMessage"></span>
            `;
            document.body.appendChild(notification);
        }

        const icon = document.getElementById('notificationIcon');
        const messageEl = document.getElementById('notificationMessage');

        messageEl.textContent = message;
        
        if (icon) {
            if (type === 'success') icon.textContent = '✅';
            else if (type === 'error') icon.textContent = '❌';
            else icon.textContent = 'ℹ️';
        }
        
        notification.className = 'notification ' + type;
        notification.classList.add('show');

        setTimeout(() => {
            notification.classList.remove('show');
        }, 3000);
    }

    // Handle window resize for maps
    window.addEventListener('resize', function() {
        if (map) map.invalidateSize();
        if (fullMap) fullMap.invalidateSize();
    });
</script>
</body>
</html>
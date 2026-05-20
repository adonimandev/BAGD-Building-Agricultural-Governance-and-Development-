<?php
// index.php
if (file_exists('config/session.php')) {
    require_once 'config/session.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <script src="public/bagd-lang-theme.js"></script>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="theme-color" content="#0b1b13" />
  <title>BAGD — Market</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet" />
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

/* ========= Search ========= */
.search {
  flex: 1;
  max-width: 500px;
  position: relative;
}

.search input {
  width: 100%;
  padding: var(--space-md) var(--space-lg);
  border-radius: 40px;
  border: 2px solid transparent;
  background: var(--input-bg);
  color: var(--input-text);
  font-size: 1rem;
  transition: var(--transition-base);
  box-shadow: var(--shadow-sm);
}

.search input:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 4px var(--primary-glow);
  outline: none;
}

.search::before {
  content: '🔍';
  position: absolute;
  right: var(--space-md);
  top: 50%;
  transform: translateY(-50%);
  opacity: 0.6;
  pointer-events: none;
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
  background: linear-gradient(135deg, #ffd966, #ffb347);
  color: #1a2e1f;
}

.nav-link.land-empower:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 20px rgba(255, 179, 71, 0.4);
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

/* Responsive adjustments for header */
@media (max-width: 768px) {
  .nav {
    padding: 8px;
    gap: 8px;
    border-radius: 20px;
    width: 100%;
    justify-content: center;
  }
  
  .nav-link {
    padding: 6px 12px;
    font-size: 0.85rem;
  }
  
  .icon-btn {
    width: 34px;
    height: 34px;
    font-size: 1rem;
  }
  
  .goog-te-gadget-simple {
    padding: 4px 8px !important;
    font-size: 0.85rem !important;
  }
}

@media (max-width: 480px) {
  .nav {
    flex-wrap: wrap;
    justify-content: center;
  }
  
  .nav-link {
    white-space: nowrap;
  }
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

.btn-primary {
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: var(--btn-text);
  box-shadow: 0 4px 15px var(--primary-glow);
}

.btn-primary:hover {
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
  transform: translateY(-2px);
}

.btn-outline {
  background: transparent;
  border: 2px solid var(--primary);
  color: var(--primary);
}

.btn-outline:hover {
  background: var(--primary);
  color: var(--btn-text);
  transform: translateY(-2px);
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

/* ========= Graphs Section ========= */
.graphs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: var(--space-xl);
  margin-top: var(--space-xl);
}

.graph {
  height: 250px;
  border-radius: 16px;
  background: var(--input-bg);
  padding: var(--space-md);
  transition: var(--transition-base);
}

.graph:hover {
  transform: translateY(-3px);
  box-shadow: var(--shadow-md);
}

/* ========= Filters Section ========= */
.filters {
  margin: var(--space-2xl) 0;
}

.filter-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: var(--space-lg);
  margin-top: var(--space-lg);
}

label {
  display: flex;
  flex-direction: column;
  gap: var(--space-xs);
  font-size: 0.9rem;
  font-weight: 500;
  color: var(--fg);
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

/* ========= Content Grid ========= */
.content-grid {
  display: grid;
  grid-template-columns: 350px 1fr;
  gap: var(--space-xl);
  margin: var(--space-2xl) 0;
}

/* ========= Map Panel ========= */
.map-panel {
  height: 500px;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  position: relative;
}

.map-placeholder {
  flex: 1;
  border-radius: 16px;
  background: linear-gradient(135deg, 
    var(--primary) 0%, 
    var(--primary-dark) 30%,
    var(--accent-blue) 70%,
    var(--accent-purple) 100%);
  opacity: 0.9;
  position: relative;
  animation: gradientShift 10s ease infinite;
  background-size: 300% 300%;
}

@keyframes gradientShift {
  0% { background-position: 0% 50%; }
  50% { background-position: 100% 50%; }
  100% { background-position: 0% 50%; }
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

/* ========= Product Cards ========= */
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

.card-image {
  width: 100%;
  height: 160px;
  object-fit: cover;
  transition: var(--transition-base);
}

.card:hover .card-image {
  transform: scale(1.05);
}

.card-body {
  padding: var(--space-lg);
}

.card-body h3 {
  font-size: 1.2rem;
  margin-bottom: var(--space-sm);
}

.card .price {
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--primary);
  margin: var(--space-md) 0;
  position: relative;
  display: inline-block;
}

.card .price::after {
  content: '';
  position: absolute;
  bottom: -4px;
  left: 0;
  width: 100%;
  height: 2px;
  background: linear-gradient(90deg, var(--primary), transparent);
}

.muted {
  opacity: 0.7;
  font-size: 0.9rem;
  margin: 0 0 var(--space-md) 0;
}

.card .actions {
  display: flex;
  gap: var(--space-sm);
  margin-top: var(--space-md);
}

.card .actions button,
.card .actions a {
  flex: 1;
  justify-content: center;
  text-decoration: none;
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
  width: 400px;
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
  height: 350px;
  overflow-y: auto;
  padding: var(--space-md);
  border-radius: 12px;
  background: var(--input-bg);
  margin: var(--space-md) 0;
  scroll-behavior: smooth;
}

#chatLog div {
  margin: var(--space-xs) 0;
  animation: fadeIn 0.3s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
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
  position: relative;
}

.mic-btn:hover {
  border-color: var(--primary);
  transform: scale(1.1);
  box-shadow: 0 0 15px var(--primary-glow);
}

.mic-btn.listening {
  background: linear-gradient(135deg, #ff6b6b, #ff8e8e);
  color: white;
  border-color: transparent;
  animation: listeningPulse 1.5s infinite;
}

@keyframes listeningPulse {
  0% { box-shadow: 0 0 0 0 rgba(255, 107, 107, 0.7); }
  70% { box-shadow: 0 0 0 20px rgba(255, 107, 107, 0); }
  100% { box-shadow: 0 0 0 0 rgba(255, 107, 107, 0); }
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

/* ========= Loading States ========= */
.loading {
  text-align: center;
  padding: 40px;
  color: var(--primary);
  position: relative;
  font-size: 1.1rem;
}

.loading::after {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  width: 40px;
  height: 40px;
  margin: -20px 0 0 -20px;
  border: 3px solid var(--border);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: spinner 1s linear infinite;
}

@keyframes spinner {
  to { transform: rotate(360deg); }
}

/* ========= Notifications ========= */
.notification {
  position: fixed;
  top: 20px;
  right: 20px;
  padding: var(--space-md) var(--space-xl);
  border-radius: 12px;
  background: var(--surface);
  color: var(--fg);
  border-left: 4px solid var(--primary);
  box-shadow: var(--shadow-lg);
  z-index: 2000;
  transform: translateX(100%);
  transition: transform 0.3s ease;
  backdrop-filter: blur(10px);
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
  margin-right: var(--space-sm);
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
  border: 1px solid var(--border);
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

/* ========= Form Styles Refinements ========= */
select {
  appearance: none;
  background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
  background-repeat: no-repeat;
  background-position: right 1rem center;
  background-size: 1em;
}

/* ========= Chart Container Refinements ========= */
#priceChartContainer,
#supplyChartContainer {
  position: relative;
  height: 100%;
  min-height: 250px;
}

/* ========= Product Card Gradient Variations ========= */
.card[data-crop="Maize"] .card-image {
  background: linear-gradient(135deg, #4caf50, #8bc34a);
}

.card[data-crop="Teff"] .card-image {
  background: linear-gradient(135deg, #795548, #9e9e9e);
}

.card[data-crop="Wheat"] .card-image {
  background: linear-gradient(135deg, #ffd54f, #fff176);
}

/* ========= Animation Delays for Staggered Effects ========= */
.stat:nth-child(1) { animation-delay: 0.1s; }
.stat:nth-child(2) { animation-delay: 0.2s; }
.stat:nth-child(3) { animation-delay: 0.3s; }

.card:nth-child(odd) {
  animation: fadeInUp 0.6s ease-out;
}

.card:nth-child(even) {
  animation: fadeInUp 0.6s ease-out 0.2s;
}

@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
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
  
  .map-panel {
    height: 300px;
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
    width: 100%;
  }
  
  .hero-stats {
    grid-template-columns: 1fr;
  }
  
  .graphs {
    grid-template-columns: 1fr;
  }
  
  .filter-grid {
    grid-template-columns: 1fr;
  }
  
  .cards {
    grid-template-columns: 1fr;
  }
  
  .footer-grid {
    grid-template-columns: 1fr;
    text-align: center;
  }
  
  .footer-nav {
    justify-content: center;
  }
  
  #google_translate_element {
    margin: var(--space-xs) 0;
  }
  
  .chatbot-icon {
    width: 50px;
    height: 50px;
    font-size: 1.5rem;
    bottom: 20px;
    right: 20px;
  }
  
  #chatModal {
    right: 10px;
    left: 10px;
    width: auto;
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
  
  .map-legend {
    flex-wrap: wrap;
  }
  
  .actions {
    flex-direction: column;
  }
}

/* ========= Utility Classes ========= */
.text-gradient {
  background: linear-gradient(135deg, var(--fg), var(--primary));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.glow {
  box-shadow: var(--shadow-glow);
}

.glow-hover:hover {
  box-shadow: var(--shadow-glow);
}
</style>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

<?php include 'navbar.php'; ?>

  <main id="main" class="container">
    <section class="hero">
      <div class="hero-text">
        <h1 data-i18n="hero_title">Fresh from the farm, fairly priced</h1>
        <p data-i18n="hero_desc">Discover nearby crops, compare prices, and request delivery.</p>
        <div class="hero-cta">
          <a data-i18n="start_buying" href="buyer.php" class="btn btn-primary">Start buying</a>
          <a data-i18n="i_am_farmer" href="farmer.php" class="btn btn-outline">I am a farmer</a>
        </div>
      </div>

      <div class="hero-stats">
        <div class="stat">
          <div class="stat-num">1,284</div>
          <div class="stat-label" data-i18n="active_listings">Active listings</div>
        </div>
        <div class="stat">
          <div class="stat-num">ETB 42</div>
          <div class="stat-label" data-i18n="avg_price_today">Avg price today</div>
        </div>
        <div class="stat">
          <div class="stat-num">8</div>
          <div class="stat-label" data-i18n="pickups_near_you">Pickups near you</div>
        </div>
      </div>
    </section>

    <section class="glass">
      <h2 data-i18n="market_analytics">Market analytics</h2>
      <div class="graphs">
        <div class="graph" id="priceChartContainer">
          <canvas id="priceChart"></canvas>
        </div>
        <div class="graph" id="supplyChartContainer">
          <canvas id="supplyChart"></canvas>
        </div>
      </div>
    </section>

    <section class="glass">
      <h2 data-i18n="quick_stats">Quick stats</h2>
      <div class="hero-stats">
        <div class="stat">
          <div class="stat-num">1,284</div>
          <div class="stat-label" data-i18n="total_crops">Total crops available</div>
        </div>
        <div class="stat">
          <div class="stat-num">312</div>
          <div class="stat-label" data-i18n="registered_farmers">Registered farmers</div>
        </div>
        <div class="stat">
          <div class="stat-num">1,950</div>
          <div class="stat-label" data-i18n="active_buyers">Active buyers</div>
        </div>
      </div>
    </section>

    <section class="filters glass">
  <h2 data-i18n="filter_products">Filter products</h2>
  <div class="filter-grid">
    <label>
      <span data-i18n="filter_crop">Crop</span>
      <select id="filter-crop">
        <option value="" data-i18n="all_crops">All crops</option>
        <option value="Maize">Maize</option>
        <option value="Teff">Teff</option>
        <option value="Wheat">Wheat</option>
        <option value="Coffee">Coffee</option>
        <option value="Barley">Barley</option>
        <option value="Sorghum">Sorghum</option>
        <option value="Chickpea">Chickpea</option>
      </select>
    </label>
    <label>
      <span data-i18n="filter_region">Region</span>
      <select id="filter-region">
        <option value="" data-i18n="all_regions">All regions</option>
        <option value="Addis Ababa">Addis Ababa</option>
        <option value="Oromia">Oromia</option>
        <option value="Amhara">Amhara</option>
        <option value="Tigray">Tigray</option>
        <option value="Sidama">Sidama</option>
        <option value="SNNPR">SNNPR</option>
      </select>
    </label>
    <label>
      <span data-i18n="filter_price">Max price/kg</span>
      <input type="number" id="filter-price" placeholder="ETB" min="0" />
    </label>
    <label>
      <span data-i18n="filter_unit">Unit</span>
      <select id="filter-unit">
        <option value="kg">kg</option>
        <option value="quintal">quintal</option>
      </select>
    </label>
    <button class="btn btn-primary" id="apply-filters" style="align-self: end" data-i18n="apply_filters">Apply filters</button>
    <button class="btn btn-secondary" id="reset-filters" style="align-self: end" data-i18n="reset_filters">Reset filters</button>
  </div>
</section>

    <section class="content-grid">
      <aside class="map-panel glass">
        <div class="map-placeholder"></div>
        <div class="map-legend">
          <span class="dot green"></span><span>Pickups</span>
          <span class="dot blue"></span><span>Density</span>
        </div>
      </aside>

      <section>
        <h2 data-i18n="available_products">Available Products</h2>
        <div class="cards" id="products-container">
          <!-- Loading indicator -->
          <div class="loading" data-i18n="loading_products">Loading products...</div>
        </div>
      </section>
    </section>
  </main>

  <!-- Chat button -->
  <button class="chatbot-icon" aria-label="Open chatbot" id="openChat">💬</button>

  <!-- Chat modal (hidden by default) -->
    <div id="chatModal" aria-hidden="true" style="display:none; position:fixed; right:20px; bottom:100px; width:360px; max-width:94vw; z-index:2000;">
      <div class="glass" style="padding:8px;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
          <strong data-i18n="chat_title">BAGD Assistant</strong>
          <button id="closeChat" aria-label="Close chat" class="icon-btn" style="padding:6px 8px;">✕</button>
        </div>
        <div id="chatLog" style="height:300px; overflow:auto; margin-top:8px; border:1px solid var(--border); border-radius:8px; padding:8px; background:var(--input-bg)"></div>
       <!-- Update this part in the chat modal -->
<form id="chatForm" style="display:flex; gap:4px; margin-top:8px;">
  <button type="button" id="micBtn" class="mic-btn" title="Speak your question">🎤</button>
  <input id="chatInput" type="text" placeholder="Ask me about crop prices..." style="flex:1; padding:8px; border-radius:8px; border:1px solid var(--border); background:var(--input-bg); color:var(--input-text)" />
  <button class="btn" type="submit" id="chatSend">Send</button>
</form>
      </div>
    </div>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div>
        <div class="brand">
          <span class="brand-mark">⚜</span>
          <span class="brand-text">BAGD</span>
        </div>
        <p class="muted" data-i18n="footer_desc">Market access for farmers, fair prices for all.</p>
      </div>
      <div class="footer-nav">
        <a href="#">About</a>
        <a href="#">Contact</a>
        <a href="#">Privacy</a>
        <a href="#">Terms</a>
      </div>
    </div>
  </footer>

  <script>
    // ========== Global Variables ==========
    let allProducts = [];
    let mediaRecorder;
    let audioChunks = [];
    let micStream = null;
    let recognition = null;
    let isListening = false;

    // ========== Product Functions ==========
    function loadProducts() {
      fetch('get_products.php')
        .then(response => response.json())
        .then(data => {
          const container = document.getElementById('products-container');
          
          if (data.success && data.products.length > 0) {
            allProducts = data.products;
            displayProducts(allProducts);
          } else {
            container.innerHTML = '<div class="glass" style="padding:20px; text-align:center;" data-i18n="no_products">No products available at the moment.</div>';
          }
        })
        .catch(error => {
          console.error('Error loading products:', error);
          document.getElementById('products-container').innerHTML = 
            '<div class="glass" style="padding:20px; text-align:center; color: #dc3545;" data-i18n="error_loading_products">Error loading products. Please try again later.</div>';
        });
    }

    function createProductCard(product) {
      const article = document.createElement('article');
      article.className = 'card';
      const gradient = getGradientForCrop(product.crop);
      
      article.innerHTML = `
        <div style="height:160px; background: ${gradient};"></div>
        <div class="card-body">
          <h3>${product.crop} (${product.variety})</h3>
          <p class="muted">${product.storage_location} • ${product.weight} kg available</p>
          <div class="price">ETB ${product.price} / kg</div>
          <div class="actions">
            <a class="btn btn-secondary" href="buyer.php">View</a>
            <button class="btn btn-primary add-to-cart">Add to cart</button>
          </div>
        </div>
      `;
      
      return article;
    }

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

    function displayProducts(products) {
      const container = document.getElementById('products-container');
      if (products.length === 0) {
        container.innerHTML = '<div class="glass" style="padding:20px; text-align:center;" data-i18n="no_products_match">No products match your filters.</div>';
        return;
      }
      container.innerHTML = '';
      products.forEach(product => {
        container.appendChild(createProductCard(product));
      });
    }

    // ========== Cart Functions ==========
    function addToCart(item) {
      const cartItems = JSON.parse(localStorage.getItem('bagd_cart')) || [];
      const existingItemIndex = cartItems.findIndex(i => i.crop === item.crop && i.variety === item.variety);
      
      if (existingItemIndex !== -1) {
        cartItems[existingItemIndex].quantity += 1;
      } else {
        cartItems.push(item);
      }
      
      localStorage.setItem('bagd_cart', JSON.stringify(cartItems));
      updateCartCount();
    }

    function updateCartCount() {
      const cartItems = JSON.parse(localStorage.getItem('bagd_cart')) || [];
      const cartCount = document.getElementById('cart-count');
      if (cartCount) {
        cartCount.textContent = cartItems.reduce((total, item) => total + item.quantity, 0);
      }
    }

    function showNotification(message, type = 'info') {
      const notification = document.createElement('div');
      notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 16px;
        border-radius: 8px;
        background: var(--surface);
        color: var(--fg);
        border-left: 4px solid ${type === 'success' ? '#28a745' : '#36d399'};
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 1000;
        transform: translateX(100%);
        transition: transform 0.3s ease;
      `;
      notification.textContent = message;
      document.body.appendChild(notification);
      
      setTimeout(() => { notification.style.transform = 'translateX(0)'; }, 100);
      setTimeout(() => {
        notification.style.transform = 'translateX(100%)';
        setTimeout(() => { document.body.removeChild(notification); }, 300);
      }, 3000);
    }

    // ========== Chat Functions ==========
    function appendMessage(content, who = 'bot', options = {}) {
      const chatLog = document.getElementById('chatLog');
      if (!chatLog) return null;
      
      const wrapper = document.createElement('div');
      wrapper.style.margin = '6px 0';
      wrapper.style.animation = 'fadeIn 0.3s ease-out';
      const safe = escapeHtml(content);
      const html = (options && options.preserveLineBreaks) ? safe.replace(/\n/g, '<br/>') : safe;
      
      wrapper.innerHTML = `<div style="font-size:0.9rem; padding:6px; ${who === 'user' ? 'text-align:right' : ''}">
        <div style="display:inline-block; max-width:85%; background: ${who === 'user' ? 'var(--primary)' : 'var(--input-bg)'}; color: ${who === 'user' ? 'white' : 'var(--fg)'}; padding:8px 12px; border-radius:12px;">${html}</div>
      </div>`;
      
      chatLog.appendChild(wrapper);
      chatLog.scrollTop = chatLog.scrollHeight;
      return wrapper;
    }

    function escapeHtml(text) {
      return String(text).replace(/[&<>"']/g, (m) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    async function sendChatMessage(message) {
      try {
        const res = await fetch('chat_gemini.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ message })
        });
        const data = await res.json();
        return data.reply || 'Sorry, I could not get a response right now.';
      } catch (error) {
        console.error('Chat error:', error);
        return 'Network error contacting assistant.';
      }
    }

    function speakText(text) {
      if (!('speechSynthesis' in window)) return;
      
      // Stop any ongoing speech
      window.speechSynthesis.cancel();
      
      const utterance = new SpeechSynthesisUtterance(text);
      
      // Detect language and set appropriate voice
      const isAmharic = /[\u1200-\u137F]/.test(text); // Amharic Unicode range
      const isOromo = /[a-zA-Z]/.test(text) && text.includes('ti') || text.includes('fi'); // Simple detection
      
      if (isAmharic) {
        utterance.lang = 'am-ET';
      } else if (isOromo) {
        utterance.lang = 'om-ET';
      } else {
        utterance.lang = 'en-US';
      }
      
      window.speechSynthesis.speak(utterance);
    }

    // ========== Voice Recognition Functions ==========
    function initSpeechRecognition() {
      if (!('webkitSpeechRecognition' in window) && !('SpeechRecognition' in window)) {
        console.warn('Speech recognition not supported');
        return null;
      }
      
      const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
      const recognition = new SpeechRecognition();
      
      recognition.continuous = false;
      recognition.interimResults = false;
      
      // Get current language from data-i18n or default to English
      const currentLang = localStorage.getItem('bagd_lang') || 'en';
      
      // Set recognition language based on selected language
      switch(currentLang) {
        case 'am':
          recognition.lang = 'am-ET';
          break;
        case 'om':
          recognition.lang = 'om-ET';
          break;
        case 'ti':
          recognition.lang = 'ti-ET';
          break;
        default:
          recognition.lang = 'en-US';
      }
      
      return recognition;
    }

    async function startListening() {
      try {
        // Request microphone permission
        micStream = await navigator.mediaDevices.getUserMedia({ audio: true });
        
        if (!recognition) {
          recognition = initSpeechRecognition();
          if (!recognition) {
            showNotification('Speech recognition not supported in this browser', 'error');
            return;
          }
          
          // Set up recognition event handlers
          recognition.onstart = () => {
            isListening = true;
            const micBtn = document.getElementById('micBtn');
            if (micBtn) {
              micBtn.classList.add('listening');
              micBtn.style.animation = 'listeningPulse 1.5s infinite';
            }
          };
          
          recognition.onend = () => {
            isListening = false;
            const micBtn = document.getElementById('micBtn');
            if (micBtn) {
              micBtn.classList.remove('listening');
              micBtn.style.animation = '';
            }
            
            // Stop mic stream when recognition ends
            if (micStream) {
              micStream.getTracks().forEach(track => track.stop());
              micStream = null;
            }
          };
          
          recognition.onerror = (event) => {
            console.error('Recognition error:', event.error);
            isListening = false;
            const micBtn = document.getElementById('micBtn');
            if (micBtn) {
              micBtn.classList.remove('listening');
              micBtn.style.animation = '';
            }
            
            if (event.error === 'no-speech') {
              showNotification('No speech detected. Please try again.', 'error');
            } else if (event.error === 'language-not-supported') {
              showNotification('Selected language not supported for speech recognition', 'error');
            }
          };
          
          recognition.onresult = (event) => {
            const transcript = event.results[0][0].transcript;
            const chatInput = document.getElementById('chatInput');
            if (chatInput) {
              chatInput.value = transcript;
              // Auto-submit after voice input
              document.getElementById('chatForm').dispatchEvent(new Event('submit'));
            }
          };
        }
        
        recognition.start();
        
      } catch (err) {
        console.error('Error accessing microphone:', err);
        showNotification('Microphone access denied or not available', 'error');
        
        const micBtn = document.getElementById('micBtn');
        if (micBtn) {
          micBtn.classList.remove('listening');
          micBtn.style.animation = '';
        }
      }
    }

    function stopListening() {
      if (recognition) {
        recognition.stop();
      }
      if (micStream) {
        micStream.getTracks().forEach(track => track.stop());
        micStream = null;
      }
      isListening = false;
      
      const micBtn = document.getElementById('micBtn');
      if (micBtn) {
        micBtn.classList.remove('listening');
        micBtn.style.animation = '';
      }
    }

    // ========== Filter Functions ==========
    function applyFilters() {
      const filterCrop = document.getElementById('filter-crop');
      const filterRegion = document.getElementById('filter-region');
      const filterPrice = document.getElementById('filter-price');
      const filterUnit = document.getElementById('filter-unit');
      
      const cropValue = filterCrop ? filterCrop.value : '';
      const regionValue = filterRegion ? filterRegion.value : '';
      const priceValue = filterPrice && filterPrice.value ? parseFloat(filterPrice.value) : null;
      const unitValue = filterUnit ? filterUnit.value : 'kg';
      
      const filteredProducts = allProducts.filter(product => {
        if (cropValue && product.crop !== cropValue) return false;
        if (regionValue && product.storage_location !== regionValue) return false;
        if (priceValue) {
          let productPrice = parseFloat(product.price);
          if (unitValue === 'quintal') productPrice = productPrice * 100;
          if (productPrice > priceValue) return false;
        }
        return true;
      });
      
      displayProducts(filteredProducts);
    }

    function resetFilters() {
      document.getElementById('filter-crop').value = '';
      document.getElementById('filter-region').value = '';
      document.getElementById('filter-price').value = '';
      document.getElementById('filter-unit').value = 'kg';
      displayProducts(allProducts);
    }

    // ========== Theme Functions ==========
    function initTheme() {
      const themeToggle = document.getElementById('themeToggle');
      const prefersDarkScheme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)');
      let currentTheme = localStorage.getItem('bagd_theme') || (prefersDarkScheme && prefersDarkScheme.matches ? 'dark' : 'light');

      function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('bagd_theme', theme);
        if (themeToggle) {
          themeToggle.textContent = theme === 'dark' ? '🌙' : '☀️';
          themeToggle.setAttribute('aria-label', theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
        }
      }
      
      applyTheme(currentTheme);

      if (themeToggle) {
        themeToggle.addEventListener('click', function() {
          currentTheme = currentTheme === 'dark' ? 'light' : 'dark';
          applyTheme(currentTheme);
        });
      }
    }

    // ========== Language Functions ==========
    function initLanguage() {
      const translations = {
        en: {
          hero_title: 'Fresh from the farm, fairly priced',
          hero_desc: 'Discover nearby crops, compare prices, and request delivery.',
          start_buying: 'Start buying',
          i_am_farmer: 'I am a farmer',
          active_listings: 'Active listings',
          avg_price_today: 'Avg price today',
          pickups_near_you: 'Pickups near you',
          market_analytics: 'Market analytics',
          quick_stats: 'Quick stats',
          total_crops: 'Total crops available',
          registered_farmers: 'Registered farmers',
          active_buyers: 'Active buyers',
          filter_products: 'Filter products',
          filter_crop: 'Crop',
          all_crops: 'All crops',
          filter_region: 'Region',
          all_regions: 'All regions',
          filter_price: 'Max price/kg',
          filter_unit: 'Unit',
          apply_filters: 'Apply filters',
          reset_filters: 'Reset filters',
          available_products: 'Available Products',
          loading_products: 'Loading products...',
          no_products: 'No products available at the moment.',
          error_loading_products: 'Error loading products. Please try again later.',
          no_products_match: 'No products match your filters.',
          footer_desc: 'Market access for farmers, fair prices for all.',
          chat_title: 'BAGD Assistant',
          chat_placeholder: 'Ask me about crop prices...'
        },
        am: {
          hero_title: 'ከእርሻ በኩል እየተደረገ ዋጋ መካከለኛ',
          hero_desc: 'ቅርብ ያሉ ምርቶችን ይፈልጉ፣ ዋጋዎችን ይነጻጸሩ፣ እና አቅርቦት ይጠይቁ።',
          start_buying: 'ግዢን ጀምር',
          i_am_farmer: 'እኔ ገበሬ ነኝ',
          active_listings: 'ንብረት ዝርያዎች',
          avg_price_today: 'ዛሬ አማካይ ዋጋ',
          pickups_near_you: 'ከእርስዎ አቅራቢ',
          market_analytics: 'የገበያ ትንተና',
          quick_stats: 'ፈጣን ስታቲስቲክስ',
          total_crops: 'የሚገኙ ምርቶች',
          registered_farmers: 'የተመዘገቡ ገበሬዎች',
          active_buyers: 'ተገቢ ገዢዎች',
          filter_products: 'ምርቶችን አሳስባ',
          filter_crop: 'ምርት',
          all_crops: 'ሁሉም ምርቶች',
          filter_region: 'ክልል',
          all_regions: 'ሁሉም ክልሎች',
          filter_price: 'ከፍተኛ ዋጋ/ኪ.ግ',
          filter_unit: 'መለኪያ',
          apply_filters: 'ማጣሪያዎችን ተግባር',
          reset_filters: 'ዳግም አስጀምር',
          available_products: 'የሚገኙ ምርቶች',
          loading_products: 'ምርቶችን በመጫን ላይ...',
          no_products: 'በዚህ ጊዜ ምንም ምርቶች የሉም።',
          error_loading_products: 'ምርቶችን ማጫን ላይ ስህተት። እባክዎን ደግመው ይሞክሩ።',
          no_products_match: 'ምንም ምርቶች ማጣሪዎችን አይሟሟም።',
          footer_desc: 'የገበሬዎች ገበያ መድረሻ፣ ዋጋ መካከለኛ ለሁሉም።',
          chat_title: 'BAGD አገልጋይ',
          chat_placeholder: 'ስለ የምርት ዋጋዎች ጠይቁ...'
        },
        om: {
          hero_title: 'Irree irraa haaraa, gatii madaalawa',
          hero_desc: 'Midhaan dhihoo argadhu, gatii wal-bira qabi, geejjiba gaafadhu.',
          start_buying: 'Gurgurtaa jalqabi',
          i_am_farmer: 'Ani qotiyyoo dha',
          active_listings: 'Tarreewwan hojii',
          avg_price_today: 'Gatii giddugaleessa har\'aa',
          pickups_near_you: 'Gara si dhiyaatan',
          chat_placeholder: 'Gaaffii kee asitti galchi...'
        },
        ti: {
          hero_title: 'ካብ አገዳሲ ሓዲሽ ዋጋ ዝተወሰደ',
          hero_desc: 'ኣብ ካብ ንምርምር ዝተወሰዱ ምርታት ይፈልጉ፣ ዋጋታት ይመልከቱ።',
          start_buying: 'ጀምር ግዚኦም',
          i_am_farmer: 'ኣነ ኣብ እርሻ እየ',
          active_listings: 'ኣተሓሳስባታት',
          avg_price_today: 'መንገዲ ዋጋ ሎሚ',
          pickups_near_you: 'ናብ ክልተኻ ተራከቡ',
          chat_placeholder: 'ሕቶኻ ኣብዚ ጽሓፍ...'
        }
      };

      const defaultLang = localStorage.getItem('bagd_lang') || 'en';
      const langSelect = document.getElementById('langSelect');

      function applyLang(lang) {
        localStorage.setItem('bagd_lang', lang);
        document.querySelectorAll('[data-i18n]').forEach(el => {
          const key = el.getAttribute('data-i18n');
          if (translations[lang] && translations[lang][key]) {
            el.textContent = translations[lang][key];
          } else if (translations['en'][key]) {
            el.textContent = translations['en'][key];
          }
        });
        const chatInput = document.getElementById('chatInput');
        if (chatInput && translations[lang] && translations[lang].chat_placeholder) {
          chatInput.placeholder = translations[lang].chat_placeholder;
        }
        if (langSelect) langSelect.value = lang;
      }

      applyLang(defaultLang);

      if (langSelect) {
        langSelect.addEventListener('change', (e) => applyLang(e.target.value));
      }
    }

    // ========== Chart Functions ==========
    function initCharts() {
      try {
        const priceEl = document.getElementById('priceChart');
        const supplyEl = document.getElementById('supplyChart');
        
        if (priceEl && priceEl.getContext) {
          const ctx = priceEl.getContext('2d');
          new Chart(ctx, {
            type: 'line',
            data: {
              labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
              datasets: [{
                label: 'Maize Price (ETB/kg)',
                data: [18, 22, 20, 25, 23, 28],
                borderColor: '#36d399',
                tension: 0.3,
                fill: true,
                backgroundColor: function(context) {
                  const chart = context.chart;
                  const { ctx, chartArea } = chart;
                  if (!chartArea) return null;
                  const g = ctx.createLinearGradient(0, chartArea.bottom, 0, chartArea.top);
                  g.addColorStop(0, 'rgba(54,211,153,0.1)');
                  g.addColorStop(1, 'rgba(54,211,153,0.3)');
                  return g;
                }
              }]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                title: { display: true, text: 'Price Trends (Last 6 Months)' }
              }
            }
          });
        }
        
        if (supplyEl && supplyEl.getContext) {
          const ctx2 = supplyEl.getContext('2d');
          new Chart(ctx2, {
            type: 'bar',
            data: {
              labels: ['Maize', 'Teff', 'Wheat', 'Coffee', 'Barley'],
              datasets: [
                { label: 'Supply (tons)', data: [120, 85, 95, 45, 60], backgroundColor: 'rgba(54,211,153,0.7)' },
                { label: 'Demand (tons)', data: [135, 90, 110, 60, 50], backgroundColor: 'rgba(93,214,255,0.7)' }
              ]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                title: { display: true, text: 'Supply vs Demand' }
              }
            }
          });
        }
      } catch (e) {
        console.warn('Chart initialization failed:', e);
      }
    }

    // ========== DOM Content Loaded ==========
    document.addEventListener('DOMContentLoaded', function() {
      // Initialize theme
      initTheme();
      
      // Initialize language
      initLanguage();
      
      // Initialize charts
      initCharts();
      
      // Load products
      loadProducts();
      
      // Update cart count
      updateCartCount();
      
      // ========== Event Listeners ==========
      
      // Chat functionality
      const openChat = document.getElementById('openChat');
      const closeChat = document.getElementById('closeChat');
      const chatModal = document.getElementById('chatModal');
      const chatForm = document.getElementById('chatForm');
      const chatInput = document.getElementById('chatInput');
      const micBtn = document.getElementById('micBtn');

      if (openChat) {
        openChat.addEventListener('click', function() {
          if (chatModal) {
            chatModal.style.display = 'block';
            chatModal.setAttribute('aria-hidden', 'false');
            if (chatInput) chatInput.focus();
          }
        });
      }

      if (closeChat) {
        closeChat.addEventListener('click', function() {
          if (chatModal) {
            chatModal.style.display = 'none';
            chatModal.setAttribute('aria-hidden', 'true');
          }
          stopListening();
        });
      }

      if (micBtn) {
        micBtn.addEventListener('click', function() {
          if (isListening) {
            stopListening();
          } else {
            startListening();
          }
        });
      }

      if (chatForm) {
        chatForm.addEventListener('submit', async function(e) {
          e.preventDefault();
          const text = chatInput.value.trim();
          if (!text) return;

          // Display user message
          appendMessage(text, 'user', { preserveLineBreaks: true });
          chatInput.value = '';

          // Show typing indicator
          const typing = appendMessage('…', 'bot');

          // Get response
          const reply = await sendChatMessage(text);
          
          // Remove typing indicator and show response
          if (typing) typing.remove();
          appendMessage(reply, 'bot', { preserveLineBreaks: true });
          
          // Speak the response
          speakText(reply);
        });
      }

      // Close chat on Escape key
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && chatModal && chatModal.style.display === 'block') {
          chatModal.style.display = 'none';
          chatModal.setAttribute('aria-hidden', 'true');
          stopListening();
        }
      });

      // Add to cart functionality
      document.addEventListener('click', function(e) {
        if (e.target.classList.contains('add-to-cart')) {
          const card = e.target.closest('.card');
          const title = card.querySelector('h3').textContent;
          const priceText = card.querySelector('.price').textContent;
          const locationText = card.querySelector('.muted').textContent;
          
          // Extract data from card
          const cropMatch = title.match(/(.+?)\s*\(/);
          const varietyMatch = title.match(/\(([^)]+)\)/);
          
          const crop = cropMatch ? cropMatch[1].trim() : title;
          const variety = varietyMatch ? varietyMatch[1] : '';
          
          const price = parseFloat(priceText.match(/ETB ([\d.]+)/)[1]);
          const weightMatch = locationText.match(/([\d.]+)\s*kg/);
          const weight = weightMatch ? weightMatch[1] + ' kg' : 'N/A';
          const location = locationText.split('•')[0].trim();
          
          const cartItem = {
            id: Date.now(),
            crop: crop,
            variety: variety,
            price: price,
            weight: weight,
            storage_location: location,
            quantity: 1
          };
          
          addToCart(cartItem);
          showNotification(`${crop} added to cart!`, 'success');
        }
      });

      // Filter functionality
      const applyFiltersBtn = document.getElementById('apply-filters');
      const resetFiltersBtn = document.getElementById('reset-filters');

      if (applyFiltersBtn) {
        applyFiltersBtn.addEventListener('click', applyFilters);
      }

      if (resetFiltersBtn) {
        resetFiltersBtn.addEventListener('click', resetFilters);
      }
    });
  </script>
</body>
</html>
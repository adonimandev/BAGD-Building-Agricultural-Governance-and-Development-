<?php
// farmer.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/session.php';

// Check if user is logged in and is a farmer
if(!$user->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$currentUser = $user->getCurrentUser();
if($currentUser['user_type'] != 'farmer') {
    header('Location: ' . $currentUser['user_type'] . '.php');
    exit(); 
}

// Handle form submission via AJAX
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    header('Content-Type: application/json');
    
    $response = ["success" => false, "message" => ""];
    
    try {
        require_once 'config/database.php';
        $database = new Database();
        $conn = $database->getConnection();
        
        if (!$conn) {
            throw new Exception("Database connection failed");
        }
        
        // Validate required fields
        $required_fields = ['name', 'crop', 'variety', 'weight', 'price', 'harvest_date', 'storage_location'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("All fields are required");
            }
        }
        
        // Get form data
        $name = $_POST['name'];
        $crop = $_POST['crop'];
        $variety = $_POST['variety'];
        $weight = floatval($_POST['weight']);
        $price = floatval($_POST['price']);
        $harvest_date = $_POST['harvest_date'];
        $storage_location = $_POST['storage_location'];
        $farmer_id = $currentUser['id'];
        
        // Handle file upload
        $photo_name = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == UPLOAD_ERR_OK) {
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $file_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (!in_array($file_ext, $allowed)) {
                throw new Exception("Only JPG, PNG & GIF files are allowed");
            }
            
            if ($_FILES['photo']['size'] > 5000000) {
                throw new Exception("File too large (max 5MB)");
            }
            
            $photo_name = uniqid() . '.' . $file_ext;
            $target_file = $target_dir . $photo_name;
            
            if (!move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
                throw new Exception("Error uploading file");
            }
        }
        
        // Insert into database - FIXED BINDING TYPES
        $sql = "INSERT INTO products (farmer_id, name, crop, variety, weight, price, harvest_date, storage_location, photo, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Database prepare error: " . implode(" ", $conn->errorInfo()));
        }
        
        // CORRECT BINDING: i=integer, s=string, d=double
        // farmer_id (i), name(s), crop(s), variety(s), weight(d), price(d), harvest_date(s), storage_location(s), photo(s)
        $stmt->bindParam(1, $farmer_id, PDO::PARAM_INT);
        $stmt->bindParam(2, $name, PDO::PARAM_STR);
        $stmt->bindParam(3, $crop, PDO::PARAM_STR);
        $stmt->bindParam(4, $variety, PDO::PARAM_STR);
        $stmt->bindParam(5, $weight);
        $stmt->bindParam(6, $price);
        $stmt->bindParam(7, $harvest_date, PDO::PARAM_STR);
        $stmt->bindParam(8, $storage_location, PDO::PARAM_STR);
        $stmt->bindParam(9, $photo_name, PDO::PARAM_STR);
        
        if ($stmt->execute()) {
            $response["success"] = true;
            $response["message"] = "Product published successfully!";
        } else {
            throw new Exception("Execute error: " . implode(" ", $stmt->errorInfo()));
        }
        
    } catch (Exception $e) {
        $response["message"] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

$farmerLandListings = [];
$farmerLandTablesOk = false;
try {
    require_once __DIR__ . '/config/database.php';
    $ldb = new Database();
    $lc = $ldb->getConnection();
    $chk = $lc->query("SHOW TABLES LIKE 'land_listings'");
    if ($chk && $chk->rowCount() > 0) {
        $farmerLandTablesOk = true;
        $st = $lc->prepare('SELECT * FROM land_listings WHERE farmer_id = ? ORDER BY updated_at DESC');
        $st->execute([(int) $currentUser['id']]);
        $farmerLandListings = $st->fetchAll(PDO::FETCH_ASSOC);
        $imgSt = $lc->prepare('SELECT id, file_path FROM land_listing_images WHERE listing_id = ? ORDER BY sort_order, id');
        foreach ($farmerLandListings as &$fr) {
            $imgSt->execute([(int) $fr['id']]);
            $fr['_images'] = $imgSt->fetchAll(PDO::FETCH_ASSOC);
        }
        unset($fr);
    }
} catch (Throwable $e) {
    $farmerLandListings = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <script src="public/bagd-lang-theme.js"></script>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="theme-color" content="#0b1b13" />
  <title>BAGD — Farmer</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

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
  background: var(--surface);
  backdrop-filter: blur(12px);
  border: 1px solid var(--border);
  border-radius: 24px;
  padding: var(--space-xl);
  box-shadow: var(--shadow-md);
  margin-bottom: var(--space-xl);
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

.hero h1 {
  margin: 0 0 var(--space-sm) 0;
}

.hero p {
  font-size: 1.1rem;
  opacity: 0.9;
  margin: 0;
}

/* ========= Content Grid ========= */
.content-grid {
  display: grid;
  grid-template-columns: 350px 1fr;
  gap: var(--space-xl);
  margin: var(--space-2xl) 0;
}

/* Produce ↔ Land Empowerment sidebar transition */
.farmer-aside-tabs {
  position: relative;
  padding: 5px;
  border-radius: 999px;
  background: rgba(0, 0, 0, 0.2);
  border: 1px solid var(--border);
  gap: 4px !important;
}
[data-theme="light"] .farmer-aside-tabs {
  background: rgba(0, 0, 0, 0.04);
}
.farmer-aside-tab {
  flex: 1;
  min-width: 0;
  transition:
    background-color 0.35s cubic-bezier(0.4, 0, 0.2, 1),
    color 0.35s cubic-bezier(0.4, 0, 0.2, 1),
    box-shadow 0.35s cubic-bezier(0.4, 0, 0.2, 1),
    transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}
.farmer-aside-tab:hover:not(.btn-primary) {
  transform: translateY(-1px);
}
.farmer-aside-tab.btn-primary {
  box-shadow: 0 4px 18px rgba(54, 211, 153, 0.28);
}
.farmer-aside-stage {
  display: grid;
  grid-template-columns: 1fr;
  grid-template-rows: minmax(0, auto);
  position: relative;
}
.farmer-aside-pane {
  grid-row: 1;
  grid-column: 1;
  opacity: 0;
  visibility: hidden;
  transform: translateY(12px);
  pointer-events: none;
  z-index: 0;
  transition:
    opacity 0.42s cubic-bezier(0.4, 0, 0.2, 1),
    transform 0.42s cubic-bezier(0.4, 0, 0.2, 1),
    visibility 0.42s cubic-bezier(0.4, 0, 0.2, 1);
}
.farmer-aside-pane.is-active {
  opacity: 1;
  visibility: visible;
  transform: translateY(0);
  pointer-events: auto;
  z-index: 1;
}
@media (prefers-reduced-motion: reduce) {
  .farmer-aside-pane,
  .farmer-aside-tab {
    transition-duration: 0.01ms !important;
  }
  .farmer-aside-pane {
    transform: none !important;
  }
}

/* ========= Stats Grid ========= */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: var(--space-lg);
  margin: var(--space-2xl) 0;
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

input[type="file"].file-input {
  padding: var(--space-sm);
  background: var(--input-bg);
  border: 2px dashed var(--border);
  cursor: pointer;
}

input[type="file"].file-input:hover {
  border-color: var(--primary);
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

.card img {
  width: 100%;
  height: 200px;
  object-fit: cover;
  transition: var(--transition-base);
}

.card:hover img {
  transform: scale(1.05);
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

.actions button,
.actions a {
  flex: 1;
  justify-content: center;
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

.table tr:hover {
  background: var(--primary-light);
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

.modal-header {
  padding: var(--space-lg);
  border-bottom: 1px solid var(--border);
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: sticky;
  top: 0;
  background: var(--surface);
  border-radius: 24px 24px 0 0;
  backdrop-filter: blur(12px);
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
  transition: var(--transition-base);
}

.close-btn:hover {
  opacity: 1;
  background: rgba(255, 255, 255, 0.1);
  transform: rotate(90deg);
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
  backdrop-filter: blur(10px);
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

/* ========= Stars ========= */
.stars {
  color: #ffc107;
  margin-bottom: var(--space-sm);
}

.star {
  font-size: 1.2rem;
  cursor: pointer;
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

/* ========= Responsive Design ========= */
@media (max-width: 1024px) {
  .content-grid {
    grid-template-columns: 1fr;
  }
  
  .map-panel {
    height: 300px;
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
  
  .search {
    max-width: 100%;
  }
  
  .nav {
    justify-content: center;
    width: 100%;
  }
  
  .cards {
    grid-template-columns: 1fr;
  }
  
  .stats-grid {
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
</style>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <?php include 'navbar.php'; ?>

  <main id="main" class="container">
    <section class="hero glass">
      <h1 style="margin:0 0 8px 0">Farmer dashboard</h1>
      <p class="muted" style="margin:0">List produce for buyers, post land for verified institutions (Land Empowerment), and track orders.</p>
    </section>

    <section class="content-grid">
      <aside class="glass">
        <div class="farmer-aside-tabs" style="display:flex;margin-bottom:var(--space-lg);flex-wrap:wrap;">
          <button type="button" class="btn btn-primary farmer-aside-tab active" data-farmer-aside="produce" aria-selected="true" role="tab">Produce</button>
          <button type="button" class="btn btn-secondary farmer-aside-tab" data-farmer-aside="land" aria-selected="false" role="tab">Land Empowerment</button>
        </div>

        <div class="farmer-aside-stage">
        <div id="farmer-aside-produce" class="farmer-aside-pane is-active" role="tabpanel" aria-hidden="false">
        <h2 style="margin:0 0 var(--space-lg) 0">Create listing</h2>
        <form id="productForm" enctype="multipart/form-data">
          <label>
            <span>Your Name</span>
            <input type="text" name="name" placeholder="e.g. Alemayu" required />
          </label>
          
          <label>
            <span>Crop</span>
            <input type="text" name="crop" placeholder="e.g. Maize" required />
          </label>
          
          <label>
            <span>Variety</span>
            <input type="text" name="variety" placeholder="e.g. Yellow" required />
          </label>
          
          <label>
            <span>Weight (kg)</span>
            <input type="number" name="weight" placeholder="e.g. 540" required />
          </label>
          
          <label>
            <span>Price per kg (ETB)</span>
            <input type="number" name="price" placeholder="e.g. 24" required />
          </label>
          
          <label>
            <span>Harvest date</span>
            <input type="date" name="harvest_date" required />
          </label>
          
          <label>
            <span>Storage location</span>
            <input type="text" name="storage_location" placeholder="e.g. Oromia" required />
          </label>
          
          <label>
            <span>Photo</span>
            <input type="file" name="photo" class="file-input" accept="image/*" />
          </label>
          
          <button type="submit" class="btn btn-primary" id="publishProduct" style="width:100%;">Publish</button>
        </form>
        
        <div style="height:var(--space-md)"></div>
        
        <button class="btn btn-secondary" id="openAddProduct" style="width:100%;">Add new product (modal)</button>
        </div>

        <div id="farmer-aside-land" class="farmer-aside-pane" role="tabpanel" aria-hidden="true">
        <h2 style="margin:0 0 var(--space-sm) 0">Post land</h2>
        <p class="muted" style="font-size:0.88rem;margin:0 0 var(--space-lg) 0;line-height:1.45;">This listing appears on the public <a href="land_empower.php" style="color:var(--primary);">Land Empowerment</a> page and in every verified institution portal.</p>
        <?php if (!$farmerLandTablesOk): ?>
          <p class="muted" style="font-size:0.88rem;">Run <code style="font-size:0.85em;">install_land_empowerment.sql</code> on your database to enable land listings.</p>
        <?php else: ?>
        <form id="landListingForm" enctype="multipart/form-data">
          <label><span>Title</span><input type="text" name="title" required placeholder="e.g. Fallow plot near river" /></label>
          <label><span>Region</span><input type="text" name="region" required placeholder="e.g. Oromia" /></label>
          <label><span>Woreda</span><input type="text" name="woreda" placeholder="Optional" /></label>
          <label><span>GPS latitude (optional)</span><input type="number" step="any" name="gps_lat" placeholder="9.032" /></label>
          <label><span>GPS longitude (optional)</span><input type="number" step="any" name="gps_lng" placeholder="38.748" /></label>
          <label><span>Land size (hectares)</span><input type="number" name="land_size_hectares" step="0.01" min="0.01" required placeholder="e.g. 3.5" /></label>
          <label><span>Soil type</span><input type="text" name="soil_type" placeholder="e.g. clay loam" /></label>
          <label><span>Water availability</span><input type="text" name="water_availability" placeholder="e.g. seasonal stream" /></label>
          <label><span>Current condition</span><input type="text" name="land_condition" placeholder="e.g. fallow 2 years" /></label>
          <label><span>Description</span><textarea name="description" rows="4" required placeholder="Access, tenure, crops considered, etc." style="width:100%;padding:12px;border-radius:12px;border:2px solid var(--border);background:var(--input-bg);color:var(--input-text);font-family:inherit;resize:vertical;"></textarea></label>
          <label><span>Photos (optional)</span><input type="file" name="images[]" class="file-input" accept="image/*" multiple /></label>
          <button type="submit" class="btn btn-primary" id="publishLandBtn" style="width:100%;">Publish land listing</button>
        </form>
        <?php endif; ?>
        </div>
        </div>
      </aside>

      <section>
        <div class="cards" id="products-container">
          <!-- Products will be loaded here dynamically -->
        </div>

        <div class="glass" style="margin-top:var(--space-xl);">
          <h2 style="margin:0 0 var(--space-sm) 0">🌱 Land Empowerment listings</h2>
          <p class="muted" style="margin:0 0 var(--space-md) 0;font-size:0.92rem;">Listed here are visible to all institutions on their Land Empowerment dashboard and on the public directory.</p>
          <p class="muted" style="margin:0 0 var(--space-lg) 0;font-size:0.9rem;">
            <a href="le_farmer_dashboard.php#messages" style="color:var(--primary);font-weight:600;">Messages &amp; proposals from institutions</a> — open this page to read and reply when NGOs or investors contact you about your land.
          </p>
          <?php if (!$farmerLandTablesOk): ?>
            <p class="muted" style="font-size:0.9rem;">Import <code>install_land_empowerment.sql</code> to use this feature.</p>
          <?php elseif (empty($farmerLandListings)): ?>
            <p class="muted" style="text-align:center;padding:var(--space-xl);">No land posted yet. Use <strong>Land Empowerment</strong> in the sidebar to publish.</p>
          <?php else: ?>
          <div class="cards" id="farmer-land-cards" style="grid-template-columns:repeat(auto-fill,minmax(260px,1fr));">
            <?php foreach ($farmerLandListings as $fl):
                $bg = !empty($fl['_images'][0]['file_path']) ? 'background-image:url(\'' . htmlspecialchars($fl['_images'][0]['file_path'], ENT_QUOTES, 'UTF-8') . '\');background-size:cover;background-position:center;' : '';
                $editPayload = htmlspecialchars(json_encode([
                    'id' => (int) $fl['id'],
                    'title' => $fl['title'],
                    'region' => $fl['region'],
                    'woreda' => $fl['woreda'],
                    'gps_lat' => $fl['gps_lat'],
                    'gps_lng' => $fl['gps_lng'],
                    'land_size_hectares' => $fl['land_size_hectares'],
                    'soil_type' => $fl['soil_type'],
                    'water_availability' => $fl['water_availability'],
                    'land_condition' => $fl['land_condition'],
                    'description' => $fl['description'],
                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                ?>
            <article class="card" data-land-id="<?php echo (int) $fl['id']; ?>">
              <div style="height:140px;background:linear-gradient(45deg,#1a4d3a,#36d399);<?php echo $bg; ?>"></div>
              <div class="card-body">
                <h3 style="margin:0 0 6px 0;font-size:1.05rem;"><?php echo htmlspecialchars($fl['title']); ?></h3>
                <p class="muted" style="font-size:0.85rem;margin:0;"><?php echo htmlspecialchars($fl['region']); ?><?php echo $fl['woreda'] ? ' · ' . htmlspecialchars($fl['woreda']) : ''; ?> · <?php echo htmlspecialchars((string) $fl['land_size_hectares']); ?> ha</p>
                <div class="actions" style="margin-top:var(--space-md);">
                  <button type="button" class="btn btn-secondary land-listing-edit" data-edit="<?php echo $editPayload; ?>">Edit</button>
                  <button type="button" class="btn btn-primary land-listing-delete" data-id="<?php echo (int) $fl['id']; ?>" style="background:var(--error);border-color:var(--error);">Delete</button>
                </div>
              </div>
            </article>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <div class="glass">
          <h2 style="margin:0 0 var(--space-lg) 0">Incoming orders</h2>
          <table class="table">
            <thead>
              <tr>
                <th>Order</th>
                <th>Buyer</th>
                <th>Qty</th>
                <th>Total</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="ordersTableBody">
              <tr>
                <td colspan="6" style="text-align:center">Loading orders...</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="glass" style="margin-top:var(--space-xl);">
          <h2 style="margin:0 0 var(--space-lg) 0">Offers & proposals</h2>
          <p class="muted">Buyers can send offers on your products. Accept, reject, or counter to create a connected order with tracking.</p>
          <table class="table">
            <thead>
              <tr>
                <th>Product</th>
                <th>Buyer</th>
                <th>Qty</th>
                <th>Offer</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="offersTableBody">
              <tr><td colspan="6" style="text-align:center">Loading offers...</td></tr>
            </tbody>
          </table>
        </div>

        <div class="stats-grid">
          <div class="stat">
            <div class="stat-num" id="totalEarnings">ETB 0</div>
            <div class="stat-label">Total earnings</div>
          </div>
          <div class="stat">
            <div class="stat-num" id="activeListings">0</div>
            <div class="stat-label">Active listings</div>
          </div>
          <div class="stat">
            <div class="stat-num" id="farmerRating">0★</div>
            <div class="stat-label">Rating</div>
          </div>
        </div>

        <div class="glass">
          <h2 style="margin:0 0 var(--space-lg) 0">Delivery requests</h2>
          <p class="muted">Request a pickup from your storage to buyer dropoff.</p>
          
          <div style="display:grid; gap:var(--space-md);">
            <input type="number" id="order_id" min="1" placeholder="Numeric order ID (from table above)">
            <input type="text" id="pickup_location" placeholder="Pickup location (e.g. farm / storage)">
            <input type="text" id="dropoff_location" placeholder="Dropoff (buyer area / city)">
            <button class="btn btn-primary" id="requestPickupBtn">Request hauler pickup</button>
          </div>
        </div>

        <div class="glass">
          <h2 style="margin:0 0 var(--space-lg) 0">Sales history</h2>
          <table class="table">
            <thead>
              <tr>
                <th>Date</th>
                <th>Product</th>
                <th>Qty</th>
                <th>Amount</th>
              </tr>
            </thead>
            <tbody id="salesHistoryBody">
              <tr>
                <td colspan="4" style="text-align:center">No sales yet</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="glass">
          <h2 style="margin:0 0 var(--space-lg) 0">Earnings & payouts</h2>
          
          <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:var(--space-xl);">
            <div>
              <div class="muted">Current balance</div>
              <div class="stat-num" id="currentBalance">ETB 0</div>
            </div>
            <button class="btn btn-primary" id="openWithdraw">Withdraw</button>
          </div>
          
          <h3 style="margin:0 0 var(--space-md) 0">Payout history</h3>
          <table class="table" style="margin-bottom:var(--space-xl);">
            <thead>
              <tr>
                <th>Date</th>
                <th>Method</th>
                <th>Amount</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody id="payoutHistoryBody">
              <tr>
                <td colspan="4" style="text-align:center">No payouts yet</td>
              </tr>
            </tbody>
          </table>
          
          <h3 style="margin:0 0 var(--space-md) 0">Payout settings</h3>
          <label>
            <span>Bank or Mobile Money</span>
            <input type="text" id="payoutAccount" placeholder="Telebirr / Bank Account" />
          </label>
          
          <button class="btn btn-primary" id="savePayoutSettings">Save</button>
        </div>
      </section>
    </section>
  </main>

  <!-- Modals -->
  <div class="modal" id="modalAddProduct" aria-hidden="true">
    <div class="modal-card">
      <div class="modal-header">
        <strong>Add Product</strong>
        <button class="close-btn" data-close="modalAddProduct">×</button>
      </div>
      <div class="modal-body">
        <label>
          <span>Crop</span>
          <input type="text" id="modalCrop" placeholder="Maize"/>
        </label>
        <label>
          <span>Weight (kg)</span>
          <input type="number" id="modalWeight" placeholder="100"/>
        </label>
        <label>
          <span>Price per kg</span>
          <input type="number" id="modalPrice" placeholder="24"/>
        </label>
        <label>
          <span>Location</span>
          <input type="text" id="modalLocation" placeholder="Oromia"/>
        </label>
        <label>
          <span>Photo</span>
          <input type="file" id="modalPhoto" class="file-input"/>
        </label>
        <button class="btn btn-primary" id="addProductConfirm" style="width:100%;">Add</button>
      </div>
    </div>
  </div>

  <div class="modal" id="modalRequestPickup" aria-hidden="true">
    <div class="modal-card">
      <div class="modal-header">
        <strong>Request Pickup</strong>
        <button class="close-btn" data-close="modalRequestPickup">×</button>
      </div>
      <div class="modal-body">
        <label>
          <span>Order ID (number)</span>
          <input type="number" id="modalOrderId" min="1" placeholder="e.g. 42"/>
        </label>
        <label>
          <span>Pickup location</span>
          <input type="text" id="modalPickup" placeholder="Oromia storage"/>
        </label>
        <label>
          <span>Dropoff location</span>
          <input type="text" id="modalDropoff" placeholder="Addis buyer"/>
        </label>
        <button class="btn btn-primary" id="requestPickupConfirm" style="width:100%;">Request</button>
      </div>
    </div>
  </div>

  <div class="modal" id="modalOfferAction" aria-hidden="true">
    <div class="modal-card">
      <div class="modal-header">
        <strong>Offer</strong>
        <button class="close-btn" data-close="modalOfferAction">×</button>
      </div>
      <div class="modal-body">
        <div class="chip" id="offerActionInfo">Offer</div>
        <input type="hidden" id="offerActionId" value="">
        <div style="height:10px"></div>
        <label><span>Counter quantity (kg) (optional)</span><input type="number" id="offerCounterQty" placeholder="e.g. 50"></label>
        <label><span>Counter price per kg (ETB) (optional)</span><input type="number" id="offerCounterPrice" placeholder="e.g. 30"></label>
        <label><span>Message (optional)</span><input type="text" id="offerActionMsg" placeholder="Short note to buyer"></label>
        <div style="height:12px"></div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <button class="btn btn-primary" id="offerAcceptBtn" style="flex:1;">Accept</button>
          <button class="btn btn-secondary" id="offerCounterBtn" style="flex:1;">Counter</button>
          <button class="btn btn-primary" id="offerRejectBtn" style="flex:1; background:var(--error); border-color:var(--error);">Reject</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal" id="modalWithdraw" aria-hidden="true">
    <div class="modal-card">
      <div class="modal-header">
        <strong>Withdraw</strong>
        <button class="close-btn" data-close="modalWithdraw">×</button>
      </div>
      <div class="modal-body">
        <label>
          <span>Amount (ETB)</span>
          <input type="number" id="withdrawAmount" placeholder="1000"/>
        </label>
        <label>
          <span>Method</span>
          <select id="withdrawMethod">
            <option>Telebirr</option>
            <option>Bank</option>
          </select>
        </label>
        <button class="btn btn-primary" id="withdrawConfirm" style="width:100%;">Withdraw</button>
      </div>
    </div>
  </div>

  <!-- Edit land listing (Land Empowerment) -->
  <div class="modal" id="modalEditLand" aria-hidden="true">
    <div class="modal-card">
      <div class="modal-header">
        <strong>Edit land listing</strong>
        <button class="close-btn" data-close="modalEditLand">×</button>
      </div>
      <div class="modal-body">
        <form id="editLandForm" enctype="multipart/form-data">
          <input type="hidden" name="listing_id" id="editLandId" value="" />
          <label><span>Title</span><input type="text" name="title" id="editLandTitle" required /></label>
          <label><span>Region</span><input type="text" name="region" id="editLandRegion" required /></label>
          <label><span>Woreda</span><input type="text" name="woreda" id="editLandWoreda" /></label>
          <label><span>GPS latitude</span><input type="number" step="any" name="gps_lat" id="editLandLat" /></label>
          <label><span>GPS longitude</span><input type="number" step="any" name="gps_lng" id="editLandLng" /></label>
          <label><span>Land size (ha)</span><input type="number" name="land_size_hectares" id="editLandSize" step="0.01" min="0.01" required /></label>
          <label><span>Soil type</span><input type="text" name="soil_type" id="editLandSoil" /></label>
          <label><span>Water availability</span><input type="text" name="water_availability" id="editLandWater" /></label>
          <label><span>Current condition</span><input type="text" name="land_condition" id="editLandCondition" /></label>
          <label><span>Description</span><textarea name="description" id="editLandDesc" rows="4" required style="width:100%;padding:12px;border-radius:12px;border:2px solid var(--border);background:var(--input-bg);color:var(--input-text);font-family:inherit;"></textarea></label>
          <label><span>Add photos (optional)</span><input type="file" name="images[]" accept="image/*" multiple class="file-input" /></label>
          <button type="submit" class="btn btn-primary" style="width:100%;">Save changes</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Product Modal -->
  <div class="modal" id="modalEditProduct" aria-hidden="true">
    <div class="modal-card">
      <div class="modal-header">
        <strong>Edit Product</strong>
        <button class="close-btn" data-close="modalEditProduct">×</button>
      </div>
      <div class="modal-body">
        <form id="editProductForm">
          <input type="hidden" id="editProductId" name="id">
          <label>
            <span>Crop</span>
            <input type="text" id="editCrop" name="crop" required>
          </label>
          <label>
            <span>Variety</span>
            <input type="text" id="editVariety" name="variety" required>
          </label>
          <label>
            <span>Weight (kg)</span>
            <input type="number" id="editWeight" name="weight" required>
          </label>
          <label>
            <span>Price per kg (ETB)</span>
            <input type="number" id="editPrice" name="price" required>
          </label>
          <label>
            <span>Harvest date</span>
            <input type="date" id="editHarvestDate" name="harvest_date" required>
          </label>
          <label>
            <span>Storage location</span>
            <input type="text" id="editStorageLocation" name="storage_location" required>
          </label>
          <button type="submit" class="btn btn-primary" style="width:100%;">Update Product</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Notification -->
  <div class="notification" id="notification">
    <span class="notification-icon" id="notificationIcon">ℹ️</span>
    <span id="notificationMessage">Notification message</span>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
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
      }
      applyTheme(currentTheme);

      if (themeToggle) {
        themeToggle.addEventListener('click', function() {
          currentTheme = currentTheme === 'dark' ? 'light' : 'dark';
          applyTheme(currentTheme);
        });
      }

      // ===========================
      // Notification Function
      // ===========================
      function showNotification(message, type = 'info') {
        const notification = document.getElementById('notification');
        const messageEl = document.getElementById('notificationMessage');

        if(!notification || !messageEl) return;

        messageEl.textContent = message;
        notification.className = 'notification ' + type;
        notification.classList.add('show');

        setTimeout(() => {
          notification.classList.remove('show');
        }, 3000);
      }

      // ===========================
      // Product Form Submission - FIXED
      // ===========================
      const productForm = document.getElementById('productForm');
      if(productForm){
        productForm.addEventListener('submit', function(e){
            e.preventDefault();
            const formData = new FormData(this);
            const publishBtn = document.getElementById('publishProduct');
            const originalText = publishBtn.textContent;

            publishBtn.textContent = 'Publishing...';
            publishBtn.disabled = true;

            fetch('farmer.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success){
                    showNotification('Product published successfully!', 'success');
                    this.reset();
                    loadFarmerProducts();
                } else {
                    showNotification('Error: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Network error. Please try again.', 'error');
            })
            .finally(() => {
                publishBtn.textContent = originalText;
                publishBtn.disabled = false;
            });
        });
      }

      // ===========================
      // Load Farmer Products
      // ===========================
      function loadFarmerProducts(){
        fetch('get_products.php')
        .then(res => res.json())
        .then(data => {
          if(data.success){
            displayProducts(data.products);
            // Update active listings count
            document.getElementById('activeListings').textContent = data.products.length;
          } else {
            console.error('Error loading products:', data.message);
          }
        })
        .catch(err => console.error('Network error:', err));
      }

      function displayProducts(products){
        const cardsContainer = document.querySelector('.cards');
        if(!cardsContainer) return;
        cardsContainer.innerHTML = '';
        if(products.length === 0) {
          cardsContainer.innerHTML = '<div class="glass" style="text-align:center; padding:var(--space-xl);">No products yet. Create your first listing!</div>';
          return;
        }
        products.forEach(product => {
          cardsContainer.appendChild(createProductCard(product));
        });
      }

      function createProductCard(product){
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
              <button class="btn btn-secondary product-edit" data-id="${product.id}">Edit</button>
              <button class="btn btn-primary product-remove" data-id="${product.id}">Remove</button>
            </div>
          </div>`;
        return article;
      }

      function getGradientForCrop(crop){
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

      // ===========================
      // Edit & Remove Product Functions
      // ===========================
      function editProduct(productId){
        fetch(`get_product.php?id=${productId}`)
        .then(res => res.json())
        .then(data => {
          if(data.success){
            openEditModal(data.product);
          } else showNotification('Error loading product: ' + data.message, 'error');
        })
        .catch(err => console.error('Network error:', err));
      }

      function removeProduct(productId){
        if(confirm('Are you sure you want to remove this product?')){
          fetch('delete_product.php', {
            method: 'POST',
            headers: { 'Content-Type':'application/json' },
            body: JSON.stringify({ id: productId })
          })
          .then(res => res.json())
          .then(data => {
            if(data.success){
              showNotification('Product removed successfully!', 'success');
              loadFarmerProducts();
            } else showNotification('Error removing product: ' + data.message, 'error');
          })
          .catch(err => console.error('Network error:', err));
        }
      }

      function openEditModal(product){
        document.getElementById('editProductId').value = product.id;
        document.getElementById('editCrop').value = product.crop;
        document.getElementById('editVariety').value = product.variety;
        document.getElementById('editWeight').value = product.weight;
        document.getElementById('editPrice').value = product.price;
        document.getElementById('editHarvestDate').value = product.harvest_date;
        document.getElementById('editStorageLocation').value = product.storage_location;
        document.getElementById('modalEditProduct').style.display = 'flex';
      }

      // ===========================
      // Modals Handling
      // ===========================
      document.querySelectorAll('[data-close]').forEach(button => {
        button.addEventListener('click', function(){
          const modalId = this.getAttribute('data-close');
          const modal = document.getElementById(modalId);
          if(modal) modal.style.display = 'none';
        });
      });

      const modalButtons = [
        { btn: 'openAddProduct', modal: 'modalAddProduct' },
        { btn: 'openRequestPickup', modal: 'modalRequestPickup' },
        { btn: 'openWithdraw', modal: 'modalWithdraw' }
      ];

      modalButtons.forEach(({btn, modal}) => {
        const button = document.getElementById(btn);
        const modalEl = document.getElementById(modal);
        if(button && modalEl){
          button.addEventListener('click', () => modalEl.style.display = 'flex');
        }
      });

      document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e){
          if(e.target === this) this.style.display = 'none';
        });
      });

      // ===========================
      // Request Pickup
      // ===========================
      var farmerOrdersCache = {};

      function loadFarmerOrders() {
        fetch('get_farmer_orders.php')
          .then(function(r) { return r.json(); })
          .then(function(data) {
            var body = document.getElementById('ordersTableBody');
            if (!body) return;
            if (!data.success) {
              body.innerHTML = '<tr><td colspan="6" style="text-align:center">Could not load orders</td></tr>';
              return;
            }
            farmerOrdersCache = {};
            var rows = [];
            data.pending.forEach(function(o) {
              rows.push('<tr><td>' + o.order_number + '</td><td>' + (o.buyer_name || '') + '</td><td>' + o.quantity + ' kg</td><td>ETB ' + parseFloat(o.total_amount).toFixed(2) + '</td><td>Pending</td><td><button type="button" class="btn btn-primary accept-farmer-order" data-id="' + o.id + '">Accept</button></td></tr>');
            });
            data.active.forEach(function(o) {
              farmerOrdersCache[o.id] = {
                pickup: o.storage_location || '',
                drop: (o.delivery_address || '').split(',')[0] || o.delivery_address || ''
              };
              var del = o.delivery_status || '';
              var haulerInfo = o.hauler_name ? o.hauler_name : '—';
              var statusCell = del ? String(del).replace(/_/g, ' ') : 'Accepted';
              var action = '';
              if (!del) {
                action = '<button type="button" class="btn btn-primary req-haul" data-id="' + o.id + '">Request hauler</button>';
              } else if (del === 'pending') {
                action = '<span class="muted">Waiting for hauler</span>';
              } else if (del === 'accepted') {
                action = '<span class="muted">Hauler assigned</span>';
              } else if (del === 'picked_up') {
                action = '<span class="muted">En route to buyer</span>';
              } else {
                action = '<span class="muted">' + String(del) + '</span>';
              }
              rows.push('<tr><td>' + o.order_number + '</td><td>' + (o.buyer_name || '') + '</td><td>' + o.quantity + ' kg</td><td>ETB ' + parseFloat(o.total_amount).toFixed(2) + '</td><td>' + statusCell + '</td><td>' + action + ' <small class="muted">' + haulerInfo + '</small></td></tr>');
            });
            body.innerHTML = rows.length ? rows.join('') : '<tr><td colspan="6" style="text-align:center">No open orders</td></tr>';
          })
          .catch(function() {
            var b = document.getElementById('ordersTableBody');
            if (b) b.innerHTML = '<tr><td colspan="6" style="text-align:center">Network error</td></tr>';
          });
      }

      // ===========================
      // Offers & proposals
      // ===========================
      var farmerOffersCache = {};

      function loadFarmerOffers() {
        fetch('offers/list_my_offers.php')
          .then(function(r) { return r.json(); })
          .then(function(data) {
            var body = document.getElementById('offersTableBody');
            if (!body) return;
            if (!data.success) {
              body.innerHTML = '<tr><td colspan="6" style="text-align:center">Could not load offers</td></tr>';
              return;
            }
            farmerOffersCache = {};
            var rows = [];
            (data.offers || []).forEach(function(o) {
              farmerOffersCache[o.id] = o;
              var prod = (o.crop || 'Product') + (o.variety ? (' (' + o.variety + ')') : '');
              var buyer = o.buyer_name || '';
              var status = (o.status || '').replace(/_/g, ' ');
              var act = '';
              if (o.status === 'open' || o.status === 'countered') {
                act = '<button type="button" class="btn btn-primary offer-action" data-id="' + o.id + '">Open</button>';
              } else {
                act = '<span class="muted">—</span>';
              }
              rows.push(
                '<tr>' +
                '<td>' + prod + '</td>' +
                '<td>' + buyer + '</td>' +
                '<td>' + parseFloat(o.quantity).toFixed(2) + ' kg</td>' +
                '<td>ETB ' + parseFloat(o.offer_price).toFixed(2) + '/kg</td>' +
                '<td>' + status + '</td>' +
                '<td>' + act + '</td>' +
                '</tr>'
              );
            });
            body.innerHTML = rows.length ? rows.join('') : '<tr><td colspan="6" style="text-align:center">No offers yet</td></tr>';
          })
          .catch(function() {
            var b = document.getElementById('offersTableBody');
            if (b) b.innerHTML = '<tr><td colspan="6" style="text-align:center">Network error</td></tr>';
          });
      }

      document.addEventListener('click', function(e) {
        if (e.target.classList.contains('accept-farmer-order')) {
          var oid = parseInt(e.target.getAttribute('data-id'), 10);
          fetch('accept_order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: oid })
          })
            .then(function(r) { return r.json(); })
            .then(function(d) {
              showNotification(d.message, d.success ? 'success' : 'error');
              if (d.success) loadFarmerOrders();
            });
        }
        if (e.target.classList.contains('req-haul')) {
          var id = e.target.getAttribute('data-id');
          var info = farmerOrdersCache[id] || {};
          var m = document.getElementById('modalRequestPickup');
          if (document.getElementById('modalOrderId')) document.getElementById('modalOrderId').value = id;
          if (document.getElementById('modalPickup')) document.getElementById('modalPickup').value = info.pickup || '';
          if (document.getElementById('modalDropoff')) document.getElementById('modalDropoff').value = info.drop || '';
          if (m) m.style.display = 'flex';
        }
        if (e.target.classList.contains('offer-action')) {
          var oid = parseInt(e.target.getAttribute('data-id'), 10);
          var o = farmerOffersCache[oid];
          if (!o) return;
          document.getElementById('offerActionId').value = String(oid);
          document.getElementById('offerCounterQty').value = '';
          document.getElementById('offerCounterPrice').value = '';
          document.getElementById('offerActionMsg').value = '';
          var info = document.getElementById('offerActionInfo');
          if (info) {
            info.textContent = (o.crop || 'Product') + (o.variety ? (' (' + o.variety + ')') : '') +
              ' • ' + (o.buyer_name || '') +
              ' • ' + parseFloat(o.quantity).toFixed(2) + ' kg @ ETB ' + parseFloat(o.offer_price).toFixed(2) + '/kg';
          }
          var m = document.getElementById('modalOfferAction');
          if (m) m.style.display = 'flex';
        }
      });

      function doOfferAction(action) {
        var offerId = parseInt(document.getElementById('offerActionId').value || '0', 10);
        if (!offerId) return;
        var msg = (document.getElementById('offerActionMsg').value || '').trim();
        var payload = { offer_id: offerId, action: action, message: msg };
        if (action === 'counter') {
          var cq = Number(document.getElementById('offerCounterQty').value || 0);
          var cp = Number(document.getElementById('offerCounterPrice').value || 0);
          if (cq > 0) payload.quantity = cq;
          if (cp > 0) payload.offer_price = cp;
        }
        fetch('offers/action.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        })
          .then(function(r) { return r.json(); })
          .then(function(d) {
            showNotification(d.success ? 'Updated' : (d.message || 'Failed'), d.success ? 'success' : 'error');
            if (d.success) {
              var m = document.getElementById('modalOfferAction');
              if (m) m.style.display = 'none';
              loadFarmerOffers();
              loadFarmerOrders(); // accepted offer creates an order
            }
          })
          .catch(function() { showNotification('Network error', 'error'); });
      }

      var offerAcceptBtn = document.getElementById('offerAcceptBtn');
      if (offerAcceptBtn) offerAcceptBtn.addEventListener('click', function() { doOfferAction('accept'); });
      var offerRejectBtn = document.getElementById('offerRejectBtn');
      if (offerRejectBtn) offerRejectBtn.addEventListener('click', function() { doOfferAction('reject'); });
      var offerCounterBtn = document.getElementById('offerCounterBtn');
      if (offerCounterBtn) offerCounterBtn.addEventListener('click', function() { doOfferAction('counter'); });

      var requestPickupConfirm = document.getElementById('requestPickupConfirm');
      if (requestPickupConfirm) {
        requestPickupConfirm.addEventListener('click', function() {
          var order_id = parseInt(document.getElementById('modalOrderId').value, 10);
          var pickup = (document.getElementById('modalPickup').value || '').trim();
          var dropoff = (document.getElementById('modalDropoff').value || '').trim();
          if (!order_id || !pickup || !dropoff) {
            showNotification('Fill order ID, pickup, and dropoff.', 'error');
            return;
          }
          fetch('request_delivery.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: order_id, pickup_location: pickup, dropoff_location: dropoff })
          })
            .then(function(r) { return r.json(); })
            .then(function(data) {
              showNotification(data.message, data.success ? 'success' : 'error');
              if (data.success) {
                document.getElementById('modalRequestPickup').style.display = 'none';
                loadFarmerOrders();
              }
            })
            .catch(function() { showNotification('Network error', 'error'); });
        });
      }

      const pickupBtn = document.getElementById('requestPickupBtn');
      if(pickupBtn){
        pickupBtn.addEventListener('click', function(){
          const order_id = parseInt(document.getElementById('order_id')?.value, 10);
          const pickup = document.getElementById('pickup_location')?.value?.trim();
          const dropoff = document.getElementById('dropoff_location')?.value?.trim();

          if(!order_id || !pickup || !dropoff){
            showNotification('Please fill all fields.', 'error');
            return;
          }

          fetch('request_delivery.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ order_id: order_id, pickup_location: pickup, dropoff_location: dropoff })
          })
          .then(res => res.json())
          .then(data => {
            showNotification(data.message, data.success ? 'success' : 'error');
            if(data.success){
              document.getElementById('order_id').value = '';
              document.getElementById('pickup_location').value = '';
              document.getElementById('dropoff_location').value = '';
              loadFarmerOrders();
            }
          })
          .catch(err => showNotification('Network error: ' + err.message, 'error'));
        });
      }

      document.addEventListener('click', function(e){
        if(e.target.classList.contains('product-edit')){
          const productId = e.target.getAttribute('data-id');
          editProduct(productId);
        }
        if(e.target.classList.contains('product-remove')){
          const productId = e.target.getAttribute('data-id');
          removeProduct(productId);
        }
      });

      // Produce / Land Empowerment sidebar tabs (crossfade + slide)
      document.querySelectorAll('.farmer-aside-tab').forEach(function(tab) {
        tab.addEventListener('click', function() {
          var key = tab.getAttribute('data-farmer-aside');
          document.querySelectorAll('.farmer-aside-tab').forEach(function(t) {
            t.classList.remove('btn-primary', 'active');
            t.classList.add('btn-secondary');
            t.setAttribute('aria-selected', 'false');
          });
          tab.classList.remove('btn-secondary');
          tab.classList.add('btn-primary', 'active');
          tab.setAttribute('aria-selected', 'true');
          document.querySelectorAll('.farmer-aside-pane').forEach(function(p) {
            p.classList.remove('is-active');
            p.setAttribute('aria-hidden', 'true');
          });
          var pane = document.getElementById('farmer-aside-' + key);
          if (pane) {
            void pane.offsetWidth;
            pane.classList.add('is-active');
            pane.setAttribute('aria-hidden', 'false');
          }
        });
      });

      var landListingForm = document.getElementById('landListingForm');
      if (landListingForm) {
        landListingForm.addEventListener('submit', function(e) {
          e.preventDefault();
          var btn = document.getElementById('publishLandBtn');
          var fd = new FormData(landListingForm);
          if (btn) { btn.disabled = true; btn.textContent = 'Publishing…'; }
          fetch('le_save_listing.php', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
              if (data.success) {
                showNotification('Land listing published. It appears for all institutions.', 'success');
                landListingForm.reset();
                window.location.reload();
              } else {
                showNotification(data.message || 'Could not save land listing', 'error');
              }
            })
            .catch(function() { showNotification('Network error', 'error'); })
            .finally(function() {
              if (btn) { btn.disabled = false; btn.textContent = 'Publish land listing'; }
            });
        });
      }

      document.addEventListener('click', function(e) {
        if (e.target.classList.contains('land-listing-delete')) {
          var lid = e.target.getAttribute('data-id');
          if (!lid || !confirm('Delete this land listing? It will be removed from institution dashboards.')) return;
          var fd = new FormData();
          fd.append('listing_id', lid);
          fetch('le_delete_listing.php', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(d) {
              if (d.success) {
                showNotification('Land listing removed', 'success');
                window.location.reload();
              } else {
                showNotification(d.message || 'Delete failed', 'error');
              }
            })
            .catch(function() { showNotification('Network error', 'error'); });
        }
        if (e.target.classList.contains('land-listing-edit')) {
          var raw = e.target.getAttribute('data-edit');
          if (!raw) return;
          try {
            var o = JSON.parse(raw);
            document.getElementById('editLandId').value = o.id;
            document.getElementById('editLandTitle').value = o.title || '';
            document.getElementById('editLandRegion').value = o.region || '';
            document.getElementById('editLandWoreda').value = o.woreda || '';
            document.getElementById('editLandLat').value = o.gps_lat != null && o.gps_lat !== '' ? o.gps_lat : '';
            document.getElementById('editLandLng').value = o.gps_lng != null && o.gps_lng !== '' ? o.gps_lng : '';
            document.getElementById('editLandSize').value = o.land_size_hectares || '';
            document.getElementById('editLandSoil').value = o.soil_type || '';
            document.getElementById('editLandWater').value = o.water_availability || '';
            document.getElementById('editLandCondition').value = o.land_condition || '';
            document.getElementById('editLandDesc').value = o.description || '';
            var m = document.getElementById('modalEditLand');
            if (m) m.style.display = 'flex';
          } catch (err) {
            showNotification('Could not open land editor', 'error');
          }
        }
      });

      var editLandForm = document.getElementById('editLandForm');
      if (editLandForm) {
        editLandForm.addEventListener('submit', function(e) {
          e.preventDefault();
          var fd = new FormData(editLandForm);
          fetch('le_save_listing.php', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
              if (data.success) {
                showNotification('Land listing updated', 'success');
                var ml = document.getElementById('modalEditLand');
                if (ml) ml.style.display = 'none';
                window.location.reload();
              } else {
                showNotification(data.message || 'Update failed', 'error');
              }
            })
            .catch(function() { showNotification('Network error', 'error'); });
        });
      }

      // Load products and orders initially
      loadFarmerProducts();
      loadFarmerOrders();
      loadFarmerOffers();
    });
  </script>
</body>
</html>
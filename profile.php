<?php
// profile.php
require_once 'config/session.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get database connection
require_once 'config/database.php';
$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die('Database connection error. Please try again later.');
}

$user_id = $_SESSION['user_id'];

// Fetch user data - using your actual table structure with PDO
$query = "SELECT id, full_name, email, phone, password, user_type, created_at, last_login, is_active,
          COALESCE(username, full_name) as username,
          COALESCE(bio, '') as bio,
          COALESCE(location, '') as location,
          COALESCE(profile_image, '') as profile_image
          FROM users WHERE id = :user_id";

$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die('User not found');
}

// Handle profile update
$update_success = false;
$update_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $username = trim($_POST['username'] ?? '');
    
    // Validation
    if (empty($full_name)) {
        $update_error = "Full name is required";
    } elseif (empty($phone)) {
        $update_error = "Phone number is required";
    } elseif (empty($username)) {
        $update_error = "Username is required";
    }
    
    // Check if username is already taken (excluding current user)
    if (empty($update_error)) {
        $check_query = "SELECT id FROM users WHERE username = :username AND id != :user_id";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bindParam(':username', $username);
        $check_stmt->bindParam(':user_id', $user_id);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $update_error = "Username already taken. Please choose another.";
        }
    }
    
    // Handle profile image upload
    $profile_image = $user['profile_image']; // Keep existing by default
    
    if (empty($update_error) && isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/profiles/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
        $filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
        $target_path = $upload_dir . $filename;
        
        // Validate image
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($file_extension, $allowed_types)) {
            // Validate image size (max 2MB)
            if ($_FILES['profile_image']['size'] <= 2 * 1024 * 1024) {
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_path)) {
                    // Delete old profile image if exists
                    if ($user['profile_image'] && file_exists($user['profile_image'])) {
                        unlink($user['profile_image']);
                    }
                    $profile_image = $target_path;
                }
            } else {
                $update_error = "Image size must be less than 2MB";
            }
        } else {
            $update_error = "Invalid file type. Allowed: JPG, JPEG, PNG, GIF";
        }
    }
    
    // Update password if provided
    if (empty($update_error) && !empty($_POST['new_password'])) {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password)) {
            $update_error = "Current password is required to change password";
        } elseif (strlen($new_password) < 6) {
            $update_error = "New password must be at least 6 characters long";
        } elseif ($new_password !== $confirm_password) {
            $update_error = "New passwords do not match";
        } else {
            // Verify current password
            if (password_verify($current_password, $user['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                // Update with all fields including password
                $update_query = "UPDATE users SET full_name = :full_name, phone = :phone, bio = :bio, 
                                location = :location, profile_image = :profile_image, username = :username, 
                                password = :password WHERE id = :user_id";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bindParam(':full_name', $full_name);
                $update_stmt->bindParam(':phone', $phone);
                $update_stmt->bindParam(':bio', $bio);
                $update_stmt->bindParam(':location', $location);
                $update_stmt->bindParam(':profile_image', $profile_image);
                $update_stmt->bindParam(':username', $username);
                $update_stmt->bindParam(':password', $hashed_password);
                $update_stmt->bindParam(':user_id', $user_id);
            } else {
                $update_error = "Current password is incorrect";
            }
        }
    } elseif (empty($update_error)) {
        // Update without password change
        $update_query = "UPDATE users SET full_name = :full_name, phone = :phone, bio = :bio, 
                        location = :location, profile_image = :profile_image, username = :username 
                        WHERE id = :user_id";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bindParam(':full_name', $full_name);
        $update_stmt->bindParam(':phone', $phone);
        $update_stmt->bindParam(':bio', $bio);
        $update_stmt->bindParam(':location', $location);
        $update_stmt->bindParam(':profile_image', $profile_image);
        $update_stmt->bindParam(':username', $username);
        $update_stmt->bindParam(':user_id', $user_id);
    }
    
    if (empty($update_error) && isset($update_stmt)) {
        if ($update_stmt->execute()) {
            $update_success = true;
            // Refresh user data
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Update session username if needed
            $_SESSION['username'] = $username;
        } else {
            $errorInfo = $update_stmt->errorInfo();
            $update_error = "Failed to update profile: " . ($errorInfo[2] ?? 'Unknown error');
        }
    }
}

// Get user stats
$product_count = 0;
$order_count = 0;

// Check if products table exists and count products if user is farmer
if ($user['user_type'] === 'farmer') {
    try {
        $table_check = $conn->query("SHOW TABLES LIKE 'products'");
        if ($table_check && $table_check->rowCount() > 0) {
            $product_query = "SELECT COUNT(*) as count FROM products WHERE farmer_id = :user_id";
            $product_stmt = $conn->prepare($product_query);
            $product_stmt->bindParam(':user_id', $user_id);
            $product_stmt->execute();
            $product_result = $product_stmt->fetch(PDO::FETCH_ASSOC);
            $product_count = $product_result['count'] ?? 0;
        }
    } catch (PDOException $e) {
        // Products table might not exist yet
        $product_count = 0;
    }
}

// Check if orders table exists and count orders
try {
    $table_check = $conn->query("SHOW TABLES LIKE 'orders'");
    if ($table_check && $table_check->rowCount() > 0) {
        $order_query = "SELECT COUNT(*) as count FROM orders WHERE buyer_id = :user_id OR farmer_id = :user_id";
        $order_stmt = $conn->prepare($order_query);
        $order_stmt->bindParam(':user_id', $user_id);
        $order_stmt->execute();
        $order_result = $order_stmt->fetch(PDO::FETCH_ASSOC);
        $order_count = $order_result['count'] ?? 0;
    }
} catch (PDOException $e) {
    // Orders table might not exist yet
    $order_count = 0;
}

// Format last login
$last_login = $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never';
$member_since = date('M Y', strtotime($user['created_at']));
?>

<!-- Rest of your HTML code remains the same as before... -->
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <script src="public/bagd-lang-theme.js"></script>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="theme-color" content="#0b1b13" />
  <title>My Profile - BAGD</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet" />

<style>
/* Copy all the CSS from your previous profile.php here */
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
}

/* ========= Typography ========= */
h1, h2, h3, h4, h5, h6 {
  font-weight: 600;
  line-height: 1.3;
  letter-spacing: -0.02em;
  margin-bottom: var(--space-md);
}

h1 {
  font-size: clamp(2rem, 4vw, 2.5rem);
  background: linear-gradient(135deg, var(--fg) 0%, var(--primary) 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

h2 {
  font-size: clamp(1.5rem, 3vw, 1.8rem);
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

/* ========= Header Styles ========= */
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

/* ========= Navigation ========= */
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

/* ========= Profile Styles ========= */
.profile-header {
  display: flex;
  align-items: center;
  gap: var(--space-xl);
  margin-bottom: var(--space-xl);
  flex-wrap: wrap;
}

.profile-avatar {
  width: 150px;
  height: 150px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 4rem;
  color: white;
  border: 4px solid var(--border);
  box-shadow: var(--shadow-lg);
  overflow: hidden;
}

.profile-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.profile-info {
  flex: 1;
}

.profile-name {
  font-size: 2rem;
  margin-bottom: var(--space-xs);
}

.profile-meta {
  display: flex;
  gap: var(--space-lg);
  flex-wrap: wrap;
  margin-top: var(--space-sm);
}

.profile-meta-item {
  display: flex;
  align-items: center;
  gap: var(--space-xs);
  opacity: 0.8;
}

.profile-stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: var(--space-lg);
  margin: var(--space-xl) 0;
}

.stat-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: var(--space-lg);
  text-align: center;
  transition: var(--transition-base);
}

.stat-card:hover {
  transform: translateY(-3px);
  box-shadow: var(--shadow-glow);
  border-color: var(--border-hover);
}

.stat-number {
  font-size: 2rem;
  font-weight: 700;
  color: var(--primary);
  margin-bottom: var(--space-xs);
}

.stat-label {
  font-size: 0.9rem;
  opacity: 0.8;
}

/* ========= Tabs ========= */
.profile-tabs {
  display: flex;
  gap: var(--space-sm);
  margin: var(--space-xl) 0;
  border-bottom: 1px solid var(--border);
  padding-bottom: var(--space-sm);
  flex-wrap: wrap;
}

.tab-btn {
  padding: var(--space-sm) var(--space-xl);
  border: none;
  background: transparent;
  color: var(--fg);
  opacity: 0.6;
  cursor: pointer;
  border-radius: 30px;
  font-size: 1rem;
  transition: var(--transition-base);
  position: relative;
}

.tab-btn:hover {
  opacity: 1;
  background: var(--primary-light);
}

.tab-btn.active {
  opacity: 1;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: white;
  box-shadow: var(--shadow-glow);
}

.tab-content {
  display: none;
  animation: fadeIn 0.3s ease-out;
}

.tab-content.active {
  display: block;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}

/* ========= Form Styles ========= */
.form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: var(--space-lg);
}

.form-group {
  margin-bottom: var(--space-lg);
}

.form-group.full-width {
  grid-column: span 2;
}

.form-label {
  display: block;
  margin-bottom: var(--space-xs);
  font-weight: 500;
  opacity: 0.9;
}

.form-control {
  width: 100%;
  padding: var(--space-md);
  border-radius: 12px;
  border: 2px solid var(--border);
  background: var(--input-bg);
  color: var(--input-text);
  font-size: 0.95rem;
  transition: var(--transition-base);
}

.form-control:hover {
  border-color: var(--border-hover);
}

.form-control:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 4px var(--primary-glow);
  outline: none;
}

textarea.form-control {
  min-height: 100px;
  resize: vertical;
}

.form-actions {
  display: flex;
  gap: var(--space-md);
  justify-content: flex-end;
  margin-top: var(--space-xl);
  flex-wrap: wrap;
}

/* ========= Buttons ========= */
.btn {
  padding: var(--space-sm) var(--space-xl);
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

/* ========= Alert Styles ========= */
.alert {
  padding: var(--space-md) var(--space-lg);
  border-radius: 12px;
  margin-bottom: var(--space-lg);
  display: flex;
  align-items: center;
  gap: var(--space-md);
  animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.alert-success {
  background: rgba(54, 211, 153, 0.1);
  border: 1px solid var(--primary);
  color: var(--primary);
}

.alert-error {
  background: rgba(255, 107, 107, 0.1);
  border: 1px solid var(--error);
  color: var(--error);
}

/* ========= File Upload ========= */
.file-upload {
  position: relative;
  display: inline-block;
  cursor: pointer;
}

.file-upload input {
  position: absolute;
  opacity: 0;
  width: 0;
  height: 0;
}

.file-upload-label {
  display: flex;
  align-items: center;
  gap: var(--space-sm);
  padding: var(--space-sm) var(--space-lg);
  background: var(--surface);
  border: 2px solid var(--border);
  border-radius: 30px;
  cursor: pointer;
  transition: var(--transition-base);
}

.file-upload-label:hover {
  border-color: var(--primary);
  transform: translateY(-2px);
  box-shadow: var(--shadow-glow);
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

/* ========= Google Translate ========= */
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
  transition: var(--transition-base) !important;
}

.goog-te-gadget-simple:hover {
  border-color: var(--primary) !important;
  box-shadow: 0 0 15px var(--primary-glow) !important;
  transform: translateY(-2px) !important;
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

/* ========= Responsive ========= */
@media (max-width: 768px) {
  .profile-header {
    flex-direction: column;
    text-align: center;
  }
  
  .profile-meta {
    justify-content: center;
  }
  
  .form-grid {
    grid-template-columns: 1fr;
  }
  
  .form-group.full-width {
    grid-column: span 1;
  }
  
  .profile-tabs {
    justify-content: center;
  }
  
  .tab-btn {
    flex: 1;
    min-width: 120px;
  }
}

@media (max-width: 480px) {
  .glass {
    padding: var(--space-lg);
  }
  
  .form-actions {
    flex-direction: column;
  }
  
  .form-actions .btn {
    width: 100%;
    justify-content: center;
  }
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
</style>

</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

<?php include 'navbar.php'; ?>

  <main id="main" class="container">
    <!-- Breadcrumb -->
    <div style="margin: var(--space-lg) 0; display: flex; align-items: center; gap: var(--space-sm);">
      <a href="index.php" style="color: var(--fg); opacity: 0.8; text-decoration: none;">Home</a>
      <span style="opacity: 0.5;">/</span>
      <span style="color: var(--primary);">My Profile</span>
    </div>

    <?php if ($update_success): ?>
    <div class="alert alert-success">
      <span>✅</span>
      <span>Profile updated successfully!</span>
    </div>
    <?php endif; ?>

    <?php if ($update_error): ?>
    <div class="alert alert-error">
      <span>❌</span>
      <span><?php echo htmlspecialchars($update_error); ?></span>
    </div>
    <?php endif; ?>

    <!-- Profile Header -->
    <div class="glass">
      <div class="profile-header">
        <div class="profile-avatar">
          <?php if (!empty($user['profile_image']) && file_exists($user['profile_image'])): ?>
            <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile">
          <?php else: ?>
            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
          <?php endif; ?>
        </div>
        <div class="profile-info">
          <h1 class="profile-name"><?php echo htmlspecialchars($user['full_name']); ?></h1>
          <p style="opacity: 0.8; margin-bottom: var(--space-sm);">@<?php echo htmlspecialchars($user['username'] ?? $user['full_name']); ?></p>
          <p style="opacity: 0.8; margin-bottom: var(--space-sm);"><?php echo htmlspecialchars($user['bio'] ?? 'No bio yet'); ?></p>
          <div class="profile-meta">
            <div class="profile-meta-item">
              <span>📍</span>
              <span><?php echo htmlspecialchars($user['location'] ?? 'Location not set'); ?></span>
            </div>
            <div class="profile-meta-item">
              <span>📧</span>
              <span><?php echo htmlspecialchars($user['email']); ?></span>
            </div>
            <div class="profile-meta-item">
              <span>📱</span>
              <span><?php echo htmlspecialchars($user['phone'] ?? 'Phone not set'); ?></span>
            </div>
            <div class="profile-meta-item">
              <span>👤</span>
              <span><?php echo ucfirst($user['user_type']); ?></span>
            </div>
            <div class="profile-meta-item">
              <span>📅</span>
              <span>Joined <?php echo $member_since; ?></span>
            </div>
            <div class="profile-meta-item">
              <span>🕐</span>
              <span>Last login: <?php echo $last_login; ?></span>
            </div>
          </div>
        </div>
      </div>

      <!-- Profile Stats -->
      <div class="profile-stats">
        <div class="stat-card">
          <div class="stat-number"><?php echo $product_count; ?></div>
          <div class="stat-label">Products Listed</div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo $order_count; ?></div>
          <div class="stat-label">Orders</div>
        </div>
        <div class="stat-card">
          <div class="stat-number">0</div>
          <div class="stat-label">Reviews</div>
        </div>
        <div class="stat-card">
          <div class="stat-number">
            <?php echo $user['is_active'] ? '✅' : '❌'; ?>
          </div>
          <div class="stat-label">Account Status</div>
        </div>
      </div>
    </div>

    <!-- Profile Tabs -->
    <div class="profile-tabs">
      <button class="tab-btn active" onclick="switchTab('edit-profile')">Edit Profile</button>
      <button class="tab-btn" onclick="switchTab('my-products')">My Products</button>
      <button class="tab-btn" onclick="switchTab('orders')">Orders</button>
      <button class="tab-btn" onclick="switchTab('saved')">Saved Items</button>
      <button class="tab-btn" onclick="switchTab('settings')">Account Settings</button>
    </div>

    <!-- Edit Profile Tab -->
    <div id="edit-profile" class="tab-content active">
      <div class="glass">
        <h2>Edit Profile Information</h2>
        <form method="POST" enctype="multipart/form-data">
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Full Name *</label>
              <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required placeholder="Enter your full name">
            </div>
            
            <div class="form-group">
              <label class="form-label">Username</label>
              <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" placeholder="Choose a username">
            </div>
            
            <div class="form-group">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly disabled>
              <small style="opacity: 0.6; display: block; margin-top: 4px;">Email cannot be changed</small>
            </div>
            
            <div class="form-group">
              <label class="form-label">Phone Number *</label>
              <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required placeholder="+251 123 456 789">
            </div>
            
            <div class="form-group">
              <label class="form-label">Location</label>
              <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>" placeholder="City, Region">
            </div>
            
            <div class="form-group">
              <label class="form-label">Account Type</label>
              <input type="text" class="form-control" value="<?php echo ucfirst($user['user_type']); ?>" readonly disabled>
            </div>
            
            <div class="form-group full-width">
              <label class="form-label">Bio</label>
              <textarea name="bio" class="form-control" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group full-width">
              <label class="form-label">Profile Picture</label>
              <div class="file-upload">
                <label class="file-upload-label">
                  <span>📸</span>
                  <span>Choose new profile picture</span>
                  <input type="file" name="profile_image" accept="image/*">
                </label>
              </div>
              <small style="opacity: 0.6; display: block; margin-top: 4px;">Recommended: Square image, max 2MB</small>
              <?php if (!empty($user['profile_image']) && file_exists($user['profile_image'])): ?>
                <div style="margin-top: var(--space-sm);">
                  <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Current profile" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
                  <span style="margin-left: var(--space-sm); opacity: 0.8;">Current image</span>
                </div>
              <?php endif; ?>
            </div>
          </div>
          
          <hr style="border-color: var(--border); margin: var(--space-xl) 0;">
          
          <h3 style="margin-bottom: var(--space-lg);">Change Password</h3>
          <p style="opacity: 0.7; margin-bottom: var(--space-lg);">Leave blank to keep current password</p>
          
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Current Password</label>
              <input type="password" name="current_password" class="form-control" placeholder="Enter current password">
            </div>
            
            <div class="form-group">
              <label class="form-label">New Password</label>
              <input type="password" name="new_password" class="form-control" placeholder="Enter new password (min. 6 characters)">
            </div>
            
            <div class="form-group">
              <label class="form-label">Confirm New Password</label>
              <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password">
            </div>
          </div>
          
          <div class="form-actions">
            <button type="button" class="btn btn-secondary" onclick="resetForm()">Reset</button>
            <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
          </div>
        </form>
      </div>
    </div>

    <!-- My Products Tab -->
    <div id="my-products" class="tab-content">
      <div class="glass">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-lg); flex-wrap: wrap; gap: var(--space-md);">
          <h2>My Products</h2>
          <?php if ($user['user_type'] === 'farmer'): ?>
            <a href="add-product.php" class="btn btn-primary">+ Add New Product</a>
          <?php endif; ?>
        </div>
        
        <?php if ($user['user_type'] === 'farmer'): ?>
          <div class="products-grid">
            <!-- Product cards would go here - you can add dynamic content later -->
            <p class="muted" style="text-align: center; padding: var(--space-xl);">No products listed yet.</p>
          </div>
        <?php else: ?>
          <p class="muted" style="text-align: center; padding: var(--space-xl);">You are registered as a <?php echo $user['user_type']; ?>. Switch to farmer account to list products.</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Orders Tab -->
    <div id="orders" class="tab-content">
      <div class="glass">
        <h2>My Orders</h2>
        <p class="muted" style="text-align: center; padding: var(--space-xl);">No orders yet.</p>
      </div>
    </div>

    <!-- Saved Items Tab -->
    <div id="saved" class="tab-content">
      <div class="glass">
        <h2>Saved Items</h2>
        <p class="muted" style="text-align: center; padding: var(--space-xl);">No saved items yet.</p>
      </div>
    </div>

    <!-- Account Settings Tab -->
    <div id="settings" class="tab-content">
      <div class="glass">
        <h2>Account Settings</h2>
        
        <div style="margin-top: var(--space-xl);">
          <h3 style="color: var(--error);">Danger Zone</h3>
          <p class="muted" style="margin-bottom: var(--space-lg);">These actions are irreversible. Please proceed with caution.</p>
          
          <div style="background: var(--input-bg); border-radius: 16px; padding: var(--space-lg);">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: var(--space-md);">
              <div>
                <div style="font-weight: 600;">Deactivate Account</div>
                <div class="muted">Temporarily disable your account</div>
              </div>
              <button class="btn btn-secondary" style="background: var(--warning); color: white;" onclick="alert('This feature is not implemented yet')">Deactivate</button>
            </div>
          </div>
          
          <div style="background: var(--input-bg); border-radius: 16px; padding: var(--space-lg); margin-top: var(--space-md);">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: var(--space-md);">
              <div>
                <div style="font-weight: 600;">Delete Account</div>
                <div class="muted">Permanently delete your account and all data</div>
              </div>
              <button class="btn btn-secondary" style="background: var(--error); color: white;" onclick="alert('This feature is not implemented yet')">Delete Forever</button>
            </div>
          </div>
        </div>
        
        <hr style="border-color: var(--border); margin: var(--space-xl) 0;">
        
        <h3>Notification Preferences</h3>
        
        <div style="margin-top: var(--space-lg);">
          <label style="display: flex; align-items: center; gap: var(--space-sm); margin-bottom: var(--space-md);">
            <input type="checkbox" checked disabled> Email notifications for orders
          </label>
          <label style="display: flex; align-items: center; gap: var(--space-sm); margin-bottom: var(--space-md);">
            <input type="checkbox" checked disabled> SMS alerts for price changes
          </label>
          <label style="display: flex; align-items: center; gap: var(--space-sm); margin-bottom: var(--space-md);">
            <input type="checkbox" disabled> Marketing emails
          </label>
          <button class="btn btn-primary" style="margin-top: var(--space-lg);" onclick="alert('This feature is not implemented yet')">Save Preferences</button>
        </div>
      </div>
    </div>
  </main>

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
          footer_desc: 'Market access for farmers, fair prices for all.'
        },
        am: {
          footer_desc: 'የገበሬዎች ገበያ መድረሻ፣ ዋጋ መካከለኛ ለሁሉም።'
        },
        om: {
          footer_desc: 'Gahumsa gabaa qotiyyootaaf, gatii madaalawa hundaaf.'
        },
        ti: {
          footer_desc: 'ናብ ገበያ ምብጻሕ ናይ ሓረስቲ፣ ዋጋ ማእከላይ ንኹሎም።'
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
        if (langSelect) langSelect.value = lang;
      }

      applyLang(defaultLang);

      if (langSelect) {
        langSelect.addEventListener('change', (e) => applyLang(e.target.value));
      }
    }

    // ========== Tab Switching ==========
    function switchTab(tabId) {
      // Hide all tabs
      document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
      });
      
      // Remove active class from all tab buttons
      document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
      });
      
      // Show selected tab
      document.getElementById(tabId).classList.add('active');
      
      // Add active class to clicked button
      event.target.classList.add('active');
      
      // Save last active tab
      localStorage.setItem('lastProfileTab', tabId);
    }

    // ========== Form Reset ==========
    function resetForm() {
      if (confirm('Reset all changes?')) {
        document.querySelector('form').reset();
      }
    }

    // ========== DOM Content Loaded ==========
    document.addEventListener('DOMContentLoaded', function() {
      // Initialize theme
      initTheme();
      
      // Initialize language
      initLanguage();
      
      // Restore last active tab
      const lastTab = localStorage.getItem('lastProfileTab');
      if (lastTab) {
        const tabBtns = Array.from(document.querySelectorAll('.tab-btn'));
        const tabIndex = ['edit-profile', 'my-products', 'orders', 'saved', 'settings'].indexOf(lastTab);
        if (tabIndex >= 0 && tabBtns[tabIndex]) {
          tabBtns[tabIndex].click();
        }
      }
      
      // Preview image before upload
      const fileInput = document.querySelector('input[type="file"]');
      if (fileInput) {
        fileInput.addEventListener('change', function(e) {
          if (this.files && this.files[0]) {
            const alert = document.createElement('div');
            alert.className = 'alert alert-success';
            alert.innerHTML = '<span>✅</span><span>Image selected. Save profile to update.</span>';
            document.querySelector('main').insertBefore(alert, document.querySelector('main').firstChild);
            setTimeout(() => alert.remove(), 3000);
          }
        });
      }
    });
  </script>
</body>
</html>
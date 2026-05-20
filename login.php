<?php
// login.php
require_once 'config/session.php';

// Redirect if already logged in
if($user->isLoggedIn()) {
    $currentUser = $user->getCurrentUser();
    header('Location: ' . $currentUser['user_type'] . '.php');
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

    $result = $user->login($email, $password, $remember);
    
    if($result['success']) {
        require_once 'config/LandInstitutionAuth.php';
        (new LandInstitutionAuth())->logout();
        $dest = $result['user']['user_type'] . '.php';
        $redir = isset($_GET['redirect']) ? basename($_GET['redirect']) : '';
        if ($redir === 'le_farmer_dashboard.php' && ($result['user']['user_type'] ?? '') === 'farmer') {
            $dest = 'le_farmer_dashboard.php';
        }
        header('Location: ' . $dest);
        exit();
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BAGD</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0a1a12;
            --bg-gradient: linear-gradient(135deg, #0b1b13 0%, #0f251a 100%);
            --fg: #ffffff;
            --surface: rgba(22, 41, 31, 0.8);
            --surface-hover: rgba(32, 56, 40, 0.95);
            --border: rgba(54, 211, 153, 0.15);
            --border-hover: rgba(54, 211, 153, 0.3);
            --primary: #36d399;
            --primary-dark: #2bb87f;
            --primary-glow: rgba(54, 211, 153, 0.3);
            --primary-light: rgba(54, 211, 153, 0.1);
            --btn-text: #ffffff;
            --input-bg: rgba(30, 51, 39, 0.8);
            --input-text: #ffffff;
            --placeholder: rgba(255, 255, 255, 0.5);
            --error: #ff6b6b;
            --success: #36d399;
            --shadow-lg: 0 16px 32px rgba(0, 0, 0, 0.3);
            --shadow-glow: 0 0 20px var(--primary-glow);
            --font-sans: 'Inter', sans-serif;
            --space-xs: 4px;
            --space-sm: 8px;
            --space-md: 16px;
            --space-lg: 24px;
            --space-xl: 32px;
            --transition-base: 0.3s ease;
        }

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
            --input-bg: #ffffff;
            --input-text: #1a2e1f;
            --placeholder: rgba(26, 46, 31, 0.5);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
        }

        body {
            font-family: var(--font-sans);
            background: var(--bg-gradient);
            color: var(--fg);
            line-height: 1.6;
            min-height: 100vh;
        }

        .container {
            width: min(1400px, 92%);
            margin: 0 auto;
            padding: 0 var(--space-md);
        }

        .site-header {
            background: var(--surface);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            padding: var(--space-sm) 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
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
        }

        .nav-link {
            padding: 8px 16px;
            border-radius: 40px;
            font-weight: 500;
            font-size: 0.9rem;
            color: var(--fg);
            text-decoration: none;
            transition: all 0.3s ease;
            opacity: 0.8;
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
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
            transition: all 0.3s ease;
            font-size: 1.1rem;
        }

        .icon-btn:hover {
            background: var(--surface-hover);
            border-color: var(--border-hover);
            transform: rotate(15deg) scale(1.1);
            box-shadow: var(--shadow-glow);
        }

        .auth-container {
            min-height: calc(100vh - 200px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .auth-card {
            max-width: 450px;
            width: 100%;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 40px;
            box-shadow: var(--shadow-lg);
            backdrop-filter: blur(10px);
        }

        .auth-title {
            text-align: center;
            margin-bottom: 30px;
        }

        .auth-title h1 {
            font-size: 2rem;
            margin-bottom: 10px;
            background: linear-gradient(135deg, var(--fg), var(--primary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border-radius: 12px;
            border: 2px solid var(--border);
            background: var(--input-bg);
            color: var(--input-text);
            font-size: 1rem;
        }

        .form-group input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px var(--primary-glow);
            outline: none;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .remember-me input {
            width: auto;
        }

        .forgot-password {
            color: var(--primary);
            text-decoration: none;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 40px;
            font-weight: 500;
            font-size: 1rem;
            cursor: pointer;
            transition: var(--transition-base);
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            background: var(--primary);
            color: var(--btn-text);
        }

        .btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px var(--primary-glow);
        }

        .auth-footer {
            text-align: center;
            margin-top: 20px;
            opacity: 0.8;
        }

        .auth-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .auth-footer a:hover {
            text-decoration: underline;
        }

        .error-message {
            background: rgba(255, 107, 107, 0.1);
            border-left: 4px solid var(--error);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: var(--error);
        }

        .success-message {
            background: rgba(54, 211, 153, 0.1);
            border-left: 4px solid var(--primary);
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: var(--primary);
        }

        .user-type-badge {
            text-align: center;
            width: 100%;
            margin-top: 20px;
            padding: 16px;
            background: var(--primary-light);
            border-radius: 12px;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-title">
                <h1>Welcome Back</h1>
                <p class="muted" style="opacity:0.7;">Sign in to your BAGD account</p>
            </div>

            <?php if(isset($_GET['registered'])): ?>
                <div class="success-message">
                    Registration successful! Please login.
                </div>
            <?php endif; ?>

            <?php if(isset($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required placeholder="you@example.com">
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Enter your password">
                </div>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="forgot-password.php" class="forgot-password">Forgot password?</a>
                </div>

                <button type="submit" class="btn" style="width: 100%; padding: 14px;">Sign In</button>
            </form>

            <div class="user-type-badge">
                <p class="muted" style="margin-bottom: 10px;">Choose your portal:</p>
                <div style="display: flex; gap: 10px; justify-content: center;">
                    <a href="buyer.php" class="btn btn-secondary" style="background: transparent; border: 1px solid var(--border); padding: 8px 16px;">🛒 Buyer</a>
                    <a href="farmer.php" class="btn btn-secondary" style="background: transparent; border: 1px solid var(--border); padding: 8px 16px;">🌾 Farmer</a>
                    <a href="hauler.php" class="btn btn-secondary" style="background: transparent; border: 1px solid var(--border); padding: 8px 16px;">🚚 Hauler</a>
                </div>
            </div>

            <div class="auth-footer">
                Don't have an account? <a href="register.php">Sign Up</a>
            </div>
        </div>
    </div>
</body>
</html>
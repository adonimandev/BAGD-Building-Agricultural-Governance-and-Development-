<?php
// Guided "feature phone" wizard for farmers without smartphones.
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/sms/_lib.php';

$current = $user && $user->isLoggedIn() ? $user->getCurrentUser() : null;
$isFarmer = $current && ($current['user_type'] ?? '') === 'farmer';

// Wizard session
if (!isset($_SESSION['sms_wizard'])) $_SESSION['sms_wizard'] = [];
$wiz = &$_SESSION['sms_wizard'];

$msg = '';
$msgType = '';

function wiz_reset(): void {
    $_SESSION['sms_wizard'] = [];
}

function wiz_step(string $s): void {
    $_SESSION['sms_wizard']['step'] = $s;
}

function wiz_get_step(string $default): string {
    return (string) ($_SESSION['sms_wizard']['step'] ?? $default);
}

function wiz_v(string $k, $default = '') {
    return $_SESSION['sms_wizard'][$k] ?? $default;
}

function wiz_set(string $k, $v): void {
    $_SESSION['sms_wizard'][$k] = $v;
}

// Initial step
if ($isFarmer) {
    wiz_set('farmer_id', (int) $current['id']);
    wiz_set('phone', (string) ($current['phone'] ?? ''));
    if (!isset($wiz['step'])) wiz_step('choose_type');
} else {
    if (!isset($wiz['step'])) wiz_step('registered_check');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'next');
    if ($action === 'reset') {
        wiz_reset();
        header('Location: sms_farmer_phone.php');
        exit;
    }

    $step = wiz_get_step('registered_check');
    $conn = sms_db();

    try {
        if ($step === 'registered_check') {
            $ans = (string) ($_POST['registered'] ?? '');
            if ($ans === 'yes') {
                wiz_step('login_by_phone');
            } else {
                wiz_step('register_full_name');
            }
        }

        elseif ($step === 'login_by_phone') {
            $phone = sms_normalize_phone((string) ($_POST['phone'] ?? ''));
            if ($phone === '') throw new Exception('Enter phone number.');
            $farmerId = sms_find_farmer_user_id_by_phone($conn, $phone);
            if (!$farmerId) throw new Exception('No farmer account found for this phone. Choose "No" and register.');
            wiz_set('phone', $phone);
            wiz_set('farmer_id', (int) $farmerId);
            wiz_step('choose_type');
        }

        elseif ($step === 'register_full_name') {
            $full = trim((string) ($_POST['full_name'] ?? ''));
            if ($full === '') throw new Exception('Enter full name.');
            wiz_set('full_name', $full);
            wiz_step('register_phone');
        }

        elseif ($step === 'register_phone') {
            $phone = sms_normalize_phone((string) ($_POST['phone'] ?? ''));
            if ($phone === '') throw new Exception('Enter phone number.');
            wiz_set('phone', $phone);
            wiz_step('register_email');
        }

        elseif ($step === 'register_email') {
            $email = trim((string) ($_POST['email'] ?? ''));
            // register() requires email; generate if blank.
            if ($email === '') {
                $p = preg_replace('/[^\d]/', '', (string) wiz_v('phone', ''));
                $email = 'farmer_' . ($p ?: uniqid()) . '@sms.local';
            }
            wiz_set('email', $email);
            wiz_step('register_password');
        }

        elseif ($step === 'register_password') {
            $password = (string) ($_POST['password'] ?? '');
            if (strlen($password) < 8) throw new Exception('Password must be at least 8 characters.');

            $u = new User();
            $u->full_name = (string) wiz_v('full_name', '');
            $u->phone = (string) wiz_v('phone', '');
            $u->email = (string) wiz_v('email', '');
            $u->password = $password;
            $u->user_type = 'farmer';
            $res = $u->register();
            if (empty($res['success'])) throw new Exception((string) ($res['message'] ?? 'Registration failed'));

            // After register(), user is logged in by session; refresh current user.
            $current2 = $user->getCurrentUser();
            if ($current2 && ($current2['user_type'] ?? '') === 'farmer') {
                wiz_set('farmer_id', (int) $current2['id']);
                wiz_set('phone', (string) ($current2['phone'] ?? wiz_v('phone', '')));
            } else {
                // fallback: find by phone
                $fid = sms_find_farmer_user_id_by_phone($conn, (string) wiz_v('phone', ''));
                wiz_set('farmer_id', (int) ($fid ?: 0));
            }

            $msgType = 'ok';
            $msg = 'Registered successfully. Now choose what to register.';
            wiz_step('choose_type');
        }

        elseif ($step === 'choose_type') {
            $t = (string) ($_POST['reg_type'] ?? '');
            if (!in_array($t, ['product', 'land'], true)) throw new Exception('Choose Product or Land.');
            wiz_set('reg_type', $t);
            if ($t === 'product') {
                wiz_step('prod_name');
            } else {
                wiz_step('land_title');
            }
        }

        // Product flow
        elseif ($step === 'prod_name') {
            $v = trim((string) ($_POST['crop'] ?? ''));
            if ($v === '') throw new Exception('Enter product name (crop).');
            wiz_set('prod_crop', $v);
            wiz_step('prod_variety');
        }
        elseif ($step === 'prod_variety') {
            $v = trim((string) ($_POST['variety'] ?? ''));
            if ($v === '') $v = 'Standard';
            wiz_set('prod_variety', $v);
            wiz_step('prod_location');
        }
        elseif ($step === 'prod_location') {
            $v = trim((string) ($_POST['location'] ?? ''));
            if ($v === '') throw new Exception('Enter location.');
            wiz_set('prod_location', $v);
            wiz_step('prod_qty');
        }
        elseif ($step === 'prod_qty') {
            $v = (float) ($_POST['weight'] ?? 0);
            if ($v <= 0) throw new Exception('Enter quantity (kg).');
            wiz_set('prod_weight', $v);
            wiz_step('prod_price');
        }
        elseif ($step === 'prod_price') {
            $v = (float) ($_POST['price'] ?? 0);
            if ($v <= 0) throw new Exception('Enter price per kg.');
            wiz_set('prod_price', $v);

            $farmerId = (int) wiz_v('farmer_id', 0);
            if ($farmerId < 1) throw new Exception('Farmer not set. Please register first.');

            $crop = (string) wiz_v('prod_crop', '');
            $variety = (string) wiz_v('prod_variety', 'Standard');
            $loc = (string) wiz_v('prod_location', '');
            $weight = (float) wiz_v('prod_weight', 0);
            $price = (float) wiz_v('prod_price', 0);
            $harvest = date('Y-m-d');

            $ins = $conn->prepare(
                "INSERT INTO products (farmer_id, name, crop, variety, weight, price, harvest_date, storage_location, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'available')"
            );
            $name = $crop;
            $ins->execute([$farmerId, $name, $crop, $variety, $weight, $price, $harvest, $loc]);

            $msgType = 'ok';
            $msg = 'Product published. It will appear under Available Products for buyers.';
            wiz_step('done');
        }

        // Land flow
        elseif ($step === 'land_title') {
            $v = trim((string) ($_POST['title'] ?? ''));
            if ($v === '') throw new Exception('Enter land title.');
            wiz_set('land_title', $v);
            wiz_step('land_region');
        }
        elseif ($step === 'land_region') {
            $v = trim((string) ($_POST['region'] ?? ''));
            if ($v === '') throw new Exception('Enter region/location.');
            wiz_set('land_region', $v);
            wiz_step('land_woreda');
        }

        elseif ($step === 'land_woreda') {
            $v = trim((string) ($_POST['woreda'] ?? ''));
            // woreda is optional
            wiz_set('land_woreda', $v);
            wiz_step('land_size');
        }

        elseif ($step === 'land_size') {
            $v = (float) ($_POST['size'] ?? 0);
            if ($v <= 0) throw new Exception('Enter land size (hectares).');
            wiz_set('land_size', $v);
            wiz_step('land_soil');
        }

        elseif ($step === 'land_soil') {
            $v = trim((string) ($_POST['soil_type'] ?? ''));
            wiz_set('land_soil_type', $v);
            wiz_step('land_water');
        }

        elseif ($step === 'land_water') {
            $v = trim((string) ($_POST['water'] ?? ''));
            wiz_set('land_water', $v);
            wiz_step('land_condition');
        }

        elseif ($step === 'land_condition') {
            $v = trim((string) ($_POST['condition'] ?? ''));
            wiz_set('land_condition', $v);
            wiz_step('land_desc');
        }

        elseif ($step === 'land_desc') {
            $v = trim((string) ($_POST['description'] ?? ''));
            wiz_set('land_description', $v);

            $farmerId = (int) wiz_v('farmer_id', 0);
            if ($farmerId < 1) throw new Exception('Farmer not set. Please register first.');

            $title = (string) wiz_v('land_title', '');
            $region = (string) wiz_v('land_region', '');
            $woreda = (string) wiz_v('land_woreda', '');
            $size = (float) wiz_v('land_size', 0);
            $soil = (string) wiz_v('land_soil_type', '');
            $water = (string) wiz_v('land_water', '');
            $cond = (string) wiz_v('land_condition', '');
            $desc = (string) wiz_v('land_description', '');
            if ($desc === '') $desc = "Submitted via SMS farmer phone wizard.";

            $ins = $conn->prepare(
                "INSERT INTO land_listings
                 (farmer_id, title, region, woreda, gps_lat, gps_lng, land_size_hectares, soil_type, water_availability, land_condition, description, status)
                 VALUES (?, ?, ?, ?, NULL, NULL, ?, ?, ?, ?, ?, 'active')"
            );
            $ins->execute([$farmerId, $title, $region, $woreda, $size, $soil, $water, $cond, $desc]);

            $msgType = 'ok';
            $msg = 'Land listing published. It will appear in Land Empowerment dashboards.';
            wiz_step('done');
        }

        elseif ($step === 'done') {
            // Choose another
            wiz_step('choose_type');
        }
    } catch (Throwable $e) {
        $msgType = 'err';
        $msg = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <script src="public/bagd-lang-theme.js"></script>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Farmer SMS Phone</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet" />
  <style>
    /* Match the same theme variables as other pages */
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
      --success: #36d399;
      --warning: #ffb347;
      --error: #ff6b6b;
      --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.2);
      --shadow-lg: 0 16px 32px rgba(0, 0, 0, 0.3);
      --shadow-glow: 0 0 20px var(--primary-glow);
      --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      --space-sm: 8px;
      --space-md: 16px;
      --space-lg: 24px;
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
      --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.05);
      --shadow-lg: 0 16px 32px rgba(0, 0, 0, 0.1);
    }

    /* Minimal base styles needed for navbar.php layout (same selectors as other pages) */
    * { margin:0; padding:0; box-sizing:border-box; transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease; }
    body { min-height:100vh; font-family: var(--font-sans); background: var(--bg-gradient); color: var(--fg); line-height: 1.6; -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; top: 0px !important; }
    .container { width: min(1400px, 92%); margin: 0 auto; padding: 0 var(--space-md); }
    .site-header { background: var(--surface); backdrop-filter: blur(12px); border-bottom: 1px solid var(--border); padding: var(--space-sm) 0; position: sticky; top: 0; z-index: 100; box-shadow: var(--shadow-sm); }
    .header-inner { display: flex; align-items: center; justify-content: space-between; gap: var(--space-lg); flex-wrap: wrap; width: min(1400px, 92%); margin: 0 auto; padding: 0 var(--space-md); }
    .brand { font-size: 1.5rem; font-weight: 700; text-decoration: none; color: var(--fg); display: flex; align-items: center; gap: 4px; padding: 4px 8px; border-radius: 12px; background: linear-gradient(135deg, var(--primary-light), transparent); }
    .brand:hover { box-shadow: var(--shadow-glow); transform: translateY(-2px); }
    .brand-mark { font-size: 2rem; filter: drop-shadow(0 0 10px var(--primary-glow)); }
    .search { flex: 1; max-width: 500px; }
    .search input { width: 100%; padding: 12px 16px; border-radius: 999px; border: 2px solid var(--border); background: var(--input-bg); color: var(--input-text); }

    .page { min-height: calc(100vh - 88px); display:flex; align-items:center; justify-content:center; padding:16px; }
    .phone { width:min(420px,100%); border:1px solid var(--border); border-radius:22px; padding:18px; background:rgba(10,26,18,.7); }
    .top { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; }
    .title { font-weight:700; letter-spacing:.2px; }
    .pill { font-size:.78rem; padding:6px 10px; border:1px solid var(--border); border-radius:999px; color:var(--muted); }
    .hint { font-size:.88rem; color:var(--muted); margin:10px 0 14px; line-height:1.35; }
    label { display:block; font-size:.85rem; font-weight:650; margin:10px 0 6px; }
    input, textarea { width:100%; border:2px solid var(--border); border-radius:14px; background:rgba(0,0,0,.22); color:var(--fg); padding:12px; font-size:1rem; }
    textarea { min-height:150px; resize:vertical; }
    .row { display:flex; gap:10px; }
    .row > * { flex:1; }
    .modes { display:flex; gap:10px; }
    .mode { flex:1; border:1px solid var(--border); border-radius:14px; padding:10px; cursor:pointer; background:rgba(0,0,0,.15); }
    .mode input { width:auto; }
    .btn { width:100%; margin-top:12px; padding:12px 14px; border:none; border-radius:999px; background:var(--success); color:#07140e; font-weight:750; cursor:pointer; }
    .alert { margin:10px 0 0; padding:10px 12px; border-radius:14px; border:1px solid var(--border); }
    .alert.ok { border-color:rgba(54,211,153,.35); }
    .alert.err { border-color:rgba(255,107,107,.35); color:#ffd6d6; }
    .alert.warn { border-color:rgba(255,179,71,.35); color:#ffe7c2; }
    .examples { margin-top:12px; font-size:.85rem; color:var(--muted); }
    code { color:#bfffe8; }
  </style>
</head>
<body>
  <?php include 'navbar.php'; ?>
  <div class="page">
    <div class="phone">
    <div class="top">
      <div class="title">SMS Farmer Phone</div>
      <div class="pill"><?php echo $isFarmer ? 'Logged in farmer' : 'No login'; ?></div>
    </div>
    <div class="hint">
      A simple step-by-step form that works like a phone menu. It will register a farmer (if needed), then help register a product or land listing.
    </div>

    <?php if ($msg): ?>
      <div class="alert <?php echo htmlspecialchars($msgType ?: 'ok'); ?>"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <form method="post" action="">
      <?php $step = wiz_get_step($isFarmer ? 'choose_type' : 'registered_check'); ?>

      <?php if ($step === 'registered_check'): ?>
        <label>Are you already registered?</label>
        <div class="modes">
          <label class="mode"><input type="radio" name="registered" value="yes" required> Yes</label>
          <label class="mode"><input type="radio" name="registered" value="no" required> No</label>
        </div>
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'login_by_phone'): ?>
        <label>Enter your phone number</label>
        <input name="phone" placeholder="+2519..." required />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'register_full_name'): ?>
        <label>Full name</label>
        <input name="full_name" placeholder="Enter your full name" required />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'register_phone'): ?>
        <label>Phone number</label>
        <input name="phone" placeholder="0912345678 or +2519..." required />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'register_email'): ?>
        <label>Email (optional)</label>
        <input type="email" name="email" placeholder="you@example.com" />
        <div class="examples">If you don’t have email, leave it blank.</div>
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'register_password'): ?>
        <label>Create password</label>
        <input type="password" name="password" placeholder="Min. 8 characters" minlength="8" required />
        <button class="btn" type="submit">Register</button>

      <?php elseif ($step === 'choose_type'): ?>
        <label>What do you want to register?</label>
        <div class="modes">
          <label class="mode"><input type="radio" name="reg_type" value="product" required> Product</label>
          <label class="mode"><input type="radio" name="reg_type" value="land" required> Land</label>
        </div>
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'prod_name'): ?>
        <label>Product name (crop)</label>
        <input name="crop" placeholder="e.g. Maize" required />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'prod_variety'): ?>
        <label>Variety</label>
        <input name="variety" placeholder="e.g. Yellow" />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'prod_location'): ?>
        <label>Location</label>
        <input name="location" placeholder="e.g. Oromia / Adama" required />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'prod_qty'): ?>
        <label>Quantity (kg)</label>
        <input type="number" name="weight" min="0.01" step="0.01" placeholder="e.g. 100" required />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'prod_price'): ?>
        <label>Price per kg (ETB)</label>
        <input type="number" name="price" min="0.01" step="0.01" placeholder="e.g. 32" required />
        <button class="btn" type="submit">Publish product</button>

      <?php elseif ($step === 'land_title'): ?>
        <label>Land title</label>
        <input name="title" placeholder="e.g. Land for lease" required />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'land_region'): ?>
        <label>Region / Location</label>
        <input name="region" placeholder="e.g. Oromia / Adama" required />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'land_woreda'): ?>
        <label>Woreda (optional)</label>
        <input name="woreda" placeholder="e.g. Lume" />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'land_size'): ?>
        <label>Land size (hectares)</label>
        <input type="number" name="size" min="0.01" step="0.01" placeholder="e.g. 2.5" required />
        <button class="btn" type="submit">Publish land</button>

      <?php elseif ($step === 'land_soil'): ?>
        <label>Soil type (optional)</label>
        <input name="soil_type" placeholder="e.g. Black soil / Sandy" />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'land_water'): ?>
        <label>Water availability (optional)</label>
        <input name="water" placeholder="e.g. River, Irrigation, Rain-fed" />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'land_condition'): ?>
        <label>Land condition (optional)</label>
        <input name="condition" placeholder="e.g. Fertile, Needs clearing" />
        <button class="btn" type="submit">Next</button>

      <?php elseif ($step === 'land_desc'): ?>
        <label>Description (optional)</label>
        <textarea name="description" rows="4" placeholder="Short description of the land"></textarea>
        <button class="btn" type="submit">Publish land</button>

      <?php elseif ($step === 'done'): ?>
        <div class="examples">Do you want to register another one?</div>
        <button class="btn" type="submit">Register another</button>
      <?php endif; ?>

      <button class="btn" type="submit" name="action" value="reset" style="margin-top:10px;background:transparent;border:2px solid var(--border);color:var(--fg);">Start over</button>
    </form>
  </div>
  </div>
</body>
</html>


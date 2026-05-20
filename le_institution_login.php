<?php
require_once 'config/session.php';
require_once 'config/LandInstitutionAuth.php';

$leAuth = new LandInstitutionAuth();

if ($user->isLoggedIn()) {
    header('Location: le_institution_login.php?blocked=1');
    exit();
}

if ($leAuth->isLoggedIn()) {
    header('Location: le_institution_dashboard.php');
    exit();
}

$error = '';
if (isset($_GET['blocked'])) {
    $error = 'Log out of your farmer or marketplace account before signing in as an institution.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user->isLoggedIn()) {
    header('Location: le_institution_login.php?blocked=1');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Use a non-standard field name so browsers/password managers do not overwrite the
    // selected institution with a saved farmer email (name="username" is autofill-targeted).
    $username = $_POST['le_inst_username'] ?? $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $res = $leAuth->login($username, $password);
    if ($res['success']) {
        header('Location: le_institution_dashboard.php');
        exit();
    }
    $error = $res['message'];
}

$leOrgs = [];
try {
    require_once __DIR__ . '/config/database.php';
    $leDb = new Database();
    $leConn = $leDb->getConnection();
    $st = $leConn->query(
        'SELECT username, org_name, org_type FROM le_institutions WHERE is_active = 1 ORDER BY org_name ASC'
    );
    $leOrgs = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Throwable $e) {
    $leOrgs = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Institution login — Land Empowerment</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #0a1a12;
      --fg: #fff;
      --surface: rgba(22, 41, 31, 0.9);
      --border: rgba(54, 211, 153, 0.2);
      --primary: #36d399;
      --error: #ff6b6b;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0; min-height: 100vh; font-family: Inter, sans-serif;
      background: linear-gradient(135deg, #0b1b13, #0f251a); color: var(--fg);
      display: flex; align-items: center; justify-content: center; padding: 24px;
    }
    .card {
      width: 100%; max-width: 420px;
      background: var(--surface); border: 1px solid var(--border);
      border-radius: 20px; padding: 32px;
    }
    h1 { margin: 0 0 8px; font-size: 1.35rem; }
    .muted { opacity: 0.75; font-size: 0.9rem; margin-bottom: 24px; }
    label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; }
    input {
      width: 100%; padding: 12px 14px; border-radius: 12px;
      border: 1px solid var(--border); background: rgba(0,0,0,0.25);
      color: var(--fg); margin-bottom: 16px;
    }
    .org-picker { position: relative; margin-bottom: 16px; }
    .org-trigger {
      width: 100%; padding: 12px 14px; border-radius: 12px;
      border: 1px solid var(--border); background: rgba(0,0,0,0.25);
      color: var(--fg); font-weight: 600; font-size: 0.95rem; cursor: pointer;
      display: flex; align-items: center; justify-content: space-between; gap: 10px;
      text-align: left; font-family: inherit;
    }
    .org-trigger:hover, .org-trigger:focus-visible {
      border-color: var(--primary); outline: none; box-shadow: 0 0 0 2px rgba(54, 211, 153, 0.25);
    }
    .org-trigger .caret { opacity: 0.7; font-size: 0.85rem; transition: transform 0.2s ease; }
    .org-picker.is-open .org-trigger .caret { transform: rotate(-180deg); }
    .org-panel {
      position: absolute; left: 0; right: 0; top: calc(100% + 6px); z-index: 20;
      max-height: min(52vh, 320px); overflow-y: auto;
      background: #0f2318; border: 1px solid var(--border); border-radius: 14px;
      box-shadow: 0 12px 40px rgba(0,0,0,0.45);
      display: none;
    }
    .org-picker.is-open .org-panel { display: block; }
    .org-options { list-style: none; margin: 0; padding: 6px; }
    .org-options li { margin: 0; padding: 0; }
    .org-options button {
      width: 100%; padding: 12px 12px; border: none; border-radius: 10px;
      background: transparent; color: var(--fg); font-size: 0.9rem; cursor: pointer;
      text-align: left; font-family: inherit; line-height: 1.35;
    }
    .org-options button:hover, .org-options button:focus-visible {
      background: rgba(54, 211, 153, 0.12); outline: none;
    }
    .org-options .type { display: block; font-size: 0.72rem; opacity: 0.65; font-weight: 500; margin-top: 2px; }
    button[type="submit"] {
      width: 100%; padding: 14px; border: none; border-radius: 40px;
      background: var(--primary); color: #0a1a12; font-weight: 600; cursor: pointer;
    }
    .err { background: rgba(255,107,107,0.15); border-left: 3px solid var(--error); padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem; }
    a { color: var(--primary); }
    .note { margin-top: 20px; font-size: 0.8rem; opacity: 0.7; line-height: 1.5; }
  </style>
</head>
<body>
  <div class="card">
    <h1>Verified institution login</h1>
    <p class="muted">NGOs, investors, and agricultural organizations use admin-assigned credentials. This is separate from farmer accounts.</p>
    <?php if ($error): ?><div class="err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <form method="post" action="" id="instLoginForm" autocomplete="off">
      <label id="orgLabel">Organization</label>
      <?php if (empty($leOrgs)): ?>
        <p style="padding:12px 14px;margin:0 0 16px;border-radius:12px;border:1px solid var(--border);background:rgba(0,0,0,0.2);font-size:0.88rem;line-height:1.45;opacity:0.9;">No organizations loaded. Import <code>install_land_empowerment.sql</code> into the <code>bagd</code> database, then refresh this page.</p>
        <input type="hidden" name="le_inst_username" id="le_inst_username" value="" />
      <?php else: ?>
      <div class="org-picker" id="orgPicker">
        <button type="button" class="org-trigger" id="orgTrigger" aria-expanded="false" aria-haspopup="listbox" aria-labelledby="orgLabel orgTriggerText">
          <span id="orgTriggerText">Tap to choose your organization…</span>
          <span class="caret" aria-hidden="true">▾</span>
        </button>
        <input type="hidden" name="le_inst_username" id="le_inst_username" value="" />
        <div class="org-panel" id="orgPanel" role="listbox" aria-label="Organizations">
            <ul class="org-options">
              <?php foreach ($leOrgs as $o):
                  $u = htmlspecialchars($o['username'], ENT_QUOTES, 'UTF-8');
                  $n = htmlspecialchars($o['org_name'], ENT_QUOTES, 'UTF-8');
                  $t = htmlspecialchars($o['org_type'], ENT_QUOTES, 'UTF-8');
                  ?>
                <li>
                  <button type="button" role="option" data-username="<?php echo $u; ?>">
                    <?php echo $n; ?>
                    <span class="type"><?php echo $t; ?></span>
                  </button>
                </li>
              <?php endforeach; ?>
            </ul>
        </div>
      </div>
      <?php endif; ?>
      <label for="password">Password</label>
      <input id="password" name="password" type="password" required autocomplete="off" />
      <button type="submit">Sign in</button>
    </form>
    <p class="note">Default password for all seeded institutions (change in database): <strong>InstSecure2026!</strong> — import <code>install_land_empowerment.sql</code> first.</p>
    <p style="margin-top:16px;font-size:0.9rem;"><a href="land_empower.php">← Land Empowerment home</a></p>
  </div>
  <script>
    (function () {
      var picker = document.getElementById('orgPicker');
      var trigger = document.getElementById('orgTrigger');
      var panel = document.getElementById('orgPanel');
      var hidden = document.getElementById('le_inst_username');
      var label = document.getElementById('orgTriggerText');
      var form = document.getElementById('instLoginForm');
      if (!picker || !trigger || !panel || !hidden) return;

      function setOpen(open) {
        picker.classList.toggle('is-open', open);
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
      }

      trigger.addEventListener('click', function (e) {
        e.preventDefault();
        if (!panel.querySelector('.org-options')) return;
        setOpen(!picker.classList.contains('is-open'));
      });

      panel.querySelectorAll('button[data-username]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var u = btn.getAttribute('data-username');
          hidden.value = u;
          var firstLine = btn.childNodes[0];
          var text = firstLine && firstLine.nodeType === Node.TEXT_NODE
            ? firstLine.textContent.trim()
            : btn.textContent.trim().split('\n')[0].trim();
          label.textContent = text;
          setOpen(false);
        });
      });

      document.addEventListener('click', function (e) {
        if (!picker.contains(e.target)) setOpen(false);
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') setOpen(false);
      });

      if (form) {
        form.addEventListener('submit', function (e) {
          if (!hidden.value.trim()) {
            e.preventDefault();
            setOpen(true);
            trigger.focus();
          }
        });
      }
    })();
  </script>
</body>
</html>

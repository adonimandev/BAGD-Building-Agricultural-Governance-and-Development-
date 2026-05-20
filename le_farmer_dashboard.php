<?php
require_once __DIR__ . '/le_require_farmer.php';
require_once __DIR__ . '/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$farmerId = (int) $leFarmer['id'];
$listings = [];
$interestRows = [];
$messages = [];

try {
    $st = $conn->prepare(
        'SELECT l.*,
         (SELECT COUNT(*) FROM le_bookmarks b WHERE b.listing_id = l.id) AS bookmark_count,
         (SELECT COUNT(*) FROM le_messages m WHERE m.listing_id = l.id AND m.sender = ?) AS institution_contact_count
         FROM land_listings l WHERE l.farmer_id = ? ORDER BY l.updated_at DESC'
    );
    $st->execute(['institution', $farmerId]);
    $listings = $st->fetchAll(PDO::FETCH_ASSOC);

    $imgSt = $conn->prepare('SELECT * FROM land_listing_images WHERE listing_id = ? ORDER BY sort_order, id');
    foreach ($listings as &$L) {
        $imgSt->execute([(int) $L['id']]);
        $L['_images'] = $imgSt->fetchAll(PDO::FETCH_ASSOC);
    }
    unset($L);

    $ms = $conn->prepare(
        'SELECT m.*, i.org_name, l.title AS listing_title
         FROM le_messages m
         INNER JOIN le_institutions i ON i.id = m.institution_id
         INNER JOIN land_listings l ON l.id = m.listing_id
         WHERE m.farmer_id = ?
         ORDER BY m.created_at DESC
         LIMIT 200'
    );
    $ms->execute([$farmerId]);
    $messages = $ms->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $dbError = 'Land tables may be missing. Import install_land_empowerment.sql into your `bagd` database.';
}

$statListings = count($listings);
$statBookmarks = (int) array_sum(array_map(function ($L) {
    return (int) ($L['bookmark_count'] ?? 0);
}, $listings));
$statMessages = count($messages);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Farmer hub — Land Empowerment</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700;1,9..144,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --le-bg-deep: #06120c;
      --le-bg-mid: #0b1b13;
      --le-bg-top: #0f251a;
      --le-fg: #f4fbf7;
      --le-muted: rgba(244, 251, 247, 0.68);
      --le-faint: rgba(244, 251, 247, 0.42);
      --le-primary: #3ee8b0;
      --le-primary-dim: #2bb87f;
      --le-accent: #5dd6ff;
      --le-warm: #ffb86c;
      --le-danger: #ff7b7b;
      --le-surface: rgba(18, 38, 28, 0.72);
      --le-surface-2: rgba(26, 52, 38, 0.85);
      --le-border: rgba(62, 232, 176, 0.14);
      --le-border-strong: rgba(62, 232, 176, 0.28);
      --le-glow: rgba(62, 232, 176, 0.22);
      --le-radius: 20px;
      --le-radius-sm: 12px;
      --le-font: 'Inter', system-ui, sans-serif;
      --le-display: 'Fraunces', Georgia, serif;
      --le-shadow: 0 24px 48px rgba(0, 0, 0, 0.35);
      --le-ease: cubic-bezier(0.4, 0, 0.2, 1);
    }
    [data-theme="light"] {
      --le-bg-deep: #e8f3ec;
      --le-bg-mid: #f0f7f2;
      --le-bg-top: #ffffff;
      --le-fg: #0f2418;
      --le-muted: rgba(15, 36, 24, 0.65);
      --le-faint: rgba(15, 36, 24, 0.45);
      --le-primary: #0d9b72;
      --le-primary-dim: #0a7a5a;
      --le-accent: #078cbf;
      --le-surface: rgba(255, 255, 255, 0.88);
      --le-surface-2: #ffffff;
      --le-border: rgba(13, 155, 114, 0.18);
      --le-border-strong: rgba(13, 155, 114, 0.32);
      --le-glow: rgba(13, 155, 114, 0.12);
      --le-shadow: 0 20px 40px rgba(15, 60, 40, 0.08);
    }
    *, *::before, *::after { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: var(--le-font);
      color: var(--le-fg);
      background: var(--le-bg-deep);
      background-image:
        radial-gradient(ellipse 120% 80% at 0% -20%, rgba(62, 232, 176, 0.12), transparent 50%),
        radial-gradient(ellipse 80% 60% at 100% 0%, rgba(93, 214, 255, 0.08), transparent 45%),
        radial-gradient(ellipse 60% 40% at 50% 100%, rgba(255, 184, 108, 0.06), transparent 50%),
        linear-gradient(165deg, var(--le-bg-deep) 0%, var(--le-bg-mid) 45%, var(--le-bg-top) 100%);
      -webkit-font-smoothing: antialiased;
    }
    [data-theme="light"] body {
      background-image:
        radial-gradient(ellipse 100% 70% at 10% 0%, rgba(13, 155, 114, 0.08), transparent 50%),
        linear-gradient(180deg, #f5faf7 0%, #ffffff 60%);
    }
    .le-bg-grid {
      position: fixed;
      inset: 0;
      background-image: url("data:image/svg+xml,%3Csvg width='72' height='72' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M72 0H0v72' fill='none' stroke='%233ee8b0' stroke-opacity='0.04'/%3E%3C/svg%3E");
      pointer-events: none;
      z-index: 0;
    }
    .le-wrap {
      position: relative;
      z-index: 1;
      width: min(1180px, 94%);
      margin: 0 auto;
      padding: 32px 18px 80px;
    }
    .le-topbar {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-start;
      justify-content: space-between;
      gap: 20px;
      margin-bottom: 28px;
    }
    .le-brand {
      display: flex;
      align-items: center;
      gap: 14px;
    }
    .le-brand-mark {
      width: 52px;
      height: 52px;
      border-radius: 16px;
      background: linear-gradient(135deg, var(--le-primary), var(--le-primary-dim));
      display: grid;
      place-items: center;
      font-size: 1.5rem;
      box-shadow: 0 8px 28px var(--le-glow);
    }
    .le-brand h1 {
      font-family: var(--le-display);
      font-size: clamp(1.45rem, 3.5vw, 2rem);
      font-weight: 600;
      margin: 0;
      letter-spacing: -0.02em;
      line-height: 1.15;
      background: linear-gradient(120deg, var(--le-fg) 0%, var(--le-primary) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
    [data-theme="light"] .le-brand h1 {
      background: linear-gradient(120deg, #0a1f14 0%, var(--le-primary) 100%);
      -webkit-background-clip: text;
      background-clip: text;
    }
    .le-brand p {
      margin: 6px 0 0;
      font-size: 0.9rem;
      color: var(--le-muted);
      font-weight: 400;
    }
    .le-nav {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
    }
    .le-nav a, .le-nav button {
      font-size: 0.875rem;
      font-weight: 500;
      text-decoration: none;
      color: var(--le-muted);
      padding: 10px 16px;
      border-radius: 999px;
      border: 1px solid transparent;
      background: transparent;
      cursor: pointer;
      font-family: inherit;
      transition: color 0.2s var(--le-ease), border-color 0.2s, background 0.2s;
    }
    .le-nav a:hover, .le-nav button:hover {
      color: var(--le-primary);
      border-color: var(--le-border);
      background: var(--le-surface);
    }
    .le-nav .le-nav-primary {
      color: var(--le-bg-deep);
      background: linear-gradient(135deg, var(--le-primary), var(--le-primary-dim));
      border: none;
      font-weight: 600;
    }
    [data-theme="light"] .le-nav .le-nav-primary { color: #fff; }
    .le-stats {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
      gap: 14px;
      margin-bottom: 28px;
    }
    .le-stat {
      padding: 18px 20px;
      border-radius: var(--le-radius);
      background: var(--le-surface);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border: 1px solid var(--le-border);
      box-shadow: var(--le-shadow);
      transition: transform 0.25s var(--le-ease), border-color 0.25s;
    }
    .le-stat:hover {
      transform: translateY(-3px);
      border-color: var(--le-border-strong);
    }
    .le-stat-val {
      font-family: var(--le-display);
      font-size: 1.75rem;
      font-weight: 700;
      color: var(--le-primary);
      line-height: 1;
    }
    .le-stat-label {
      font-size: 0.78rem;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--le-faint);
      margin-top: 8px;
      font-weight: 600;
    }
    .le-tabs {
      display: inline-flex;
      padding: 6px;
      gap: 4px;
      border-radius: 999px;
      background: var(--le-surface);
      backdrop-filter: blur(12px);
      border: 1px solid var(--le-border);
      margin-bottom: 28px;
      flex-wrap: wrap;
    }
    .le-tabs button {
      padding: 12px 22px;
      border: none;
      border-radius: 999px;
      font-family: inherit;
      font-size: 0.9rem;
      font-weight: 600;
      cursor: pointer;
      color: var(--le-muted);
      background: transparent;
      transition: all 0.25s var(--le-ease);
    }
    .le-tabs button:hover { color: var(--le-fg); }
    .le-tabs button.active {
      color: var(--le-bg-deep);
      background: linear-gradient(135deg, var(--le-primary), var(--le-primary-dim));
      box-shadow: 0 4px 20px var(--le-glow);
    }
    [data-theme="light"] .le-tabs button.active { color: #fff; }
    .le-panel { display: none; animation: leFade 0.35s var(--le-ease); }
    .le-panel.active { display: block; }
    @keyframes leFade {
      from { opacity: 0; transform: translateY(8px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .le-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 12px 22px;
      border-radius: 999px;
      font-family: inherit;
      font-size: 0.9rem;
      font-weight: 600;
      cursor: pointer;
      border: none;
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .le-btn:active { transform: scale(0.98); }
    .le-btn-primary {
      color: var(--le-bg-deep);
      background: linear-gradient(135deg, var(--le-primary), var(--le-primary-dim));
      box-shadow: 0 6px 24px var(--le-glow);
    }
    [data-theme="light"] .le-btn-primary { color: #fff; }
    .le-btn-primary:hover { box-shadow: 0 8px 32px var(--le-glow); }
    .le-btn-ghost {
      color: var(--le-primary);
      background: transparent;
      border: 1px solid var(--le-border-strong);
    }
    .le-btn-ghost:hover { background: rgba(62, 232, 176, 0.08); }
    .le-btn-danger {
      color: #fff;
      background: linear-gradient(135deg, #e85d5d, #c43d3d);
      border: none;
    }
    .le-toolbar { margin-bottom: 22px; }
    .le-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
      gap: 22px;
    }
    .le-card {
      border-radius: calc(var(--le-radius) + 4px);
      overflow: hidden;
      background: var(--le-surface-2);
      border: 1px solid var(--le-border);
      box-shadow: var(--le-shadow);
      transition: transform 0.3s var(--le-ease), box-shadow 0.3s, border-color 0.3s;
    }
    .le-card:hover {
      transform: translateY(-6px);
      border-color: var(--le-border-strong);
      box-shadow: 0 28px 56px rgba(0, 0, 0, 0.4);
    }
    [data-theme="light"] .le-card:hover { box-shadow: 0 24px 48px rgba(15, 60, 40, 0.12); }
    .le-card-media {
      height: 160px;
      background: linear-gradient(135deg, #1a4d3a 0%, var(--le-primary-dim) 50%, var(--le-accent) 120%);
      background-size: cover;
      background-position: center;
      position: relative;
    }
    .le-card-media::after {
      content: '';
      position: absolute;
      inset: 0;
      background: linear-gradient(180deg, transparent 40%, rgba(6, 18, 12, 0.85) 100%);
    }
    .le-card-badges {
      position: absolute;
      top: 12px;
      right: 12px;
      z-index: 1;
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      justify-content: flex-end;
    }
    .le-chip {
      font-size: 0.7rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      padding: 5px 10px;
      border-radius: 999px;
      background: rgba(0, 0, 0, 0.45);
      backdrop-filter: blur(8px);
      color: #fff;
      border: 1px solid rgba(255, 255, 255, 0.12);
    }
    .le-card-body { padding: 20px 22px 22px; position: relative; }
    .le-card-body h3 {
      margin: 0 0 10px;
      font-family: var(--le-display);
      font-size: 1.2rem;
      font-weight: 600;
      color: var(--le-fg);
      letter-spacing: -0.02em;
    }
    .le-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 8px 14px;
      font-size: 0.82rem;
      color: var(--le-muted);
    }
    .le-meta span {
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }
    .le-desc {
      margin: 14px 0 0;
      font-size: 0.9rem;
      line-height: 1.55;
      color: var(--le-muted);
    }
    .le-gallery {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      margin-top: 14px;
    }
    .le-gallery img {
      width: 76px;
      height: 56px;
      object-fit: cover;
      border-radius: 10px;
      border: 1px solid var(--le-border);
    }
    .le-card-actions {
      margin-top: 18px;
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }
    .le-msg-card {
      border-radius: var(--le-radius);
      padding: 22px 24px;
      margin-bottom: 16px;
      background: var(--le-surface);
      backdrop-filter: blur(14px);
      border: 1px solid var(--le-border);
      box-shadow: var(--le-shadow);
    }
    .le-msg-head {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px 14px;
      margin-bottom: 10px;
    }
    .le-avatar {
      width: 44px;
      height: 44px;
      border-radius: 14px;
      background: linear-gradient(135deg, var(--le-accent), var(--le-primary-dim));
      display: grid;
      place-items: center;
      font-weight: 700;
      font-size: 1rem;
      color: #fff;
      flex-shrink: 0;
    }
    .le-msg-org { font-weight: 600; font-size: 1.05rem; color: var(--le-fg); }
    .le-pill {
      font-size: 0.72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      padding: 4px 12px;
      border-radius: 999px;
      background: rgba(62, 232, 176, 0.15);
      color: var(--le-primary);
      border: 1px solid var(--le-border);
    }
    .le-pill--prop { background: rgba(255, 184, 108, 0.15); color: var(--le-warm); border-color: rgba(255, 184, 108, 0.25); }
    .le-msg-body {
      white-space: pre-wrap;
      font-size: 0.92rem;
      line-height: 1.6;
      color: var(--le-muted);
      margin-top: 8px;
    }
    .le-reply {
      margin-top: 18px;
      padding-top: 18px;
      border-top: 1px solid var(--le-border);
    }
    .le-reply textarea {
      width: 100%;
      min-height: 88px;
      padding: 14px 16px;
      border-radius: var(--le-radius-sm);
      border: 1px solid var(--le-border);
      background: rgba(0, 0, 0, 0.2);
      color: var(--le-fg);
      font-family: inherit;
      font-size: 0.9rem;
      resize: vertical;
      transition: border-color 0.2s, box-shadow 0.2s;
    }
    [data-theme="light"] .le-reply textarea { background: #f8fcfa; }
    .le-reply textarea:focus {
      outline: none;
      border-color: var(--le-primary);
      box-shadow: 0 0 0 3px var(--le-glow);
    }
    .le-empty {
      text-align: center;
      padding: 48px 28px;
      border-radius: var(--le-radius);
      border: 1px dashed var(--le-border-strong);
      background: var(--le-surface);
      color: var(--le-muted);
    }
    .le-empty-icon { font-size: 2.5rem; margin-bottom: 12px; opacity: 0.85; }
    .le-err {
      padding: 16px 20px;
      border-radius: var(--le-radius-sm);
      background: rgba(255, 184, 108, 0.12);
      border: 1px solid rgba(255, 184, 108, 0.35);
      color: var(--le-warm);
      margin-bottom: 24px;
      font-size: 0.92rem;
    }
    .le-modal-bg {
      display: none;
      position: fixed;
      inset: 0;
      z-index: 100;
      background: rgba(4, 12, 8, 0.72);
      backdrop-filter: blur(8px);
      align-items: flex-start;
      justify-content: center;
      padding: 28px 16px;
      overflow-y: auto;
    }
    .le-modal-bg.show { display: flex; }
    .le-modal {
      width: min(560px, 100%);
      margin-top: 24px;
      margin-bottom: 48px;
      border-radius: calc(var(--le-radius) + 6px);
      background: var(--le-surface-2);
      border: 1px solid var(--le-border-strong);
      box-shadow: 0 40px 80px rgba(0, 0, 0, 0.5);
      overflow: hidden;
      animation: leModalIn 0.35s var(--le-ease);
    }
    @keyframes leModalIn {
      from { opacity: 0; transform: scale(0.96) translateY(12px); }
      to { opacity: 1; transform: scale(1) translateY(0); }
    }
    .le-modal-head {
      padding: 22px 26px;
      border-bottom: 1px solid var(--le-border);
      background: linear-gradient(180deg, rgba(62, 232, 176, 0.06), transparent);
    }
    .le-modal-head h2 {
      margin: 0;
      font-family: var(--le-display);
      font-size: 1.35rem;
      font-weight: 600;
    }
    .le-modal-body { padding: 24px 26px 28px; }
    .le-field label {
      display: block;
      font-size: 0.78rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--le-faint);
      margin: 14px 0 8px;
    }
    .le-field label:first-child { margin-top: 0; }
    .le-field input, .le-field textarea, .le-field input[type="file"] {
      width: 100%;
      padding: 12px 14px;
      border-radius: var(--le-radius-sm);
      border: 1px solid var(--le-border);
      background: rgba(0, 0, 0, 0.22);
      color: var(--le-fg);
      font-family: inherit;
      font-size: 0.95rem;
    }
    [data-theme="light"] .le-field input, [data-theme="light"] .le-field textarea { background: #f8fcfa; }
    .le-field input:focus, .le-field textarea:focus {
      outline: none;
      border-color: var(--le-primary);
      box-shadow: 0 0 0 3px var(--le-glow);
    }
    .le-field textarea { min-height: 110px; resize: vertical; }
    .le-grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    @media (max-width: 520px) { .le-grid2 { grid-template-columns: 1fr; } }
    .le-form-msg { margin-top: 14px; font-size: 0.88rem; color: var(--le-muted); }
    .le-hint {
      font-size: 0.88rem;
      color: var(--le-muted);
      line-height: 1.55;
      margin-bottom: 20px;
    }
    ::-webkit-scrollbar { width: 10px; height: 10px; }
    ::-webkit-scrollbar-track { background: var(--le-bg-mid); }
    ::-webkit-scrollbar-thumb {
      background: linear-gradient(180deg, var(--le-primary-dim), var(--le-primary));
      border-radius: 999px;
      border: 2px solid var(--le-bg-mid);
    }
  </style>
</head>
<body>
  <div class="le-bg-grid" aria-hidden="true"></div>
  <div class="le-wrap">
    <header class="le-topbar">
      <div class="le-brand">
        <div class="le-brand-mark" aria-hidden="true">🌾</div>
        <div>
          <h1>Your land hub</h1>
          <p><?php echo htmlspecialchars($leFarmer['full_name']); ?> · listings &amp; verified partners</p>
        </div>
      </div>
      <nav class="le-nav" aria-label="Account">
        <button type="button" id="leThemeToggle" class="le-nav-primary" aria-label="Toggle theme">◐ Theme</button>
        <a href="land_empower.php">Directory</a>
        <a href="farmer.php">Marketplace</a>
        <a href="logout.php">Log out</a>
      </nav>
    </header>

    <?php if (!empty($dbError)): ?>
      <div class="le-err"><?php echo htmlspecialchars($dbError); ?></div>
    <?php endif; ?>

    <div class="le-stats" role="region" aria-label="Summary">
      <div class="le-stat">
        <div class="le-stat-val"><?php echo (int) $statListings; ?></div>
        <div class="le-stat-label">Land listings</div>
      </div>
      <div class="le-stat">
        <div class="le-stat-val"><?php echo (int) $statBookmarks; ?></div>
        <div class="le-stat-label">Institution saves</div>
      </div>
      <div class="le-stat">
        <div class="le-stat-val"><?php echo (int) $statMessages; ?></div>
        <div class="le-stat-label">Messages &amp; proposals</div>
      </div>
    </div>

    <div class="le-tabs" role="tablist">
      <button type="button" class="active" data-tab="listings" role="tab" aria-selected="true">My listings</button>
      <button type="button" data-tab="messages" role="tab" aria-selected="false">Inbox</button>
    </div>

    <div id="panel-listings" class="le-panel active" role="tabpanel">
      <div class="le-toolbar">
        <button type="button" class="le-btn le-btn-primary" id="openCreate">＋ New land listing</button>
      </div>
      <?php if (empty($listings) && empty($dbError)): ?>
        <div class="le-empty">
          <div class="le-empty-icon">🗺️</div>
          <p style="margin:0;font-size:1rem;">No land published yet. Create a listing to reach NGOs, investors, and agricultural partners.</p>
        </div>
      <?php else: ?>
      <div class="le-grid">
      <?php foreach ($listings as $L):
          $cover = !empty($L['_images'][0]['file_path']) ? htmlspecialchars($L['_images'][0]['file_path'], ENT_QUOTES, 'UTF-8') : '';
          ?>
        <article class="le-card" data-listing-id="<?php echo (int) $L['id']; ?>">
          <div class="le-card-media" style="<?php echo $cover ? 'background-image:url(\'' . $cover . '\');' : ''; ?>">
            <div class="le-card-badges">
              <span class="le-chip"><?php echo htmlspecialchars((string) $L['land_size_hectares']); ?> ha</span>
              <?php if ((int) $L['bookmark_count'] > 0): ?><span class="le-chip">★ <?php echo (int) $L['bookmark_count']; ?> saves</span><?php endif; ?>
            </div>
          </div>
          <div class="le-card-body">
            <h3><?php echo htmlspecialchars($L['title']); ?></h3>
            <div class="le-meta">
              <span>📍 <?php echo htmlspecialchars($L['region']); ?><?php echo $L['woreda'] ? ' · ' . htmlspecialchars($L['woreda']) : ''; ?></span>
              <span>🌱 <?php echo htmlspecialchars($L['land_condition'] ?: '—'); ?></span>
              <span>💬 <?php echo (int) $L['institution_contact_count']; ?> from institutions</span>
            </div>
            <p class="le-desc"><?php
            $d = $L['description'];
            if (function_exists('mb_strimwidth')) {
              $d = mb_strimwidth($d, 0, 200, '…');
            } elseif (strlen($d) > 200) {
              $d = substr($d, 0, 197) . '…';
            }
            echo nl2br(htmlspecialchars($d));
?></p>
            <?php if (!empty($L['_images'])): ?>
              <div class="le-gallery">
                <?php foreach ($L['_images'] as $im): ?>
                  <img src="<?php echo htmlspecialchars($im['file_path']); ?>" alt="" loading="lazy" />
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <div class="le-card-actions">
              <button type="button" class="le-btn le-btn-ghost edit-btn" data-listing='<?php echo htmlspecialchars(json_encode([
                'id' => (int) $L['id'],
                'title' => $L['title'],
                'region' => $L['region'],
                'woreda' => $L['woreda'],
                'gps_lat' => $L['gps_lat'],
                'gps_lng' => $L['gps_lng'],
                'land_size_hectares' => $L['land_size_hectares'],
                'soil_type' => $L['soil_type'],
                'water_availability' => $L['water_availability'],
                'land_condition' => $L['land_condition'],
                'description' => $L['description'],
              ]), ENT_QUOTES, 'UTF-8'); ?>'>Edit</button>
              <button type="button" class="le-btn le-btn-danger del-btn" data-id="<?php echo (int) $L['id']; ?>">Delete</button>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <div id="panel-messages" class="le-panel" role="tabpanel">
      <p class="le-hint">Messages and investment proposals from verified institutions appear here. Reply to keep the conversation on platform.</p>
      <?php if (empty($messages) && empty($dbError)): ?>
        <div class="le-empty">
          <div class="le-empty-icon">✉️</div>
          <p style="margin:0;">When partners message you about your land, you will see it here.</p>
        </div>
      <?php endif; ?>
      <?php foreach ($messages as $m):
          $initial = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $m['org_name']), 0, 1));
          if ($initial === '') {
              $initial = '◎';
          }
          ?>
        <div class="le-msg-card">
          <div class="le-msg-head">
            <div class="le-avatar" aria-hidden="true"><?php echo htmlspecialchars($initial); ?></div>
            <div style="flex:1;min-width:0;">
              <div class="le-msg-org"><?php echo htmlspecialchars($m['org_name']); ?></div>
              <div class="le-meta" style="margin-top:4px;">
                <span><?php echo htmlspecialchars($m['listing_title']); ?></span>
                <span>·</span>
                <time><?php echo htmlspecialchars($m['created_at']); ?></time>
              </div>
            </div>
            <span class="le-pill <?php echo $m['message_type'] === 'proposal' ? 'le-pill--prop' : ''; ?>"><?php echo $m['message_type'] === 'proposal' ? 'Proposal' : 'Message'; ?></span>
          </div>
          <?php if ($m['subject']): ?>
            <div style="font-weight:600;font-size:1rem;color:var(--le-fg);margin-top:4px;"><?php echo htmlspecialchars($m['subject']); ?></div>
          <?php endif; ?>
          <div class="le-msg-body"><?php echo htmlspecialchars($m['body']); ?></div>
          <?php if ($m['sender'] === 'institution'): ?>
            <form class="reply-form le-reply" data-listing="<?php echo (int) $m['listing_id']; ?>" data-institution="<?php echo (int) $m['institution_id']; ?>">
              <label class="le-field" style="margin:0;"><span style="display:block;margin-bottom:8px;font-size:0.78rem;text-transform:uppercase;letter-spacing:0.06em;color:var(--le-faint);">Your reply</span>
                <textarea name="body" placeholder="Write a thoughtful reply…" required></textarea>
              </label>
              <button type="submit" class="le-btn le-btn-primary" style="margin-top:12px;">Send reply</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="le-modal-bg" id="listingModal" aria-hidden="true">
    <div class="le-modal" role="dialog" aria-labelledby="modalTitle">
      <div class="le-modal-head">
        <h2 id="modalTitle">New listing</h2>
      </div>
      <div class="le-modal-body">
        <form id="listingForm" enctype="multipart/form-data">
          <input type="hidden" name="listing_id" id="f_id" value="" />
          <div class="le-field"><label for="f_title">Title</label><input name="title" id="f_title" required /></div>
          <div class="le-grid2">
            <div class="le-field"><label for="f_region">Region</label><input name="region" id="f_region" required /></div>
            <div class="le-field"><label for="f_woreda">Woreda</label><input name="woreda" id="f_woreda" /></div>
          </div>
          <div class="le-grid2">
            <div class="le-field"><label for="f_lat">GPS latitude</label><input name="gps_lat" id="f_lat" type="number" step="any" placeholder="Optional" /></div>
            <div class="le-field"><label for="f_lng">GPS longitude</label><input name="gps_lng" id="f_lng" type="number" step="any" placeholder="Optional" /></div>
          </div>
          <div class="le-field"><label for="f_size">Land size (hectares)</label><input name="land_size_hectares" id="f_size" type="number" step="0.01" min="0.01" required /></div>
          <div class="le-grid2">
            <div class="le-field"><label for="f_soil">Soil type</label><input name="soil_type" id="f_soil" /></div>
            <div class="le-field"><label for="f_water">Water availability</label><input name="water_availability" id="f_water" placeholder="River, well…" /></div>
          </div>
          <div class="le-field"><label for="f_condition">Current condition</label><input name="land_condition" id="f_condition" placeholder="Fallow, partial…" /></div>
          <div class="le-field"><label for="f_desc">Description</label><textarea name="description" id="f_desc" required></textarea></div>
          <div class="le-field"><label for="f_files">Photos</label><input type="file" name="images[]" id="f_files" accept="image/*" multiple /></div>
          <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:20px;">
            <button type="submit" class="le-btn le-btn-primary">Save listing</button>
            <button type="button" class="le-btn le-btn-ghost" id="closeModal">Cancel</button>
          </div>
        </form>
        <p class="le-form-msg" id="formMsg"></p>
      </div>
    </div>
  </div>

  <script>
    (function theme() {
      var t = localStorage.getItem('bagd_theme') || 'dark';
      document.documentElement.setAttribute('data-theme', t);
      var btn = document.getElementById('leThemeToggle');
      if (btn) {
        btn.addEventListener('click', function() {
          t = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
          document.documentElement.setAttribute('data-theme', t);
          localStorage.setItem('bagd_theme', t);
        });
      }
    })();

    function activateFarmerTab(tabKey) {
      document.querySelectorAll('.le-tabs button').forEach(function(x) {
        x.classList.remove('active');
        x.setAttribute('aria-selected', 'false');
      });
      var btn = document.querySelector('.le-tabs button[data-tab="' + tabKey + '"]');
      if (btn) {
        btn.classList.add('active');
        btn.setAttribute('aria-selected', 'true');
      }
      document.querySelectorAll('.le-panel').forEach(function(p) { p.classList.remove('active'); });
      var panel = document.getElementById('panel-' + tabKey);
      if (panel) panel.classList.add('active');
    }

    document.querySelectorAll('.le-tabs button').forEach(function(b) {
      b.addEventListener('click', function() { activateFarmerTab(b.dataset.tab); });
    });

    if (location.hash === '#messages') {
      activateFarmerTab('messages');
    }

    var modal = document.getElementById('listingModal');
    var form = document.getElementById('listingForm');
    var formMsg = document.getElementById('formMsg');

    function openModal(edit) {
      formMsg.textContent = '';
      document.getElementById('modalTitle').textContent = edit ? 'Edit listing' : 'New listing';
      document.getElementById('f_id').value = edit && edit.id ? edit.id : '';
      document.getElementById('f_title').value = edit && edit.title ? edit.title : '';
      document.getElementById('f_region').value = edit && edit.region ? edit.region : '';
      document.getElementById('f_woreda').value = edit && edit.woreda ? edit.woreda : '';
      document.getElementById('f_lat').value = edit && edit.gps_lat != null && edit.gps_lat !== '' ? edit.gps_lat : '';
      document.getElementById('f_lng').value = edit && edit.gps_lng != null && edit.gps_lng !== '' ? edit.gps_lng : '';
      document.getElementById('f_size').value = edit && edit.land_size_hectares ? edit.land_size_hectares : '';
      document.getElementById('f_soil').value = edit && edit.soil_type ? edit.soil_type : '';
      document.getElementById('f_water').value = edit && edit.water_availability ? edit.water_availability : '';
      document.getElementById('f_condition').value = edit && edit.land_condition ? edit.land_condition : '';
      document.getElementById('f_desc').value = edit && edit.description ? edit.description : '';
      modal.classList.add('show');
      modal.setAttribute('aria-hidden', 'false');
    }

    var openCreate = document.getElementById('openCreate');
    if (openCreate) openCreate.addEventListener('click', function() { openModal(null); });
    document.getElementById('closeModal').addEventListener('click', function() {
      modal.classList.remove('show');
      modal.setAttribute('aria-hidden', 'true');
    });
    modal.addEventListener('click', function(e) {
      if (e.target === modal) {
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
      }
    });

    document.querySelectorAll('.edit-btn').forEach(function(btn) {
      btn.addEventListener('click', function() {
        var data = JSON.parse(btn.getAttribute('data-listing'));
        openModal(data);
      });
    });

    form.addEventListener('submit', async function(e) {
      e.preventDefault();
      formMsg.textContent = 'Saving…';
      var fd = new FormData(form);
      var res = await fetch('le_save_listing.php', { method: 'POST', body: fd });
      var j = await res.json();
      if (j.success) {
        formMsg.textContent = 'Saved. Reloading…';
        location.reload();
      } else {
        formMsg.textContent = j.message || 'Error';
      }
    });

    document.querySelectorAll('.del-btn').forEach(function(btn) {
      btn.addEventListener('click', async function() {
        if (!confirm('Delete this listing permanently?')) return;
        var fd = new FormData();
        fd.append('listing_id', btn.dataset.id);
        var res = await fetch('le_delete_listing.php', { method: 'POST', body: fd });
        var j = await res.json();
        if (j.success) location.reload();
        else alert(j.message || 'Failed');
      });
    });

    document.querySelectorAll('.reply-form').forEach(function(f) {
      f.addEventListener('submit', async function(e) {
        e.preventDefault();
        var fd = new FormData();
        fd.append('action', 'send_message');
        fd.append('listing_id', f.dataset.listing);
        fd.append('institution_id', f.dataset.institution);
        fd.append('body', f.querySelector('textarea').value);
        var res = await fetch('le_farmer_post.php', { method: 'POST', body: fd });
        var j = await res.json();
        if (j.success) {
          f.querySelector('textarea').value = '';
          alert('Reply sent');
        } else alert(j.message || 'Failed');
      });
    });
  </script>
</body>
</html>

<?php
require_once __DIR__ . '/le_require_institution.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/le_query_helpers.php';

$db = new Database();
$conn = $db->getConnection();
$instId = (int) $leInstitution['id'];

$regionF = $_GET['region'] ?? '';
$minHa = isset($_GET['min_ha']) ? (float) $_GET['min_ha'] : 0;
$condF = $_GET['condition'] ?? '';

$listings = [];
$savedListings = [];
$bookmarks = [];
$dbError = null;

try {
    $allListings = le_fetch_public_listings($conn);
    $bm = $conn->prepare('SELECT listing_id FROM le_bookmarks WHERE institution_id = ?');
    $bm->execute([$instId]);
    $bookmarks = array_flip(array_map('intval', $bm->fetchAll(PDO::FETCH_COLUMN)));

    $listings = array_values(array_filter($allListings, function ($L) use ($regionF, $minHa, $condF) {
        if ($regionF !== '' && strcasecmp($L['region'], $regionF) !== 0) {
            return false;
        }
        if ($minHa > 0 && (float) $L['land_size_hectares'] < $minHa) {
            return false;
        }
        if ($condF !== '' && stripos($L['land_condition'], $condF) === false) {
            return false;
        }
        return true;
    }));

    foreach ($allListings as $L) {
        if (isset($bookmarks[(int) $L['id']])) {
            $savedListings[] = $L;
        }
    }

    $msgSt = $conn->prepare(
        'SELECT m.*, l.title AS listing_title, u.full_name AS farmer_name
         FROM le_messages m
         INNER JOIN land_listings l ON l.id = m.listing_id
         INNER JOIN users u ON u.id = m.farmer_id
         WHERE m.institution_id = ?
         ORDER BY m.created_at DESC
         LIMIT 150'
    );
    $msgSt->execute([$instId]);
    $inbox = $msgSt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $dbError = 'Import install_land_empowerment.sql into the `bagd` database.';
    $inbox = [];
}

$nBrowse = count($listings);
$nSaved = count($savedListings);
$nInbox = count($inbox);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Partner portal — Land Empowerment</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --le-bg-deep: #061016;
      --le-bg-mid: #0a1520;
      --le-bg-top: #0f1f2e;
      --le-fg: #f2f8fc;
      --le-muted: rgba(242, 248, 252, 0.68);
      --le-faint: rgba(242, 248, 252, 0.42);
      --le-primary: #4de0c0;
      --le-primary-dim: #2bb89a;
      --le-accent: #6eb8ff;
      --le-violet: #b794f6;
      --le-warm: #ffc46b;
      --le-surface: rgba(16, 36, 48, 0.75);
      --le-surface-2: rgba(22, 44, 58, 0.92);
      --le-border: rgba(110, 184, 255, 0.14);
      --le-border-strong: rgba(110, 184, 255, 0.3);
      --le-glow: rgba(77, 224, 192, 0.2);
      --le-radius: 20px;
      --le-radius-sm: 12px;
      --le-font: 'Inter', system-ui, sans-serif;
      --le-display: 'Fraunces', Georgia, serif;
      --le-shadow: 0 24px 48px rgba(0, 0, 0, 0.38);
      --le-ease: cubic-bezier(0.4, 0, 0.2, 1);
    }
    [data-theme="light"] {
      --le-bg-deep: #e8f0f7;
      --le-bg-mid: #f2f7fb;
      --le-bg-top: #ffffff;
      --le-fg: #0c1a24;
      --le-muted: rgba(12, 26, 36, 0.65);
      --le-faint: rgba(12, 26, 36, 0.42);
      --le-primary: #0a9b7a;
      --le-primary-dim: #087a62;
      --le-accent: #1a7fcc;
      --le-surface: rgba(255, 255, 255, 0.9);
      --le-surface-2: #ffffff;
      --le-border: rgba(26, 127, 204, 0.16);
      --le-border-strong: rgba(26, 127, 204, 0.28);
      --le-glow: rgba(10, 155, 122, 0.12);
      --le-shadow: 0 20px 44px rgba(12, 40, 60, 0.1);
    }
    *, *::before, *::after { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: var(--le-font);
      color: var(--le-fg);
      background: var(--le-bg-deep);
      background-image:
        radial-gradient(ellipse 100% 70% at 100% -10%, rgba(110, 184, 255, 0.12), transparent 50%),
        radial-gradient(ellipse 70% 50% at 0% 100%, rgba(77, 224, 192, 0.1), transparent 50%),
        radial-gradient(ellipse 50% 40% at 80% 80%, rgba(183, 148, 246, 0.08), transparent 45%),
        linear-gradient(165deg, var(--le-bg-deep), var(--le-bg-mid) 50%, var(--le-bg-top));
      -webkit-font-smoothing: antialiased;
    }
    [data-theme="light"] body {
      background-image:
        radial-gradient(ellipse 90% 60% at 90% 0%, rgba(26, 127, 204, 0.08), transparent 50%),
        linear-gradient(180deg, #f0f6fa, #ffffff 55%);
    }
    .le-bg-grid {
      position: fixed;
      inset: 0;
      background-image: url("data:image/svg+xml,%3Csvg width='80' height='80' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M80 0H0v80' fill='none' stroke='%236eb8ff' stroke-opacity='0.05'/%3E%3C/svg%3E");
      pointer-events: none;
      z-index: 0;
    }
    .le-wrap {
      position: relative;
      z-index: 1;
      width: min(1240px, 94%);
      margin: 0 auto;
      padding: 32px 18px 88px;
    }
    .le-topbar {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-start;
      justify-content: space-between;
      gap: 22px;
      margin-bottom: 28px;
    }
    .le-brand {
      display: flex;
      align-items: flex-start;
      gap: 16px;
      max-width: min(640px, 100%);
    }
    .le-brand-mark {
      width: 56px;
      height: 56px;
      border-radius: 18px;
      background: linear-gradient(145deg, var(--le-accent), var(--le-primary-dim));
      display: grid;
      place-items: center;
      font-size: 1.55rem;
      flex-shrink: 0;
      box-shadow: 0 10px 32px rgba(110, 184, 255, 0.25);
    }
    .le-org-badge {
      display: inline-block;
      font-size: 0.72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.1em;
      padding: 5px 12px;
      border-radius: 999px;
      background: rgba(77, 224, 192, 0.12);
      color: var(--le-primary);
      border: 1px solid var(--le-border);
      margin-bottom: 8px;
    }
    .le-brand h1 {
      font-family: var(--le-display);
      font-size: clamp(1.4rem, 3.2vw, 1.85rem);
      font-weight: 600;
      margin: 0;
      letter-spacing: -0.02em;
      line-height: 1.2;
      background: linear-gradient(115deg, var(--le-fg) 0%, var(--le-accent) 95%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
    [data-theme="light"] .le-brand h1 {
      background: linear-gradient(115deg, #0a1620 0%, var(--le-accent) 100%);
      -webkit-background-clip: text;
      background-clip: text;
    }
    .le-brand p { margin: 8px 0 0; font-size: 0.92rem; color: var(--le-muted); line-height: 1.45; }
    .le-nav {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      align-items: center;
    }
    .le-nav a, .le-nav button {
      font-size: 0.875rem;
      font-weight: 500;
      text-decoration: none;
      color: var(--le-muted);
      padding: 10px 18px;
      border-radius: 999px;
      border: 1px solid transparent;
      background: transparent;
      cursor: pointer;
      font-family: inherit;
      transition: 0.2s var(--le-ease);
    }
    .le-nav a:hover, .le-nav button:hover {
      color: var(--le-accent);
      border-color: var(--le-border);
      background: var(--le-surface);
    }
    .le-nav .le-nav-cta {
      color: var(--le-bg-deep);
      background: linear-gradient(135deg, var(--le-accent), #4a9fd9);
      border: none;
      font-weight: 600;
    }
    [data-theme="light"] .le-nav .le-nav-cta { color: #fff; }
    .le-stats {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 14px;
      margin-bottom: 26px;
    }
    .le-stat {
      padding: 18px 20px;
      border-radius: var(--le-radius);
      background: var(--le-surface);
      backdrop-filter: blur(16px);
      border: 1px solid var(--le-border);
      box-shadow: var(--le-shadow);
      transition: transform 0.25s var(--le-ease), border-color 0.25s;
    }
    .le-stat:hover { transform: translateY(-3px); border-color: var(--le-border-strong); }
    .le-stat-val {
      font-family: var(--le-display);
      font-size: 1.65rem;
      font-weight: 700;
      color: var(--le-accent);
      line-height: 1;
    }
    .le-stat-label {
      font-size: 0.72rem;
      text-transform: uppercase;
      letter-spacing: 0.09em;
      color: var(--le-faint);
      margin-top: 8px;
      font-weight: 600;
    }
    .le-tabs {
      display: inline-flex;
      flex-wrap: wrap;
      padding: 6px;
      gap: 4px;
      border-radius: 999px;
      background: var(--le-surface);
      backdrop-filter: blur(12px);
      border: 1px solid var(--le-border);
      margin-bottom: 26px;
    }
    .le-tabs button {
      padding: 12px 20px;
      border: none;
      border-radius: 999px;
      font-family: inherit;
      font-size: 0.88rem;
      font-weight: 600;
      cursor: pointer;
      color: var(--le-muted);
      background: transparent;
      transition: 0.25s var(--le-ease);
    }
    .le-tabs button:hover { color: var(--le-fg); }
    .le-tabs button.active {
      color: #fff;
      background: linear-gradient(135deg, var(--le-accent), var(--le-primary-dim));
      box-shadow: 0 4px 24px rgba(110, 184, 255, 0.25);
    }
    [data-theme="light"] .le-tabs button.active { color: #fff; }
    .le-panel { display: none; animation: leIn 0.35s var(--le-ease); }
    .le-panel.active { display: block; }
    @keyframes leIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .le-filter {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
      gap: 14px;
      align-items: end;
      padding: 22px 24px;
      margin-bottom: 26px;
      border-radius: var(--le-radius);
      background: var(--le-surface);
      backdrop-filter: blur(14px);
      border: 1px solid var(--le-border);
      box-shadow: var(--le-shadow);
    }
    .le-filter label {
      font-size: 0.72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.07em;
      color: var(--le-faint);
      display: block;
      margin-bottom: 8px;
    }
    .le-filter input, .le-filter select {
      width: 100%;
      padding: 12px 14px;
      border-radius: var(--le-radius-sm);
      border: 1px solid var(--le-border);
      background: rgba(0, 0, 0, 0.2);
      color: var(--le-fg);
      font-family: inherit;
      font-size: 0.92rem;
    }
    [data-theme="light"] .le-filter input, [data-theme="light"] .le-filter select { background: #f8fbfd; }
    .le-filter input:focus, .le-filter select:focus {
      outline: none;
      border-color: var(--le-accent);
      box-shadow: 0 0 0 3px rgba(110, 184, 255, 0.2);
    }
    .le-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 12px 22px;
      border-radius: 999px;
      font-family: inherit;
      font-size: 0.88rem;
      font-weight: 600;
      cursor: pointer;
      border: none;
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .le-btn:active { transform: scale(0.98); }
    .le-btn-primary {
      color: #fff;
      background: linear-gradient(135deg, var(--le-accent), #3d8cc9);
      box-shadow: 0 6px 24px rgba(110, 184, 255, 0.28);
    }
    .le-btn-ghost {
      color: var(--le-accent);
      background: rgba(110, 184, 255, 0.08);
      border: 1px solid var(--le-border-strong);
    }
    .le-btn-ghost:hover { background: rgba(110, 184, 255, 0.14); }
    .le-btn-saved {
      color: var(--le-warm);
      background: rgba(255, 196, 107, 0.12);
      border: 1px solid rgba(255, 196, 107, 0.35);
    }
    .le-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 22px;
    }
    .le-card {
      border-radius: calc(var(--le-radius) + 4px);
      overflow: hidden;
      background: var(--le-surface-2);
      border: 1px solid var(--le-border);
      box-shadow: var(--le-shadow);
      display: flex;
      flex-direction: column;
      transition: transform 0.3s var(--le-ease), box-shadow 0.3s, border-color 0.3s;
    }
    .le-card:hover {
      transform: translateY(-8px);
      border-color: var(--le-border-strong);
      box-shadow: 0 32px 64px rgba(0, 0, 0, 0.45);
    }
    [data-theme="light"] .le-card:hover { box-shadow: 0 28px 56px rgba(12, 50, 80, 0.12); }
    .le-card-img {
      height: 168px;
      background: linear-gradient(135deg, #0d3048 0%, var(--le-primary-dim) 45%, var(--le-violet) 130%);
      background-size: cover;
      background-position: center;
      position: relative;
    }
    .le-card-img::before {
      content: '';
      position: absolute;
      inset: 0;
      background: linear-gradient(180deg, transparent 35%, rgba(6, 14, 20, 0.88) 100%);
    }
    .le-card-flag {
      position: absolute;
      top: 12px;
      left: 12px;
      z-index: 1;
      font-size: 0.7rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      padding: 6px 12px;
      border-radius: 999px;
      background: rgba(0, 0, 0, 0.5);
      backdrop-filter: blur(8px);
      color: #fff;
      border: 1px solid rgba(255, 255, 255, 0.12);
    }
    .le-card-body {
      padding: 20px 22px 22px;
      flex: 1;
      display: flex;
      flex-direction: column;
    }
    .le-card-body h3 {
      margin: 0 0 10px;
      font-family: var(--le-display);
      font-size: 1.15rem;
      font-weight: 600;
      color: var(--le-fg);
      letter-spacing: -0.02em;
    }
    .le-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 6px 12px;
      font-size: 0.82rem;
      color: var(--le-muted);
    }
    .le-card-desc {
      font-size: 0.88rem;
      line-height: 1.55;
      color: var(--le-muted);
      margin: 12px 0 0;
      flex: 1;
    }
    .le-card-actions {
      margin-top: 18px;
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }
    .le-inbox-card {
      border-radius: var(--le-radius);
      padding: 22px 24px;
      margin-bottom: 14px;
      background: var(--le-surface);
      backdrop-filter: blur(14px);
      border: 1px solid var(--le-border);
      box-shadow: var(--le-shadow);
    }
    .le-inbox-top {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-start;
      gap: 10px;
      margin-bottom: 10px;
    }
    .le-inbox-title { font-weight: 600; font-size: 1.05rem; color: var(--le-fg); flex: 1; min-width: 200px; }
    .le-pill {
      font-size: 0.68rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      padding: 4px 11px;
      border-radius: 999px;
      background: rgba(110, 184, 255, 0.12);
      color: var(--le-accent);
      border: 1px solid var(--le-border);
    }
    .le-pill--you { background: rgba(77, 224, 192, 0.12); color: var(--le-primary); }
    .le-pill--prop { background: rgba(255, 196, 107, 0.12); color: var(--le-warm); border-color: rgba(255, 196, 107, 0.25); }
    .le-inbox-meta { font-size: 0.84rem; color: var(--le-muted); margin-bottom: 8px; }
    .le-inbox-body {
      white-space: pre-wrap;
      font-size: 0.92rem;
      line-height: 1.6;
      color: var(--le-muted);
    }
    .le-empty {
      text-align: center;
      padding: 48px 24px;
      border-radius: var(--le-radius);
      border: 1px dashed var(--le-border-strong);
      background: var(--le-surface);
      color: var(--le-muted);
    }
    .le-empty-icon { font-size: 2.4rem; margin-bottom: 14px; }
    .le-err {
      padding: 16px 20px;
      border-radius: var(--le-radius-sm);
      background: rgba(255, 196, 107, 0.1);
      border: 1px solid rgba(255, 196, 107, 0.35);
      color: var(--le-warm);
      margin-bottom: 22px;
    }
    .le-modal-bg {
      display: none;
      position: fixed;
      inset: 0;
      z-index: 100;
      background: rgba(4, 12, 18, 0.75);
      backdrop-filter: blur(10px);
      align-items: flex-start;
      justify-content: center;
      padding: 28px 16px;
      overflow-y: auto;
    }
    .le-modal-bg.show { display: flex; }
    .le-modal {
      width: min(520px, 100%);
      margin: 20px 0 48px;
      border-radius: calc(var(--le-radius) + 6px);
      background: var(--le-surface-2);
      border: 1px solid var(--le-border-strong);
      box-shadow: 0 40px 80px rgba(0, 0, 0, 0.55);
      overflow: hidden;
      animation: leModal 0.35s var(--le-ease);
    }
    @keyframes leModal {
      from { opacity: 0; transform: scale(0.96) translateY(16px); }
      to { opacity: 1; transform: scale(1) translateY(0); }
    }
    .le-modal-head {
      padding: 22px 26px;
      border-bottom: 1px solid var(--le-border);
      background: linear-gradient(180deg, rgba(110, 184, 255, 0.08), transparent);
    }
    .le-modal-head h2 {
      margin: 0;
      font-family: var(--le-display);
      font-size: 1.3rem;
      font-weight: 600;
    }
    .le-modal-body { padding: 22px 26px 28px; }
    .le-modal-body label {
      display: block;
      font-size: 0.75rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--le-faint);
      margin: 14px 0 8px;
    }
    .le-modal-body label:first-of-type { margin-top: 0; }
    .le-modal-body input, .le-modal-body textarea {
      width: 100%;
      padding: 12px 14px;
      border-radius: var(--le-radius-sm);
      border: 1px solid var(--le-border);
      background: rgba(0, 0, 0, 0.22);
      color: var(--le-fg);
      font-family: inherit;
      font-size: 0.95rem;
    }
    [data-theme="light"] .le-modal-body input, [data-theme="light"] .le-modal-body textarea { background: #f8fbfd; }
    .le-modal-body input:focus, .le-modal-body textarea:focus {
      outline: none;
      border-color: var(--le-accent);
      box-shadow: 0 0 0 3px rgba(110, 184, 255, 0.2);
    }
    .le-modal-body textarea { min-height: 120px; resize: vertical; }
    .le-modal-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 20px; }
    .le-note { font-size: 0.86rem; color: var(--le-muted); margin-top: 12px; min-height: 1.2em; }
    ::-webkit-scrollbar { width: 10px; }
    ::-webkit-scrollbar-track { background: var(--le-bg-mid); }
    ::-webkit-scrollbar-thumb {
      background: linear-gradient(180deg, var(--le-accent), var(--le-primary-dim));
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
        <div class="le-brand-mark" aria-hidden="true">🏛️</div>
        <div>
          <span class="le-org-badge"><?php echo htmlspecialchars($leInstitution['org_type']); ?></span>
          <h1><?php echo htmlspecialchars($leInstitution['org_name']); ?></h1>
          <p>Discover land opportunities, save prospects, and message farmers securely.</p>
        </div>
      </div>
      <nav class="le-nav">
        <button type="button" id="leInstTheme" class="le-nav-cta" aria-label="Toggle theme">◐ Theme</button>
        <a href="land_empower.php">Public directory</a>
        <a href="le_institution_logout.php">Log out</a>
      </nav>
    </header>

    <?php if ($dbError): ?><div class="le-err"><?php echo htmlspecialchars($dbError); ?></div><?php endif; ?>

    <div class="le-stats" aria-label="Overview">
      <div class="le-stat"><div class="le-stat-val"><?php echo (int) $nBrowse; ?></div><div class="le-stat-label">Matching listings</div></div>
      <div class="le-stat"><div class="le-stat-val"><?php echo (int) $nSaved; ?></div><div class="le-stat-label">Saved</div></div>
      <div class="le-stat"><div class="le-stat-val"><?php echo (int) $nInbox; ?></div><div class="le-stat-label">Inbox items</div></div>
    </div>

    <div class="le-tabs" role="tablist">
      <button type="button" class="active" data-tab="browse" role="tab" aria-selected="true">Browse</button>
      <button type="button" data-tab="saved" role="tab" aria-selected="false">Saved</button>
      <button type="button" data-tab="inbox" role="tab" aria-selected="false">Inbox</button>
    </div>

    <div id="panel-browse" class="le-panel active" role="tabpanel">
      <form class="le-filter" method="get" action="">
        <div>
          <label for="f-region">Region</label>
          <select name="region" id="f-region">
            <option value="">All regions</option>
            <?php
            $regs = ['Oromia', 'Amhara', 'Tigray', 'Sidama', 'SNNPR', 'Afar', 'Somali', 'Gambela', 'Benishangul-Gumuz', 'Harari', 'Dire Dawa', 'Addis Ababa'];
            foreach ($regs as $r) {
                $sel = strcasecmp($regionF, $r) === 0 ? ' selected' : '';
                echo '<option value="' . htmlspecialchars($r) . '"' . $sel . '>' . htmlspecialchars($r) . '</option>';
            }
            ?>
          </select>
        </div>
        <div>
          <label for="f-minha">Min. hectares</label>
          <input type="number" name="min_ha" id="f-minha" step="0.01" min="0" value="<?php echo $minHa > 0 ? htmlspecialchars((string) $minHa) : ''; ?>" placeholder="Any" />
        </div>
        <div>
          <label for="f-cond">Condition</label>
          <input type="text" name="condition" id="f-cond" value="<?php echo htmlspecialchars($condF); ?>" placeholder="e.g. fallow" />
        </div>
        <div>
          <label style="opacity:0;">Apply</label>
          <button type="submit" class="le-btn le-btn-primary" style="width:100%;">Apply filters</button>
        </div>
      </form>

      <?php if (empty($listings) && !$dbError): ?>
        <div class="le-empty">
          <div class="le-empty-icon">🔭</div>
          <p style="margin:0;">No listings match these filters. Try clearing region or condition.</p>
        </div>
      <?php else: ?>
      <div class="le-grid" id="listingGrid">
        <?php foreach ($listings as $L):
            $lid = (int) $L['id'];
            $isBm = isset($bookmarks[$lid]);
            $imgPath = !empty($L['images'][0]) ? $L['images'][0] : '';
            $imgUrl = $imgPath !== '' ? htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8') : '';
            ?>
          <article class="le-card" data-id="<?php echo $lid; ?>">
            <div class="le-card-img" style="<?php echo $imgUrl !== '' ? 'background-image:url(\'' . $imgUrl . '\');' : ''; ?>">
              <span class="le-card-flag"><?php echo htmlspecialchars((string) $L['land_size_hectares']); ?> ha</span>
            </div>
            <div class="le-card-body">
              <h3><?php echo htmlspecialchars($L['title']); ?></h3>
              <div class="le-meta">
                <span>📍 <?php echo htmlspecialchars($L['region']); ?></span>
                <span>🌿 <?php echo htmlspecialchars($L['land_condition'] ?: '—'); ?></span>
              </div>
              <p class="le-card-desc"><?php echo nl2br(htmlspecialchars(substr($L['description'], 0, 150) . (strlen($L['description']) > 150 ? '…' : ''))); ?></p>
              <div class="le-card-actions">
                <button type="button" class="le-btn le-btn-ghost bm-btn <?php echo $isBm ? 'le-btn-saved' : ''; ?>" data-id="<?php echo $lid; ?>"><?php echo $isBm ? '★ Saved' : '☆ Save'; ?></button>
                <button type="button" class="le-btn le-btn-primary msg-open" data-id="<?php echo $lid; ?>">Message</button>
                <button type="button" class="le-btn le-btn-ghost prop-open" data-id="<?php echo $lid; ?>">Proposal</button>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <div id="panel-saved" class="le-panel" role="tabpanel">
      <?php if (empty($savedListings) && !$dbError): ?>
        <div class="le-empty">
          <div class="le-empty-icon">⭐</div>
          <p style="margin:0;">Save listings from Browse to build your shortlist.</p>
        </div>
      <?php else: ?>
      <div class="le-grid">
        <?php foreach ($savedListings as $L):
            $lid = (int) $L['id'];
            $imgPath = !empty($L['images'][0]) ? $L['images'][0] : '';
            $imgUrl = $imgPath !== '' ? htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8') : '';
            ?>
          <article class="le-card">
            <div class="le-card-img" style="<?php echo $imgUrl !== '' ? 'background-image:url(\'' . $imgUrl . '\');' : ''; ?>">
              <span class="le-card-flag">Saved</span>
            </div>
            <div class="le-card-body">
              <h3><?php echo htmlspecialchars($L['title']); ?></h3>
              <div class="le-meta">
                <span><?php echo htmlspecialchars($L['region']); ?></span>
                <span><?php echo htmlspecialchars((string) $L['land_size_hectares']); ?> ha</span>
              </div>
              <div class="le-card-actions">
                <button type="button" class="le-btn le-btn-ghost bm-btn le-btn-saved" data-id="<?php echo $lid; ?>">Remove save</button>
                <button type="button" class="le-btn le-btn-primary msg-open" data-id="<?php echo $lid; ?>">Message</button>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <div id="panel-inbox" class="le-panel" role="tabpanel">
      <?php if (empty($inbox) && !$dbError): ?>
        <div class="le-empty">
          <div class="le-empty-icon">📬</div>
          <p style="margin:0;">No messages yet. Reach out from a listing card.</p>
        </div>
      <?php endif; ?>
      <?php foreach ($inbox as $m): ?>
        <div class="le-inbox-card">
          <div class="le-inbox-top">
            <div class="le-inbox-title"><?php echo htmlspecialchars($m['listing_title']); ?></div>
            <span class="le-pill <?php echo $m['sender'] === 'farmer' ? '' : 'le-pill--you'; ?>"><?php echo $m['sender'] === 'farmer' ? 'Farmer' : 'Sent by you'; ?></span>
            <span class="le-pill <?php echo $m['message_type'] === 'proposal' ? 'le-pill--prop' : ''; ?>"><?php echo $m['message_type'] === 'proposal' ? 'Proposal' : 'Message'; ?></span>
          </div>
          <div class="le-inbox-meta"><?php echo htmlspecialchars($m['farmer_name']); ?> · <?php echo htmlspecialchars($m['created_at']); ?></div>
          <?php if ($m['subject']): ?>
            <div style="font-weight:600;color:var(--le-fg);margin-bottom:6px;"><?php echo htmlspecialchars($m['subject']); ?></div>
          <?php endif; ?>
          <div class="le-inbox-body"><?php echo htmlspecialchars($m['body']); ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="le-modal-bg" id="msgModal" aria-hidden="true">
    <div class="le-modal" role="dialog">
      <div class="le-modal-head"><h2>Message farmer</h2></div>
      <div class="le-modal-body">
        <label for="msgBody">Your message</label>
        <textarea id="msgBody" placeholder="Introduce your organization and how you can collaborate…"></textarea>
        <div class="le-modal-actions">
          <button type="button" class="le-btn le-btn-primary" id="msgSend">Send</button>
          <button type="button" class="le-btn le-btn-ghost" id="msgClose">Cancel</button>
        </div>
        <p class="le-note" id="msgNote"></p>
      </div>
    </div>
  </div>

  <div class="le-modal-bg" id="propModal" aria-hidden="true">
    <div class="le-modal" role="dialog">
      <div class="le-modal-head"><h2>Investment proposal</h2></div>
      <div class="le-modal-body">
        <label for="propTitle">Proposal title</label>
        <input id="propTitle" type="text" placeholder="Short headline" />
        <label for="propBody">Details</label>
        <textarea id="propBody" placeholder="Scope, timeline, support offered…"></textarea>
        <div class="le-modal-actions">
          <button type="button" class="le-btn le-btn-primary" id="propSend">Send proposal</button>
          <button type="button" class="le-btn le-btn-ghost" id="propClose">Cancel</button>
        </div>
        <p class="le-note" id="propNote"></p>
      </div>
    </div>
  </div>

  <script>
    (function theme() {
      var t = localStorage.getItem('bagd_theme') || 'dark';
      document.documentElement.setAttribute('data-theme', t);
      var b = document.getElementById('leInstTheme');
      if (b) {
        b.addEventListener('click', function() {
          t = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
          document.documentElement.setAttribute('data-theme', t);
          localStorage.setItem('bagd_theme', t);
        });
      }
    })();

    var activeListing = null;

    function activateInstTab(key) {
      document.querySelectorAll('.le-tabs button').forEach(function(x) {
        x.classList.remove('active');
        x.setAttribute('aria-selected', 'false');
      });
      var btn = document.querySelector('.le-tabs button[data-tab="' + key + '"]');
      if (btn) {
        btn.classList.add('active');
        btn.setAttribute('aria-selected', 'true');
      }
      document.querySelectorAll('.le-panel').forEach(function(p) { p.classList.remove('active'); });
      var p = document.getElementById('panel-' + key);
      if (p) p.classList.add('active');
    }

    document.querySelectorAll('.le-tabs button').forEach(function(b) {
      b.addEventListener('click', function() { activateInstTab(b.dataset.tab); });
    });

    if (location.hash === '#inbox') activateInstTab('inbox');

    async function postInst(fd) {
      var res = await fetch('le_institution_post.php', { method: 'POST', body: fd });
      return res.json();
    }

    document.querySelectorAll('.bm-btn').forEach(function(btn) {
      btn.addEventListener('click', async function() {
        var fd = new FormData();
        fd.append('action', 'toggle_bookmark');
        fd.append('listing_id', btn.dataset.id);
        var j = await postInst(fd);
        if (j.success) {
          var wasRemove = btn.textContent.indexOf('Remove') !== -1;
          btn.textContent = j.bookmarked ? '★ Saved' : '☆ Save';
          btn.classList.toggle('le-btn-saved', j.bookmarked);
          if (!j.bookmarked && wasRemove) location.reload();
        }
      });
    });

    var msgModal = document.getElementById('msgModal');
    var propModal = document.getElementById('propModal');

    function openModal(el, open) {
      if (!el) return;
      if (open) {
        el.classList.add('show');
        el.setAttribute('aria-hidden', 'false');
      } else {
        el.classList.remove('show');
        el.setAttribute('aria-hidden', 'true');
      }
    }

    document.querySelectorAll('.msg-open').forEach(function(btn) {
      btn.addEventListener('click', function() {
        activeListing = btn.dataset.id;
        document.getElementById('msgBody').value = '';
        document.getElementById('msgNote').textContent = '';
        openModal(msgModal, true);
      });
    });

    document.querySelectorAll('.prop-open').forEach(function(btn) {
      btn.addEventListener('click', function() {
        activeListing = btn.dataset.id;
        document.getElementById('propTitle').value = '';
        document.getElementById('propBody').value = '';
        document.getElementById('propNote').textContent = '';
        openModal(propModal, true);
      });
    });

    document.getElementById('msgClose').addEventListener('click', function() { openModal(msgModal, false); });
    document.getElementById('propClose').addEventListener('click', function() { openModal(propModal, false); });
    msgModal.addEventListener('click', function(e) { if (e.target === msgModal) openModal(msgModal, false); });
    propModal.addEventListener('click', function(e) { if (e.target === propModal) openModal(propModal, false); });

    document.getElementById('msgSend').addEventListener('click', async function() {
      var body = document.getElementById('msgBody').value.trim();
      if (!activeListing || !body) return;
      var fd = new FormData();
      fd.append('action', 'send_message');
      fd.append('listing_id', activeListing);
      fd.append('body', body);
      var j = await postInst(fd);
      document.getElementById('msgNote').textContent = j.success ? 'Sent.' : (j.message || 'Error');
      if (j.success) setTimeout(function() { location.reload(); }, 600);
    });

    document.getElementById('propSend').addEventListener('click', async function() {
      var title = document.getElementById('propTitle').value.trim();
      var body = document.getElementById('propBody').value.trim();
      if (!activeListing || !title || !body) return;
      var fd = new FormData();
      fd.append('action', 'send_proposal');
      fd.append('listing_id', activeListing);
      fd.append('subject', title);
      fd.append('body', body);
      var j = await postInst(fd);
      document.getElementById('propNote').textContent = j.success ? 'Proposal sent.' : (j.message || 'Error');
      if (j.success) setTimeout(function() { location.reload(); }, 600);
    });
  </script>
</body>
</html>

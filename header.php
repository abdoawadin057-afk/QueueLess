<?php
require_once __DIR__ . "/admin_auth.php";
require_login();

if (!isset($pageTitle)) $pageTitle = "QueueLess";
if (!isset($activeStep)) $activeStep = 1;

$role = current_role();
if ($role === 'admin') {
    $steps = [
        4 => ["label" => "4. Control Panel", "href" => "admin.php"],
        5 => ["label" => "5. Call the role", "href" => "display.php"],
        6 => ["label" => "6. Reports",       "href" => "report.php"],
    ];
} else {
    $steps = [
        1 => ["label" => "1. Places",      "href" => "index.php"],
        2 => ["label" => "2. Reservation", "href" => "reserve.php"],
        3 => ["label" => "3. Follow up",   "href" => "followup.php"],
    ];
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?></title>
  <style>
    :root { --bg:#070d19; --surface:#0e182c; --surface-2:#13213b; --text:#eef4ff; --muted:#94a6c4; --border:#203252; --accent:#2563eb; --ok:#22c55e; --warn:#f59e0b; --danger:#ef4444; }
    body.daytime { --bg:#eef2f7; --surface:#ffffff; --surface-2:#f8fafc; --text:#0f172a; --muted:#475569; --border:#cbd5e1; }
    * { box-sizing:border-box; }
    body { margin:0; font-family:"Segoe UI",Tahoma,Arial,sans-serif; background:radial-gradient(circle at top,rgba(37,99,235,0.14),transparent 45%),var(--bg); color:var(--text); min-height:100vh; }
    .topbar { position:sticky; top:0; z-index:20; background:rgba(10,18,34,0.92); backdrop-filter:blur(8px); border-bottom:1px solid var(--border); padding:10px 18px; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
    body.daytime .topbar { background:rgba(255,255,255,0.92); }
    .theme-btn { background:var(--warn); color:#0f172a; border:none; border-radius:8px; padding:7px 12px; font-weight:700; font-size:12px; cursor:pointer; }
    .logout-link { color:#fff; background:var(--danger); text-decoration:none; border-radius:8px; padding:7px 11px; font-size:12px; font-weight:700; }
    .nav-steps { display:flex; align-items:center; gap:6px; flex-wrap:wrap; margin-left:auto; }
    .nav-step { color:var(--muted); text-decoration:none; font-size:12.5px; padding:6px 10px; border-radius:8px; }
    .nav-step.active { color:#fff; background:var(--accent); font-weight:600; }
    .user-badge { font-size:12px; color:var(--muted); padding:0 6px; }
    .brand { font-weight:800; font-size:15px; color:var(--text); text-decoration:none; margin-left:8px; }
    .container { max-width:1180px; margin:0 auto; padding:22px 18px 40px; }
  </style>
</head>
<body>
  <header class="topbar">
    <div style="display:flex; gap:8px; align-items:center;">
      <button type="button" class="theme-btn" id="themeToggle" onclick="toggleDaytime()">Daytime mode</button>
      <a class="logout-link" href="login.php?logout=1">Logout</a>
    </div>
    <nav class="nav-steps">
      <?php foreach ($steps as $num => $step): ?>
        <a class="nav-step <?= ($num === (int)$activeStep) ? 'active' : '' ?>" href="<?= $step['href'] ?>">
          <?= htmlspecialchars($step['label'], ENT_QUOTES, "UTF-8") ?>
        </a>
      <?php endforeach; ?>
      <span class="user-badge"><?= htmlspecialchars(strtoupper($role) . ': ' . current_username(), ENT_QUOTES, "UTF-8") ?></span>
      <a class="brand" href="<?= $role === 'admin' ? 'admin.php' : 'index.php' ?>">QueueLess</a>
    </nav>
  </header>
  <main class="container">
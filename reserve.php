<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/admin_auth.php";
require_user_only();
require_once __DIR__ . "/departments_config.php";

$pageTitle = "QueueLess — Reservation";
$activeStep = 2;

$locations = [];
$locRes = mysqli_query($conn, "SELECT * FROM locations ORDER BY id ASC");
if ($locRes) {
    while ($row = mysqli_fetch_assoc($locRes)) {
        $locations[] = $row;
    }
}

$selectedLocId = isset($_GET['location_id']) ? (int)$_GET['location_id'] : (int)($_POST['location_id'] ?? ($locations[0]['id'] ?? 1));
$selectedLoc = null;
foreach ($locations as $loc) {
    if ((int)$loc['id'] === $selectedLocId) {
        $selectedLoc = $loc;
        break;
    }
}
if (!$selectedLoc && !empty($locations)) {
    $selectedLoc = $locations[0];
    $selectedLocId = (int)$selectedLoc['id'];
}

$departments = get_departments_by_slug((string)($selectedLoc['slug'] ?? ''), (string)($selectedLoc['departments'] ?? ''));
$bookedTicket = null;
$errorMsg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["reserve"])) {
    $name = trim($_POST["name"] ?? "");
    $department = trim($_POST["department"] ?? ($departments[0] ?? 'عام'));
    if (!in_array($department, $departments, true)) {
        $department = $departments[0] ?? 'عام';
    }
    $priority = (($_POST["priority"] ?? "normal") === "emergency") ? "emergency" : "normal";
    $locId = (int)($_POST["location_id"] ?? $selectedLocId);

    if ($name === "") {
        $errorMsg = "Please enter the visitor name.";
    } else {
        $prefix = strtoupper(substr($selectedLoc['slug'] ?? 'QL', 0, 3));
        $stmt = mysqli_prepare($conn, "INSERT INTO tickets (location_id, department, ticket_code, name, priority, status) VALUES (?, ?, '', ?, ?, 'waiting')");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isss", $locId, $department, $name, $priority);
            if (mysqli_stmt_execute($stmt)) {
                $newId = mysqli_insert_id($conn);
                $code = $prefix . "-" . str_pad((string)$newId, 4, "0", STR_PAD_LEFT);

                $upd = mysqli_prepare($conn, "UPDATE tickets SET ticket_code = ? WHERE id = ?");
                if ($upd) {
                    mysqli_stmt_bind_param($upd, "si", $code, $newId);
                    mysqli_stmt_execute($upd);
                    mysqli_stmt_close($upd);
                }

                header("Location: reserve.php?location_id=" . $locId . "&booked=" . urlencode($code));
                exit;
            }
            mysqli_stmt_close($stmt);
        }
        $errorMsg = "Failed to create ticket: " . mysqli_error($conn);
    }
}

if (!empty($_GET["booked"])) {
    $codeParam = trim($_GET["booked"]);
    $stmt = mysqli_prepare($conn, "SELECT t.*, l.name_en, l.avg_wait_min FROM tickets t LEFT JOIN locations l ON l.id = t.location_id WHERE t.ticket_code = ? LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $codeParam);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $bookedTicket = mysqli_fetch_assoc($res) ?: null;
        mysqli_stmt_close($stmt);
    }
}

$waitingCount = 0;
$wStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM tickets WHERE location_id = ? AND status = 'waiting'");
if ($wStmt) {
    mysqli_stmt_bind_param($wStmt, "i", $selectedLocId);
    mysqli_stmt_execute($wStmt);
    $wRes = mysqli_stmt_get_result($wStmt);
    $wRow = mysqli_fetch_assoc($wRes);
    $waitingCount = (int)($wRow['cnt'] ?? 0);
    mysqli_stmt_close($wStmt);
}

require_once __DIR__ . "/header.php";
?>
  <style>
    .layout { display:grid; grid-template-columns:1.15fr 0.85fr; gap:16px; }
    @media (max-width:820px) { .layout { grid-template-columns:1fr; } }
    .card { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:18px; }
    .place-banner { display:flex; gap:14px; align-items:center; margin-bottom:16px; padding-bottom:14px; border-bottom:1px solid var(--border); }
    .place-banner img { width:96px; height:68px; object-fit:cover; border-radius:10px; background:var(--surface-2); }
    label { display:block; font-size:13px; color:var(--muted); margin-bottom:6px; }
    input, select { width:100%; padding:10px 12px; border-radius:9px; border:1px solid var(--border); background:var(--surface-2); color:var(--text); margin-bottom:12px; font-size:14px; }
    .submit-btn { width:100%; padding:11px 14px; border:none; border-radius:9px; background:var(--accent); color:#fff; font-weight:700; font-size:14px; cursor:pointer; }
    .ticket-box { border:1px solid rgba(34,197,94,0.45); background:rgba(34,197,94,0.10); border-radius:12px; padding:16px; margin-bottom:14px; }
    .code { font-size:28px; font-weight:800; letter-spacing:1px; margin:6px 0; }
    .err { background:rgba(239,68,68,0.14); border:1px solid rgba(239,68,68,0.45); padding:10px 12px; border-radius:9px; margin-bottom:12px; }
    .actions { display:flex; gap:10px; flex-wrap:wrap; margin-top:12px; }
    .link-btn { text-decoration:none; padding:8px 12px; border-radius:8px; border:1px solid var(--border); color:var(--text); font-size:13px; }
  </style>

  <div class="layout">
    <section class="card">
      <?php if ($selectedLoc): ?>
        <div class="place-banner">
          <img src="<?= htmlspecialchars($selectedLoc['image_path'], ENT_QUOTES, "UTF-8") ?>" alt="<?= htmlspecialchars($selectedLoc['name_en'], ENT_QUOTES, "UTF-8") ?>">
          <div>
            <h1 style="margin:0 0 4px; font-size:20px;"><?= htmlspecialchars($selectedLoc['name_en'], ENT_QUOTES, "UTF-8") ?></h1>
            <div style="color:var(--muted); font-size:13px;"><?= htmlspecialchars(implode(' • ', $departments), ENT_QUOTES, "UTF-8") ?></div>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($errorMsg !== ""): ?>
        <div class="err"><?= htmlspecialchars($errorMsg, ENT_QUOTES, "UTF-8") ?></div>
      <?php endif; ?>

      <form method="POST">
        <label for="location_id">Location</label>
        <select id="location_id" name="location_id" onchange="location.href='reserve.php?location_id=' + this.value">
          <?php foreach ($locations as $loc): ?>
            <option value="<?= (int)$loc['id'] ?>" <?= ((int)$loc['id'] === $selectedLocId) ? 'selected' : '' ?>>
              <?= htmlspecialchars($loc['name_en'], ENT_QUOTES, "UTF-8") ?>
            </option>
          <?php endforeach; ?>
        </select>

        <label for="department">Department / Specialty</label>
        <select id="department" name="department" required>
          <?php foreach ($departments as $dept): ?>
            <option value="<?= htmlspecialchars($dept, ENT_QUOTES, "UTF-8") ?>">
              <?= htmlspecialchars($dept, ENT_QUOTES, "UTF-8") ?>
            </option>
          <?php endforeach; ?>
        </select>

        <label for="name">Visitor Name</label>
        <input id="name" type="text" name="name" value="<?= htmlspecialchars(current_username(), ENT_QUOTES, "UTF-8") ?>" placeholder="Enter visitor name" required>

        <label for="priority">Priority</label>
        <select id="priority" name="priority">
          <option value="normal">Normal</option>
          <option value="emergency">Emergency</option>
        </select>

        <button type="submit" name="reserve" class="submit-btn">Book Turn Ticket</button>
      </form>
    </section>

    <aside class="card">
      <h2 style="margin:0 0 10px; font-size:18px;">Queue Snapshot</h2>
      <p style="color:var(--muted); margin:0 0 14px; font-size:13.5px;">
        Waiting now: <strong><?= $waitingCount ?></strong> · Avg standby: <strong><?= (int)($selectedLoc['avg_wait_min'] ?? 10) ?> min</strong>
      </p>

      <?php if ($bookedTicket): ?>
        <div class="ticket-box">
          <div style="font-size:12px; color:var(--muted);">Ticket Created</div>
          <div class="code"><?= htmlspecialchars($bookedTicket['ticket_code'], ENT_QUOTES, "UTF-8") ?></div>
          <div><strong><?= htmlspecialchars($bookedTicket['name'], ENT_QUOTES, "UTF-8") ?></strong> — <?= htmlspecialchars($bookedTicket['department'] ?: 'عام', ENT_QUOTES, "UTF-8") ?></div>
          <div style="font-size:12.5px; color:var(--muted); margin-top:4px;">Priority: <?= htmlspecialchars(strtoupper($bookedTicket['priority']), ENT_QUOTES, "UTF-8") ?></div>
          <div class="actions">
            <a class="link-btn" href="followup.php?code=<?= urlencode($bookedTicket['ticket_code']) ?>">Track Turn</a>
          </div>
        </div>
      <?php else: ?>
        <p style="color:var(--muted); font-size:13px;">Choose a department and book a turn to receive a tracking code.</p>
      <?php endif; ?>
    </aside>
  </div>

  <script>
    const themeBtn = document.getElementById("themeToggle");
    function applyDaytime(isDay) {
      document.body.classList.toggle("daytime", isDay);
      if (themeBtn) themeBtn.textContent = isDay ? "Dark mode" : "Daytime mode";
    }
    function toggleDaytime() {
      const next = !document.body.classList.contains("daytime");
      localStorage.setItem("queueless_daytime", next ? "1" : "0");
      applyDaytime(next);
    }
    applyDaytime(localStorage.getItem("queueless_daytime") === "1");
  </script>
  </main>
</body>
</html>
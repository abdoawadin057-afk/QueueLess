<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/admin_auth.php";
require_admin_only();

$pageTitle = "QueueLess — Call the role";
$activeStep = 5;

$locations = [];
$locRes = mysqli_query($conn, "SELECT * FROM locations ORDER BY id ASC");
if ($locRes) { while ($row = mysqli_fetch_assoc($locRes)) $locations[] = $row; }

$selectedLocId = isset($_GET["location_id"]) ? (int)$_GET["location_id"] : (int)($locations[0]["id"] ?? 1);

$called = null;
$cStmt = mysqli_prepare($conn, "SELECT * FROM tickets WHERE location_id = ? AND status = 'called' ORDER BY called_at DESC, id DESC LIMIT 1");
if ($cStmt) { mysqli_stmt_bind_param($cStmt, "i", $selectedLocId); mysqli_stmt_execute($cStmt); $r = mysqli_stmt_get_result($cStmt); $called = mysqli_fetch_assoc($r) ?: null; mysqli_stmt_close($cStmt); }

$upcoming = [];
$uStmt = mysqli_prepare($conn, "SELECT * FROM tickets WHERE location_id = ? AND status = 'waiting' ORDER BY (priority = 'emergency') DESC, id ASC LIMIT 6");
if ($uStmt) { mysqli_stmt_bind_param($uStmt, "i", $selectedLocId); mysqli_stmt_execute($uStmt); $r = mysqli_stmt_get_result($uStmt); while ($row = mysqli_fetch_assoc($r)) $upcoming[] = $row; mysqli_stmt_close($uStmt); }

require_once __DIR__ . "/header.php";
?>
  <style>
    .board { display:grid; grid-template-columns:1.2fr 0.8fr; gap:16px; }
    @media (max-width:820px) { .board { grid-template-columns:1fr; } }
    .card { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:20px; }
    .now-code { font-size:56px; font-weight:900; letter-spacing:2px; margin:10px 0; color:#38bdf8; }
    .now-name { font-size:24px; font-weight:700; }
    .queue-item { display:flex; justify-content:space-between; padding:10px 12px; border-radius:10px; background:var(--surface-2); border:1px solid var(--border); margin-bottom:8px; }
    .emerg { border-color:rgba(239,68,68,0.6); }
  </style>

  <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:14px;">
    <form method="GET" style="display:flex; gap:8px; align-items:center;">
      <label for="loc" style="color:var(--muted); font-size:13px;">Location:</label>
      <select id="loc" name="location_id" onchange="this.form.submit()" style="padding:8px 12px; border-radius:8px; background:var(--surface); color:var(--text); border:1px solid var(--border);">
        <?php foreach ($locations as $loc): ?>
          <option value="<?= (int)$loc["id"] ?>" <?= ((int)$loc["id"] === $selectedLocId) ? "selected" : "" ?>>
            <?= htmlspecialchars($loc["name_en"], ENT_QUOTES, "UTF-8") ?>
          </option>
        <?php endforeach; ?>
      </select>
    </form>
    <div style="color:var(--muted); font-size:12.5px;">Auto-refresh every 5 seconds</div>
  </div>

  <div class="board">
    <section class="card">
      <div style="color:var(--muted); font-size:13px; text-transform:uppercase;">Now Calling</div>
      <?php if ($called): ?>
        <div class="now-code"><?= htmlspecialchars($called["ticket_code"] ?: ("#" . $called["id"]), ENT_QUOTES, "UTF-8") ?></div>
        <div class="now-name"><?= htmlspecialchars($called["name"], ENT_QUOTES, "UTF-8") ?></div>
        <div style="margin-top:8px; color:var(--muted);">
          Department: <strong><?= htmlspecialchars($called["department"] ?: "عام", ENT_QUOTES, "UTF-8") ?></strong> · Priority: <strong><?= strtoupper(htmlspecialchars($called["priority"], ENT_QUOTES, "UTF-8")) ?></strong>
        </div>
      <?php else: ?>
        <div class="now-code" style="font-size:32px; color:var(--muted);">—</div>
        <div style="color:var(--muted);">No ticket is currently being called.</div>
      <?php endif; ?>
    </section>

    <aside class="card">
      <h2 style="margin:0 0 12px; font-size:18px;">Up Next</h2>
      <?php if (empty($upcoming)): ?>
        <div style="color:var(--muted); font-size:13.5px;">Queue is empty.</div>
      <?php else: ?>
        <?php foreach ($upcoming as $t): ?>
          <div class="queue-item <?= ($t["priority"] === "emergency") ? "emerg" : "" ?>">
            <div>
              <strong><?= htmlspecialchars($t["ticket_code"] ?: ("#" . $t["id"]), ENT_QUOTES, "UTF-8") ?></strong>
              <span style="color:var(--muted); margin-left:8px;"><?= htmlspecialchars($t["name"], ENT_QUOTES, "UTF-8") ?></span>
              <span style="color:var(--muted); font-size:12px;">(<?= htmlspecialchars($t["department"] ?: "عام", ENT_QUOTES, "UTF-8") ?>)</span>
            </div>
            <span style="font-size:12px; font-weight:700;"><?= strtoupper(htmlspecialchars($t["priority"], ENT_QUOTES, "UTF-8")) ?></span>
          </div>
        <?php endforeach; ?>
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
    setTimeout(() => location.reload(), 5000);
  </script>
  </main>
</body>
</html>
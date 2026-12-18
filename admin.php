<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/admin_auth.php";
require_admin_only();

$pageTitle = "QueueLess — Control Panel";
$activeStep = 4;

$notice = (string)($_GET["msg"] ?? "");

$locations = [];
$locRes = mysqli_query($conn, "SELECT * FROM locations ORDER BY id ASC");
if ($locRes) {
    while ($row = mysqli_fetch_assoc($locRes)) $locations[] = $row;
}

$selectedLocId = isset($_GET["location_id"]) ? (int)$_GET["location_id"] : (int)($_POST["location_id"] ?? ($locations[0]["id"] ?? 1));

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $locId = (int)($_POST["location_id"] ?? $selectedLocId);

    if (isset($_POST["call_next"])) {
        $fin = mysqli_prepare($conn, "UPDATE tickets SET status = 'done', finished_at = NOW() WHERE location_id = ? AND status = 'called'");
        if ($fin) { mysqli_stmt_bind_param($fin, "i", $locId); mysqli_stmt_execute($fin); mysqli_stmt_close($fin); }

        $sel = mysqli_prepare($conn, "SELECT id, ticket_code FROM tickets WHERE location_id = ? AND status = 'waiting' ORDER BY (priority = 'emergency') DESC, id ASC LIMIT 1");
        if ($sel) {
            mysqli_stmt_bind_param($sel, "i", $locId);
            mysqli_stmt_execute($sel);
            $res = mysqli_stmt_get_result($sel);
            $next = mysqli_fetch_assoc($res);
            mysqli_stmt_close($sel);

            if ($next) {
                $nid = (int)$next["id"];
                $upd = mysqli_prepare($conn, "UPDATE tickets SET status = 'called', called_at = NOW() WHERE id = ?");
                if ($upd) { mysqli_stmt_bind_param($upd, "i", $nid); mysqli_stmt_execute($upd); mysqli_stmt_close($upd); }
                $notice = "Called: " . ($next["ticket_code"] ?: ("#" . $nid));
            } else {
                $notice = "No waiting tickets in this location.";
            }
        }
    } elseif (isset($_POST["finish_ticket"])) {
        $tid = (int)($_POST["ticket_id"] ?? 0);
        $upd = mysqli_prepare($conn, "UPDATE tickets SET status = 'done', finished_at = NOW() WHERE id = ?");
        if ($upd) { mysqli_stmt_bind_param($upd, "i", $tid); mysqli_stmt_execute($upd); mysqli_stmt_close($upd); }
        $notice = "Ticket marked as done.";
    } elseif (isset($_POST["defer_ticket"])) {
        $tid = (int)($_POST["ticket_id"] ?? 0);
        $upd = mysqli_prepare($conn, "UPDATE tickets SET status = 'waiting', priority = 'normal', called_at = NULL WHERE id = ?");
        if ($upd) { mysqli_stmt_bind_param($upd, "i", $tid); mysqli_stmt_execute($upd); mysqli_stmt_close($upd); }
        $notice = "Ticket returned to normal waiting list.";
    } elseif (isset($_POST["clear_done"])) {
        $del = mysqli_prepare($conn, "DELETE FROM tickets WHERE location_id = ? AND status = 'done'");
        if ($del) { mysqli_stmt_bind_param($del, "i", $locId); mysqli_stmt_execute($del); mysqli_stmt_close($del); }
        $notice = "Cleared finished tickets for this location.";
    }

    header("Location: admin.php?location_id=" . $locId . "&msg=" . urlencode($notice));
    exit;
}

$calledList = [];
$waitingList = [];
$doneCount = 0;

$cStmt = mysqli_prepare($conn, "SELECT * FROM tickets WHERE location_id = ? AND status = 'called' ORDER BY called_at DESC, id DESC");
if ($cStmt) { mysqli_stmt_bind_param($cStmt, "i", $selectedLocId); mysqli_stmt_execute($cStmt); $r = mysqli_stmt_get_result($cStmt); while ($row = mysqli_fetch_assoc($r)) $calledList[] = $row; mysqli_stmt_close($cStmt); }

$wStmt = mysqli_prepare($conn, "SELECT * FROM tickets WHERE location_id = ? AND status = 'waiting' ORDER BY (priority = 'emergency') DESC, id ASC");
if ($wStmt) { mysqli_stmt_bind_param($wStmt, "i", $selectedLocId); mysqli_stmt_execute($wStmt); $r = mysqli_stmt_get_result($wStmt); while ($row = mysqli_fetch_assoc($r)) $waitingList[] = $row; mysqli_stmt_close($wStmt); }

$dStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM tickets WHERE location_id = ? AND status = 'done'");
if ($dStmt) { mysqli_stmt_bind_param($dStmt, "i", $selectedLocId); mysqli_stmt_execute($dStmt); $r = mysqli_stmt_get_result($dStmt); $dRow = mysqli_fetch_assoc($r); $doneCount = (int)($dRow["cnt"] ?? 0); mysqli_stmt_close($dStmt); }

require_once __DIR__ . "/header.php";
?>
  <style>
    .card { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:18px; margin-bottom:16px; }
    .row { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
    select { padding:9px 12px; border-radius:8px; border:1px solid var(--border); background:var(--surface-2); color:var(--text); }
    button { padding:9px 14px; border:none; border-radius:8px; font-weight:700; cursor:pointer; }
    .btn-primary { background:var(--accent); color:#fff; } .btn-ok { background:var(--ok); color:#052e16; } .btn-warn { background:var(--warn); color:#0f172a; } .btn-danger { background:var(--danger); color:#fff; }
    table { width:100%; border-collapse:collapse; margin-top:10px; font-size:13.5px; }
    th, td { padding:10px; border-bottom:1px solid var(--border); text-align:left; }
    .notice { background:rgba(34,197,94,0.14); border:1px solid rgba(34,197,94,0.45); padding:10px 14px; border-radius:9px; margin-bottom:14px; }
  </style>

  <?php if ($notice !== ""): ?><div class="notice"><?= htmlspecialchars($notice, ENT_QUOTES, "UTF-8") ?></div><?php endif; ?>

  <section class="card">
    <div class="row" style="justify-content:space-between;">
      <form method="GET" class="row">
        <label for="locSelect" style="color:var(--muted); font-size:13px;">Location:</label>
        <select id="locSelect" name="location_id" onchange="this.form.submit()">
          <?php foreach ($locations as $loc): ?>
            <option value="<?= (int)$loc["id"] ?>" <?= ((int)$loc["id"] === $selectedLocId) ? "selected" : "" ?>>
              <?= htmlspecialchars($loc["name_en"], ENT_QUOTES, "UTF-8") ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>

      <form method="POST" class="row">
        <input type="hidden" name="location_id" value="<?= $selectedLocId ?>">
        <button type="submit" name="call_next" class="btn-primary">Call Next</button>
        <button type="submit" name="clear_done" class="btn-danger" onclick="return confirm('Clear finished tickets for this location?');">Clear Done (<?= $doneCount ?>)</button>
        <a href="display.php?location_id=<?= $selectedLocId ?>" style="color:var(--text); text-decoration:none; padding:8px 12px; border:1px solid var(--border); border-radius:8px; font-size:13px;">Call Screen</a>
      </form>
    </div>
  </section>

  <section class="card">
    <h2 style="margin:0 0 8px; font-size:18px;">Currently Called</h2>
    <?php if (empty($calledList)): ?>
      <div style="color:var(--muted); font-size:13.5px;">No ticket currently called.</div>
    <?php else: ?>
      <table>
        <thead><tr><th>Code</th><th>Name</th><th>Department</th><th>Priority</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($calledList as $t): ?>
            <tr>
              <td><strong><?= htmlspecialchars($t["ticket_code"] ?: ("#" . $t["id"]), ENT_QUOTES, "UTF-8") ?></strong></td>
              <td><?= htmlspecialchars($t["name"], ENT_QUOTES, "UTF-8") ?></td>
              <td><?= htmlspecialchars($t["department"] ?: "عام", ENT_QUOTES, "UTF-8") ?></td>
              <td><?= strtoupper(htmlspecialchars($t["priority"], ENT_QUOTES, "UTF-8")) ?></td>
              <td class="row">
                <form method="POST" style="display:inline;"><input type="hidden" name="location_id" value="<?= $selectedLocId ?>"><input type="hidden" name="ticket_id" value="<?= (int)$t["id"] ?>"><button type="submit" name="finish_ticket" class="btn-ok">Done</button></form>
                <form method="POST" style="display:inline;"><input type="hidden" name="location_id" value="<?= $selectedLocId ?>"><input type="hidden" name="ticket_id" value="<?= (int)$t["id"] ?>"><button type="submit" name="defer_ticket" class="btn-warn">Defer</button></form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2 style="margin:0 0 8px; font-size:18px;">Waiting Queue (<?= count($waitingList) ?>)</h2>
    <?php if (empty($waitingList)): ?>
      <div style="color:var(--muted); font-size:13.5px;">No waiting tickets.</div>
    <?php else: ?>
      <table>
        <thead><tr><th>Code</th><th>Name</th><th>Department</th><th>Priority</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($waitingList as $t): ?>
            <tr>
              <td><strong><?= htmlspecialchars($t["ticket_code"] ?: ("#" . $t["id"]), ENT_QUOTES, "UTF-8") ?></strong></td>
              <td><?= htmlspecialchars($t["name"], ENT_QUOTES, "UTF-8") ?></td>
              <td><?= htmlspecialchars($t["department"] ?: "عام", ENT_QUOTES, "UTF-8") ?></td>
              <td><?= strtoupper(htmlspecialchars($t["priority"], ENT_QUOTES, "UTF-8")) ?></td>
              <td><form method="POST" style="display:inline;"><input type="hidden" name="location_id" value="<?= $selectedLocId ?>"><input type="hidden" name="ticket_id" value="<?= (int)$t["id"] ?>"><button type="submit" name="finish_ticket" class="btn-ok">Complete</button></form></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>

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
<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/admin_auth.php";
require_user_only();

$pageTitle = "QueueLess — Follow up";
$activeStep = 3;

$queryCode = trim($_GET['code'] ?? $_POST['code'] ?? '');
$ticket = null;
$aheadCount = 0;
$calledNow = null;
$notFound = false;

if ($queryCode !== '') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT t.*, l.name_en, l.avg_wait_min
         FROM tickets t
         LEFT JOIN locations l ON l.id = t.location_id
         WHERE t.ticket_code = ? OR t.name LIKE ?
         ORDER BY (t.status = 'called') DESC, (t.status = 'waiting') DESC, t.id DESC
         LIMIT 1"
    );
    if ($stmt) {
        $likeName = "%" . $queryCode . "%";
        mysqli_stmt_bind_param($stmt, "ss", $queryCode, $likeName);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $ticket = mysqli_fetch_assoc($res) ?: null;
        mysqli_stmt_close($stmt);
    }

    if ($ticket) {
        $locId = (int)$ticket['location_id'];

        $cStmt = mysqli_prepare(
            $conn,
            "SELECT ticket_code, name, department, priority FROM tickets
             WHERE location_id = ? AND status = 'called'
             ORDER BY called_at DESC, id DESC LIMIT 1"
        );
        if ($cStmt) {
            mysqli_stmt_bind_param($cStmt, "i", $locId);
            mysqli_stmt_execute($cStmt);
            $cRes = mysqli_stmt_get_result($cStmt);
            $calledNow = mysqli_fetch_assoc($cRes) ?: null;
            mysqli_stmt_close($cStmt);
        }

        if ($ticket['status'] === 'waiting') {
            $tId = (int)$ticket['id'];
            $isEmerg = ($ticket['priority'] === 'emergency') ? 1 : 0;

            $aStmt = mysqli_prepare(
                $conn,
                "SELECT COUNT(*) AS cnt FROM tickets
                 WHERE location_id = ?
                   AND status = 'waiting'
                   AND (
                       (priority = 'emergency' AND ? = 0)
                       OR (priority = ? AND id < ?)
                   )"
            );
            if ($aStmt) {
                $prio = $ticket['priority'];
                mysqli_stmt_bind_param($aStmt, "iisi", $locId, $isEmerg, $prio, $tId);
                mysqli_stmt_execute($aStmt);
                $aRes = mysqli_stmt_get_result($aStmt);
                $aRow = mysqli_fetch_assoc($aRes);
                $aheadCount = (int)($aRow['cnt'] ?? 0);
                mysqli_stmt_close($aStmt);
            }
        }
    } else {
        $notFound = true;
    }
}

require_once __DIR__ . "/header.php";
?>
  <style>
    .card { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:18px; margin-bottom:16px; }
    .search-form { display:flex; gap:10px; flex-wrap:wrap; }
    .search-form input { flex:1; min-width:220px; padding:11px 13px; border-radius:9px; border:1px solid var(--border); background:var(--surface-2); color:var(--text); font-size:14px; }
    .search-form button { padding:11px 18px; border:none; border-radius:9px; background:var(--accent); color:#fff; font-weight:700; cursor:pointer; }
    .status-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:12px; margin-top:14px; }
    @media (max-width:720px) { .status-grid { grid-template-columns:1fr; } }
    .kpi { background:var(--surface-2); border:1px solid var(--border); border-radius:12px; padding:14px; }
    .kpi small { color:var(--muted); display:block; font-size:12px; }
    .kpi strong { font-size:24px; margin-top:4px; display:block; }
    .pill { display:inline-block; padding:3px 10px; border-radius:999px; font-size:12px; font-weight:700; color:#fff; }
    .pill.emergency { background:var(--danger); } .pill.normal { background:var(--accent); }
    .pill.called { background:var(--ok); color:#052e16; } .pill.done { background:#475569; } .pill.waiting { background:var(--warn); color:#0f172a; }
  </style>

  <section class="card">
    <h1 style="margin:0 0 6px; font-size:22px;">Follow up your turn</h1>
    <p style="margin:0 0 14px; color:var(--muted); font-size:13.5px;">Enter your ticket code (e.g. <strong>HOS-0001</strong>) or visitor name.</p>
    <form class="search-form" method="GET">
      <input type="text" name="code" value="<?= htmlspecialchars($queryCode, ENT_QUOTES, "UTF-8") ?>" placeholder="Ticket code or name" required>
      <button type="submit">Track</button>
    </form>
  </section>

  <?php if ($notFound): ?>
    <section class="card" style="border-color:rgba(239,68,68,0.5);">
      No ticket found matching <strong><?= htmlspecialchars($queryCode, ENT_QUOTES, "UTF-8") ?></strong>.
    </section>
  <?php elseif ($ticket): ?>
    <?php
      $avgWait = (int)($ticket['avg_wait_min'] ?? 10);
      $estMinutes = ($ticket['status'] === 'waiting') ? ($aheadCount * $avgWait) : 0;
    ?>
    <section class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
        <div>
          <div style="color:var(--muted); font-size:12.5px;">
            <?= htmlspecialchars($ticket['name_en'] ?? 'Location', ENT_QUOTES, "UTF-8") ?> · <?= htmlspecialchars($ticket['department'] ?: 'عام', ENT_QUOTES, "UTF-8") ?>
          </div>
          <h2 style="margin:4px 0; font-size:26px;"><?= htmlspecialchars($ticket['ticket_code'] ?: ('#' . $ticket['id']), ENT_QUOTES, "UTF-8") ?></h2>
          <div><strong><?= htmlspecialchars($ticket['name'], ENT_QUOTES, "UTF-8") ?></strong></div>
        </div>
        <div style="display:flex; gap:8px; align-items:center;">
          <span class="pill <?= htmlspecialchars($ticket['priority'], ENT_QUOTES, "UTF-8") ?>"><?= strtoupper(htmlspecialchars($ticket['priority'], ENT_QUOTES, "UTF-8")) ?></span>
          <span class="pill <?= htmlspecialchars($ticket['status'], ENT_QUOTES, "UTF-8") ?>"><?= strtoupper(htmlspecialchars($ticket['status'], ENT_QUOTES, "UTF-8")) ?></span>
        </div>
      </div>

      <div class="status-grid">
        <div class="kpi"><small>Tickets ahead of you</small><strong><?= $aheadCount ?></strong></div>
        <div class="kpi"><small>Estimated wait</small><strong><?= $estMinutes ?> min</strong></div>
        <div class="kpi">
          <small>Currently called</small>
          <strong><?= $calledNow ? htmlspecialchars($calledNow['ticket_code'] ?: ('#' . $calledNow['name']), ENT_QUOTES, "UTF-8") : '—' ?></strong>
        </div>
      </div>
    </section>
  <?php endif; ?>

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
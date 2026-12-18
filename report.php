<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/admin_auth.php";
require_admin_only();

if (isset($_GET["export"]) && $_GET["export"] === "csv") {
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=queueless_report.csv");
    $out = fopen("php://output", "w");
    fputcsv($out, ["ID", "Location", "Department", "Code", "Name", "Priority", "Status", "Created At"]);
    $res = mysqli_query(
        $conn,
        "SELECT t.id, l.name_en, t.department, t.ticket_code, t.name, t.priority, t.status, t.created_at
         FROM tickets t LEFT JOIN locations l ON l.id = t.location_id ORDER BY t.id DESC"
    );
    if ($res) { while ($row = mysqli_fetch_row($res)) fputcsv($out, $row); }
    fclose($out);
    exit;
}

$pageTitle = "QueueLess — Reports";
$activeStep = 6;

$summary = [];
$sql = "SELECT l.name_en,
               SUM(t.status = 'waiting') AS waiting_cnt,
               SUM(t.status = 'called') AS called_cnt,
               SUM(t.status = 'done') AS done_cnt,
               SUM(t.priority = 'emergency') AS emerg_cnt,
               COUNT(t.id) AS total_cnt
        FROM locations l
        LEFT JOIN tickets t ON t.location_id = l.id
        GROUP BY l.id, l.name_en
        ORDER BY l.id ASC";
$res = mysqli_query($conn, $sql);
if ($res) { while ($row = mysqli_fetch_assoc($res)) $summary[] = $row; }

require_once __DIR__ . "/header.php";
?>
  <style>
    .card { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:18px; }
    table { width:100%; border-collapse:collapse; margin-top:12px; font-size:13.5px; }
    th, td { padding:10px; border-bottom:1px solid var(--border); text-align:left; }
    .btn { display:inline-block; text-decoration:none; padding:8px 14px; border-radius:8px; font-weight:700; font-size:13px; border:none; cursor:pointer; }
    .btn-primary { background:var(--accent); color:#fff; }
    .btn-sec { background:var(--surface-2); color:var(--text); border:1px solid var(--border); }
    @media print { .topbar, .no-print { display:none !important; } body { background:#fff; color:#000; } }
  </style>

  <section class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
      <h1 style="margin:0; font-size:22px;">Queue Summary Report</h1>
      <div class="no-print" style="display:flex; gap:8px;">
        <a class="btn btn-primary" href="report.php?export=csv">Export CSV</a>
        <button class="btn btn-sec" type="button" onclick="window.print()">Print</button>
      </div>
    </div>

    <table>
      <thead><tr><th>Location</th><th>Waiting</th><th>Called</th><th>Done</th><th>Emergency</th><th>Total</th></tr></thead>
      <tbody>
        <?php foreach ($summary as $s): ?>
          <tr>
            <td><?= htmlspecialchars($s["name_en"], ENT_QUOTES, "UTF-8") ?></td>
            <td><?= (int)($s["waiting_cnt"] ?? 0) ?></td>
            <td><?= (int)($s["called_cnt"] ?? 0) ?></td>
            <td><?= (int)($s["done_cnt"] ?? 0) ?></td>
            <td><?= (int)($s["emerg_cnt"] ?? 0) ?></td>
            <td><strong><?= (int)($s["total_cnt"] ?? 0) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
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
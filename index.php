<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/admin_auth.php";
require_user_only();
require_once __DIR__ . "/departments_config.php";

$pageTitle = "QueueLess — Places";
$activeStep = 1;

$locations = [];
$res = mysqli_query($conn, "SELECT * FROM locations ORDER BY id ASC");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $locations[] = $row;
    }
}

$waitingByLoc = [];
$wRes = mysqli_query($conn, "SELECT location_id, COUNT(*) AS cnt FROM tickets WHERE status = 'waiting' GROUP BY location_id");
if ($wRes) {
    while ($r = mysqli_fetch_assoc($wRes)) {
        $waitingByLoc[(int)$r['location_id']] = (int)$r['cnt'];
    }
}

require_once __DIR__ . "/header.php";
?>
  <style>
    .pulse-bar { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 14px; border-radius:10px; background:var(--surface); border:1px solid var(--border); margin-bottom:18px; font-size:12.5px; color:var(--muted); }
    .pulse-dot { display:inline-block; width:8px; height:8px; border-radius:50%; background:var(--ok); margin-right:6px; }
    .bars { display:inline-flex; align-items:flex-end; gap:2px; height:16px; }
    .bars span { width:3px; border-radius:2px; background:#38bdf8; }
    .bars span:nth-child(1) { height:6px; } .bars span:nth-child(2) { height:12px; } .bars span:nth-child(3) { height:16px; } .bars span:nth-child(4) { height:9px; } .bars span:nth-child(5) { height:14px; }
    h1 { margin:0 0 4px; font-size:28px; }
    .lead { margin:0 0 18px; color:var(--muted); font-size:14px; }
    .grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:14px; }
    @media (max-width:1024px) { .grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    @media (max-width:580px)  { .grid { grid-template-columns:1fr; } }
    .place-card { background:var(--surface); border:1px solid var(--border); border-radius:14px; overflow:hidden; display:flex; flex-direction:column; }
    .place-img { width:100%; height:148px; object-fit:cover; background:var(--surface-2); display:block; }
    .place-body { padding:14px; display:flex; flex-direction:column; gap:8px; flex:1; }
    .place-title { margin:0; font-size:16px; font-weight:700; }
    .dept-tags { display:flex; flex-wrap:wrap; gap:5px; }
    .dept-tag { font-size:11px; padding:3px 7px; border-radius:999px; background:var(--surface-2); border:1px solid var(--border); color:var(--muted); }
    .place-meta { font-size:12px; color:var(--muted); }
    .cta-btn { margin-top:auto; display:block; text-align:center; text-decoration:none; background:var(--accent); color:#fff; padding:9px 12px; border-radius:8px; font-size:13px; font-weight:600; }
  </style>

  <div class="pulse-bar">
    <div class="bars"><span></span><span></span><span></span><span></span><span></span></div>
    <div><span class="pulse-dot"></span>Live queue movement indicator — continuous pulse of waiting and priority status</div>
  </div>

  <h1>Choose the desired location</h1>
  <p class="lead">Tap anywhere to pick a department/specialty and book your turn ticket.</p>

  <div class="grid">
    <?php foreach ($locations as $loc): ?>
      <?php
        $locId = (int)$loc['id'];
        $waitCnt = $waitingByLoc[$locId] ?? 0;
        $img = htmlspecialchars($loc['image_path'], ENT_QUOTES, "UTF-8");
        $depts = get_departments_by_slug((string)$loc['slug'], (string)$loc['departments']);
      ?>
      <div class="place-card">
        <img class="place-img" src="<?= $img ?>" alt="<?= htmlspecialchars($loc['name_en'], ENT_QUOTES, "UTF-8") ?>" onerror="this.style.background='#1e293b';">
        <div class="place-body">
          <h2 class="place-title"><?= htmlspecialchars($loc['name_en'], ENT_QUOTES, "UTF-8") ?></h2>
          <div class="dept-tags">
            <?php foreach ($depts as $d): ?>
              <span class="dept-tag"><?= htmlspecialchars($d, ENT_QUOTES, "UTF-8") ?></span>
            <?php endforeach; ?>
          </div>
          <div class="place-meta">
            Avg standby: <?= (int)$loc['avg_wait_min'] ?> min · Waiting: <?= $waitCnt ?>
          </div>
          <a class="cta-btn" href="reserve.php?location_id=<?= $locId ?>">
            <?= htmlspecialchars($loc['cta_label'], ENT_QUOTES, "UTF-8") ?>
          </a>
        </div>
      </div>
    <?php endforeach; ?>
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
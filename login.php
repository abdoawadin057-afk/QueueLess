<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . "/admin_auth.php";

$error = "";

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accountType = $_POST["account_type"] ?? "user";
    $username = trim($_POST["username"] ?? "");
    $password = (string)($_POST["password"] ?? "");

    if ($accountType === "admin") {
        if ($username === ADMIN_USER && hash_equals(ADMIN_PASS, $password)) {
            session_regenerate_id(true);
            $_SESSION["ql_role"] = "admin";
            $_SESSION["ql_user"] = ADMIN_USER;
            header("Location: admin.php");
            exit;
        }
        $error = "بيانات الأدمن غير صحيحة (المستخدم: Awadin، كلمة المرور: 1234).";
    } else {
        if ($username === "" || $password === "") {
            $error = "أدخل الاسم أو البريد الإلكتروني وكلمة المرور.";
        } else {
            session_regenerate_id(true);
            $_SESSION["ql_role"] = "user";
            $_SESSION["ql_user"] = $username;
            header("Location: index.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>QueueLess — تسجيل الدخول</title>
  <style>
    body { margin:0; font-family:"Segoe UI",Tahoma,Arial,sans-serif; background:#070d19; color:#eef4ff; display:grid; place-items:center; min-height:100vh; padding:16px; }
    .box { width:100%; max-width:430px; background:#0e182c; border:1px solid #203252; border-radius:16px; padding:24px; }
    h1 { margin:0 0 6px; font-size:24px; }
    p { margin:0 0 18px; color:#94a6c4; font-size:13.5px; }
    label { display:block; font-size:13px; color:#94a6c4; margin-bottom:6px; }
    input, select { width:100%; padding:11px 12px; border-radius:10px; border:1px solid #203252; background:#13213b; color:#eef4ff; margin-bottom:14px; font-size:14px; box-sizing:border-box; }
    button { width:100%; padding:12px; border:none; border-radius:10px; background:#2563eb; color:#fff; font-weight:700; font-size:15px; cursor:pointer; }
    .err { background:rgba(239,68,68,0.16); border:1px solid rgba(239,68,68,0.5); padding:10px 12px; border-radius:10px; margin-bottom:14px; font-size:13.5px; }
    .hint { margin-top:14px; font-size:12.5px; color:#94a6c4; line-height:1.6; }
  </style>
</head>
<body>
  <div class="box">
    <h1>تسجيل الدخول — QueueLess</h1>
    <p>اختر نوع الحساب للوصول إلى الصفحات المخصصة لك فقط.</p>

    <?php if ($error !== ""): ?>
      <div class="err"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div>
    <?php endif; ?>

    <form method="POST">
      <label for="account_type">نوع الحساب</label>
      <select id="account_type" name="account_type" onchange="syncHint()">
        <option value="user">مستخدم (User)</option>
        <option value="admin">أدمن (Admin)</option>
      </select>

      <label id="userLabel" for="username">الاسم أو البريد الإلكتروني</label>
      <input id="username" type="text" name="username" required placeholder="مثال: ahmed@mail.com">

      <label for="password">كلمة المرور</label>
      <input id="password" type="password" name="password" required placeholder="أدخل كلمة المرور">

      <button type="submit">دخول</button>
    </form>

    <div class="hint" id="hintBox">
      • حساب المستخدم: أي اسم/إيميل وأي كلمة مرور → يفتح الأماكن، الحجز، والمتابعة فقط.<br>
      • حساب الأدمن: <strong>Awadin</strong> / <strong>1234</strong> → يفتح لوحة التحكم، النداء، والتقارير فقط.
    </div>
  </div>
  <script>
    function syncHint() {
      const t = document.getElementById("account_type").value;
      const u = document.getElementById("username");
      const lbl = document.getElementById("userLabel");
      if (t === "admin") {
        lbl.textContent = "اسم الأدمن";
        u.placeholder = "Awadin";
      } else {
        lbl.textContent = "الاسم أو البريد الإلكتروني";
        u.placeholder = "مثال: ahmed@mail.com";
      }
    }
  </script>
</body>
</html>
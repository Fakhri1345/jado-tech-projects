<?php
// admin_supervisors.php مع اختيار القسم
require 'functions.php';
require_login();
$user = current_user();
if ($user['role'] !== 'admin') {
  echo "صفحة خاصة بالأدمن.";
  exit;
}

$departments = array('الحاسوب', 'الهندسة الكهربائية', 'الإنشاءات', 'الإدارة', 'الترجمة');

$errors = array();
$messages = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_supervisor'])) {
  $username = trim($_POST['username']);
  $password = $_POST['password'];
  $department = $_POST['department'] ?? '';

  if ($username === '' || $password === '' || $department === '') {
    $errors[] = 'جميع الحقول مطلوبة.';
  } else if (!in_array($department, $departments)) {
    $errors[] = 'القسم غير صالح.';
  } else {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute(array($username));
    $existing = $stmt->fetch();
    if ($existing) {
      $errors[] = 'اسم المستخدم مستخدم بالفعل.';
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $ins = $pdo->prepare("INSERT INTO users (username, password_hash, role, active, department) VALUES (?, ?, 'supervisor', 1, ?)");
      $ins->execute(array($username, $hash, $department));
      $messages[] = 'تم إضافة المشرف.';
    }
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['disable_supervisor'])) {
  $sid = intval($_POST['disable_supervisor']);
  if ($sid === $user['id']) {
    $errors[] = 'لا يمكنك تعطيل حسابك.';
  } else {
    $upd = $pdo->prepare("UPDATE users SET active = 0 WHERE id = ? AND role = 'supervisor'");
    $upd->execute(array($sid));
    $messages[] = 'تم تعطيل المشرف.';
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enable_supervisor'])) {
  $sid = intval($_POST['enable_supervisor']);
  $upd = $pdo->prepare("UPDATE users SET active = 1 WHERE id = ? AND role = 'supervisor'");
  $upd->execute(array($sid));
  $messages[] = 'تم إعادة تفعيل المشرف.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_supervisor'])) {
  $del_id = intval($_POST['delete_supervisor']);
  if ($del_id === $user['id']) {
    $errors[] = 'لا يمكنك حذف حسابك.';
  } else {
    $del = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'supervisor'");
    $del->execute(array($del_id));
    $messages[] = 'تم حذف المشرف نهائيًا ';
  }
}

$stm = $pdo->query("SELECT id, username, department, created_at, active FROM users WHERE role = 'supervisor' ORDER BY created_at DESC");
$supervisors = $stm->fetchAll();
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>إدارة المشرفين</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="container">
    <header>
      <h1>إدارة المشرفين</h1>
      <nav><a href="dashboard.php">العودة</a></nav>
    </header>

    <?php foreach ($errors as $e): ?><div class="error"><?=htmlspecialchars($e)?></div><?php endforeach; ?>
    <?php foreach ($messages as $m): ?><div class="success"><?=htmlspecialchars($m)?></div><?php endforeach; ?>

    <section class="card">
      <h2>إضافة مشرف جديد</h2>
      <form method="post">
        <input type="hidden" name="create_supervisor" value="1">
        <label>اسم المستخدم
          <input name="username" required>
        </label>
        <label>
          كلمة المرور
          <div class="password-wrapper">
            <input class="password-input" name="password" type="password" required>
            <button type="button" class="toggle-password" aria-label="إظهار كلمة المرور" aria-pressed="false"></button>
          </div>
        </label>
        <label>القسم
          <select name="department" required>
            <option value="">-- اختر القسم --</option>
            <?php foreach ($departments as $dep): ?>
              <option value="<?= htmlspecialchars($dep) ?>"><?= htmlspecialchars($dep) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="submit">أضف مشرف</button>
      </form>
    </section>

    <section class="card" style="margin-top:12px;">
      <h2>قائمة المشرفين</h2>
      <?php if (empty($supervisors)): ?><p>لا يوجد مشرفون.</p><?php else: ?>
        <ul class="projects">
          <?php foreach ($supervisors as $s): ?>
            <li>
              <div>
                <?=htmlspecialchars($s['username'])?>
                <span class="small">— <?=htmlspecialchars($s['department'])?></span>
                <span class="small">— <?=htmlspecialchars($s['created_at'])?></span>
              </div>
              <div>
                <?php if ($s['active']): ?>
                  <form method="post" style="display:inline">
                    <button name="disable_supervisor" value="<?= $s['id'] ?>" onclick="return confirm('تأكيد تعطيل الحساب؟');">تعطيل</button>
                  </form>
                <?php else: ?>
                  <em>معطّل</em>
                  <form method="post" style="display:inline">
                    <button name="enable_supervisor" value="<?= $s['id'] ?>">إعادة تفعيل</button>
                  </form>
                <?php endif; ?>

                <form method="post" style="display:inline; margin-inline-start:8px;">
                  <button name="delete_supervisor" value="<?= $s['id'] ?>" onclick="return confirm('هل تريد حذف هذا المشرف نهائيًا؟ ستصبح مشاريعه بدون مشرف. موافق؟');" style="background:#b91c1c;">حذف</button>
                </form>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <script src="show-password.js"></script>
  </div>
</body>
</html>
<?php
// supervisor_students.php
// صفحة لإدارة الطلاب بواسطة المشرف (إضافة / تعطيل / حذف)
require 'functions.php';
require_login();
$user = current_user();

// تأكد أن المستخدم مشرف
if ($user['role'] !== 'supervisor') {
  echo "صفحة خاصة بالمشرفين فقط.";
  exit;
}

$errors = array();
$messages = array();

// إنشاء طالب جديد (بواسطة المشرف)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_student'])) {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';

  if ($username === '' || $password === '') {
    $errors[] = 'اسم المستخدم وكلمة المرور مطلوبان.';
  } else {
    // تحقق من عدم وجود اسم مستخدم مكرر
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute(array($username));
    $exists = $stmt->fetch();
    if ($exists) {
      $errors[] = 'اسم المستخدم مستخدم بالفعل. اختر اسمًا آخر.';
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $ins = $pdo->prepare("INSERT INTO users (username, password_hash, role, active, created_by) VALUES (?, ?, 'student', 1, ?)");
      $ins->execute(array($username, $hash, $user['id']));
      $messages[] = 'تم إنشاء الطالب بنجاح.';
    }
  }
}

// تعطيل طالب (فقط إن كان من إنشاء هذا المشرف)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['disable_student'])) {
  $sid = intval($_POST['disable_student']);
  $upd = $pdo->prepare("UPDATE users SET active = 0 WHERE id = ? AND role = 'student' AND created_by = ?");
  $upd->execute(array($sid, $user['id']));
  if ($upd->rowCount() > 0) {
    $messages[] = 'تم تعطيل الطالب.';
  } else {
    $errors[] = 'لم يتم العثور على الطالب أو لا تملك صلاحية تعطيله.';
  }
}

// إعادة تفعيل طالب (فقط من إنشاء المشرف)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enable_student'])) {
  $sid = intval($_POST['enable_student']);
  $upd = $pdo->prepare("UPDATE users SET active = 1 WHERE id = ? AND role = 'student' AND created_by = ?");
  $upd->execute(array($sid, $user['id']));
  if ($upd->rowCount() > 0) {
    $messages[] = 'تم إعادة تفعيل الطالب.';
  } else {
    $errors[] = 'لم يتم العثور على الطالب أو لا تملك صلاحية إعادة تفعيله.';
  }
}

// حذف طالب نهائياً (فقط إن كان من إنشاء هذا المشرف)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student'])) {
  $del_id = intval($_POST['delete_student']);
  $del = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'student' AND created_by = ?");
  $del->execute(array($del_id, $user['id']));
  if ($del->rowCount() > 0) {
    $messages[] = 'تم حذف الطالب نهائيًا.';
  } else {
    $errors[] = 'لم يتم العثور على الطالب أو لا تملك صلاحية حذفه.';
  }
}

// جلب قائمة الطلاب الذين أنشأهم هذا المشرف
$stm = $pdo->prepare("SELECT id, username, created_at, active FROM users WHERE role = 'student' AND created_by = ? ORDER BY created_at DESC");
$stm->execute(array($user['id']));
$students = $stm->fetchAll();
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>إدارة الطلاب</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="container">
    <header>
      <h1>إدارة طلابي</h1>
      <nav><a href="dashboard.php">العودة</a></nav>
    </header>

    <?php foreach ($errors as $e): ?><div class="error"><?=htmlspecialchars($e)?></div><?php endforeach; ?>
    <?php foreach ($messages as $m): ?><div class="success"><?=htmlspecialchars($m)?></div><?php endforeach; ?>

    <section class="card">
      <h2>إضافة طالب جديد</h2>
      <form method="post">
        <input type="hidden" name="create_student" value="1">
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
        <button type="submit">أضف الطالب</button>
      </form>
    </section>

    <section class="card" style="margin-top:12px;">
      <h2>قائمة طلابي</h2>
      <?php if (empty($students)): ?>
        <p>لم تقم بإنشاء أي طلاب بعد.</p>
      <?php else: ?>
        <ul class="projects">
          <?php foreach ($students as $s): ?>
            <li>
              <div><?=htmlspecialchars($s['username'])?> <span class="small">— <?=htmlspecialchars($s['created_at'])?></span></div>
              <div>
                <?php if ($s['active']): ?>
                  <form method="post" style="display:inline">
                    <button name="disable_student" value="<?= $s['id'] ?>" onclick="return confirm('تأكيد تعطيل هذا الطالب؟');">تعطيل</button>
                  </form>
                <?php else: ?>
                  <em>معطّل</em>
                  <form method="post" style="display:inline">
                    <button name="enable_student" value="<?= $s['id'] ?>">إعادة تفعيل</button>
                  </form>
                <?php endif; ?>

                <form method="post" style="display:inline; margin-inline-start:8px;">
                  <button name="delete_student" value="<?= $s['id'] ?>" onclick="return confirm('هل تريد حذف هذا الطالب نهائيًا؟ ستُحذف مشاريعه أيضًا.');" style="background:#b91c1c;">حذف</button>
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
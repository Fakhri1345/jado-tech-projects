<?php
// create_project.php مع قائمة المشرفين والقسم بين قوسين للطالب
require 'functions.php';
require_login();
$user = current_user();

if ($user['role'] !== 'student') {
  echo "صفحة خاصة بالطلاب.";
  exit;
}

$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title = trim($_POST['title']);
  $description = trim($_POST['description']);
  if (! empty($_POST['supervisor_id'])) {
    $supervisor_id = intval($_POST['supervisor_id']);
  } else {
    $supervisor_id = null;
  }

  if ($title === '') {
    $errors[] = 'العنوان مطلوب.';
  } else {
    $ins = $pdo->prepare("INSERT INTO projects (student_id, supervisor_id, title, description) VALUES (?, ?, ?, ?)");
    $ins->execute(array($user['id'], $supervisor_id, $title, $description));
    header('Location: dashboard.php');
    exit;
  }
}

// جلب المشرفين النشطين مع القسم
$stm = $pdo->query("SELECT id, username, department FROM users WHERE role = 'supervisor' AND active = 1 ORDER BY username");
$supervisors = $stm->fetchAll();
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>إنشاء مشروع</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="container">
     <nav class="nav1"><a href="dashboard.php">العودة</a></nav>
    <h2>إنشاء مشروع جديد</h2>
    <?php foreach ($errors as $e): ?>
      <div class="error"><?=htmlspecialchars($e)?></div>
    <?php endforeach; ?>
    <form method="post">
      <label>عنوان المشروع
        <input name="title" required>
      </label>
      <label>الوصف
        <textarea name="description"></textarea>
      </label>
      <label>اختر مشرفاً (اختياري)
        <select name="supervisor_id">
          <option value="">-- لم يتم الاختيار --</option>
          <?php foreach ($supervisors as $s): ?>
            <option value="<?= $s['id'] ?>">
              <?=htmlspecialchars($s['username'])?> (<?=htmlspecialchars($s['department'])?>)
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <button type="submit">أرسل المشروع</button>
    </form>
    
  </div>
</body>
</html>
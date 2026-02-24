<?php
// project.php - عرض مشروع واحد ومعالجة قبول/رفض بواسطة المشرف
require 'functions.php';
require_login();
$user = current_user();

$project_id = 0;
if (isset($_GET['id'])) {
  $project_id = intval($_GET['id']);
}

$stm = $pdo->prepare("SELECT p.*, s.username AS student_name, sp.username AS supervisor_name FROM projects p JOIN users s ON p.student_id = s.id LEFT JOIN users sp ON p.supervisor_id = sp.id WHERE p.id = ?");
$stm->execute(array($project_id));
$project = $stm->fetch();

if (! $project) {
  echo "المشروع غير موجود.";
  exit;
}

// صلاحية العرض
$allowed = false;
if ($user['role'] === 'admin') $allowed = true;
if ($user['role'] === 'student' && $user['id'] == $project['student_id']) $allowed = true;
if ($user['role'] === 'supervisor' && $user['id'] == $project['supervisor_id']) $allowed = true;
if (! $allowed) {
  echo "غير مصرح برؤية هذا المشروع.";
  exit;
}

// قبول / رفض (فقط المشرف المعين)
$messages = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user['role'] === 'supervisor' && $user['id'] == $project['supervisor_id']) {
  if (isset($_POST['action']) && $_POST['action'] === 'accept') {
    $upd = $pdo->prepare("UPDATE projects SET status = 'accepted', reject_reason = NULL WHERE id = ?");
    $upd->execute(array($project_id));
    header('Location: project.php?id=' . $project_id);
    exit;
  } elseif (isset($_POST['action']) && $_POST['action'] === 'reject') {
    $reason = trim($_POST['reject_reason']);
    if ($reason === '') {
      $messages[] = 'يجب كتابة سبب الرفض.';
    } else {
      $upd = $pdo->prepare("UPDATE projects SET status = 'rejected', reject_reason = ? WHERE id = ?");
      $upd->execute(array($reason, $project_id));
      header('Location: project.php?id=' . $project_id);
      exit;
    }
  }
}

// جلب مجدداً بعد التحديث إن وُجد
$stm = $pdo->prepare("SELECT p.*, s.username AS student_name, sp.username AS supervisor_name FROM projects p JOIN users s ON p.student_id = s.id LEFT JOIN users sp ON p.supervisor_id = sp.id WHERE p.id = ?");
$stm->execute(array($project_id));
$project = $stm->fetch();
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>عرض المشروع</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="container">
    <header>
      <h1><?=htmlspecialchars($project['title'])?></h1>
      <nav><a href="dashboard.php">العودة</a> | <a href="logout.php">خروج</a></nav>
    </header>

    <?php foreach ($messages as $m): ?><div class="error"><?=htmlspecialchars($m)?></div><?php endforeach; ?>

    <p><strong>الطالب:</strong> <?=htmlspecialchars($project['student_name'])?></p>
    <p><strong>المشرف:</strong> <?= $project['supervisor_name'] ? htmlspecialchars($project['supervisor_name']) : 'غير معين' ?></p>

    <?php
      $statusLabel = 'قيد الانتظار';
      if ($project['status'] === 'accepted') {
        $statusLabel = 'مقبول';
      } elseif ($project['status'] === 'rejected') {
        $statusLabel = 'مرفوض';
      }
    ?>
    <p><strong>الحالة:</strong> <span class="badge <?= htmlspecialchars($project['status']) ?>"><?= htmlspecialchars($statusLabel) ?></span></p>

    <?php if ($project['status'] === 'rejected' && $project['reject_reason']): ?>
      <p><strong>سبب الرفض:</strong> <?=nl2br(htmlspecialchars($project['reject_reason']))?></p>
    <?php endif; ?>

    <hr>
    <h3>الوصف</h3>
    <p><?=nl2br(htmlspecialchars($project['description']))?></p>

    <?php if ($user['role'] === 'supervisor' && $user['id'] == $project['supervisor_id']): ?>
      <?php if ($project['status'] === 'pending'): ?>
        <h3>قرار المشرف</h3>
        <form method="post" action="project.php?id=<?= $project_id ?>">
          <button name="action" value="accept" type="submit">قبول المشروع</button>
          <div style="margin-top:10px;">
            <label>رفض مع سبب (إن أردت)</label>
            <textarea name="reject_reason"></textarea>
            <button name="action" value="reject" type="submit">رفض المشروع</button>
          </div>
        </form>
      <?php else: ?>
        <p>لقد تم اتخاذ القرار: <span class="badge <?= htmlspecialchars($project['status']) ?>"><?= htmlspecialchars($statusLabel) ?></span></p>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($user['role'] === 'admin'): ?>
      <p>الأدمن لا يستطيع قبول أو رفض المشاريع.</p>
    <?php endif; ?>

  </div>
</body>
</html>
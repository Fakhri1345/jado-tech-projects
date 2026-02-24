<?php
require 'functions.php';
require_login();
$user = current_user();
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>لوحة التحكّم</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="container">
    <header>
      <h1>مرحباً <?=htmlspecialchars($user['username'])?> (<?=htmlspecialchars($user['role'])?>)</h1>
      <?php if ($user['role'] === 'supervisor'): ?>
        <div class="small">قسمك: <?=htmlspecialchars($user['department'])?></div>
      <?php endif; ?>
      <nav>
        <a href="logout.php">خروج</a>
      </nav>
    </header>

    <?php if ($user['role'] === 'student'): ?>
      <section class="card">
        <h2>لوحة الطالب</h2>
        <p><a class="btn" href="create_project.php">إنشاء مشروع جديد</a></p>
        <h3>مشاريعي</h3>
        <?php
          $stm = $pdo->prepare("SELECT p.*, u.username AS supervisor_name FROM projects p LEFT JOIN users u ON p.supervisor_id = u.id WHERE p.student_id = ? ORDER BY p.created_at DESC");
          $stm->execute(array($user['id']));
          $projects = $stm->fetchAll();
        ?>
        <?php if (empty($projects)): ?>
          <p>لا توجد مشاريع بعد.</p>
        <?php else: ?>
          <ul class="projects">
            <?php foreach ($projects as $p): ?>
              <?php
                $statusLabel = 'قيد الانتظار';
                if ($p['status'] === 'accepted') {
                  $statusLabel = 'مقبول';
                } elseif ($p['status'] === 'rejected') {
                  $statusLabel = 'مرفوض';
                }
              ?>
              <li>
                <div><a href="project.php?id=<?= $p['id'] ?>"><?=htmlspecialchars($p['title'])?></a></div>
                <div>
                  <span class="badge <?= htmlspecialchars($p['status']) ?>"><?= htmlspecialchars($statusLabel) ?></span>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

    <?php elseif ($user['role'] === 'supervisor'): ?>
      <section class="card">
        <h2>لوحة المشرف</h2>
        <p><a class="btn" href="supervisor_students.php">إدارة طلابي</a></p>
        <h3>المشاريع المخصّصة لي</h3>
        <?php
          $stm = $pdo->prepare("SELECT p.*, s.username AS student_name FROM projects p JOIN users s ON p.student_id = s.id WHERE p.supervisor_id = ? ORDER BY p.created_at DESC");
          $stm->execute(array($user['id']));
          $projects = $stm->fetchAll();
        ?>
        <?php if (empty($projects)): ?>
          <p>لا توجد مشاريع مخصصة لك.</p>
        <?php else: ?>
          <ul class="projects">
            <?php foreach ($projects as $p): ?>
              <?php
                $statusLabel = 'قيد الانتظار';
                if ($p['status'] === 'accepted') {
                  $statusLabel = 'مقبول';
                } elseif ($p['status'] === 'rejected') {
                  $statusLabel = 'مرفوض';
                }
              ?>
              <li>
                <div><a href="project.php?id=<?= $p['id'] ?>"><?=htmlspecialchars($p['title'])?></a></div>
                <div class="small">
                  من: <?=htmlspecialchars($p['student_name'])?> —
                  <span class="badge <?= htmlspecialchars($p['status']) ?>"><?= htmlspecialchars($statusLabel) ?></span>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

    <?php elseif ($user['role'] === 'admin'): ?>
      <section class="card">
        <h2>لوحة الأدمن</h2>
        <p><a class="btn" href="admin_supervisors.php">إدارة المشرفين</a></p>
        <h3>كل المشاريع</h3>
        <?php
          $stm = $pdo->query("SELECT p.*, s.username AS student_name, sp.username AS supervisor_name FROM projects p LEFT JOIN users s ON p.student_id = s.id LEFT JOIN users sp ON p.supervisor_id = sp.id ORDER BY p.created_at DESC");
          $projects = $stm->fetchAll();
        ?>
        <?php if (empty($projects)): ?>
          <p>لا توجد مشاريع.</p>
        <?php else: ?>
          <ul class="projects">
            <?php foreach ($projects as $p): ?>
              <?php
                $statusLabel = 'قيد الانتظار';
                if ($p['status'] === 'accepted') {
                  $statusLabel = 'مقبول';
                } elseif ($p['status'] === 'rejected') {
                  $statusLabel = 'مرفوض';
                }
              ?>
              <li>
                <div><a href="project.php?id=<?= $p['id'] ?>"><?=htmlspecialchars($p['title'])?></a></div>
                <div class="small">
                  طالب: <?=htmlspecialchars($p['student_name'])?> —
                  مشرف: <?= $p['supervisor_name'] ? htmlspecialchars($p['supervisor_name']) : 'غير معين' ?> —
                  <span class="badge <?= htmlspecialchars($p['status']) ?>"><?= htmlspecialchars($statusLabel) ?></span>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

    <?php endif; ?>

  </div>
</body>
</html>
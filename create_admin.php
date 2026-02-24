<?php
// create_admin.php - ملف مؤقت لإنشاء حساب أدمن (بدون إيميل)
// عدّل القيم ثم افتح الملف عبر المتصفح مرة واحدة ثم احذفه

$username = 'admin';
$password = '112233';

require 'db.php';

$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute(array($username));
$existing = $stmt->fetch();
if ($existing) {
  echo 'يوجد مستخدم بنفس الاسم. غيّر القيم في الملف.';
  exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$ins = $pdo->prepare("INSERT INTO users (username, password_hash, role, active) VALUES (?, ?, 'admin', 1)");
$ins->execute(array($username, $hash));
echo 'تم إنشاء حساب الأدمن. احذف الملف create_admin.php الآن. معرف: ' . $pdo->lastInsertId();
?>
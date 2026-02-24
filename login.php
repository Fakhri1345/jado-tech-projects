<?php
// login.php - تسجيل الدخول باستخدام اسم المستخدم فقط
require 'functions.php';

$msg = '';
if (isset($_GET['msg'])) {
  $msg = $_GET['msg'];
}
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username']);
  $password = $_POST['password'];

  if ($username === '' || $password === '') {
    $errors[] = 'أدخل اسم المستخدم وكلمة المرور.';
  } else {
    $stmt = $pdo->prepare("SELECT id, password_hash, active FROM users WHERE username = ?");
    $stmt->execute(array($username));
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
      if (isset($user['active']) && $user['active'] != 1) {
        $errors[] = 'الحساب معطّل. تواصل مع الأدمن.';
      } else {
        // حماية ضد session fixation
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['last_activity'] = time();
        header('Location: dashboard.php');
        exit;
      }
    } else {
      $errors[] = 'بيانات الدخول غير صحيحة.';
    }
  }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>تسجيل دخول</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <div class="container">
    <h2>تسجيل الدخول</h2>
    <?php if ($msg !== ''): ?><div class="success"><?=htmlspecialchars($msg)?></div><?php endif; ?>
    <?php foreach ($errors as $e): ?><div class="error"><?=htmlspecialchars($e)?></div><?php endforeach; ?>
    <form method="post">
      <label>إسم المستخدم
        <input name="username" required>
      </label>
      <label>
        كلمة المرور
        <div class="password-wrapper">
          <input class="password-input" name="password" type="password" required>
          <button type="button" class="toggle-password" aria-label="إظهار كلمة المرور" aria-pressed="false"></button>
        </div>
      </label>
      <button type="submit">دخول</button>
    </form>
   
    <script src="show-password.js"></script>
  </div>
</body>
</html>
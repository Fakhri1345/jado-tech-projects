<?php
// functions.php - يشمل department في current_user()
$cookieParams = session_get_cookie_params();
$secure = false;
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
  $secure = true;
}
session_set_cookie_params(
  0,
  $cookieParams['path'],
  $cookieParams['domain'],
  $secure,
  true
);
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

require_once 'db.php';

define('SESSION_TIMEOUT', 30 * 60);

function current_user() {
  global $pdo;
  if (empty($_SESSION['user_id'])) {
    return null;
  }
  $stmt = $pdo->prepare("SELECT id, username, role, department, active FROM users WHERE id = ?");
  $stmt->execute(array($_SESSION['user_id']));
  $user = $stmt->fetch();
  if (! $user) {
    $_SESSION = array();
    if (session_id() !== "") {
      setcookie(session_name(), '', time() - 42000, '/');
      session_destroy();
    }
    return null;
  }
  return $user;
}

function require_login() {
  if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
  }
  if (! empty($_SESSION['last_activity'])) {
    $inactive = time() - $_SESSION['last_activity'];
    if ($inactive > SESSION_TIMEOUT) {
      $_SESSION = array();
      if (session_id() !== "") {
        setcookie(session_name(), '', time() - 42000, '/');
        session_destroy();
      }
      header('Location: login.php?msg=' . urlencode('انتهت الجلسة بسبب عدم النشاط.'));
      exit;
    }
  }
  $_SESSION['last_activity'] = time();
  $u = current_user();
  if ($u && isset($u['active']) && $u['active'] != 1) {
    $_SESSION = array();
    if (session_id() !== "") {
      setcookie(session_name(), '', time() - 42000, '/');
      session_destroy();
    }
    header('Location: login.php?msg=' . urlencode('الحساب معطّل. تواصل مع الأدمن.'));
    exit;
  }
}
function require_role($role) {
  $u = current_user();
  if (! $u || $u['role'] !== $role) {
    header('HTTP/1.1 403 Forbidden');
    echo "غير مصرح";
    exit;
  }
}
function logout_and_redirect($msg = '') {
  $_SESSION = array();
  if (session_id() !== "") {
    setcookie(session_name(), '', time() - 42000, '/');
    session_destroy();
  }
  if ($msg !== '') {
    header('Location: login.php?msg=' . urlencode($msg));
  } else {
    header('Location: login.php');
  }
  exit;
}
?>
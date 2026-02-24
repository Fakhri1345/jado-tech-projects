<?php
// index.php - توجيه بسيط
require 'functions.php';
if (! empty($_SESSION['user_id'])) {
  header('Location: dashboard.php');
  exit;
} else {
  header('Location: login.php');
  exit;
}
?>
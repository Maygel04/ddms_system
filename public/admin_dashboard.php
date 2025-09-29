<?php
session_start();
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
<nav class="navbar navbar-dark bg-dark px-3">
  <span class="navbar-brand">⚙️ Admin Dashboard</span>
  <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
</nav>
<div class="container mt-4">
  <h3>Welcome, <?= htmlspecialchars($user['first_name']) ?>!</h3>
  <p>You are logged in as <b>ADMIN</b>.</p>
  <div class="d-grid gap-2 mt-3">
    <a href="manage_apps.php" class="btn btn-secondary">📂 Manage Applications</a>
  </div>
</div>
</body>
</html>

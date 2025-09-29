<?php
session_start();
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$pdo = db();
$app_id = $_GET['app_id'] ?? null;
$user_id = $_SESSION['user']['user_id'];

// ✅ Prevent invalid access
if (!$app_id) {
    die("Invalid Application ID.");
}

// ✅ Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = $_POST['amount'];
    $or_number = $_POST['or_number'];

    // Insert payment record
    $stmt = $pdo->prepare("INSERT INTO payments (app_id, user_id, amount, or_number) VALUES (?,?,?,?)");
    $stmt->execute([$app_id, $user_id, $amount, $or_number]);

    // Update application status → waiting_mto
    $pdo->prepare("UPDATE applications SET status = 'waiting_mto' WHERE app_id = ?")
        ->execute([$app_id]);

    header("Location: track.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Payment Form</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="container mt-5">
  <h3>💰 Payment for Application #<?= htmlspecialchars($app_id) ?></h3>
  <form method="POST" class="card p-3 shadow-sm">
    <div class="mb-3">
      <label class="form-label">Amount</label>
      <input type="number" step="0.01" name="amount" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">OR Number</label>
      <input type="text" name="or_number" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-success">Submit Payment</button>
    <a href="track.php" class="btn btn-secondary">Cancel</a>
  </form>
</body>
</html>

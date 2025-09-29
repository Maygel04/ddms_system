<?php
session_start();
require_once __DIR__ . '/../config/config.php';

// ✅ Only MTO can access
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'mto') {
    header("Location: login.php");
    exit;
}

$pdo = db();

// ✅ Handle approve/reject action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_id'], $_POST['action'])) {
    $payment_id = $_POST['payment_id'];
    $action = $_POST['action']; // approved or rejected
    $remarks = $_POST['remarks'] ?? '';
    $user_id = $_SESSION['user']['user_id'];

    if (in_array($action, ['approved', 'rejected'])) {
        $stmt = $pdo->prepare("UPDATE payments 
                               SET status = ?, remarks = ?, reviewed_by = ?, reviewed_at = NOW() 
                               WHERE payment_id = ?");
        $stmt->execute([$action, $remarks, $user_id, $payment_id]);

        // ✅ If approved, update application status → waiting_mayor
        if ($action === 'approved') {
            $stmt2 = $pdo->prepare("UPDATE applications 
                                    SET status = 'waiting_mayor' 
                                    WHERE app_id = (SELECT app_id FROM payments WHERE payment_id = ?)");
            $stmt2->execute([$payment_id]);
        }
    }

    header("Location: mto_dashboard.php");
    exit;
}

// ✅ Fetch all payments with user + app info
$stmt = $pdo->prepare("
    SELECT p.*, a.project_name, a.applicant_name, 
           CONCAT(u.first_name, ' ', u.last_name) AS full_name
    FROM payments p
    JOIN applications a ON p.app_id = a.app_id
    JOIN users u ON p.user_id = u.user_id
    ORDER BY p.payment_date DESC
");
$stmt->execute();
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>MTO Dashboard</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
<nav class="navbar navbar-dark bg-dark px-3">
  <span class="navbar-brand">🏦 MTO Dashboard</span>
  <a href="logout.php" class="btn btn-light btn-sm">Logout</a>
</nav>

<div class="container mt-4">
  <h3 class="text-primary">💰 Payment Records</h3>

  <?php if (empty($payments)): ?>
    <div class="alert alert-warning">⚠ No payments found.</div>
  <?php else: ?>
    <table class="table table-bordered table-striped">
      <thead class="table-dark">
        <tr>
          <th>Payment ID</th>
          <th>Applicant</th>
          <th>Project</th>
          <th>Amount</th>
          <th>OR Number</th>
          <th>Status</th>
          <th>Submitted</th>
          <th>Reviewed</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td><?= $p['payment_id'] ?></td>
            <td><?= htmlspecialchars($p['applicant_name']) ?> (<?= htmlspecialchars($p['full_name']) ?>)</td>
            <td><?= htmlspecialchars($p['project_name']) ?></td>
            <td>₱<?= number_format($p['amount'], 2) ?></td>
            <td><?= htmlspecialchars($p['or_number']) ?></td>
            <td>
              <?php
                $badge = "secondary";
                if ($p['status'] === 'approved') $badge = "success";
                elseif ($p['status'] === 'rejected') $badge = "danger";
                elseif ($p['status'] === 'waiting_mto') $badge = "warning";
              ?>
              <span class="badge bg-<?= $badge ?>"><?= strtoupper($p['status']) ?></span>
            </td>
            <td><?= date("M d, Y h:i A", strtotime($p['payment_date'])) ?></td>
            <td>
              <?php if ($p['reviewed_at']): ?>
                <?= date("M d, Y h:i A", strtotime($p['reviewed_at'])) ?>
              <?php else: ?>
                <span class="text-muted">Not yet</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($p['status'] === 'waiting_mto'): ?>
                <form method="POST" class="d-flex flex-column gap-1">
                  <input type="hidden" name="payment_id" value="<?= $p['payment_id'] ?>">
                  <textarea name="remarks" class="form-control form-control-sm" placeholder="Remarks (optional)"></textarea>
                  <button name="action" value="approved" class="btn btn-success btn-sm">✅ Approve</button>
                  <button name="action" value="rejected" class="btn btn-danger btn-sm">❌ Reject</button>
                </form>
              <?php else: ?>
                <span class="text-muted">Reviewed</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

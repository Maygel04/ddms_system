<?php 
session_start();
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'mayor') {
    die("❌ You must be logged in as Mayor to access this page.");
}

$pdo = db();

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_id'], $_POST['decision'])) {
    $appId = intval($_POST['app_id']);
    $decision = $_POST['decision']; // 'approved' or 'rejected'

    $stmt = $pdo->prepare("
        UPDATE applications 
        SET status = ?, stage = 'done', current_dept = 'completed', 
            decided_by = ?, decided_at = NOW()
        WHERE app_id = ?
    ");
    $stmt->execute([
        $decision, 
        $_SESSION['user']['first_name'] . ' ' . $_SESSION['user']['last_name'], 
        $appId
    ]);

    $success = "✅ Application $decision successfully!";
}

// Fetch pending applications (waiting for mayor)
$stmt = $pdo->prepare("
    SELECT p.or_number, a.app_id, a.applicant_name, a.project_name, 
           p.amount, p.received_by, p.payment_date, a.stage
    FROM applications a
    JOIN payments p ON a.app_id = p.app_id
    WHERE a.stage <> 'done'
    ORDER BY p.payment_date DESC
");
$stmt->execute();
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch completed applications (history)
$stmtHistory = $pdo->prepare("
    SELECT p.or_number, a.app_id, a.applicant_name, a.project_name, 
           p.amount, p.received_by, p.payment_date, 
           a.status, a.decided_by, a.decided_at
    FROM applications a
    JOIN payments p ON a.app_id = p.app_id
    WHERE a.stage = 'done'
    ORDER BY a.decided_at DESC
");
$stmtHistory->execute();
$history = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Mayor Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
    <h1 class="mb-4">Mayor Dashboard</h1>

    <?php if(isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <!-- Pending Applications -->
    <h3>🕒 Pending Applications</h3>
    <?php if(count($applications) === 0): ?>
        <div class="alert alert-info">No applications waiting for your approval.</div>
    <?php else: ?>
        <table class="table table-bordered table-striped bg-white mb-5">
            <thead class="table-dark">
                <tr>
                    <th>OR #</th>
                    <th>App ID</th>
                    <th>Applicant</th>
                    <th>Project</th>
                    <th>Paid Amount</th>
                    <th>Received By</th>
                    <th>Payment Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($applications as $app): ?>
                    <tr>
                        <td><?= htmlspecialchars($app['or_number']) ?></td>
                        <td><?= htmlspecialchars($app['app_id']) ?></td>
                        <td><?= htmlspecialchars($app['applicant_name']) ?></td>
                        <td><?= htmlspecialchars($app['project_name']) ?></td>
                        <td>₱<?= number_format($app['amount'], 2) ?></td>
                        <td><?= htmlspecialchars($app['received_by']) ?></td>
                        <td><?= date('M d, Y h:i A', strtotime($app['payment_date'])) ?></td>
                        <td>
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="app_id" value="<?= $app['app_id'] ?>">
                                <button type="submit" name="decision" value="approved" class="btn btn-success btn-sm">Approve</button>
                                <button type="submit" name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>


    <!-- History -->
    <h3>📜 Approval History</h3>
    <?php if(count($history) === 0): ?>
        <div class="alert alert-secondary">No applications reviewed yet.</div>
    <?php else: ?>
        <table class="table table-bordered table-striped bg-white">
            <thead class="table-dark">
                <tr>
                    <th>OR #</th>
                    <th>App ID</th>
                    <th>Applicant</th>
                    <th>Project</th>
                    <th>Paid Amount</th>
                    <th>Status</th>
                    <th>Decided By</th>
                    <th>Decided At</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($history as $h): ?>
                    <tr>
                        <td><?= htmlspecialchars($h['or_number']) ?></td>
                        <td><?= htmlspecialchars($h['app_id']) ?></td>
                        <td><?= htmlspecialchars($h['applicant_name']) ?></td>
                        <td><?= htmlspecialchars($h['project_name']) ?></td>
                        <td>₱<?= number_format($h['amount'], 2) ?></td>
                        <td>
                            <?php if($h['status'] === 'approved'): ?>
                                <span class="badge bg-success">APPROVED</span>
                            <?php else: ?>
                                <span class="badge bg-danger">REJECTED</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($h['decided_by']) ?></td>
                        <td><?= date('M d, Y h:i A', strtotime($h['decided_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>

<?php  
session_start();
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$pdo = db();
$user_id = $_SESSION['user']['user_id'];

// ✅ Latest application
$stmt = $pdo->prepare("SELECT * FROM applications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$latestApp = $stmt->fetch(PDO::FETCH_ASSOC);

// ✅ Application history
$stmtAll = $pdo->prepare("SELECT * FROM applications WHERE user_id = ? ORDER BY created_at DESC");
$stmtAll->execute([$user_id]);
$applications = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

if (!$applications) {
    $applications = [];
}

// ✅ Check if all 4 departments approved
function allDepartmentsApproved($pdo, $app_id) {
    $requiredDepts = ['rhu', 'meo', 'menro', 'mpdo'];

    $stmt = $pdo->prepare("
        SELECT DISTINCT r.dept, f.status
        FROM application_files f
        JOIN requirements r ON f.requirement_id = r.requirement_id
        WHERE f.app_id = ?
    ");
    $stmt->execute([$app_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $statusByDept = [];
    foreach ($rows as $row) {
        $statusByDept[strtolower($row['dept'])] = strtolower($row['status']);
    }

    foreach ($requiredDepts as $dept) {
        if (!isset($statusByDept[$dept]) || $statusByDept[$dept] !== 'approved') {
            return false;
        }
    }
    return true;
}

// ✅ Stage determination
function getApplicationStage($pdo, $app) {
    if ($app['status'] === 'paid') {
        return ['label' => "Payment Completed", 'class' => "bg-success"];
    } elseif ($app['status'] === 'waiting_mto') {
        return ['label' => "Under MTO Review", 'class' => "bg-info"];
    } elseif (!empty($app['decided_by'])) {
        return ['label' => "Under Mayor's Review", 'class' => "bg-secondary"];
    } elseif (allDepartmentsApproved($pdo, $app['app_id'])) {
        return ['label' => "For Payment", 'class' => "bg-primary"];
    } else {
        return ['label' => "Under Department Review", 'class' => "bg-warning"];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Track My Applications</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
<nav class="navbar navbar-dark bg-dark px-3">
  <span class="navbar-brand">🔍 Track Applications</span>
  <a href="user_dashboard.php" class="btn btn-light btn-sm">⬅ Back to Dashboard</a>
</nav>

<div class="container mt-4">
  <h3 class="text-primary">📂 My Applications</h3>

  <?php if (empty($applications)): ?>
    <div class="alert alert-warning">❌ You have not submitted any applications yet.</div>
  <?php else: ?>

    <!-- ✅ Latest application -->
    <?php if ($latestApp): ?>
      <div class="card border-success mb-4">
        <div class="card-header bg-success text-white">
          ✅ Latest Application: <?= htmlspecialchars($latestApp['applicant_name']) ?>
        </div>
        <div class="card-body">
          <p><b>Project:</b> <?= htmlspecialchars($latestApp['project_name']) ?></p>
          <p><b>Location:</b> <?= htmlspecialchars($latestApp['project_location']) ?></p>
          <p><b>Type:</b> <?= htmlspecialchars($latestApp['project_type']) ?></p>
            <?php
            $badgeClass = $latestApp['status'] === 'approved' ? "bg-success" :
                          ($latestApp['status'] === 'rejected' ? "bg-danger" : "bg-warning");

            if (!empty($latestApp['decided_by'])) {
                echo "<span class='badge {$badgeClass}'>".strtoupper($latestApp['status'])." (Mayor: ".htmlspecialchars($latestApp['decided_by']).")</span>";
                echo "<br><small class='text-muted'>Decided at: ".date("M d, Y h:i A", strtotime($latestApp['decided_at']))."</small>";

                if (!empty($latestApp['mayor_remarks'])) {
                    echo "<br><small class='text-muted'>Mayor's Remarks: ".htmlspecialchars($latestApp['mayor_remarks'])."</small>";
                }

            } else {
                echo "<span class='badge {$badgeClass}'>".strtoupper($latestApp['status'])."</span>";
            }

            if ($latestApp['status'] === 'paid') {
                echo "<br><small class='text-success'>Paid at: ".date("M d, Y h:i A", strtotime($latestApp['payment_date']))."</small>";
                echo "<br><small class='text-muted'>OR#: ".htmlspecialchars($latestApp['or_number'])."</small>";
                echo "<br><small class='text-muted'>Amount: ₱".htmlspecialchars($latestApp['amount_paid'])."</small>";
            }
            ?>
          </p>

          <!-- ✅ Show stage -->
          <?php $stage = getApplicationStage($pdo, $latestApp); ?>
          <p><b>Stage:</b> <span class="badge <?= $stage['class'] ?>">📌 <?= $stage['label'] ?></span></p>

          <?php if ($latestApp['status'] === 'approved'): ?>
            <div class="alert alert-success mt-3">
              🎉 Congratulations! Your application has been <b>FULLY APPROVED</b> by all departments.
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- ✅ Application history -->
    <table class="table table-bordered">
      <thead class="table-dark">
        <tr>
          <th>ID</th>
          <th>Applicant</th>
          <th>Project</th>
          <th>Submitted</th>
          <th>Files & Payments</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($applications as $app): ?>
          <tr>
            <td><?= $app['app_id'] ?></td>
            <td><?= htmlspecialchars($app['applicant_name']) ?></td>
            <td><?= htmlspecialchars($app['project_name']) ?></td>
            <td><?= date("M d, Y h:i A", strtotime($app['created_at'])) ?></td>
            <td>
              <?php
                // ✅ Files grouped by dept
                $stmtFiles = $pdo->prepare("SELECT f.file_path, f.remarks, f.status, r.requirement_name, r.dept
                                            FROM application_files f
                                            LEFT JOIN requirements r ON f.requirement_id = r.requirement_id
                                            WHERE f.app_id = ?
                                            ORDER BY r.dept, r.requirement_name");
                $stmtFiles->execute([$app['app_id']]);
                $files = $stmtFiles->fetchAll(PDO::FETCH_ASSOC);

                if ($files) {
                    $currentDept = '';
                    echo "<div class='accordion' id='reqAccordion{$app['app_id']}'>";

                    foreach ($files as $idx => $file) {
                        if ($file['dept'] !== $currentDept) {
                            if ($currentDept !== '') {
                                echo "</ul></div></div>";
                            }
                            $currentDept = $file['dept'];
                            echo "
                            <div class='accordion-item'>
                                <h2 class='accordion-header' id='heading{$app['app_id']}{$idx}'>
                                    <button class='accordion-button collapsed' type='button' data-bs-toggle='collapse'
                                        data-bs-target='#collapse{$app['app_id']}{$idx}' aria-expanded='false'>
                                        {$currentDept} Requirements
                                    </button>
                                </h2>
                                <div id='collapse{$app['app_id']}{$idx}' class='accordion-collapse collapse'
                                     data-bs-parent='#reqAccordion{$app['app_id']}'>
                                    <div class='accordion-body'>
                                        <ul class='list-group'>";
                        }

                        $file_name = htmlspecialchars($file['file_path']);
                        $req_name  = htmlspecialchars($file['requirement_name'] ?? 'No Requirement');
                        $remarks   = htmlspecialchars($file['remarks'] ?? '');
                        $status    = strtolower($file['status'] ?? 'pending');

                        switch ($status) {
                            case 'approved':     $badgeClass = "bg-success"; break;
                            case 'rejected':
                            case 'disapproved': $badgeClass = "bg-danger"; break;
                            default:             $badgeClass = "bg-secondary";
                        }

                        echo "<li class='list-group-item'>
                                <a href='uploads/{$file_name}' target='_blank'>{$req_name}</a><br>
                                <span class='badge {$badgeClass}'>Status: " . ucfirst($status) . "</span>";

                        if (!empty($remarks)) {
                            echo "<br><small class='text-muted'>Remarks: {$remarks}</small>";
                        }

                        echo "</li>";
                    }
                    echo "</ul></div></div></div>";
                } else {
                    echo "No files uploaded.";
                }

                // ✅ Stage
                $stage = getApplicationStage($pdo, $app);
                echo "<div class='mt-2'>
                        <span class='badge {$stage['class']}'>📌 Stage: {$stage['label']}</span>
                      </div>";

                // ✅ Payment button
                if (allDepartmentsApproved($pdo, $app['app_id']) && $app['status'] !== 'paid') {
                    echo "<div class='mt-3'>
                            <a href='payment_form.php?app_id={$app['app_id']}' class='btn btn-primary btn-sm'>
                              💰 Proceed to Payment
                            </a>
                          </div>";
                }

                // ✅ Payment history
                $stmtPay = $pdo->prepare("SELECT * FROM payments WHERE app_id=? ORDER BY created_at DESC");
                $stmtPay->execute([$app['app_id']]);
                $payHistory = $stmtPay->fetchAll(PDO::FETCH_ASSOC);

                if ($payHistory) {
                    echo "<div class='mt-3'><b>💳 Payment History:</b><ul class='list-group'>";
                    foreach ($payHistory as $pay) {
                        $badge = $pay['status']=='approved'?'success':($pay['status']=='rejected'?'danger':'warning');
                        echo "<li class='list-group-item'>
                                Amount: ₱{$pay['amount']} | OR#: ".htmlspecialchars($pay['or_number'])." 
                                | Status: <span class='badge bg-{$badge}'>".ucfirst($pay['status'])."</span>
                                <br><small>Submitted: ".date("M d, Y h:i A", strtotime($pay['created_at']))."</small>";
                        if ($pay['reviewed_at']) {
                            echo "<br><small>Reviewed: ".date("M d, Y h:i A", strtotime($pay['reviewed_at']))."</small>";
                        }
                        echo "</li>";
                    }
                    echo "</ul></div>";
                }
              ?>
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

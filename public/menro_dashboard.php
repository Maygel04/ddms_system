<?php  
session_start();
require_once __DIR__ . '/../config/config.php';

$pdo = db();

// ✅ Check readonly mode (if accessed via Admin Panel)
$readonly = isset($_GET['readonly']) && $_GET['readonly'] == 1;
$department_role = 'menro';

// ✅ Access control
if (!isset($_SESSION['user'])) {
    die("❌ You must be logged in to access this page.");
}

if ($_SESSION['user']['role'] === $department_role) {
    $can_edit = true;  // normal MENRO staff
} elseif ($_SESSION['user']['role'] === 'admin' && $readonly) {
    $can_edit = false; // admin but readonly
} else {
    die("❌ Access denied.");
}

// ✅ Approve / Reject with remarks (only if staff)
if ($can_edit && isset($_POST['action']) && isset($_POST['file_id'])) {
    $file_id = $_POST['file_id'];
    $action  = $_POST['action'];
    $remarks = trim($_POST['remarks']);

    try {
        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE application_files SET status = 'approved', remarks = ? WHERE file_id = ?");
            $stmt->execute([$remarks, $file_id]);
        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("UPDATE application_files SET status = 'rejected', remarks = ? WHERE file_id = ?");
            $stmt->execute([$remarks, $file_id]);
        }

        // ❌ Wala na ta mag-update sa applications.current_dept diri
        // Ang MTO na ang mo-check kung na-approve na tanan 4 offices

        header("Location: menro_dashboard.php?success=1");
        exit;
    } catch (Exception $e) {
        $error = "❌ Error: " . $e->getMessage();
    }
}

// ✅ Fetch applications for this dept
$stmt = $pdo->prepare("
    SELECT a.app_id, a.project_name, a.status, a.created_at,
           CONCAT(u.first_name, ' ', u.last_name) AS full_name, u.email
    FROM applications a
    JOIN users u ON a.user_id = u.user_id
    WHERE EXISTS (
        SELECT 1 FROM application_files f
        JOIN requirements r ON f.requirement_id = r.requirement_id
        WHERE f.app_id = a.app_id AND r.dept = ?
    )
    ORDER BY a.created_at DESC
");
$stmt->execute([$department_role]);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>MENRO Dashboard</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">

<div class="container mt-5">
    <h2 class="text-success">🌿 MENRO Dashboard <?= !$can_edit ? "(Read-Only View)" : "" ?></h2>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">✅ Action saved successfully!</div>
    <?php elseif (!empty($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <table class="table table-bordered mt-3">
        <thead class="table-dark">
            <tr>
                <th>Application ID</th>
                <th>Applicant</th>
                <th>Email</th>
                <th>Project Name</th>
                <th>Status</th>
                <th>Files (MENRO Requirements)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($applications as $app): ?>
            <tr>
                <td><?= $app['app_id'] ?></td>
                <td><?= htmlspecialchars($app['full_name']) ?></td>
                <td><?= htmlspecialchars($app['email']) ?></td>
                <td><?= htmlspecialchars($app['project_name']) ?></td>
                <td><?= strtoupper($app['status']) ?></td>
                <td>
                    <?php
                        $stmtFiles = $pdo->prepare("SELECT f.file_id, f.file_path, f.status, f.remarks, r.requirement_name 
                                                    FROM application_files f
                                                    JOIN requirements r ON f.requirement_id = r.requirement_id
                                                    WHERE f.app_id = ? AND r.dept = ?");
                        $stmtFiles->execute([$app['app_id'], $department_role]);
                        $files = $stmtFiles->fetchAll(PDO::FETCH_ASSOC);

                        if ($files) {
                            echo "<ul class='list-group'>";
                            foreach ($files as $file) {
                                $statusText = ucfirst($file['status'] ?? 'pending');
                                $remarks    = htmlspecialchars($file['remarks'] ?? '');
                                echo "<li class='list-group-item'>
                                        <a href='uploads/{$file['file_path']}' target='_blank'>
                                            {$file['requirement_name']}
                                        </a> - <b>{$statusText}</b>";
                                if ($can_edit) {
                                    echo "<form method='post' class='mt-2'>
                                            <input type='hidden' name='file_id' value='{$file['file_id']}'>
                                            <textarea name='remarks' class='form-control mb-2' placeholder='Enter remarks...'>{$remarks}</textarea>
                                            <button type='submit' name='action' value='approve' class='btn btn-success btn-sm'>Approve</button>
                                            <button type='submit' name='action' value='reject' class='btn btn-danger btn-sm'>Reject</button>
                                          </form>";
                                } else {
                                    if (!empty($remarks)) {
                                        echo "<div class='mt-2'><b>Remarks:</b> {$remarks}</div>";
                                    }
                                }
                                echo "</li>";
                            }
                            echo "</ul>";
                        } else {
                            echo "No files for this department.";
                        }
                    ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>

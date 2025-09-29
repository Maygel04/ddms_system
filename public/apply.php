<?php
session_start();
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    die("❌ You must be logged in as a user to apply.");
}

$user_id = $_SESSION['user']['user_id'];
$error = "";

$pdo = db();

// Fetch requirements
$stmt = $pdo->prepare("SELECT * FROM requirements WHERE dept IN ('meo','menro','rhu','mpdo') ORDER BY dept, requirement_id");
$stmt->execute();
$requirements = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $applicant_name    = trim($_POST['applicant_name']);
    $applicant_address = trim($_POST['applicant_address']);
    $applicant_sex     = trim($_POST['applicant_sex']);
    $project_name      = trim($_POST['project_name']);
    $project_location  = trim($_POST['project_location']);
    $project_type      = trim($_POST['project_type']);

    if ($applicant_name && $applicant_address && $applicant_sex && $project_name && $project_location && $project_type) {
        try {
            // Insert application
            $stmt = $pdo->prepare("INSERT INTO applications 
                (user_id, applicant_name, applicant_address, applicant_sex, project_name, project_location, project_type, status, current_dept, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'submitted', 'meo', NOW())");
            $stmt->execute([$user_id, $applicant_name, $applicant_address, $applicant_sex, $project_name, $project_location, $project_type]);
            $app_id = $pdo->lastInsertId();

            // Track filled fields
            $fields_to_track = [
                'applicant_name'    => $applicant_name,
                'applicant_address' => $applicant_address,
                'applicant_sex'     => $applicant_sex,
                'project_name'      => $project_name,
                'project_location'  => $project_location,
                'project_type'      => $project_type
            ];
            $stmtTrack = $pdo->prepare("INSERT INTO application_tracking (app_id, field_name, field_value) VALUES (?, ?, ?)");
            foreach ($fields_to_track as $field => $value) {
                $stmtTrack->execute([$app_id, $field, $value]);
            }

            // Handle file uploads and track them
            foreach ($requirements as $req) {
                $req_id = $req['requirement_id'];
                if (isset($_FILES['requirement_'.$req_id]) && $_FILES['requirement_'.$req_id]['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = __DIR__ . "/uploads/";
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

                    $fileName = time() . "_" . basename($_FILES['requirement_'.$req_id]['name']);
                    $targetPath = $uploadDir . $fileName;

                    if (move_uploaded_file($_FILES['requirement_'.$req_id]['tmp_name'], $targetPath)) {
                        $stmtFile = $pdo->prepare("INSERT INTO application_files (app_id, requirement_id, file_path, remarks)
                                                   VALUES (?, ?, ?, '')");
                        $stmtFile->execute([$app_id, $req_id, $fileName]);

                        // Track uploaded file
                        $stmtTrack->execute([$app_id, "file_".$req['requirement_name'], $fileName]);
                    }
                } else {
                    throw new Exception("❌ Missing file for: " . $req['requirement_name']);
                }
            }

            header("Location: user_dashboard.php?success=1");
            exit;

        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    } else {
        $error = "❌ All fields are required.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Apply for Permit</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="card shadow p-4">
    <h3 class="text-primary">📝 Apply for Permit</h3>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
      <div class="mb-3">
        <label class="form-label">Applicant Name</label>
        <input type="text" name="applicant_name" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Applicant Address</label>
        <input type="text" name="applicant_address" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Sex</label>
        <select name="applicant_sex" class="form-control" required>
          <option value="">Select</option>
          <option value="Male">Male</option>
          <option value="Female">Female</option>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label">Project Name</label>
        <input type="text" name="project_name" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Project Location</label>
        <input type="text" name="project_location" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Project Type</label>
        <input type="text" name="project_type" class="form-control" required>
      </div>

      <h5 class="mt-4 text-success">📂 Upload Requirements (12 files total)</h5>
      <hr>
      <?php
        $currentDept = "";
        foreach ($requirements as $req):
            if ($currentDept !== $req['dept']) {
                $currentDept = $req['dept'];
                echo "<h6 class='mt-3 text-primary'>". strtoupper($currentDept) ." Requirements</h6>";
            }
      ?>
        <div class="mb-3">
          <label class="form-label"><?= htmlspecialchars($req['requirement_name']) ?></label>
          <input type="file" name="requirement_<?= $req['requirement_id'] ?>" class="form-control" required>
        </div>
      <?php endforeach; ?>

      <button type="submit" class="btn btn-success w-100">Submit Application</button>
    </form>
  </div>
</div>
</body>
</html>

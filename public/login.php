<?php
session_start();
require_once __DIR__ . '/../config/config.php';

// ✅ Password complexity checker
function isStrongPassword($password) {
    return preg_match('/[A-Z]/', $password) &&    // at least one uppercase
           preg_match('/[a-z]/', $password) &&    // at least one lowercase
           preg_match('/[0-9]/', $password) &&    // at least one number
           preg_match('/[\W]/', $password) &&     // at least one special char
           strlen($password) >= 8;                // minimum length 8
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $password   = $_POST['password'];

    if ($first_name && $last_name && $email && $password) {
        if (!isStrongPassword($password)) {
            $error = "❌ Password must be at least 8 characters, include uppercase, lowercase, number, and special character.";
        } else {
            try {
                $pdo = db();
                $stmt = $pdo->prepare("SELECT * FROM users 
                                       WHERE first_name = ? AND last_name = ? AND email = ? 
                                       AND status = 'active' LIMIT 1");
                $stmt->execute([$first_name, $last_name, $email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password_hash'])) {
                    $_SESSION['user'] = $user;

                    // ✅ Redirect by role
                    switch (strtolower($user['role'])) {
                        case 'admin':
                            header("Location: admin_dashboard.php");
                            break;
                        case 'user':
                            header("Location: user_dashboard.php");
                            break;
                        case 'mto':
                            header("Location: mto_dashboard.php");
                            break;
                        case 'mayor':
                            header("Location: mayor_dashboard.php");
                            break;
                        case 'mpdo':
                            header("Location: mpdo_dashboard.php");
                            break;
                        case 'meo':
                            header("Location: meo_dashboard.php");
                            break;
                        case 'rhu':
                            header("Location: rhu_dashboard.php");
                            break;
                        case 'menro':
                            header("Location: menro_dashboard.php");
                            break;
                        default:
                            header("Location: login.php");
                            break;
                    }
                    exit;
                } else {
                    $error = "❌ Invalid credentials. Please check your details.";
                }
            } catch (Exception $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    } else {
        $error = "❌ Please enter all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login - Jasaan DMS</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="height:100vh;">

  <div class="card shadow rounded-4" style="width: 420px;">
    <div class="card-body">
      <h3 class="card-title text-center mb-4 text-primary">Login</h3>

      <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
      <?php endif; ?>

      <form method="post">
        <div class="mb-3">
          <label class="form-label">First Name</label>
          <input type="text" name="first_name" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Last Name</label>
          <input type="text" name="last_name" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
          <small class="text-muted">Must include uppercase, lowercase, number, special character, and be at least 8 characters.</small>
        </div>
        <button type="submit" class="btn btn-primary w-100">Login</button>
      </form>

      <!-- ✅ Register link -->
      <p class="text-center mt-3">
        Don’t have an account? <a href="register.php">Register here</a>
      </p>

      <p class="text-center mt-3 small text-muted">
        &copy; <?= date("Y") ?> Municipality of Jasaan
      </p>
    </div>
  </div>

</body>
</html>

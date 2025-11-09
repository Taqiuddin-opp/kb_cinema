<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Signup - KB Cinema</title>
<link rel="stylesheet" href="style.css">
</head>
<body>


<?php
session_start();
require_once 'database.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // receive & sanitize inputs
    $user_name = trim($_POST['user_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    // basic validation
    if ($user_name === '') {
        $errors[] = "Username is required.";
    }
    if ($email === '') {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Enter a valid email address.";
    }
    if ($phone === '') {
        $errors[] = "Phone number is required.";
    }
    if ($password === '') {
        $errors[] = "Password is required.";
    }
    if ($confirm === '') {
        $errors[] = "Please confirm your password.";
    }
    if ($password !== '' && $confirm !== '' && $password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    // if no validation errors, check if email already exists
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors[] = "Email already registered. Try login or use another email.";
            }
            $stmt->close();
        } else {
            $errors[] = "Database error (select).";
        }
    }

    // insert new user
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        // default role = 'customer'
        $role = 'customer';

        $insert = $conn->prepare("INSERT INTO users (user_name, email, phone, role, password) VALUES (?, ?, ?, ?, ?)");
        if ($insert) {
            $insert->bind_param("sssss", $user_name, $email, $phone, $role, $hash);
            if ($insert->execute()) {
                $success = true;
            } else {
                $errors[] = "Database error (insert). Please try again.";
            }
            $insert->close();
        } else {
            $errors[] = "Database prepare error (insert).";
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Sign Up - KB Cinema</title>
  <link rel="stylesheet" href="../style.css" />
  <style>
    /* Extra small tweaks for centered auth box (overrides minimal) */
    body { display:flex; align-items:center; justify-content:center; min-height:100vh; padding:20px; }
    .auth-box {
      width:420px;
      max-width:94%;
      background:var(--card-bg);
      border:1px solid var(--muted);
      padding:28px;
      border-radius:12px;
      box-shadow:0 10px 30px rgba(2,6,23,0.6);
    }
    .auth-title { text-align:center; margin-bottom:12px; color:var(--accent); font-size:1.4rem; }
    .form-group input { width:100%; padding:10px; border-radius:8px; border:1px solid var(--muted); background:transparent; color:var(--text); }
    .muted-note{ font-size:0.9rem; opacity:0.85; margin-top:8px; }
    .alert { padding:12px; border-radius:8px; margin-bottom:12px; }
    .alert.error { background: linear-gradient(90deg,#3b0b0b,#5a1414); color:#fff; border:1px solid rgba(255,255,255,0.06); }
    .alert.success { background: linear-gradient(90deg,#064e3b,#047857); color:#fff; border:1px solid rgba(255,255,255,0.06); }
    .btn-full { display:block; width:100%; padding:12px; border-radius:8px; border:none; cursor:pointer; background:linear-gradient(90deg,var(--accent),var(--accent-600)); color:#fff; font-weight:700; }
    .small-link { display:block; margin-top:10px; text-align:center; color:var(--text); opacity:0.85; }
  </style>
</head>
<body>

  <div class="auth-box">
    <div class="auth-title">Create your account</div>

    <?php if (!empty($errors)): ?>
      <div class="alert error">
        <ul style="margin:0;padding-left:18px;">
          <?php foreach ($errors as $e): ?>
            <li><?php echo htmlspecialchars($e); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert success" id="signup-success">
        Account created successfully. Redirecting to login...
      </div>

      <script>
        // redirect after 2 seconds to login.php
        setTimeout(function(){
          window.location.href = 'login.php';
        }, 2000);
      </script>

    <?php else: ?>
      <form method="post" novalidate>
        <div class="form-group" style="margin-bottom:12px;">
          <label for="user_name" style="display:block;margin-bottom:6px;font-weight:600">Username</label>
          <input id="user_name" name="user_name" type="text" value="<?php echo htmlspecialchars($_POST['user_name'] ?? ''); ?>" required />
        </div>

        <div class="form-group" style="margin-bottom:12px;">
          <label for="email" style="display:block;margin-bottom:6px;font-weight:600">Email</label>
          <input id="email" name="email" type="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required />
        </div>

        <div class="form-group" style="margin-bottom:12px;">
          <label for="phone" style="display:block;margin-bottom:6px;font-weight:600">Phone</label>
          <input id="phone" name="phone" type="text" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required />
        </div>

        <div class="form-group" style="margin-bottom:12px;">
          <label for="password" style="display:block;margin-bottom:6px;font-weight:600">Password</label>
          <input id="password" name="password" type="password" required />
        </div>

        <div class="form-group" style="margin-bottom:16px;">
          <label for="confirm_password" style="display:block;margin-bottom:6px;font-weight:600">Confirm Password</label>
          <input id="confirm_password" name="confirm_password" type="password" required />
        </div>

        <button type="submit" class="btn-full">Create Account</button>

        <div class="small-link">
          Already have an account? <a href="login.php" style="color:var(--accent)">Login</a>
        </div>
      </form>
    <?php endif; ?>

  </div>

</body>
</html>

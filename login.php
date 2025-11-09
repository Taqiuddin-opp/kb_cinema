<?php
session_start();
require_once "database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $message = "Please fill in both email and password.";
    } else {
        // Check user
        $stmt = $conn->prepare("SELECT user_id, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                // Correct login
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['role'] = $user['role'];

                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header("Location: admin.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            } else {
                $message = "Incorrect password.";
            }
        } else {
            $message = "No account found with this email.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>KB Cinema - Login</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<section class="section">
  <div class="container">
    <div class="booking-form" style="max-width:400px;margin:50px auto;padding:30px;">
      <h2 style="text-align:center;margin-bottom:20px;">Login</h2>

      <?php if($message): ?>
        <div style="margin-bottom:15px;color:#ff6666;text-align:center;font-weight:600;"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <form action="" method="POST">
        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" name="email" id="email" placeholder="Enter your email" required>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" name="password" id="password" placeholder="Enter your password" required>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn primary">Login</button>
        </div>
      </form>


      <p style="text-align:center;margin-top:15px;color:var(--text)">Don't have an account? <a href="signup.php" style="color:var(--accent)">Sign up</a></p>
     
     
      <p style="text-align:center;margin-top:15px;">
  <a href="index.php" class="btn primary">Back to Homepage</a>
</p>

   
   
    </div>
  </div>
</section>

</body>
</html>

<?php
session_start();
require "db_connect.php";

$error = "";
$message = "";
$resetLink = "";
$email = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));

    if ($email === '') {
        $error = "Please enter your email address.";
    } else {
        // Look for an account with this email
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($user) {
            // Make a random token that works for 30 minutes
            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 30 * 60);

            $save = mysqli_prepare($conn, "UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            mysqli_stmt_bind_param($save, "ssi", $token, $expires, $user['id']);
            mysqli_stmt_execute($save);

            // A real system would email this link to the user.
            // XAMPP has no mail server, so the link is shown on the page instead.
            $resetLink = "reset_password.php?token=" . $token;
        }

        // Same message whether or not the email exists
        $message = "If that email is registered, a password reset link has been created. It works for 30 minutes.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Faculty Notice Board - Forgot Password</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="auth">

<div class="box">
  <div class="auth-brand">
    <span class="logo">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M12 3C8.5 3 6 5.5 6 9v3.5L4.5 15h15L18 12.5V9c0-3.5-2.5-6-6-6z" stroke="#fff" stroke-width="1.7" stroke-linejoin="round"/>
        <path d="M9.5 18a2.5 2.5 0 0 0 5 0" stroke="#fff" stroke-width="1.7" stroke-linecap="round"/>
      </svg>
    </span>
    <span>Faculty Notice Board</span>
  </div>
  <h2>Forgot password?</h2>
  <p class="sub">Enter your email and we'll make a reset link for you.</p>

  <?php if ($error): ?>
    <div class="error"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <?php if ($message): ?>
    <div class="success">
      <p><?php echo htmlspecialchars($message); ?></p>
      <?php if ($resetLink): ?>
        <p class="hint">Demo mode (no email server): <a href="<?php echo $resetLink; ?>">Click here to reset your password</a></p>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <form method="POST" action="forgot_password.php">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>">

      <button type="submit">Create reset link</button>
    </form>
  <?php endif; ?>

  <p class="foot"><a href="login.php">Back to login</a></p>
</div>

</body>
</html>

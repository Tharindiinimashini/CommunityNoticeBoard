<?php
session_start();
require "db_connect.php";

$error = "";
$success = false;

// The token comes from the link (GET) or the hidden field in the form (POST)
$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$now = date('Y-m-d H:i:s');

// Find the user who owns this token, as long as it has not expired
$user = null;
if ($token !== '') {
    $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE reset_token = ? AND reset_expires >= ?");
    mysqli_stmt_bind_param($stmt, "ss", $token, $now);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

if ($user && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm'] ?? '');

    if ($password === '' || $confirm === '') {
        $error = "Please fill in both fields.";
    } elseif (strlen($password) < 6 || strlen($password) > 50) {
        $error = "Password must be between 6 and 50 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // Save the new hashed password and clear the token so it can't be used again
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $update = mysqli_prepare($conn, "UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
        mysqli_stmt_bind_param($update, "si", $hash, $user['id']);
        mysqli_stmt_execute($update);
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Faculty Notice Board - Reset Password</title>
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
  <h2>Reset password</h2>

  <?php if ($success): ?>

    <div class="success">
      <p>Your password has been changed.</p>
      <a href="login.php">Go to login</a>
    </div>

  <?php elseif (!$user): ?>

    <div class="error">This reset link is invalid or has expired.</div>
    <p class="foot"><a href="forgot_password.php">Request a new link</a></p>

  <?php else: ?>

    <p class="sub">Choose a new password (6 to 50 characters).</p>

    <?php if ($error): ?>
      <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="reset_password.php">
      <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

      <label for="password">New Password</label>
      <input type="password" id="password" name="password">

      <label for="confirm">Confirm New Password</label>
      <input type="password" id="confirm" name="confirm">

      <button type="submit">Change password</button>
    </form>

  <?php endif; ?>

  <p class="foot"><a href="login.php">Back to login</a></p>
</div>

</body>
</html>

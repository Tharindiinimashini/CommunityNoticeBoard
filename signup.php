<?php
session_start();
require "db_connect.php";

$error = "";
$success = false;
$username = "";
$email = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm'] ?? '');
    $role     = trim($_POST['role'] ?? '');

    if ($username === '' || $email === '' || $password === '' || $confirm === '' || $role === '') {
        $error = "Please fill in every field.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (!in_array($role, ['Academic Staff', 'Non-Academic Staff', 'Student'])) {
        // Admin cannot be chosen at sign up
        $error = "Please choose a valid role.";
    } elseif ($role !== 'Student' && substr($email, -6) !== '.ac.lk') {
        // Staff must use a university email (ends with .ac.lk)
        $error = "Staff must use a valid university email address (ending in .ac.lk).";
    } elseif (strlen($password) < 6 || strlen($password) > 50) {
        // Password length limit
        $error = "Password must be between 6 and 50 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // Check if the email (or username) is already taken
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? OR username = ?");
        mysqli_stmt_bind_param($stmt, "ss", $email, $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_fetch_assoc($result)) {
            $error = "That email or username is already registered.";
        } else {
            // Save a hashed password, never the plain text
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = mysqli_prepare($conn, "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($insert, "ssss", $username, $email, $hash, $role);

            // Only show success if the row actually saved
            if (mysqli_stmt_execute($insert)) {
                $success = true;
            } else {
                $error = "Could not save your account: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Faculty Notice Board - Sign Up</title>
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
  <h2>Create your account</h2>
  <p class="sub">Join the notice board in a few seconds.</p>

  <?php if ($success): ?>

    <div class="success">
      <p>Account created for <strong><?php echo htmlspecialchars($email); ?></strong>.</p>
      <a href="login.php">Go to login</a>
    </div>

  <?php else: ?>

    <?php if ($error): ?>
      <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="signup.php">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>">

      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>">

      <label for="role">I am</label>
      <select id="role" name="role">
        <option value="Academic Staff">Academic Staff</option>
        <option value="Non-Academic Staff">Non-Academic Staff</option>
        <option value="Student">Student</option>
      </select>
      <p class="hint">Staff must sign up with a university email address (ending in .ac.lk).</p>

      <label for="password">Password</label>
      <input type="password" id="password" name="password">
      <p class="hint">Password must be 6 to 50 characters.</p>

      <label for="confirm">Confirm Password</label>
      <input type="password" id="confirm" name="confirm">

      <button type="submit">Sign up</button>
    </form>

    <p class="foot">Already have an account? <a href="login.php">Log in</a></p>

  <?php endif; ?>
</div>

</body>
</html>

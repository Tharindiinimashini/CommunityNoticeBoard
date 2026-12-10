<?php
session_start();
require "db_connect.php";

$error = "";

// Handle logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = "Please enter both email and password.";
    } else {
        // Prepared statement, so the email can't be used to break the query
        $stmt = mysqli_prepare($conn, "SELECT username, password, role FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);

        // Compare the typed password with the stored hash
        if ($row && password_verify($password, $row['password'])) {
            $_SESSION['username'] = $row['username'];
            $_SESSION['email']    = $email;
            $_SESSION['role']     = $row['role'];

            if ($row['role'] === 'Admin') {
                header("Location: admin_dashboard.php");
            } elseif ($row['role'] === 'Academic Staff' || $row['role'] === 'Non-Academic Staff') {
                header("Location: staff_dashboard.php");
            } else {
                header("Location: view_notices.php");
            }
            exit;
        } else {
            $error = "Incorrect email or password.";
        }
    }
}

$loggedIn = isset($_SESSION['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Faculty Notice Board - Login</title>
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
  <h2>Welcome back</h2>
  <p class="sub">Log in to see the latest notices.</p>

  <?php if ($loggedIn): ?>

    <div class="welcome">
      <p>Welcome, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></p>
      <p>Role: <?php echo htmlspecialchars($_SESSION['role']); ?></p>
      <?php
        if ($_SESSION['role'] === 'Admin') {
            $dash = 'admin_dashboard.php';
        } elseif ($_SESSION['role'] === 'Academic Staff' || $_SESSION['role'] === 'Non-Academic Staff') {
            $dash = 'staff_dashboard.php';
        } else {
            $dash = 'view_notices.php';
        }
      ?>
      <a href="<?php echo $dash; ?>">Go to my dashboard</a><br>
      <a href="login.php?logout=1">Log out</a>
    </div>

  <?php else: ?>

    <?php if ($error): ?>
      <div class="error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <label for="email">Email</label>
      <input type="email" id="email" name="email">

      <label for="password">Password</label>
      <input type="password" id="password" name="password">

      <button type="submit">Log in</button>
    </form>

    <p class="foot"><a href="forgot_password.php">Forgot your password?</a></p>

    <p class="hint">
      Demo login: <strong>admin1@example.com</strong><br>
      (or academic1, nonacademic1, student1)<br>
      Password: <strong>pass123</strong>
    </p>
    <p class="foot">New here? <a href="signup.php">Create an account</a></p>

  <?php endif; ?>
</div>

</body>
</html>

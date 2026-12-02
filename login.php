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

        if ($row && $row['password'] === $password) {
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
<title>Faculty Notice Board - Login</title>
<style>
  body{
    font-family:'Segoe UI', Arial, sans-serif;
    background:#EFF5FB;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
    margin:0;
    color:#1B3A57;
  }
  .box{
    background:#fff;
    border:1px solid #AFC9E3;
    padding:30px;
    border-radius:18px;
    box-shadow:0 8px 30px rgba(23,59,87,0.15);
    width:300px;
  }
  h2{
    text-align:center;
    margin-top:0;
    color:#1B3A57;
  }
  label{
    display:block;
    margin-bottom:5px;
    font-size:14px;
    color:#4A6C8C;
  }
  input[type=email], input[type=password]{
    width:100%;
    padding:10px 12px;
    margin-bottom:15px;
    border:1px solid #AFC9E3;
    border-radius:10px;
    box-sizing:border-box;
    font-size:14px;
    color:#1B3A57;
  }
  button{
    width:100%;
    padding:11px;
    background:#5B8DBE;
    color:#fff;
    border:none;
    border-radius:10px;
    cursor:pointer;
    font-size:14px;
    font-weight:600;
  }
  button:hover{
    background:#4574A0;
  }
  .error{
    color:#C0522D;
    background:#FBEAE3;
    padding:10px;
    border-radius:10px;
    font-size:13px;
    margin-bottom:15px;
  }
  .welcome{
    text-align:center;
  }
  .welcome p{
    font-size:15px;
    color:#4A6C8C;
  }
  .welcome a{
    display:inline-block;
    margin-top:10px;
    color:#5B8DBE;
    text-decoration:none;
    font-weight:700;
  }
  .hint{
    font-size:12px;
    color:#8FA9C4;
    text-align:center;
    margin-top:10px;
  }
</style>
</head>
<body>

<div class="box">
  <h2>Login</h2>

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

    <p class="hint">
      Try: academic1@example.com /nonacademic1@example.com /student1@example.com /admin1@example.com<br>
      Password: pass123
    </p>
    <p class="hint"><a href="signup.php">Create an account</a></p>

  <?php endif; ?>
</div>

</body>
</html>

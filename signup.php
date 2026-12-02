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
            $insert = mysqli_prepare($conn, "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($insert, "ssss", $username, $email, $password, $role);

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
<title>Faculty Notice Board - Sign Up</title>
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
  input[type=text], input[type=email], input[type=password], select{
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
  .success{
    text-align:center;
  }
  .success p{
    font-size:15px;
    color:#4A6C8C;
  }
  .success a{
    display:inline-block;
    margin-top:10px;
    color:#5B8DBE;
    text-decoration:none;
    font-weight:700;
  }
  .foot{
    text-align:center;
    font-size:13px;
    margin-top:10px;
    color:#4A6C8C;
  }
  .foot a{
    color:#5B8DBE;
    text-decoration:none;
    font-weight:700;
  }
</style>
</head>
<body>

<div class="box">
  <h2>Sign Up</h2>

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
        <option value="Admin">Admin</option>
      </select>

      <label for="password">Password</label>
      <input type="password" id="password" name="password">

      <label for="confirm">Confirm Password</label>
      <input type="password" id="confirm" name="confirm">

      <button type="submit">Sign up</button>
    </form>

    <p class="foot">Already have an account? <a href="login.php">Log in</a></p>

  <?php endif; ?>
</div>

</body>
</html>

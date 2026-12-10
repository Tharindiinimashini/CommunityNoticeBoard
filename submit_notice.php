<?php
session_start();
require "db_connect.php";

// Only Academic / Non-Academic Staff can submit notices
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['Academic Staff', 'Non-Academic Staff'])) {
    header("Location: login.php");
    exit;
}

$success = false;
$error = "";

// Today's date, used as the earliest date the staff member can choose
$today = date('Y-m-d');

// Keep what the user typed so the form is not emptied after an error
$title = "";
$description = "";
$expiry = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category = trim($_POST['category']);
    $priority = trim($_POST['priority']);
    $expiry = $_POST['exp_date'];
    $today = date('Y-m-d');

    if ($title == '' || $description == '') {
        $error = "Title and description are required.";
    } elseif ($expiry == '') {
        $error = "Please choose an expiry date.";
    } elseif ($expiry < $today) {
        // The expiry date is in the past, so do not save the notice
        $error = "Expiry date cannot be in the past.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO notices (title, description, category, priority, status, submitted_by, exp_date) VALUES (?, ?, ?, ?, 'Pending', ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssss", $title, $description, $category, $priority, $_SESSION['username'], $expiry);
        mysqli_stmt_execute($stmt);
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Submit Notice - Faculty Notice Board</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php $active = 'submit'; include 'header.php'; ?>

<div class="container container-sm">

  <a class="back-link" href="staff_dashboard.php">&larr; Back to Dashboard</a>

  <div class="card">
    <?php if ($success): ?>
      <h2>Notice Submitted</h2>
      <div class="success-box">
        <p>Your notice has been sent to the admin for review. You'll see its status update on your dashboard.</p>
        <a href="submit_notice.php">Submit another</a>
        <a href="staff_dashboard.php">Back to Dashboard</a>
      </div>
    <?php else: ?>
      <h2>New Notice</h2>
      <?php if ($error != ''): ?>
        <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      <form method="POST" action="submit_notice.php">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" placeholder="Notice title" value="<?php echo htmlspecialchars($title); ?>" required>

        <label for="description">Description</label>
        <textarea id="description" name="description" placeholder="Notice description" required><?php echo htmlspecialchars($description); ?></textarea>

        <label for="exp_date">Expiry date</label>
        <input type="date" id="exp_date" name="exp_date" min="<?php echo $today; ?>" value="<?php echo $expiry; ?>" required>

        <div class="form-row">
          <div>
            <label for="category">Category</label>
            <select id="category" name="category">
              <option>Academic</option>
              <option>Examinations</option>
              <option>Events</option>
              <option>Workshops</option>
              <option>Student Activities</option>
              <option>Scholarships</option>
              <option>General</option>
              <option>Emergency</option>
            </select>
          </div>
          <div>
            <label for="priority">Priority</label>
            <select id="priority" name="priority">
              <option value="Normal">Normal priority</option>
              <option value="High">High priority</option>
            </select>
          </div>
        </div>

        <button type="submit">Submit for Review</button>
      </form>
    <?php endif; ?>
  </div>

</div>

</body>
</html>

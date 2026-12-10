<?php
session_start();
require "db_connect.php";

// Only logged-in Admins can see this page
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$today = date('Y-m-d');

// Number of notices waiting for review (shown as a badge on the Approvals card)
$pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM notices WHERE status='Pending'"))['c'];

// Archived = published notices whose expiry date has passed
$archivedCount = 0;
$r = mysqli_query($conn, "SELECT exp_date FROM notices WHERE status='Published'");
while ($row = mysqli_fetch_assoc($r)) {
    if ($row['exp_date'] != '' && $row['exp_date'] < $today) {
        $archivedCount++;
    }
}

$userCountRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users"));
$userCount = $userCountRow['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - Faculty Notice Board</title>
<link rel="stylesheet" href="style.css?v=3">
</head>
<body>

<?php $active = 'dashboard'; include 'header.php'; ?>

<div class="container">

  <div class="page-head">
    <h1>Admin Dashboard</h1>
    <p>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>. Here is what is happening on the notice board.</p>
  </div>

  <div class="nav-grid" style="grid-template-columns:repeat(3, 1fr);">
    <a class="nav-card" href="review_notices.php">
      <div class="icon-badge">✅</div>
      <h3>Notice Approval &amp; Publishing</h3>
      <p>Review pending submissions, approve or reject them, and publish approved notices to the board.</p>
      <?php if ($pending > 0): ?>
        <span class="badge"><?php echo $pending; ?> waiting</span>
      <?php endif; ?>
    </a>

    <a class="nav-card" href="view_notices.php">
      <div class="icon-badge">📋</div>
      <h3>Notice Board</h3>
      <p>See the notice board exactly as staff and students see it.</p>
    </a>

    <a class="nav-card" href="manage_users.php">
      <div class="icon-badge">👥</div>
      <h3>Manage Users</h3>
      <p>View all registered accounts and remove users when needed.</p>
      <span class="badge badge-info"><?php echo $userCount; ?> users</span>
    </a>

    <a class="nav-card" href="archive.php">
      <div class="icon-badge">🗄️</div>
      <h3>Archive</h3>
      <p>Expired notices are moved here automatically. Only admins can see them.</p>
      <span class="badge badge-info"><?php echo $archivedCount; ?> archived</span>
    </a>

    <a class="nav-card" href="acknowledgment_report.php">
      <div class="icon-badge">📊</div>
      <h3>Acknowledgment Report</h3>
      <p>See how many staff and students have acknowledged each published notice.</p>
    </a>

    <a class="nav-card" href="reports.php">
      <div class="icon-badge">📄</div>
      <h3>Reports</h3>
      <p>Generate filtered reports on notices, statuses and acknowledgments, and download them as a PDF.</p>
    </a>
  </div>

</div>
</body>
</html>

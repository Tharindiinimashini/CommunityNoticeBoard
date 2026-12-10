<?php
session_start();
require "db_connect.php";

// Any logged-in user can view notice details
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

// Only published notices can be viewed here
$stmt = mysqli_prepare($conn, "SELECT * FROM notices WHERE id = ? AND status = 'Published'");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$notice = mysqli_stmt_get_result($stmt)->fetch_assoc();

if (!$notice) {
    header("Location: view_notices.php");
    exit;
}

// Expired notices are in the archive, so nobody can open them here
$today = date('Y-m-d');
if ($notice['exp_date'] != '' && $notice['exp_date'] < $today) {
    if ($_SESSION['role'] === 'Admin') {
        header("Location: archive.php");
    } else {
        header("Location: view_notices.php");
    }
    exit;
}

// Handle "Acknowledge Read"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acknowledge'])) {
    $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO acknowledgments (notice_id, username, acknowledged_at) VALUES (?, ?, NOW())");
    mysqli_stmt_bind_param($stmt, "is", $id, $_SESSION['username']);
    mysqli_stmt_execute($stmt);
    header("Location: notice_details.php?id=$id");
    exit;
}

// Has the current user already acknowledged this notice?
$stmt = mysqli_prepare($conn, "SELECT id FROM acknowledgments WHERE notice_id = ? AND username = ?");
mysqli_stmt_bind_param($stmt, "is", $id, $_SESSION['username']);
mysqli_stmt_execute($stmt);
$acknowledged = mysqli_stmt_get_result($stmt)->fetch_assoc() !== null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($notice['title']); ?> - Notice Board</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php $active = 'board'; include 'header.php'; ?>

<div class="container container-sm">

  <a class="back-link" href="view_notices.php">&larr; Back to Notice Board</a>

  <div class="detail-card">
    <div class="card-top">
      <div class="icon-badge">
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M12 3C8.5 3 6 5.5 6 9v3.5L4.5 15h15L18 12.5V9c0-3.5-2.5-6-6-6z" stroke="#5B8DBE" stroke-width="1.6" stroke-linejoin="round"/>
          <path d="M9.5 18a2.5 2.5 0 0 0 5 0" stroke="#5B8DBE" stroke-width="1.6" stroke-linecap="round"/>
        </svg>
      </div>
      <?php if ($notice['priority'] === 'High'): ?>
        <span class="urgent-pill"><span class="dot"></span>Urgent</span>
      <?php endif; ?>
    </div>

    <h2><?php echo htmlspecialchars($notice['title']); ?></h2>
    <p class="desc"><?php echo nl2br(htmlspecialchars($notice['description'])); ?></p>

    <div class="meta-row">
      <span class="tag"><?php echo htmlspecialchars($notice['category']); ?></span>
      <span class="date">Published <?php echo htmlspecialchars($notice['pub_date']); ?>
        <?php if ($notice['exp_date']): ?>
          &middot; Expires <?php echo htmlspecialchars($notice['exp_date']); ?>
        <?php endif; ?>
      </span>
    </div>

    <div class="ack-row">
      <?php if ($acknowledged): ?>
        <span class="ack-done">&#10003; Acknowledged</span>
      <?php else: ?>
        <form method="POST" action="notice_details.php?id=<?php echo $id; ?>">
          <button type="submit" name="acknowledge" class="ack-btn">Acknowledge Read</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

</div>

</body>
</html>

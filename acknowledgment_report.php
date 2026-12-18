<?php
session_start();
require "db_connect.php";

// Only logged-in Admins can see this page
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$totalUsersRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users"));
$totalUsers = (int) $totalUsersRow['c'];

// Step 1: get every published notice (no JOIN needed)
$result = mysqli_query($conn, "SELECT id, title, category, pub_date FROM notices WHERE status = 'Published' ORDER BY pub_date DESC");
$notices = [];
while ($row = mysqli_fetch_assoc($result)) {
    $notices[] = $row;
}

// Step 2: get every acknowledgment and group the usernames by notice_id
$whoAcked = [];
$r2 = mysqli_query($conn, "SELECT notice_id, username, acknowledged_at FROM acknowledgments ORDER BY acknowledged_at ASC");
while ($row = mysqli_fetch_assoc($r2)) {
    $whoAcked[$row['notice_id']][] = $row['username'];
}

// Step 3: work out how many people acknowledged each notice
foreach ($notices as $i => $n) {
    $names = $whoAcked[$n['id']] ?? [];
    $notices[$i]['ack_count'] = count($names);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Acknowledgment Report - Faculty Notice Board</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php $active = 'ack'; include 'header.php'; ?>

<div class="container container-md">

  <div class="page-head">
    <h1>Acknowledgment Report</h1>
    <p><?php echo $totalUsers; ?> registered user(s) in total. Each notice shows how many of them have acknowledged it.</p>
  </div>


  <?php if (empty($notices)): ?>
    <div class="empty">No published notices yet.</div>
  <?php else: ?>
    <?php foreach ($notices as $n):
      $names = $whoAcked[$n['id']] ?? [];
    ?>
      <div class="card">
        <div class="card-head">
          <div>
            <h2><?php echo htmlspecialchars($n['title']); ?></h2>
            <div class="meta"><?php echo htmlspecialchars($n['category']); ?> &middot; Published <?php echo htmlspecialchars($n['pub_date']); ?></div>
          </div>
          <div class="ack-stat">
            <div class="count"><?php echo (int)$n['ack_count']; ?></div>
            <div class="of">of <?php echo $totalUsers; ?> users</div>
          </div>
        </div>
        <div class="ack-names">
          <?php if (empty($names)): ?>
            <span class="none">No one has acknowledged this notice yet.</span>
          <?php else: ?>
            Acknowledged by: <?php echo htmlspecialchars(implode(', ', $names)); ?>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

</div>
</body>
</html>

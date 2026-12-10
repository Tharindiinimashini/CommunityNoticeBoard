<?php
session_start();
require "db_connect.php";

// Only Academic / Non-Academic Staff can see this page
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['Academic Staff', 'Non-Academic Staff'])) {
    header("Location: login.php");
    exit;
}

// Fetch this staff member's own submitted notices
$stmt = mysqli_prepare($conn, "SELECT * FROM notices WHERE submitted_by = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt, "s", $_SESSION['username']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$myNotices = [];
while ($row = mysqli_fetch_assoc($result)) {
    $myNotices[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Dashboard - Faculty Notice Board</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php $active = 'dashboard'; include 'header.php'; ?>

<div class="container container-md">

  <div class="page-head">
    <h1>Staff Dashboard</h1>
    <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>. Submit notices and track their status.</p>
  </div>

  <div class="card">
    <div class="submit-cta">
      <p>Have an announcement for the notice board? Submit it for admin review.</p>
      <a class="btn" href="submit_notice.php">+ Submit Notice</a>
    </div>
  </div>

  <div class="card">
    <h2>My Submitted Notices</h2>
    <?php if (empty($myNotices)): ?>
      <p class="empty">You haven't submitted any notices yet.</p>
    <?php else: ?>
      <div class="table-wrap"><table>
        <tr><th>Title</th><th>Category</th><th>Status</th></tr>
        <?php foreach ($myNotices as $n): ?>
        <tr>
          <td><?php echo htmlspecialchars($n['title']); ?></td>
          <td><?php echo htmlspecialchars($n['category']); ?></td>
          <?php
            // A published notice whose expiry date has passed is shown as "Expired"
            $isExpired = false;
            if ($n['status'] == 'Published' && $n['exp_date'] != '' && $n['exp_date'] < date('Y-m-d')) {
                $isExpired = true;
            }
          ?>
          <td>
            <?php if ($isExpired): ?>
              <span class="status-pill status-Expired">Expired</span>
            <?php else: ?>
              <span class="status-pill status-<?php echo htmlspecialchars($n['status']); ?>"><?php echo htmlspecialchars($n['status']); ?></span>
              <?php if ($n['status'] === 'Rejected' && !empty($n['rejection_reason'])): ?>
                <div class="reject-reason">Reason: <?php echo htmlspecialchars($n['rejection_reason']); ?></div>
              <?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </table></div>
    <?php endif; ?>
  </div>

</div>

</body>
</html>

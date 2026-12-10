<?php
session_start();
require "db_connect.php";

// Only logged-in Admins can see this page
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

// Today's date, used to check expiry dates
$today = date('Y-m-d');

// This message is shown at the top of the page if something is wrong
$error = "";

// Handle add notice form (admin can still add notices directly)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_notice'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category = trim($_POST['category']);
    $priority = trim($_POST['priority']);
    $expiry = $_POST['exp_date'];

    if ($title == '' || $description == '') {
        $error = "Title and description are required.";
    } elseif ($expiry == '') {
        $error = "Please choose an expiry date.";
    } elseif ($expiry < $today) {
        // The expiry date is in the past, so do not save the notice
        $error = "Expiry date cannot be in the past.";
    } else {
        // Notices added by the admin are published straight away
        $stmt = mysqli_prepare($conn, "INSERT INTO notices (title, description, category, priority, status, submitted_by, pub_date, exp_date) VALUES (?, ?, ?, ?, 'Published', ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssssss", $title, $description, $category, $priority, $_SESSION['username'], $today, $expiry);
        mysqli_stmt_execute($stmt);
        header("Location: review_notices.php");
        exit;
    }
}

// Handle publish (the admin chooses the expiry date)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publish_notice'])) {
    $id = (int) $_POST['id'];
    $expiry = $_POST['exp_date'];

    if ($expiry == '') {
        $error = "Please choose an expiry date before publishing.";
    } elseif ($expiry < $today) {
        // The expiry date is in the past, so do not publish
        $error = "Expiry date cannot be in the past. The notice was not published.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE notices SET status='Published', pub_date=?, exp_date=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "ssi", $today, $expiry, $id);
        mysqli_stmt_execute($stmt);
        header("Location: review_notices.php");
        exit;
    }
}

// Handle reject (the admin must give a reason, which staff can see)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_notice'])) {
    $id = (int) $_POST['id'];
    $reason = trim($_POST['reason']);

    if ($reason == '') {
        $error = "Please give a reason for rejecting the notice.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE notices SET status='Rejected', rejection_reason=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "si", $reason, $id);
        mysqli_stmt_execute($stmt);
        header("Location: review_notices.php");
        exit;
    }
}

// Handle approve / delete actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $action = $_GET['action'];

    if ($action === 'approve') {
        mysqli_query($conn, "UPDATE notices SET status='Approved' WHERE id=$id");
    } elseif ($action === 'delete') {
        mysqli_query($conn, "DELETE FROM notices WHERE id=$id");
    }
    header("Location: review_notices.php");
    exit;
}

// Counts for the stat strip
$counts = [];
foreach (['Pending', 'Approved', 'Rejected'] as $s) {
    $r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM notices WHERE status='$s'");
    $counts[$s] = mysqli_fetch_assoc($r)['c'];
}

// Fetch notices grouped by status
function getNotices($conn, $status) {
    $result = mysqli_query($conn, "SELECT * FROM notices WHERE status='$status' ORDER BY id DESC");
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}
$pending = getNotices($conn, 'Pending');
$approved = getNotices($conn, 'Approved');
$rejected = getNotices($conn, 'Rejected');

// Only show published notices that have not expired (expired ones are in the archive)
$allPublished = getNotices($conn, 'Published');
$published = [];
foreach ($allPublished as $n) {
    if ($n['exp_date'] == '' || $n['exp_date'] >= $today) {
        $published[] = $n;
    }
}
$counts['Published'] = count($published);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notice Approval &amp; Publishing - Faculty Notice Board</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php $active = 'review'; include 'header.php'; ?>

<div class="container">

  <div class="page-head">
    <h1>Notice Approval &amp; Publishing</h1>
    <p>Review submissions, approve or reject them, and publish notices to the board.</p>
  </div>

  <div class="stats">
    <div class="stat-box s-pending"><div class="num"><?php echo $counts['Pending']; ?></div><div class="label">Pending</div></div>
    <div class="stat-box s-approved"><div class="num"><?php echo $counts['Approved']; ?></div><div class="label">Approved</div></div>
    <div class="stat-box s-published"><div class="num"><?php echo $counts['Published']; ?></div><div class="label">Published</div></div>
    <div class="stat-box s-rejected"><div class="num"><?php echo $counts['Rejected']; ?></div><div class="label">Rejected</div></div>
  </div>

  <?php if ($error != ''): ?>
    <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <div class="card">
    <h2>Add a Notice</h2>
    <p class="hint" style="margin:0 0 16px 0;">Notices added here are published straight away.</p>
    <form method="POST" action="review_notices.php">
      <input type="text" name="title" placeholder="Notice title" required>
      <textarea name="description" placeholder="Notice description" required></textarea>
      <div class="form-row">
        <div>
          <select name="category">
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
          <select name="priority">
            <option value="Normal">Normal priority</option>
            <option value="High">High priority</option>
          </select>
        </div>
      </div>
      <label for="exp_date">Expiry date</label>
      <input type="date" id="exp_date" name="exp_date" min="<?php echo $today; ?>" required>
      <button type="submit" name="add_notice">Publish Notice</button>
    </form>
  </div>

  <div class="card">
    <h2>Pending Submissions</h2>
    <?php if (empty($pending)): ?>
      <p class="empty">No notices waiting for review.</p>
    <?php else: ?>
      <div class="table-wrap"><table>
        <tr><th>Title</th><th>Category</th><th>Submitted By</th><th>Actions</th></tr>
        <?php foreach ($pending as $n): ?>
        <tr>
          <td><?php echo htmlspecialchars($n['title']); ?><br>
              <span class="tag"><?php echo htmlspecialchars($n['priority']); ?></span></td>
          <td><?php echo htmlspecialchars($n['category']); ?></td>
          <td><?php echo htmlspecialchars($n['submitted_by']); ?></td>
          <td>
            <a class="btn btn-sm" href="review_notices.php?action=approve&id=<?php echo $n['id']; ?>">Approve</a>
            <form class="reject-form" method="POST" action="review_notices.php">
              <input type="hidden" name="id" value="<?php echo $n['id']; ?>">
              <input type="text" name="reason" placeholder="Reason for rejecting" maxlength="255" required>
              <button type="submit" name="reject_notice" class="btn-sm btn-reject">Reject</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </table></div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Approved — Awaiting Publication</h2>
    <?php if (empty($approved)): ?>
      <p class="empty">Nothing is ready to publish right now.</p>
    <?php else: ?>
      <div class="table-wrap"><table>
        <tr><th>Title</th><th>Category</th><th>Expiry date &amp; Publish</th></tr>
        <?php foreach ($approved as $n): ?>
        <?php
          // Start with the expiry date the staff member chose.
          // If it is already in the past, leave the box empty so the admin picks a new one.
          $defaultExpiry = $n['exp_date'];
          if ($defaultExpiry < $today) {
              $defaultExpiry = '';
          }
        ?>
        <tr>
          <td><?php echo htmlspecialchars($n['title']); ?></td>
          <td><?php echo htmlspecialchars($n['category']); ?></td>
          <td>
            <form class="publish-form" method="POST" action="review_notices.php">
              <input type="hidden" name="id" value="<?php echo $n['id']; ?>">
              <input type="date" name="exp_date" min="<?php echo $today; ?>" value="<?php echo $defaultExpiry; ?>" required>
              <button type="submit" name="publish_notice">Publish Now</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </table></div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Published Notices</h2>
    <?php if (empty($published)): ?>
      <p class="empty">No notices published yet.</p>
    <?php else: ?>
      <div class="table-wrap"><table>
        <tr><th>Title</th><th>Category</th><th>Published</th><th>Expires</th><th>Actions</th></tr>
        <?php foreach ($published as $n): ?>
        <tr>
          <td><?php echo htmlspecialchars($n['title']); ?></td>
          <td><?php echo htmlspecialchars($n['category']); ?></td>
          <td><?php echo htmlspecialchars($n['pub_date']); ?></td>
          <td><?php echo htmlspecialchars($n['exp_date']); ?></td>
          <td class="actions">
            <a class="btn btn-sm btn-outline-danger" href="review_notices.php?action=delete&id=<?php echo $n['id']; ?>" onclick="return confirm('Delete this notice?');">Delete</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </table></div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Rejected Notices</h2>
    <?php if (empty($rejected)): ?>
      <p class="empty">No rejected notices.</p>
    <?php else: ?>
      <div class="table-wrap"><table>
        <tr><th>Title</th><th>Category</th><th>Submitted By</th><th>Reason</th><th>Actions</th></tr>
        <?php foreach ($rejected as $n): ?>
        <tr>
          <td><?php echo htmlspecialchars($n['title']); ?></td>
          <td><?php echo htmlspecialchars($n['category']); ?></td>
          <td><?php echo htmlspecialchars($n['submitted_by']); ?></td>
          <td><?php echo htmlspecialchars($n['rejection_reason'] ?? '—'); ?></td>
          <td class="actions">
            <a class="btn btn-sm btn-outline-danger" href="review_notices.php?action=delete&id=<?php echo $n['id']; ?>" onclick="return confirm('Delete this notice?');">Delete</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </table></div>
    <?php endif; ?>
  </div>

</div>
</body>
</html>

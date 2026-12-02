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
        $stmt = mysqli_prepare($conn, "INSERT INTO notices (title, description, category, priority, status, submitted_by, exp_date) VALUES (?, ?, ?, ?, 'Pending', ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssss", $title, $description, $category, $priority, $_SESSION['username'], $expiry);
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

// Handle approve / reject / delete actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $action = $_GET['action'];

    if ($action === 'approve') {
        mysqli_query($conn, "UPDATE notices SET status='Approved' WHERE id=$id");
    } elseif ($action === 'reject') {
        mysqli_query($conn, "UPDATE notices SET status='Rejected' WHERE id=$id");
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
<title>Notice Approval &amp; Publishing - Faculty Notice Board</title>
<style>
  :root{
    --bg:#EFF5FB;
    --card:#FFFFFF;
    --ink:#1B3A57;
    --ink-soft:#4A6C8C;
    --ink-faint:#8FA9C4;
    --accent:#5B8DBE;
    --accent-hover:#4574A0;
    --accent-light:#E1ECF7;
    --urgent:#C0522D;
    --urgent-light:#FBEAE3;
    --border:#AFC9E3;
  }
  *{ box-sizing:border-box; }
  body{ font-family:'Segoe UI', Arial, sans-serif; background:var(--bg); margin:0; color:var(--ink); }
  header{
    background:var(--card);
    padding:16px 28px;
    display:flex;
    justify-content:space-between;
    align-items:center;
  }
  header h1{ font-size:18px; margin:0; color:var(--ink); font-weight:700; }
  header span{ font-size:13px; color:var(--ink-soft); }
  header a{ color:var(--accent); text-decoration:none; font-size:13px; margin-left:16px; font-weight:600; }
  header a:hover{ text-decoration:underline; }

  .container{ max-width:960px; margin:0 auto; padding:32px 24px 60px 24px; }

  .stats{ display:flex; gap:14px; margin-bottom:28px; flex-wrap:wrap; }
  .stat-box{
    flex:1;
    min-width:120px;
    background:var(--card);
    border:1px solid var(--border);
    border-radius:16px;
    padding:16px;
    text-align:center;
    box-shadow:0 4px 18px rgba(23,59,87,0.06);
  }
  .stat-box .num{ font-size:24px; font-weight:700; color:var(--ink); }
  .stat-box .label{ font-size:12px; color:var(--ink-faint); margin-top:4px; }

  .card{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:18px;
    padding:22px;
    margin-bottom:24px;
    box-shadow:0 4px 18px rgba(23,59,87,0.07);
  }
  .card h2{ font-size:16px; margin-top:0; color:var(--ink); font-weight:700; }

  input[type=text], input[type=date], select, textarea{
    width:100%;
    padding:11px 14px;
    margin-bottom:12px;
    border:1px solid var(--border);
    border-radius:10px;
    box-sizing:border-box;
    font-size:14px;
    font-family:inherit;
    color:var(--ink);
    background:var(--card);
  }
  textarea{ min-height:70px; resize:vertical; }
  label{ display:block; font-size:13px; color:var(--ink-soft); margin-bottom:6px; }
  .error-box{ background:var(--urgent-light); color:var(--urgent); padding:12px 16px; border-radius:10px; font-size:13.5px; font-weight:600; margin-bottom:24px; }
  .publish-form input[type=date]{ width:auto; margin:0 8px 0 0; padding:8px 10px; font-size:13px; }
  .form-row{ display:flex; gap:12px; }
  .form-row > div{ flex:1; }

  button, .btn{
    background:var(--accent);
    color:#fff;
    border:none;
    padding:10px 18px;
    border-radius:10px;
    cursor:pointer;
    font-size:13px;
    font-weight:600;
    text-decoration:none;
    display:inline-block;
  }
  button:hover, .btn:hover{ background:var(--accent-hover); }
  .btn-reject{ background:var(--urgent); }
  .btn-reject:hover{ background:#a24425; }
  .btn-secondary{ background:var(--ink-faint); }
  .btn-secondary:hover{ background:var(--ink-soft); }

  table{ width:100%; border-collapse:collapse; font-size:13px; }
  th, td{ text-align:left; padding:12px 8px; vertical-align:top; }
  th{ color:var(--ink-faint); font-size:12px; font-weight:600; }
  .tag{ display:inline-block; background:var(--accent-light); color:var(--accent); padding:3px 10px; border-radius:12px; font-size:11px; font-weight:600; margin-right:4px; }
  .actions a{ margin-right:6px; }
  .empty{ color:var(--ink-faint); font-size:13px; padding:10px 0; }
</style>
</head>
<body>

<header>
  <h1>Faculty Notice Board — Notice Approval &amp; Publishing</h1>
  <div>
    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
    <a href="admin_dashboard.php">Dashboard</a>
    <a href="manage_users.php">Manage Users</a>
    <a href="archive.php">Archive</a>
    <a href="acknowledgment_report.php">Acknowledgment Report</a>
    <a href="login.php?logout=1">Log out</a>
  </div>
</header>

<div class="container">

  <div class="stats">
    <div class="stat-box"><div class="num"><?php echo $counts['Pending']; ?></div><div class="label">Pending</div></div>
    <div class="stat-box"><div class="num"><?php echo $counts['Approved']; ?></div><div class="label">Approved</div></div>
    <div class="stat-box"><div class="num"><?php echo $counts['Published']; ?></div><div class="label">Published</div></div>
    <div class="stat-box"><div class="num"><?php echo $counts['Rejected']; ?></div><div class="label">Rejected</div></div>
  </div>

  <?php if ($error != ''): ?>
    <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <div class="card">
    <h2>Add a Notice</h2>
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
      <button type="submit" name="add_notice">Add Notice</button>
    </form>
  </div>

  <div class="card">
    <h2>Pending Submissions</h2>
    <?php if (empty($pending)): ?>
      <p class="empty">No notices waiting for review.</p>
    <?php else: ?>
      <table>
        <tr><th>Title</th><th>Category</th><th>Submitted By</th><th>Actions</th></tr>
        <?php foreach ($pending as $n): ?>
        <tr>
          <td><?php echo htmlspecialchars($n['title']); ?><br>
              <span class="tag"><?php echo htmlspecialchars($n['priority']); ?></span></td>
          <td><?php echo htmlspecialchars($n['category']); ?></td>
          <td><?php echo htmlspecialchars($n['submitted_by']); ?></td>
          <td class="actions">
            <a class="btn" href="review_notices.php?action=approve&id=<?php echo $n['id']; ?>">Approve</a>
            <a class="btn btn-reject" href="review_notices.php?action=reject&id=<?php echo $n['id']; ?>">Reject</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Approved — Awaiting Publication</h2>
    <?php if (empty($approved)): ?>
      <p class="empty">Nothing is ready to publish right now.</p>
    <?php else: ?>
      <table>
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
      </table>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Published Notices</h2>
    <?php if (empty($published)): ?>
      <p class="empty">No notices published yet.</p>
    <?php else: ?>
      <table>
        <tr><th>Title</th><th>Category</th><th>Published</th><th>Expires</th><th>Actions</th></tr>
        <?php foreach ($published as $n): ?>
        <tr>
          <td><?php echo htmlspecialchars($n['title']); ?></td>
          <td><?php echo htmlspecialchars($n['category']); ?></td>
          <td><?php echo htmlspecialchars($n['pub_date']); ?></td>
          <td><?php echo htmlspecialchars($n['exp_date']); ?></td>
          <td class="actions">
            <a class="btn btn-secondary" href="review_notices.php?action=delete&id=<?php echo $n['id']; ?>" onclick="return confirm('Delete this notice?');">Delete</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Rejected Notices</h2>
    <?php if (empty($rejected)): ?>
      <p class="empty">No rejected notices.</p>
    <?php else: ?>
      <table>
        <tr><th>Title</th><th>Category</th><th>Submitted By</th><th>Actions</th></tr>
        <?php foreach ($rejected as $n): ?>
        <tr>
          <td><?php echo htmlspecialchars($n['title']); ?></td>
          <td><?php echo htmlspecialchars($n['category']); ?></td>
          <td><?php echo htmlspecialchars($n['submitted_by']); ?></td>
          <td class="actions">
            <a class="btn btn-secondary" href="review_notices.php?action=delete&id=<?php echo $n['id']; ?>" onclick="return confirm('Delete this notice?');">Delete</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>

</div>
</body>
</html>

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
$counts = ['Pending' => 0, 'Approved' => 0, 'Published' => 0, 'Rejected' => 0];
while ($row = mysqli_fetch_assoc($result)) {
    $myNotices[] = $row;
    if (isset($counts[$row['status']])) {
        $counts[$row['status']]++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Staff Dashboard - Faculty Notice Board</title>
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

  header{ background:var(--card); padding:16px 28px; display:flex; justify-content:space-between; align-items:center; }
  header h1{ font-size:18px; margin:0; color:var(--ink); font-weight:700; }
  header span{ font-size:13px; color:var(--ink-soft); }
  header a{ color:var(--accent); text-decoration:none; font-size:13px; margin-left:16px; font-weight:600; }
  header a:hover{ text-decoration:underline; }

  .container{ max-width:900px; margin:0 auto; padding:32px 24px 60px 24px; }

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
  .card h2{ font-size:16px; margin:0 0 14px 0; color:var(--ink); font-weight:700; }

  .submit-cta{
    display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;
  }
  .submit-cta p{ margin:0; font-size:13.5px; color:var(--ink-soft); }
  .btn{
    background:var(--accent); color:#fff; border:none;
    padding:10px 20px; border-radius:10px; cursor:pointer;
    font-size:13px; font-weight:600; text-decoration:none; display:inline-block;
  }
  .btn:hover{ background:var(--accent-hover); }

  table{ width:100%; border-collapse:collapse; font-size:13px; }
  th, td{ text-align:left; padding:12px 8px; vertical-align:top; }
  th{ color:var(--ink-faint); font-size:12px; font-weight:600; }
  .status-pill{ display:inline-block; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:600; }
  .status-Pending{ background:#FDF3DC; color:#9A7B1E; }
  .status-Approved{ background:var(--accent-light); color:var(--accent); }
  .status-Published{ background:#E7F5EC; color:#2F7A52; }
  .status-Rejected{ background:var(--urgent-light); color:var(--urgent); }
  .empty{ color:var(--ink-faint); font-size:13px; padding:10px 0; }
</style>
</head>
<body>

<header>
  <h1>Faculty Notice Board — Staff Dashboard</h1>
  <div>
    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</span>
    <a href="view_notices.php">Notice Board</a>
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

  <div class="card">
    <div class="submit-cta">
      <p>Have an announcement for the notice board? Submit it for admin review.</p>
      <a class="btn" href="submit_notice.php">+ Submit Notice</a>
    </div>
  </div>

  <div class="card">
    <h2>My Submitted Notices</h2>
    <?php if (empty($myNotices)): ?>
      <p class="empty"></p>
    <?php else: ?>
      <table>
        <tr><th>Title</th><th>Category</th><th>Status</th></tr>
        <?php foreach ($myNotices as $n): ?>
        <tr>
          <td><?php echo htmlspecialchars($n['title']); ?></td>
          <td><?php echo htmlspecialchars($n['category']); ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>

</div>

</body>
</html>

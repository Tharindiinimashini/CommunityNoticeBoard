<?php
session_start();
require "db_connect.php";

// Only logged-in Admins can see this page
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

// Counts for the stat strip
$today = date('Y-m-d');
$counts = [];
foreach (['Pending', 'Approved', 'Rejected'] as $s) {
    $r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM notices WHERE status='$s'");
    $counts[$s] = mysqli_fetch_assoc($r)['c'];
}

// Published notices are split into active ones and expired (archived) ones
$counts['Published'] = 0;
$archivedCount = 0;
$r = mysqli_query($conn, "SELECT exp_date FROM notices WHERE status='Published'");
while ($row = mysqli_fetch_assoc($r)) {
    if ($row['exp_date'] != '' && $row['exp_date'] < $today) {
        $archivedCount++;
    } else {
        $counts['Published']++;
    }
}

$userCountRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users"));
$userCount = $userCountRow['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard - Faculty Notice Board</title>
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

  .nav-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill, minmax(240px, 1fr));
    gap:20px;
  }
  .nav-card{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:18px;
    padding:22px;
    box-shadow:0 4px 18px rgba(23,59,87,0.07);
    text-decoration:none;
    color:var(--ink);
    display:flex;
    flex-direction:column;
    gap:10px;
    transition:transform .18s ease, box-shadow .18s ease;
  }
  .nav-card:hover{
    transform:translateY(-3px);
    box-shadow:0 10px 26px rgba(23,59,87,0.12);
  }
  .nav-card .icon-badge{
    width:40px; height:40px;
    background:var(--accent-light);
    border-radius:12px;
    display:flex; align-items:center; justify-content:center;
    font-size:19px;
  }
  .nav-card h3{ margin:0; font-size:15.5px; font-weight:700; color:var(--ink); }
  .nav-card p{ margin:0; font-size:12.5px; color:var(--ink-soft); line-height:1.5; }
  .nav-card .badge{
    align-self:flex-start;
    background:var(--urgent-light); color:var(--urgent);
    font-size:11px; font-weight:700;
    padding:3px 10px; border-radius:20px;
  }
</style>
</head>
<body>

<header>
  <h1>Faculty Notice Board — Admin Dashboard</h1>
  <div>
    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
    <a href="login.php?logout=1">Log out</a>
  </div>
</header>

<div class="container">

  

  <div class="nav-grid">
    <a class="nav-card" href="review_notices.php">
      
      <h3>Notice Approval &amp; Publishing</h3>
      <p>Review pending submissions, approve or reject them, and publish approved notices to the board.</p>
      
    </a>

    <a class="nav-card" href="manage_users.php">
      
      <h3>Manage Users</h3>
      <p>View all registered accounts and remove users when needed.</p>
   
    </a>

    <a class="nav-card" href="archive.php">
      
      <h3>Archive</h3>
      <p>Expired notices are moved here automatically. Only admins can see them.</p>
      
    </a>

    <a class="nav-card" href="acknowledgment_report.php">
      
      <h3>Acknowledgment Report</h3>
      <p>See how many staff and students have acknowledged each published notice.</p>
    </a>
  </div>

</div>
</body>
</html>

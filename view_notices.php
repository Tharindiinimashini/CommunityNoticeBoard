<?php
session_start();
require "db_connect.php";

// Any logged-in user can view notices
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$today = date('Y-m-d');

// Step 1: get every published notice that hasn't expired yet
$stmt = mysqli_prepare($conn, "SELECT * FROM notices WHERE status='Published' AND (exp_date IS NULL OR exp_date >= ?) ORDER BY pub_date DESC");
mysqli_stmt_bind_param($stmt, "s", $today);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$allNotices = [];
while ($row = mysqli_fetch_assoc($result)) {
    $allNotices[] = $row;
}

// Step 2: keep only the notices that match the search box and category filter
// (doing this in plain PHP is easier to follow than building the SQL query dynamically)
$notices = [];
foreach ($allNotices as $n) {
    $matchesSearch = ($search === '')
        || stripos($n['title'], $search) !== false
        || stripos($n['description'], $search) !== false;

    $matchesCategory = ($category === '') || ($n['category'] === $category);

    if ($matchesSearch && $matchesCategory) {
        $notices[] = $n;
    }
}

// Step 3: show High priority notices first, then everything else
$highPriority = [];
$normalPriority = [];
foreach ($notices as $n) {
    if ($n['priority'] === 'High') {
        $highPriority[] = $n;
    } else {
        $normalPriority[] = $n;
    }
}
$notices = array_merge($highPriority, $normalPriority);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notice Board</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php $active = 'board'; include 'header.php'; ?>

<div class="container">

  <div class="page-head">
    <h1>Notice Board</h1>
    <p>The latest announcements for staff and students.</p>
  </div>

  <form class="toolbar" method="GET" action="view_notices.php">
    <input type="text" name="q" placeholder="Search notices..." value="<?php echo htmlspecialchars($search); ?>">
    <select name="category">
      <option value="">All categories</option>
      <?php
      $categories = ['Academic','Examinations','Events','Workshops','Student Activities','Scholarships','General','Emergency'];
      foreach ($categories as $c) {
          $selected = ($category === $c) ? 'selected' : '';
          echo "<option value=\"$c\" $selected>$c</option>";
      }
      ?>
    </select>
    <button type="submit">Search</button>
  </form>

  <p class="result-count"><?php echo count($notices); ?> notice(s) found</p>

  <?php if (empty($notices)): ?>
    <div class="empty">No notices match your search.</div>
  <?php else: ?>
    <div class="board">
      <?php foreach ($notices as $n):
        $summary = mb_strlen($n['description']) > 100 ? mb_substr($n['description'], 0, 100) . '…' : $n['description'];
      ?>
        <div class="notice-card<?php echo $n['priority'] === 'High' ? ' is-urgent' : ''; ?>">
          <div class="card-top">
            <div class="icon-badge">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 3C8.5 3 6 5.5 6 9v3.5L4.5 15h15L18 12.5V9c0-3.5-2.5-6-6-6z" stroke="#5B8DBE" stroke-width="1.6" stroke-linejoin="round"/>
                <path d="M9.5 18a2.5 2.5 0 0 0 5 0" stroke="#5B8DBE" stroke-width="1.6" stroke-linecap="round"/>
              </svg>
            </div>
            <?php if ($n['priority'] === 'High'): ?>
              <span class="urgent-pill"><span class="dot"></span>Urgent</span>
            <?php endif; ?>
          </div>

          <h3><?php echo htmlspecialchars($n['title']); ?></h3>
          <p class="summary"><?php echo htmlspecialchars($summary); ?></p>

          <div class="card-foot">
            <div class="card-meta">
              <span class="tag"><?php echo htmlspecialchars($n['category']); ?></span>
              <span class="date"><?php echo htmlspecialchars($n['pub_date']); ?></span>
            </div>
            <a class="arrow-btn" title="View full notice" href="notice_details.php?id=<?php echo (int)$n['id']; ?>">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M5 12h14M13 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

</body>
</html>

<?php
session_start();
require "db_connect.php";

// Only logged-in Admins can see this page
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$today = date('Y-m-d');
$categories = ['Academic','Examinations','Events','Workshops','Student Activities','Scholarships','General','Emergency'];
$statuses   = ['Pending','Approved','Published','Expired','Rejected'];

// Filters chosen in the form
$from      = trim($_GET['from'] ?? '');
$to        = trim($_GET['to'] ?? '');
$category  = trim($_GET['category'] ?? '');
$status    = trim($_GET['status'] ?? '');
$priority  = trim($_GET['priority'] ?? '');
$submitter = trim($_GET['submitter'] ?? '');

$hasFilters = ($from !== '' || $to !== '' || $category !== '' || $status !== '' || $priority !== '' || $submitter !== '');

// Go through every notice and keep only the ones that match the filters
// (doing this in plain PHP is easier to follow than building a dynamic SQL query)
$result = mysqli_query($conn, "SELECT * FROM notices ORDER BY id DESC");
$rows = [];
while ($n = mysqli_fetch_assoc($result)) {

    // A published notice whose expiry date has passed is shown as "Expired"
    $n['display_status'] = $n['status'];
    if ($n['status'] === 'Published' && $n['exp_date'] != '' && $n['exp_date'] < $today) {
        $n['display_status'] = 'Expired';
    }

    // Skip the notice if it does not match a filter
    if ($from != '' && ($n['pub_date'] == '' || $n['pub_date'] < $from)) continue;
    if ($to != '' && ($n['pub_date'] == '' || $n['pub_date'] > $to)) continue;
    if ($category != '' && $n['category'] != $category) continue;
    if ($status != '' && $n['display_status'] != $status) continue;
    if ($priority != '' && $n['priority'] != $priority) continue;
    if ($submitter != '' && stripos($n['submitted_by'], $submitter) === false) continue;

    $rows[] = $n;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports - Faculty Notice Board</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php $active = 'reports'; include 'header.php'; ?>

<div class="container">

  <div class="page-head">
    <h1>Reports</h1>
    <p>Generate filtered reports on notices, then download them as a PDF.</p>
  </div>

  <div class="print-title">
    <h1>Faculty Notice Board — Notice Report</h1>
    <p>Generated <?php echo $today; ?><?php if ($hasFilters) echo ' (filtered)'; ?></p>
  </div>

  <div class="card filters-card">
    <h2>Generate a Report</h2>
    <form method="GET" action="reports.php">
      <div class="filters">
        <div>
          <label for="from">Published from</label>
          <input type="date" id="from" name="from" value="<?php echo htmlspecialchars($from); ?>">
        </div>
        <div>
          <label for="to">Published to</label>
          <input type="date" id="to" name="to" value="<?php echo htmlspecialchars($to); ?>">
        </div>
        <div>
          <label for="category">Category</label>
          <select id="category" name="category">
            <option value="">All</option>
            <?php foreach ($categories as $c): ?>
              <option <?php echo $category === $c ? 'selected' : ''; ?>><?php echo htmlspecialchars($c); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="status">Status</label>
          <select id="status" name="status">
            <option value="">All</option>
            <?php foreach ($statuses as $s): ?>
              <option <?php echo $status === $s ? 'selected' : ''; ?>><?php echo htmlspecialchars($s); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="priority">Priority</label>
          <select id="priority" name="priority">
            <option value="">All</option>
            <option <?php echo $priority === 'Normal' ? 'selected' : ''; ?>>Normal</option>
            <option <?php echo $priority === 'High' ? 'selected' : ''; ?>>High</option>
          </select>
        </div>
        <div>
          <label for="submitter">Submitted by</label>
          <input type="text" id="submitter" name="submitter" placeholder="Username" value="<?php echo htmlspecialchars($submitter); ?>">
        </div>
      </div>
      <div class="actions row">
        <button type="submit">Generate Report</button>
        <a class="btn btn-secondary" href="reports.php">Reset</a>
        <button type="button" class="btn-secondary" onclick="window.print()">Download PDF</button>
      </div>
      <p class="hint">The date range applies to the published date, so notices that were never published are left out when a date is chosen.</p>
    </form>
  </div>

  <div class="card">
    <h2>Notice Details</h2>
    <?php if (empty($rows)): ?>
      <p class="empty">No notices match these filters.</p>
    <?php else: ?>
      <div class="table-wrap"><table>
        <tr>
          <th>Title</th><th>Category</th><th>Priority</th><th>Status</th>
          <th>Submitted By</th><th>Published</th><th>Expires</th>
        </tr>
        <?php foreach ($rows as $n): ?>
        <tr>
          <td><?php echo htmlspecialchars($n['title']); ?></td>
          <td><span class="tag"><?php echo htmlspecialchars($n['category']); ?></span></td>
          <td><?php echo htmlspecialchars($n['priority']); ?></td>
          <td><span class="status-pill status-<?php echo htmlspecialchars($n['display_status']); ?>"><?php echo htmlspecialchars($n['display_status']); ?></span></td>
          <td><?php echo htmlspecialchars($n['submitted_by']); ?></td>
          <td><?php echo htmlspecialchars($n['pub_date'] ?? '—'); ?></td>
          <td><?php echo htmlspecialchars($n['exp_date'] ?? '—'); ?></td>
        </tr>
        <?php endforeach; ?>
      </table></div>
    <?php endif; ?>
  </div>

</div>
</body>
</html>

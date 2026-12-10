<?php
// Shared top bar: brand, role-based navigation and the user menu.
// Each page sets $active before including this file, e.g.  $active = 'reports';
$navRole = $_SESSION['role'] ?? '';
$navUser = $_SESSION['username'] ?? '';
$active  = $active ?? '';

if ($navRole === 'Admin') {
    $home  = 'admin_dashboard.php';
    $links = [
        'dashboard' => ['admin_dashboard.php',        'Dashboard'],
        'review'    => ['review_notices.php',         'Approvals'],
        'board'     => ['view_notices.php',           'Notice Board'],
        'users'     => ['manage_users.php',           'Users'],
        'archive'   => ['archive.php',                'Archive'],
        'ack'       => ['acknowledgment_report.php',  'Acknowledgments'],
        'reports'   => ['reports.php',                'Reports'],
    ];
} elseif ($navRole === 'Academic Staff' || $navRole === 'Non-Academic Staff') {
    $home  = 'staff_dashboard.php';
    $links = [
        'dashboard' => ['staff_dashboard.php', 'Dashboard'],
        'board'     => ['view_notices.php',    'Notice Board'],
        'submit'    => ['submit_notice.php',   'Submit Notice'],
    ];
} else {
    $home  = 'view_notices.php';
    $links = [
        'board' => ['view_notices.php', 'Notice Board'],
    ];
}
?>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?php echo $home; ?>">
      <span class="logo">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M12 3C8.5 3 6 5.5 6 9v3.5L4.5 15h15L18 12.5V9c0-3.5-2.5-6-6-6z" stroke="#fff" stroke-width="1.7" stroke-linejoin="round"/>
          <path d="M9.5 18a2.5 2.5 0 0 0 5 0" stroke="#fff" stroke-width="1.7" stroke-linecap="round"/>
        </svg>
      </span>
      <span>Faculty Notice Board</span>
    </a>

    <nav class="nav">
      <?php foreach ($links as $key => $l): ?>
        <a href="<?php echo $l[0]; ?>"<?php echo $key === $active ? ' class="active"' : ''; ?>><?php echo $l[1]; ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="user">
      <span class="avatar"><?php echo htmlspecialchars(strtoupper(substr($navUser, 0, 1))); ?></span>
      <span class="user-name"><?php echo htmlspecialchars($navUser); ?><small><?php echo htmlspecialchars($navRole); ?></small></span>
      <a class="logout" href="login.php?logout=1">Log out</a>
    </div>
  </div>
</header>

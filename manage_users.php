<?php
session_start();
require "db_connect.php";

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

// Handle delete user
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    mysqli_query($conn, "DELETE FROM users WHERE id=$id");
    header("Location: manage_users.php");
    exit;
}

$result = mysqli_query($conn, "SELECT * FROM users ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Users - Faculty Notice Board</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php $active = 'users'; include 'header.php'; ?>

<div class="container container-md">

  <div class="page-head">
    <h1>Manage Users</h1>
    <p>View all registered accounts and remove users when needed.</p>
  </div>
  <div class="card">
    <h2>Registered Users</h2>
    <div class="table-wrap"><table>
      <tr><th>Username</th><th>Email</th><th>Role</th><th>Actions</th></tr>
      <?php while ($u = mysqli_fetch_assoc($result)): ?>
      <tr>
        <td><span class="avatar"><?php echo htmlspecialchars(strtoupper(substr($u['username'], 0, 1))); ?></span><?php echo htmlspecialchars($u['username']); ?></td>
        <td><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
        <td><span class="tag"><?php echo htmlspecialchars($u['role']); ?></span></td>
        <td>
          <?php if ($u['username'] !== $_SESSION['username']): ?>
            <a class="btn btn-sm btn-outline-danger" href="manage_users.php?delete=<?php echo $u['id']; ?>" onclick="return confirm('Delete this user?');">Delete</a>
          <?php else: ?>
            <span class="muted">You</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
    </table></div>
  </div>
</div>

</body>
</html>
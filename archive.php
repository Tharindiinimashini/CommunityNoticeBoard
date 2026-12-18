<?php
session_start();
require "db_connect.php";

// Admins only
if (($_SESSION['role'] ?? '') !== 'Admin') {
    header("Location: login.php");
    exit;
}

// Delete a notice
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    mysqli_query($conn, "DELETE FROM notices WHERE id=$id");
    header("Location: archive.php");
    exit;
}

// Get expired notices
$today = date('Y-m-d');
$result = mysqli_query($conn, "SELECT * FROM notices
    WHERE status='Published' AND LENGTH(exp_date) > 0 AND exp_date < '$today'
    ORDER BY exp_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Archive - Faculty Notice Board</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<?php $active = 'archive'; include 'header.php'; ?>

<div class="container container-md">

  <div class="page-head">
    <h1>Archive</h1>
    <p>Expired notices appear here. Staff and students cannot see them.</p>
  </div>

  <?php if (mysqli_num_rows($result) == 0): ?>
    <div class="empty">No archived notices yet.</div>
  <?php endif; ?>

  <?php while ($n = mysqli_fetch_assoc($result)): ?>
    <div class="card">
      <div class="card-head">
        <div>
          <h2><?= htmlspecialchars($n['title']) ?></h2>
          <div class="meta">
            <span class="tag"><?= htmlspecialchars($n['category']) ?></span>
            <span class="tag expired">Expired <?= htmlspecialchars($n['exp_date']) ?></span>
            Published <?= htmlspecialchars($n['pub_date']) ?>
            &middot; By <?= htmlspecialchars($n['submitted_by']) ?>
          </div>
        </div>
        <a class="btn btn-sm btn-outline-danger" href="archive.php?delete=<?= $n['id'] ?>" onclick="return confirm('Delete this notice permanently?');">Delete</a>
      </div>
      <p class="desc"><?= nl2br(htmlspecialchars($n['description'])) ?></p>
    </div>
  <?php endwhile; ?>

</div>
</body>
</html>
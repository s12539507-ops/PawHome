<?php
// header.php - الجزء العلوي المشترك (شريط التنقل). كل صفحة تحدد $page قبل ما تناديه
$page = $page ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PawHome - <?= e($title ?? 'Pet Adoption') ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<nav class="navbar">
    <a class="logo" href="browse.php">🐾 PawHome</a>
    <div class="links">
        <a href="browse.php" class="<?= $page == 'browse' ? 'active' : '' ?>">Browse Pets</a>

        <?php if (is_admin()): ?>
            <a href="admin.php" class="<?= $page == 'admin' ? 'active' : '' ?>">Admin Dashboard</a>
        <?php elseif (is_logged_in()): ?>
            <a href="applications.php" class="<?= $page == 'apps' ? 'active' : '' ?>">My Applications</a>
        <?php endif; ?>

        <?php if (is_logged_in()): ?>
            <a href="logout.php">Logout (<?= e($_SESSION['user']['name']) ?>)</a>
        <?php else: ?>
            <a href="index.php" class="<?= $page == 'login' ? 'active' : '' ?>">Login</a>
        <?php endif; ?>
    </div>
</nav>
<main class="container">

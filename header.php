<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Dental Clinic') ?></title>
    <link rel="stylesheet" href="master.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
</head>
<body>
<div class="container active" id="container">
    <header class="header">
        <a href="index.php" class="logo">MSA Dental Clinic</a>
        <nav class="navbar">
            <a href="index.php">Home</a>
            <a href="book.php">Book Appointment</a>
            <a href="check.php">Check Status</a>
            <?php if (!empty($_SESSION['admin_id'])): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Admin</a>
            <?php endif; ?>
        </nav>
        <?php if (empty($noToggle)): ?>
        <div class="toggle-icon">
            <i class='bx bxs-moon bxs-sun'></i>
        </div>
        <?php endif; ?>
    </header>
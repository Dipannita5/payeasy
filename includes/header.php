<?php
/**
 * PayEasy - Shared header / navigation
 * Expects config/database.php and includes/functions.php already loaded.
 */
// header.php - Shared page header and navigation.

$isLoggedIn = !empty($_SESSION['user_id']);
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? e($pageTitle) . ' | PayEasy' : 'PayEasy — Simple Digital Payments' ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="demo-banner">
  ⚠️ Demo project — simulated money only. Not a real bank or payment service.
</div>

<header class="site-header">
  <div class="container nav-wrap">
    <a href="index.php" class="brand">
      <span class="brand-mark">P</span>
      <span class="brand-name">Pay<strong>Easy</strong></span>
    </a>

    <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
      <span></span><span></span><span></span>
    </button>

    <nav class="site-nav" id="siteNav">
      <?php if ($isLoggedIn): ?>
        <a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
        <a href="transactions.php" class="<?= $currentPage === 'transactions.php' ? 'active' : '' ?>">History</a>
        <a href="profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">Profile</a>
        <a href="logout.php" class="btn btn-outline">Logout</a>
      <?php else: ?>
        <a href="index.php#features">Services</a>
        <a href="index.php#about">About</a>
        <a href="index.php#contact">Contact</a>
        <a href="login.php" class="btn btn-outline">Login</a>
        <a href="register.php" class="btn btn-primary">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main>
<?php
$flashes = function_exists('get_flashes') ? get_flashes() : [];
if (!empty($flashes)):
?>
  <div class="container">
    <?php foreach ($flashes as $flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

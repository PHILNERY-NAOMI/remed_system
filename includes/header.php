<?php
/**
 * includes/header.php
 * Shared top bar + header, used by every page so the whole site
 * (landing page, registration, login, dashboard...) stays visually
 * consistent. Include after opening <body>.
 */
?>
<!-- ================= TOP BAR ================= -->
<div class="topbar">
  <div class="container">
    <div class="topbar-left">
      <span><i class="fas fa-envelope"></i> info@remed.com</span>
      <span><i class="fas fa-phone"></i> (+237) 683 520 123</span>
    </div>
    <div class="topbar-social">
      <a href="#"><i class="fab fa-facebook-f"></i></a>
      <a href="#"><i class="fab fa-twitter"></i></a>
      <a href="#"><i class="fab fa-google"></i></a>
      <a href="#"><i class="fab fa-youtube"></i></a>
      <a href="#"><i class="fab fa-skype"></i></a>
    </div>
  </div>
</div>

<!-- ================= HEADER ================= -->
<header class="site-header">
  <div class="container">
    <a href="index.php" class="logo">
      <span class="logo-mark"><i class="fas fa-mortar-pestle"></i></span>
      <span>Remed<small>PHARMACY &amp; WELLNESS</small></span>
    </a>

    <nav class="main-nav">
      <a href="index.php" class="<?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">Home <i class="fas fa-chevron-down"></i></a>
      <a href="#">Services <i class="fas fa-chevron-down"></i></a>
      <a href="#">Resources <i class="fas fa-chevron-down"></i></a>
      <a href="#">Health Blogs<i class="fas fa-chevron-down"></i></a>
      <a href="#">Shop <i class="fas fa-chevron-down"></i></a>
    </nav>

    <div class="header-actions">
      <button class="icon-btn"><i class="far fa-heart"></i></button>
      <button class="icon-btn"><i class="fas fa-search"></i></button>
      <a href="register.php" class="btn-appointment">Sign Up</a>
    </div>
  </div>
</header>

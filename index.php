<?php
/**
 * index.php
 * Moving Medicine — Pharmacy landing page
 * Data is pulled from includes/data.php (stand-in for a DB layer).
 */
require __DIR__ . '/includes/data.php';
require __DIR__ . '/config/db.php';

$categories = get_categories();
$products   = get_products();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Remed—Your pharmacy, optimized</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<!-- ================= HERO ================= -->
<section class="hero">
  <!-- <div class="hero-decor">
    <svg class="decor-blister-top-right" viewBox="0 0 200 140" xmlns="http://www.w3.org/2000/svg">
      <rect x="0" y="0" width="200" height="140" rx="18" fill="#dfe6ea"/>
      <g fill="#c3ccd2">
        <circle cx="35" cy="35" r="16"/><circle cx="80" cy="35" r="16"/><circle cx="125" cy="35" r="16"/><circle cx="170" cy="35" r="16"/>
        <circle cx="35" cy="80" r="16"/><circle cx="80" cy="80" r="16"/><circle cx="125" cy="80" r="16"/><circle cx="170" cy="80" r="16"/>
        <circle cx="35" cy="115" r="12"/><circle cx="80" cy="115" r="12"/><circle cx="125" cy="115" r="12"/><circle cx="170" cy="115" r="12"/>
      </g>
      <g fill="#eef2f4">
        <ellipse cx="35" cy="35" rx="7" ry="9"/><ellipse cx="80" cy="35" rx="7" ry="9"/><ellipse cx="125" cy="35" rx="7" ry="9"/><ellipse cx="170" cy="35" rx="7" ry="9"/>
        <ellipse cx="35" cy="80" rx="7" ry="9"/><ellipse cx="80" cy="80" rx="7" ry="9"/><ellipse cx="125" cy="80" rx="7" ry="9"/><ellipse cx="170" cy="80" rx="7" ry="9"/>
      </g>
    </svg>

    <svg class="decor-blister-left" viewBox="0 0 140 100" xmlns="http://www.w3.org/2000/svg">
      <rect x="0" y="0" width="140" height="100" rx="14" fill="#e7f5fa" opacity="0.9"/>
      <g fill="#bfe3ee">
        <circle cx="28" cy="28" r="12"/><circle cx="70" cy="28" r="12"/><circle cx="112" cy="28" r="12"/>
        <circle cx="28" cy="65" r="12"/><circle cx="70" cy="65" r="12"/><circle cx="112" cy="65" r="12"/>
      </g>
    </svg>

    <svg class="decor-bottle-right" viewBox="0 0 220 200" xmlns="http://www.w3.org/2000/svg">
      <rect x="70" y="30" width="50" height="90" rx="8" fill="#5b3a29"/>
      <rect x="80" y="10" width="30" height="24" rx="4" fill="#3d2417"/>
      <ellipse cx="150" cy="150" rx="55" ry="18" fill="#ffffff" opacity=".5"/>
      <circle cx="170" cy="120" r="10" fill="#f4a259"/>
      <circle cx="188" cy="135" r="9" fill="#f4a259"/>
      <circle cx="160" cy="140" r="9" fill="#f4a259"/>
      <g fill="#ffffff" opacity=".6">
        <circle cx="40" cy="150" r="26"/>
      </g>
      <rect x="120" y="60" width="70" height="55" rx="27" fill="#2fb6e0" opacity=".85" transform="rotate(20 150 90)"/>
    </svg>
  </div> -->

  <button class="hero-arrow left" aria-label="Previous slide"><i class="fas fa-chevron-left"></i></button>

  <div class="container">
    <div class="hero-content">
      <h1>Get started, type in your medication</h1>

      <form class="hero-search" id="drugSearchForm" action="#" method="get">
        <select name="category">
          <option>All category</option>
          <?php foreach ($categories as $cat): ?>
            <option><?= htmlspecialchars($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <input type="text" name="q" placeholder="Enter drug name..">
        <button type="submit" aria-label="Search"><i class="fas fa-search"></i></button>
      </form><div id="drugResults" class="drug-results"></div> <br>

      <div class="hero-ctas">
        <a href="#" class="btn-dark">Check More</a>
        <a href="#" class="btn-light">Find Medicine</a>
      </div>
    </div>
  </div>

  <button class="hero-arrow right" aria-label="Next slide"><i class="fas fa-chevron-right"></i></button>

  <div class="hero-dots">
    <span class="active"></span>
    <span></span>
    <span></span>
  </div>
</section>

<!-- ================= FEATURE STRIP ================= -->
<section class="feature-strip">
  <div class="container">
    <div class="feature-item">
      <div class="feature-icon f1"><i class="fas fa-pills"></i></div>
      <div>
        <h4>Medicine</h4>
        <p>Find medicines quickly and easily, connected to trusted pharmacies</p>
      </div>
    </div>
    <div class="feature-item">
      <div class="feature-icon f2"><i class="fas fa-heartbeat"></i></div>
      <div>
        <h4>Wellness</h4>
        <p>Supporting healthier everyday living, small steps, better health</p>
      </div>
    </div>
    <div class="feature-item">
      <div class="feature-icon f3"><i class="fas fa-layer-group"></i></div>
      <div>
        <h4>Diagnostic</h4>
        <p>Access essential health information. Helping you make informed decisions</p>
      </div>
    </div>
    <div class="feature-item">
      <div class="feature-icon f4"><i class="fas fa-cog"></i></div>
      <div>
        <h4>Health Corner</h4>
        <p>Tips, insights, and health updates. Your guide to bette well being</p>
      </div>
    </div>
  </div>
</section> <br><br>

<!-- ================= PROMO CARDS ================= -->
<section class="promo-cards">
  <div class="container">
    <div class="promo-card blue">
      <!-- <span class="promo-tag">GET ALL YOUR</span> -->
      <h4>Enter drug name in search bar</h4>
      <span class="promo-shop"><span class="dot"><i class="fas fa-arrow-right"></i></span>view availability</span>
      <svg class="promo-illustration" viewBox="0 0 100 100"><rect x="20" y="15" width="45" height="70" rx="6" fill="#8fb7c9"/><rect x="30" y="5" width="25" height="16" rx="3" fill="#5f8a9c"/></svg>
    </div>
    <div class="promo-card pink">
      <!-- <span class="promo-tag">UP TO 25% OFF</span> -->
      <h4>Fill credentials and place order</h4>
      <span class="promo-shop"><span class="dot"><i class="fas fa-arrow-right"></i></span>choose payment</span>
      <svg class="promo-illustration" viewBox="0 0 100 100"><rect x="15" y="30" width="30" height="55" rx="15" fill="#e69fb5"/><rect x="50" y="20" width="25" height="65" rx="12" fill="#f2c2d1"/></svg>
    </div>
    <div class="promo-card green">
      <!-- <span class="promo-tag">UP TO 20% OFF</span> -->
      <h4>Upload necessary prescribtion</h4>
      <span class="promo-shop"><span class="dot"><i class="fas fa-arrow-right"></i></span>for sensitive cases</span>
      <svg class="promo-illustration" viewBox="0 0 100 100"><rect x="20" y="20" width="35" height="60" rx="6" fill="#9bc9a0"/><rect x="55" y="35" width="28" height="45" rx="6" fill="#c7e3c9"/></svg>
    </div>
    <div class="promo-card yellow">
      <!-- <span class="promo-tag">UP TO 50% OFF</span> -->
      <h4>Meet and get couselling from experts</h4>
      <span class="promo-shop"><span class="dot"><i class="fas fa-arrow-right"></i></span>expert help</span>
      <svg class="promo-illustration" viewBox="0 0 100 100"><ellipse cx="35" cy="60" rx="22" ry="26" fill="#e8d67a"/><ellipse cx="65" cy="55" rx="18" ry="22" fill="#f0e39e"/></svg>
    </div>
  </div>
</section>

<!-- ================= CATEGORIES ================= -->
<section class="categories-section">
  <div class="container">
    <div class="section-heading">
      <span class="eyebrow">Our Categories</span>
      <h2>Search by Categories</h2>
    </div>

    <div class="categories-row">
      <button class="cat-arrow left" aria-label="Scroll left"><i class="fas fa-chevron-left"></i></button>

      <div class="categories-track">
        <?php foreach ($categories as $cat): ?>
          <a href="#" class="category-item">
            <div class="category-circle"><i class="fas <?= htmlspecialchars($cat['icon']) ?>"></i></div>
            <span><?= htmlspecialchars($cat['name']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>

      <button class="cat-arrow right" aria-label="Scroll right"><i class="fas fa-chevron-right"></i></button>
    </div>
  </div>
</section>

<!-- ================= PRODUCTS ================= -->
<section class="products-section">
  <div class="container">
    <div class="section-heading">
      <span class="eyebrow">Our Daily Products</span>
      <h2>+500 Pharmacy products daily!</h2>
    </div>

    <div class="products-grid">
      <?php foreach ($products as $product): ?>
        <div class="product-card">
          <?php if ($product['badge']): ?>
            <span class="product-badge"><?= htmlspecialchars($product['badge']) ?></span>
          <?php endif; ?>

          <div class="product-image">
            <i class="fas <?= htmlspecialchars($product['icon']) ?>" style="font-size:70px;color:#c7d6dd;"></i>
          </div>

          <div class="product-cat"><?= htmlspecialchars($product['category']) ?></div>
          <h5><?= htmlspecialchars($product['name']) ?></h5>

          <div class="product-rating">
            <?= render_stars($product['rating']) ?>
          </div>

          <div class="product-price <?= $product['old_price'] ? '' : 'plain' ?>">
            $<?= number_format($product['price'], 2) ?>
            <?php if ($product['old_price']): ?>
              <span class="old">$<?= number_format($product['old_price'], 2) ?></span>
            <?php endif; ?>
          </div>

          <button class="btn-cart" data-product-id="<?= $product['id'] ?>">
            <span class="cart-dot"><i class="fas fa-shopping-cart"></i></span> ADD TO CART
          </button>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= FOOTER ================= -->
<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="js/script.js"></script>
<div class="modal-overlay" id="orderModal"><div class="modal-box"><button onclick="document.getElementById('orderModal').style.display='none'">X</button><h3>Order Drug</h3><form id="orderForm"><input type="hidden" name="pharmacy_id" id="oPharmacy"><input type="hidden" name="drug_name" id="oDrug"><input name="customer_name" placeholder="Your name" required><input name="customer_location" placeholder="Your location" required><input name="phone_number" placeholder="Phone number" required><textarea name="prescription_text" id="rxText" placeholder="Prescription (if required)"></textarea><select name="payment_method"><option>Mobile Money</option><option>Payment on Delivery</option></select><button>Order</button></form></div></div><script src="js/drug_search.js"></script></body>
</html>

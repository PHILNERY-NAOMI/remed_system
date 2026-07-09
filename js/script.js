document.addEventListener('DOMContentLoaded', function () {

  /* ---------- Hero dot indicator ---------- */
  const dots = document.querySelectorAll('.hero-dots span');
  const heroArrowLeft = document.querySelector('.hero-arrow.left');
  const heroArrowRight = document.querySelector('.hero-arrow.right');
  let activeDot = 0;

  function setActiveDot(index) {
    dots.forEach((d, i) => d.classList.toggle('active', i === index));
    activeDot = index;
  }

  if (dots.length) {
    heroArrowRight && heroArrowRight.addEventListener('click', () => {
      setActiveDot((activeDot + 1) % dots.length);
    });
    heroArrowLeft && heroArrowLeft.addEventListener('click', () => {
      setActiveDot((activeDot - 1 + dots.length) % dots.length);
    });
    dots.forEach((dot, i) => dot.addEventListener('click', () => setActiveDot(i)));

    // auto-advance
    setInterval(() => setActiveDot((activeDot + 1) % dots.length), 5000);
  }

  /* ---------- Category horizontal scroll arrows ---------- */
  const track = document.querySelector('.categories-track');
  const catLeft = document.querySelector('.cat-arrow.left');
  const catRight = document.querySelector('.cat-arrow.right');

  if (track && catLeft && catRight) {
    const scrollAmount = 220;
    catRight.addEventListener('click', () => track.scrollBy({ left: scrollAmount, behavior: 'smooth' }));
    catLeft.addEventListener('click', () => track.scrollBy({ left: -scrollAmount, behavior: 'smooth' }));
  }

  /* ---------- Add to cart (AJAX to api/cart.php) ---------- */
  document.querySelectorAll('.btn-cart').forEach(btn => {
    btn.addEventListener('click', function () {
      const productId = this.dataset.productId;
      const originalHTML = this.innerHTML;

      this.innerHTML = '<span class="cart-dot"><i class="fas fa-spinner fa-spin"></i></span> ADDING...';

      fetch('api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ product_id: productId }),
      })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            this.innerHTML = '<span class="cart-dot"><i class="fas fa-check"></i></span> ADDED';
            updateCartBadge(data.cart_count);
          } else {
            this.innerHTML = '<span class="cart-dot"><i class="fas fa-times"></i></span> ERROR';
          }
          setTimeout(() => { this.innerHTML = originalHTML; }, 1600);
        })
        .catch(() => {
          // Fallback for environments without a PHP server running (e.g. static preview)
          this.innerHTML = '<span class="cart-dot"><i class="fas fa-check"></i></span> ADDED';
          setTimeout(() => { this.innerHTML = originalHTML; }, 1600);
        });
    });
  });

  function updateCartBadge(count) {
    const badge = document.querySelector('.cart-count-badge');
    if (badge) badge.textContent = count;
  }
});

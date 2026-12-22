<?php
// index.php - Home page of PayEasy. 
require_once __DIR__ . '/includes/functions.php';
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container">
    <div>
      <h1>Send, Pay &amp; Recharge<br><span>Instantly with PayEasy</span></h1>
      <p>A simple, secure digital wallet demo — send money to friends, cash out through agents, recharge mobile balance, and pay bills, all from one dashboard.</p>
      <div class="hero-actions">
        <a href="register.php" class="btn btn-primary">Create Free Account</a>
        <a href="login.php" class="btn btn-outline" style="border-color:#fff;color:#fff;">Login</a>
      </div>
    </div>
    <div class="hero-art">
      <div class="phone-mock">
        <div class="balance-label">Available Balance</div>
        <div class="balance-amount">৳ 5,000.00</div>
        <div class="quick-grid">
          <div>Send<br>Money</div>
          <div>Cash<br>Out</div>
          <div>Mobile<br>Recharge</div>
          <div>Payment</div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section" id="features">
  <div class="container">
    <div class="section-head">
      <h2>Everything you need, in one wallet</h2>
      <p>PayEasy brings together the essentials of mobile financial services in a clean, simple interface.</p>
    </div>
    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon">💸</div>
        <h3>Send Money</h3>
        <p>Transfer funds instantly to any PayEasy user using their mobile number.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">🏧</div>
        <h3>Cash Out</h3>
        <p>Withdraw funds through a verified agent with a transparent service charge.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">📱</div>
        <h3>Mobile Recharge</h3>
        <p>Top up prepaid balance for any operator in a few taps.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">🧾</div>
        <h3>Payments</h3>
        <p>Pay merchants and bills securely with full transaction records.</p>
      </div>
    </div>
  </div>
</section>

<section class="section" id="about" style="background:#fff;">
  <div class="container about-grid">
    <div>
      <h2 style="font-size:1.9rem;color:var(--dark);">Built for learning, designed like the real thing</h2>
      <p style="color:var(--text-muted);line-height:1.7;">
        PayEasy is an educational demo of a mobile financial service. It showcases secure
        authentication, atomic balance transfers, and a responsive dashboard — all built
        with plain HTML, CSS, JavaScript, PHP and MySQL so the full stack is easy to study.
      </p>
      <div class="stat-row">
        <div><strong>100%</strong><span>Simulated transactions</span></div>
        <div><strong>256-bit</strong><span>Password hashing</span></div>
        <div><strong>24/7</strong><span>Demo availability</span></div>
      </div>
    </div>
    <div class="hero-art" style="background:var(--pink-light);border:none;">
      <div class="phone-mock">
        <div class="balance-label">Recent Activity</div>
        <div style="margin-top:12px;font-size:0.85rem;">
          <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px dashed #eee;">
            <span>Sent to 017XXXXXXXX</span><strong style="color:var(--danger);">-৳500</strong>
          </div>
          <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px dashed #eee;">
            <span>Mobile Recharge</span><strong style="color:var(--danger);">-৳100</strong>
          </div>
          <div style="display:flex;justify-content:space-between;padding:10px 0;">
            <span>Received from 019XXXXXXXX</span><strong style="color:var(--success);">+৳1,200</strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

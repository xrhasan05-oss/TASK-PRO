<aside class="sidebar" id="sidebar">
  <a class="brand" href="/user/dashboard.php"><span class="brand-mark">TA</span><span>TASK AD MAISON</span></a>
  <nav>
    <a href="/user/dashboard.php">Dashboard</a>
    <a href="/user/tasks.php">Tasks</a>
    <a href="/user/ads.php">Watch Ads</a>
    <a href="/user/bonus.php">Daily Bonus</a>
    <a href="/user/referrals.php">Refer & Earn</a>
    <a href="/user/withdraw.php">Withdraw</a>
    <a href="/user/transactions.php">Transactions</a>
    <a href="/user/profile.php">Profile</a>
    <a href="/support.php">Help & Support</a>
  </nav>
</aside>
<div class="page-shell">
  <header class="topbar">
    <button class="icon-button" id="menuToggle" aria-label="Menu">☰</button>
    <strong><?= e($pageTitle ?? 'Dashboard') ?></strong>
    <div class="top-actions"><button class="theme-toggle" aria-label="Theme">◐</button><a href="/logout.php">Logout</a></div>
  </header>
  <main class="content">

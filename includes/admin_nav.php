<aside class="sidebar" id="sidebar">
  <a class="brand" href="/admin/dashboard.php"><span class="brand-mark">A</span><span>Admin Panel</span></a>
  <nav>
    <a href="/admin/dashboard.php">Dashboard</a>
    <a href="/admin/users.php">Users</a>
    <a href="/admin/tasks.php">Tasks</a>
    <a href="/admin/ads.php">Ads</a>
    <a href="/admin/redeem.php">Redeem Stock</a>
    <a href="/admin/withdrawals.php">Transactions</a>
    <a href="/admin/settings.php">Settings</a>
    <a href="/admin/announcements.php">Announcements</a>
    <a href="/admin/referrals.php">Referrals</a>
  </nav>
</aside>
<div class="page-shell">
  <header class="topbar"><button class="icon-button" id="menuToggle">☰</button><strong><?= e($pageTitle ?? 'Admin') ?></strong><div class="top-actions"><button class="theme-toggle">◐</button><a href="/admin/logout.php">Logout</a></div></header>
  <main class="content">

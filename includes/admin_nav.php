<?php $activePath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH); ?>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="/admin/dashboard.php"><span class="brand-mark">A</span><span>Admin Panel</span></a>
  <nav>
    <a href="/admin/dashboard.php" <?= $activePath === '/admin/dashboard.php' ? 'aria-current="page"' : '' ?>>Dashboard</a>
    <a href="/admin/apk.php" <?= $activePath === '/admin/apk.php' ? 'aria-current="page"' : '' ?>>APK Manager</a>
    <a href="/admin/users.php" <?= $activePath === '/admin/users.php' ? 'aria-current="page"' : '' ?>>Users</a>
    <a href="/admin/deposits.php" <?= $activePath === '/admin/deposits.php' ? 'aria-current="page"' : '' ?>>Deposits</a>
    <a href="/admin/activation.php" <?= $activePath === '/admin/activation.php' ? 'aria-current="page"' : '' ?>>Activation & Deposits</a>
    <a href="/admin/tasks.php" <?= $activePath === '/admin/tasks.php' ? 'aria-current="page"' : '' ?>>Tasks</a>
    <a href="/admin/ads.php" <?= $activePath === '/admin/ads.php' ? 'aria-current="page"' : '' ?>>Ads</a>
    <a href="/admin/redeem.php" <?= $activePath === '/admin/redeem.php' ? 'aria-current="page"' : '' ?>>Redeem Stock</a>
    <a href="/admin/withdrawal_methods.php" <?= $activePath === '/admin/withdrawal_methods.php' ? 'aria-current="page"' : '' ?>>Withdrawal Methods</a>
    <a href="/admin/boost.php" <?= $activePath === '/admin/boost.php' ? 'aria-current="page"' : '' ?>>Boost Packages</a>
    <a href="/admin/support.php" <?= $activePath === '/admin/support.php' ? 'aria-current="page"' : '' ?>>Support</a>
    <a href="/admin/withdrawals.php" <?= $activePath === '/admin/withdrawals.php' ? 'aria-current="page"' : '' ?>>Transactions</a>
    <a href="/admin/settings.php" <?= $activePath === '/admin/settings.php' ? 'aria-current="page"' : '' ?>>Settings</a>
    <a href="/admin/announcements.php" <?= $activePath === '/admin/announcements.php' ? 'aria-current="page"' : '' ?>>Announcements</a>
    <a href="/admin/referrals.php" <?= $activePath === '/admin/referrals.php' ? 'aria-current="page"' : '' ?>>Referrals</a>
  </nav>
</aside>
<button class="nav-backdrop" id="navBackdrop" type="button" aria-label="Close navigation"></button>
<nav class="mobile-bottom-nav" aria-label="Primary admin mobile navigation">
  <a href="/admin/dashboard.php" <?= $activePath === '/admin/dashboard.php' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">⌂</span><small>Home</small></a>
  <a href="/admin/users.php" <?= $activePath === '/admin/users.php' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">○</span><small>Users</small></a>
  <a href="/admin/activation.php" <?= $activePath === '/admin/activation.php' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">✓</span><small>Activate</small></a>
  <a href="/admin/redeem.php" <?= $activePath === '/admin/redeem.php' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">৳</span><small>Stock</small></a>
  <a href="/admin/settings.php" <?= $activePath === '/admin/settings.php' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">⚙</span><small>Settings</small></a>
</nav>
<div class="page-shell">
  <header class="topbar"><button class="icon-button" id="menuToggle" type="button" aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false">☰</button><strong><?= e($pageTitle ?? 'Admin') ?></strong><div class="top-actions"><button class="theme-toggle" type="button" aria-label="Toggle theme">◐</button><a href="/admin/logout.php">Logout</a></div></header>
  <main class="content">

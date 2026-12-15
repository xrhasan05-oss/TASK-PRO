<?php $activePath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH); ?>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="/user/dashboard.php"><span class="brand-mark">TA</span><span>TASK AD MAISON</span></a>
  <nav>
    <?php if($user['status']==='active'):?>
    <a href="/user/dashboard.php" <?= $activePath === '/user/dashboard.php' ? 'aria-current="page"' : '' ?>>Dashboard</a>
    <a href="/user/tasks.php" <?= $activePath === '/user/tasks.php' ? 'aria-current="page"' : '' ?>>Tasks</a>
    <a href="/user/create_task.php" <?= $activePath === '/user/create_task.php' ? 'aria-current="page"' : '' ?>>Create Task</a>
    <a href="/user/deposit.php" <?= $activePath === '/user/deposit.php' ? 'aria-current="page"' : '' ?>>Deposit</a>
    <a href="/user/boost.php" <?= $activePath === '/user/boost.php' ? 'aria-current="page"' : '' ?>>Boost Tasks</a>
    <a href="/user/notifications.php" <?= $activePath === '/user/notifications.php' ? 'aria-current="page"' : '' ?>>Notifications</a>
    <a href="/user/ads.php" <?= $activePath === '/user/ads.php' ? 'aria-current="page"' : '' ?>>Watch Ads</a>
    <a href="/user/bonus.php" <?= $activePath === '/user/bonus.php' ? 'aria-current="page"' : '' ?>>Daily Bonus</a>
    <a href="/user/referrals.php" <?= $activePath === '/user/referrals.php' ? 'aria-current="page"' : '' ?>>Refer & Earn</a>
    <a href="/user/withdraw.php" <?= $activePath === '/user/withdraw.php' ? 'aria-current="page"' : '' ?>>Withdraw</a>
    <a href="/user/transactions.php" <?= $activePath === '/user/transactions.php' ? 'aria-current="page"' : '' ?>>Transactions</a>
    <a href="/user/profile.php" <?= $activePath === '/user/profile.php' ? 'aria-current="page"' : '' ?>>Profile</a>
    <a href="/app-download.php">Download App</a>
    <a href="/support.php" <?= $activePath === '/support.php' ? 'aria-current="page"' : '' ?>>Help & Support</a>
    <?php else:?>
    <a href="/user/activation.php" <?= $activePath === '/user/activation.php' ? 'aria-current="page"' : '' ?>>Activate Account</a>
    <a href="/user/profile.php" <?= $activePath === '/user/profile.php' ? 'aria-current="page"' : '' ?>>Profile</a>
    <?php endif;?>
  </nav>
</aside>
<button class="nav-backdrop" id="navBackdrop" type="button" aria-label="Close navigation"></button>
<nav class="mobile-bottom-nav <?=$user['status']==='active'?'':'activation-only'?>" aria-label="Primary mobile navigation">
  <?php if($user['status']==='active'):?>
  <a href="/user/dashboard.php" <?= $activePath === '/user/dashboard.php' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">⌂</span><small>Home</small></a>
  <a href="/user/tasks.php" <?= $activePath === '/user/tasks.php' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">✓</span><small>Tasks</small></a>
  <a href="/user/ads.php" <?= $activePath === '/user/ads.php' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">▶</span><small>Ads</small></a>
  <a href="/user/withdraw.php" <?= $activePath === '/user/withdraw.php' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">৳</span><small>Withdraw</small></a>
  <a href="/user/profile.php" <?= $activePath === '/user/profile.php' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">○</span><small>Profile</small></a>
  <?php else:?>
  <a href="/user/activation.php" <?= $activePath === '/user/activation.php' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">✓</span><small>Activate</small></a>
  <a href="/user/profile.php" <?= $activePath === '/user/profile.php' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">○</span><small>Profile</small></a>
  <?php endif;?>
</nav>
<div class="page-shell">
  <header class="topbar">
    <button class="icon-button" id="menuToggle" type="button" aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false">☰</button>
    <strong><?= e($pageTitle ?? 'Dashboard') ?></strong>
    <div class="top-actions"><button class="theme-toggle" aria-label="Theme">◐</button><a href="/logout.php">Logout</a></div>
  </header>
  <main class="content">

<?php
require_once __DIR__.'/includes/bootstrap.php';
$pageTitle='Earn with tasks and ads';require_once __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><div style="max-width:980px;width:100%"><div class="card hero" style="text-align:center;padding:55px 20px"><h1><?=e(setting($pdo,'site_name','TASK AD MAISON'))?></h1><p>Complete verified tasks, watch ads, check in daily and earn rewards.</p><a class="btn" style="background:white;color:#6157df" href="/register.php">Get Started</a> <a class="btn secondary" href="/login.php">Login</a></div><div class="grid grid-3" style="margin-top:18px"><div class="card"><h3>Verified Tasks</h3><p class="muted">Complete tasks once and receive verified rewards.</p></div><div class="card"><h3>Watch Ads</h3><p class="muted">Earn from monitored daily ad views.</p></div><div class="card"><h3>Instant Redeem</h3><p class="muted">Withdraw securely from live redeem code stock.</p></div></div></div></div>
<?php require_once __DIR__.'/includes/footer.php'; ?>

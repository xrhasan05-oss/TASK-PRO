<?php
require_once __DIR__.'/../includes/auth.php';$user=require_user();
$pageTitle='Dashboard';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/user_nav.php';
$today=date('Y-m-d');
$stm=$pdo->prepare("SELECT COALESCE(SUM(CASE WHEN type IN('earning','task','ad','bonus','referral') THEN amount ELSE 0 END),0) FROM transactions WHERE user_id=? AND DATE(created_at)=?");
$stm->execute([$user['id'],$today]);$todayEarn=(float)$stm->fetchColumn();
$stm=$pdo->prepare("SELECT COALESCE(SUM(CASE WHEN type IN('earning','task','ad','bonus','referral') THEN amount ELSE 0 END),0) FROM transactions WHERE user_id=?");$stm->execute([$user['id']]);$totalEarn=(float)$stm->fetchColumn();
$stm=$pdo->prepare("SELECT COUNT(*) FROM task_submissions WHERE user_id=? AND status='approved'");$stm->execute([$user['id']]);$completed=(int)$stm->fetchColumn();
$stm=$pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE user_id=? AND status='completed'");$stm->execute([$user['id']]);$withdrawn=(float)$stm->fetchColumn();
$anns=$pdo->query("SELECT title,body FROM announcements WHERE status='active' ORDER BY id DESC LIMIT 3")->fetchAll();
$popupQuery=$pdo->query("SELECT id,title,body FROM announcements WHERE status='active' AND is_popup=1 ORDER BY id DESC LIMIT 1");
$popup=$popupQuery->fetch();
$recent=$pdo->prepare("SELECT * FROM transactions WHERE user_id=? ORDER BY id DESC LIMIT 8");$recent->execute([$user['id']]);$recent=$recent->fetchAll();
?>
<section class="dashboard-intro">
 <div><p class="eyebrow">YOUR WORKSPACE</p><h1>Welcome back, <?=e($user['name'])?></h1><p class="muted">Here’s your earning activity at a glance.</p></div>
 <a class="btn secondary" href="/user/tasks.php">Explore tasks <span aria-hidden="true">→</span></a>
</section>
<div class="grid grid-4 dashboard-stats">
 <div class="card stat"><div class="stat-heading"><span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M7 15h3"/></svg></span><small class="muted">Total balance</small></div><strong><?=money((float)$user['balance'])?></strong><small class="stat-note">Your available earnings</small></div>
 <div class="card stat"><div class="stat-heading"><span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 16l5-5 4 3 7-8"/><path d="M14 6h6v6"/></svg></span><small class="muted">Today's earnings</small></div><strong><?=money($todayEarn)?></strong><small class="stat-note">Earned today</small></div>
 <div class="card stat"><div class="stat-heading"><span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><small class="muted">Total earnings</small></div><strong><?=money($totalEarn)?></strong><small class="stat-note">All-time rewards</small></div>
 <div class="card stat"><div class="stat-heading"><span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 12l3 3 5-6"/><circle cx="12" cy="12" r="9"/></svg></span><small class="muted">Completed tasks</small></div><strong><?=$completed?></strong><small class="stat-note">Approved completions</small></div>
</div>
<div class="grid grid-2" style="margin-top:18px"><div class="card hero"><small>Available to withdraw</small><h2><?=money((float)$user['balance'])?></h2><a class="btn" style="background:white;color:#6157df" href="/user/withdraw.php">Withdraw now <span aria-hidden="true">→</span></a></div><div class="card dashboard-side-card"><small class="muted">Total withdrawals</small><h2><?=money($withdrawn)?></h2><small class="muted">Your referral code</small><span class="referral-chip"><?=e($user['referral_code'])?></span></div></div>
<?php if($anns):?><div class="card notice" style="margin-top:18px"><h3>Announcements</h3><?php foreach($anns as $a):?><p><strong><?=e($a['title'])?>:</strong> <?=e($a['body'])?></p><?php endforeach;?></div><?php endif;?>
<div class="card" style="margin-top:18px"><h3>Recent transactions</h3><?php if($recent):?><div class="table-wrap"><table><thead><tr><th>ID</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach($recent as $t):?><tr><td><?=e($t['transaction_id'])?></td><td><?=e($t['type'])?></td><td><?=money((float)$t['amount'])?></td><td><?=e($t['status'])?></td><td><?=e($t['created_at'])?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="muted">No transactions yet. Complete a task or daily check-in to get started.</p><?php endif;?></div>
<?php if($popup):?><div class="announcement-modal" id="announcementModal" data-announcement-id="<?=(int)$popup['id']?>" hidden><button class="announcement-scrim" type="button" data-dismiss-announcement aria-label="Close notice"></button><section class="announcement-dialog" role="dialog" aria-modal="true" aria-labelledby="announcementTitle"><button class="announcement-close" type="button" data-dismiss-announcement aria-label="Close notice">×</button><span class="activation-kicker">NOTICE</span><h2 id="announcementTitle"><?=e($popup['title'])?></h2><p><?=nl2br(e($popup['body']))?></p><button class="btn" type="button" data-dismiss-announcement>Got it</button></section></div><?php endif;?>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

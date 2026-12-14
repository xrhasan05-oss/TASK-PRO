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
$recent=$pdo->prepare("SELECT * FROM transactions WHERE user_id=? ORDER BY id DESC LIMIT 8");$recent->execute([$user['id']]);$recent=$recent->fetchAll();
?>
<div class="grid grid-4">
 <div class="card stat"><div><small class="muted">Total Balance</small><br><strong><?=money((float)$user['balance'])?></strong></div></div>
 <div class="card stat"><div><small class="muted">Today's Earnings</small><br><strong><?=money($todayEarn)?></strong></div></div>
 <div class="card stat"><div><small class="muted">Total Earnings</small><br><strong><?=money($totalEarn)?></strong></div></div>
 <div class="card stat"><div><small class="muted">Completed Tasks</small><br><strong><?=$completed?></strong></div></div>
</div>
<div class="grid grid-2" style="margin-top:18px"><div class="card hero"><small>Available to withdraw</small><h2><?=money((float)$user['balance'])?></h2><a class="btn" style="background:white;color:#6157df" href="/user/withdraw.php">Withdraw Now</a></div><div class="card"><small class="muted">Total Withdrawals</small><h2><?=money($withdrawn)?></h2><small class="muted">Referral code: <strong><?=$user['referral_code']?></strong></small></div></div>
<?php if($anns):?><div class="card notice" style="margin-top:18px"><h3>Announcements</h3><?php foreach($anns as $a):?><p><strong><?=e($a['title'])?>:</strong> <?=e($a['body'])?></p><?php endforeach;?></div><?php endif;?>
<div class="card" style="margin-top:18px"><h3>Recent Transactions</h3><div class="table-wrap"><table><thead><tr><th>ID</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach($recent as $t):?><tr><td><?=$t['transaction_id']?></td><td><?=$t['type']?></td><td><?=money((float)$t['amount'])?></td><td><?=$t['status']?></td><td><?=$t['created_at']?></td></tr><?php endforeach;?></tbody></table></div></div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

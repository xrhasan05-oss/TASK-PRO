<?php
require_once __DIR__.'/../includes/auth.php';$user=require_user();
$base=(isset($_SERVER['HTTPS'])?'https://':'http://').$_SERVER['HTTP_HOST'];
$pageTitle='Refer & Earn';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/user_nav.php';
$q=$pdo->prepare("SELECT r.*,u.name,u.email FROM referrals r JOIN users u ON u.id=r.referred_id WHERE r.referrer_id=? ORDER BY r.id DESC");$q->execute([$user['id']]);$history=$q->fetchAll();
?>
<div class="card hero"><h2>Referral Reward: <?=money((float)setting($pdo,'referral_bonus','20'))?></h2><p>Share: <?=$base?>/register.php?ref=<?=$user['referral_code']?></p></div><div class="grid grid-2" style="margin-top:18px"><div class="card"><small class="muted">Referral code</small><h2><?=$user['referral_code']?></h2></div><div class="card"><small class="muted">Referral count</small><h2><?=count($history)?></h2></div></div><div class="card" style="margin-top:18px"><h3>Referral History</h3><div class="table-wrap"><table><tr><th>User</th><th>Bonus</th><th>Status</th><th>Date</th></tr><?php foreach($history as $r):?><tr><td><?=e($r['name'])?></td><td><?=money((float)$r['bonus'])?></td><td><?=$r['status']?></td><td><?=$r['created_at']?></td></tr><?php endforeach;?></table></div></div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

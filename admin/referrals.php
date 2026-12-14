<?php
require_once __DIR__.'/../includes/auth.php';
$admin=require_admin();
$pageTitle='Referral Management';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/admin_nav.php';
$rows=$pdo->query("SELECT r.*,a.name referrer_name,b.name referred_name FROM referrals r JOIN users a ON a.id=r.referrer_id JOIN users b ON b.id=r.referred_id ORDER BY r.id DESC")->fetchAll();
$commissions=$pdo->query("SELECT rc.*,a.name referrer_name,b.name referred_name,t.title task_title FROM referral_commissions rc JOIN users a ON a.id=rc.referrer_id JOIN users b ON b.id=rc.referred_id JOIN task_submissions ts ON ts.id=rc.task_submission_id JOIN tasks t ON t.id=ts.task_id ORDER BY rc.id DESC LIMIT 200")->fetchAll();
?>
<div class="card"><h3>Activation referral commissions</h3><?php if($rows):?><div class="table-wrap"><table><thead><tr><th>Referrer</th><th>Referred user</th><th>Commission</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['referrer_name'])?></td><td><?=e($r['referred_name'])?></td><td><?=money((float)$r['bonus'])?></td><td><?=e($r['status'])?></td><td><?=e($r['created_at'])?></td></tr><?php endforeach?></tbody></table></div><?php else:?><p class="muted">No referrals yet.</p><?php endif;?></div>
<div class="card" style="margin-top:18px"><h3>Verified task commissions</h3><?php if($commissions):?><div class="table-wrap"><table><thead><tr><th>Referrer</th><th>Referred user</th><th>Task</th><th>Verified income</th><th>Rate</th><th>Commission</th><th>Date</th></tr></thead><tbody><?php foreach($commissions as $c):?><tr><td><?=e($c['referrer_name'])?></td><td><?=e($c['referred_name'])?></td><td><?=e($c['task_title'])?></td><td><?=money((float)$c['earning_amount'])?></td><td><?=e((string)$c['commission_percent'])?>%</td><td><?=money((float)$c['commission_amount'])?></td><td><?=e($c['created_at'])?></td></tr><?php endforeach?></tbody></table></div><?php else:?><p class="muted">No verified task commissions yet.</p><?php endif;?></div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

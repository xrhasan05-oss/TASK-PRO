<?php
require_once __DIR__.'/../includes/auth.php';$user=require_user();$pageTitle='Transactions';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/user_nav.php';
$q=$pdo->prepare("SELECT * FROM transactions WHERE user_id=? ORDER BY id DESC");$q->execute([$user['id']]);$rows=$q->fetchAll();
?>
<div class="card"><h3>All Transactions</h3><div class="table-wrap"><table><tr><th>Transaction ID</th><th>Type</th><th>Amount</th><th>Status</th><th>Description</th><th>Date</th></tr><?php foreach($rows as $r):?><tr><td><?=$r['transaction_id']?></td><td><?=$r['type']?></td><td><?=money((float)$r['amount'])?></td><td><?=$r['status']?></td><td><?=e($r['description'])?></td><td><?=$r['created_at']?></td></tr><?php endforeach;?></table></div></div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

<?php
require_once __DIR__.'/../includes/auth.php';$admin=require_admin();$userId=(int)($_GET['user']??0);$pageTitle=$userId?'User Transaction History':'Transaction Management';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/admin_nav.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$id=(int)($_POST['id']??0);$decision=(string)($_POST['decision']??'');$note=trim((string)($_POST['review_note']??''));
 try{
  if(!in_array($decision,['approved','rejected','completed'],true))throw new RuntimeException('Invalid withdrawal decision.');
  $pdo->beginTransaction();
  $q=$pdo->prepare("SELECT w.*,u.status user_status FROM withdrawals w JOIN users u ON u.id=w.user_id WHERE w.id=? AND w.status='pending' FOR UPDATE");
  $q->execute([$id]);$withdrawal=$q->fetch();
  if(!$withdrawal)throw new RuntimeException('Withdrawal is not pending.');
  $total=(float)$withdrawal['amount']+(float)$withdrawal['fee'];
  $u=$pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');$u->execute([$withdrawal['user_id']]);
  if(!$u->fetch())throw new RuntimeException('User not found.');
  if(in_array($decision,['approved','completed'],true)){
   $pdo->prepare("UPDATE withdrawals SET status='completed',reviewed_by=?,reviewed_at=NOW(),review_note=? WHERE id=?")->execute([$admin['id'],$note,$id]);
   $pdo->prepare('UPDATE users SET pending_withdrawal=GREATEST(pending_withdrawal-?,0),total_withdrawals=total_withdrawals+? WHERE id=?')->execute([$total,(float)$withdrawal['amount'],$withdrawal['user_id']]);
   wallet_ledger($pdo,(int)$withdrawal['user_id'],'withdrawal_complete',(float)$withdrawal['amount']+(float)$withdrawal['fee'],0,'withdrawal',$id,'Withdrawal payment completed');
   transaction($pdo,(int)$withdrawal['user_id'],'withdraw',(float)$withdrawal['amount'],'completed','Withdrawal paid');
   notify($pdo,(int)$withdrawal['user_id'],'Withdrawal completed','Your withdrawal payment was completed.','withdrawal');
  }else{
   $pdo->prepare("UPDATE withdrawals SET status='rejected',reviewed_by=?,reviewed_at=NOW(),review_note=? WHERE id=?")->execute([$admin['id'],$note,$id]);
   $pdo->prepare('UPDATE users SET balance=balance+?,pending_withdrawal=GREATEST(pending_withdrawal-?,0) WHERE id=?')->execute([$total,$total,$withdrawal['user_id']]);
   wallet_ledger($pdo,(int)$withdrawal['user_id'],'withdrawal_rejected',0,$total,'withdrawal',$id,'Withdrawal rejected and refunded');
   transaction($pdo,(int)$withdrawal['user_id'],'withdraw',(float)$withdrawal['amount'],'rejected','Withdrawal rejected');
   notify($pdo,(int)$withdrawal['user_id'],'Withdrawal rejected','Your withdrawal was rejected and the balance was refunded.','withdrawal');
  }
  $pdo->commit();flash('success','Withdrawal request updated.');
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());}
 redirect('/admin/withdrawals.php');
}
if($userId){$query=$pdo->prepare("SELECT t.*,u.name,u.email FROM transactions t JOIN users u ON u.id=t.user_id WHERE u.id=? ORDER BY t.id DESC");$query->execute([$userId]);$rows=$query->fetchAll();}else{$rows=$pdo->query("SELECT t.*,u.name,u.email FROM transactions t JOIN users u ON u.id=t.user_id ORDER BY t.id DESC")->fetchAll();}
$pendingWithdrawals=$pdo->query("SELECT w.*,u.name,u.email,wm.name method_name FROM withdrawals w JOIN users u ON u.id=w.user_id LEFT JOIN withdrawal_methods wm ON wm.id=w.method_id WHERE w.status='pending' ORDER BY w.id ASC")->fetchAll();
?><div class="card"><h3><?= $userId?'User transaction history':'All transactions' ?></h3><?php if($rows):?><div class="table-wrap"><table><tr><th>Transaction ID</th><th>User</th><th>Type</th><th>Amount</th><th>Status</th><th>Description</th><th>Date</th></tr><?php foreach($rows as $r):?><tr><td><?=e($r['transaction_id'])?></td><td><?=e($r['name'])?><br><small><?=e($r['email'])?></small></td><td><?=e($r['type'])?></td><td><?=money((float)$r['amount'])?></td><td><?=e($r['status'])?></td><td><?=e($r['description'])?></td><td><?=e($r['created_at'])?></td></tr><?php endforeach?></table></div><?php else:?><p class="muted">No transactions found.</p><?php endif;?></div><?php require_once __DIR__.'/../includes/footer.php'; ?>
<section class="card" style="margin-bottom:18px"><h3>Pending withdrawal requests</h3><?php if($pendingWithdrawals):?><div class="table-wrap"><table><thead><tr><th>User</th><th>Method</th><th>Amount</th><th>Fee</th><th>Account</th><th>Actions</th></tr></thead><tbody><?php foreach($pendingWithdrawals as $w):?><tr><td><?=e($w['name'])?><br><small><?=e($w['email'])?></small></td><td><?=e($w['method_name']??'Redeem')?></td><td><?=money((float)$w['amount'])?></td><td><?=money((float)$w['fee'])?></td><td><?=e($w['account_details']??'—')?></td><td><form method="post" class="activation-review-form"><?=csrf_field()?><input type="hidden" name="id" value="<?=$w['id']?>"><input class="review-note-input" name="review_note" maxlength="500" placeholder="Payment/rejection note"><button class="btn" name="decision" value="completed">Mark Paid</button><button class="btn danger" name="decision" value="rejected">Reject & Refund</button></form></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="muted">No pending withdrawals.</p><?php endif;?></section><div class="card"><h3><?= $userId?'User transaction history':'All transactions' ?></h3><?php if($rows):?><div class="table-wrap"><table><tr><th>Transaction ID</th><th>User</th><th>Type</th><th>Amount</th><th>Status</th><th>Description</th><th>Date</th></tr><?php foreach($rows as $r):?><tr><td><?=e($r['transaction_id'])?></td><td><?=e($r['name'])?><br><small><?=e($r['email'])?></small></td><td><?=e($r['type'])?></td><td><?=money((float)$r['amount'])?></td><td><?=e($r['status'])?></td><td><?=e($r['description'])?></td><td><?=e($r['created_at'])?></td></tr><?php endforeach?></table></div><?php else:?><p class="muted">No transactions found.</p><?php endif;?></div><?php require_once __DIR__.'/../includes/footer.php'; ?>

<?php
require_once __DIR__.'/../includes/auth.php';
$admin=require_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $id=(int)($_POST['id']??0);
 $decision=(string)($_POST['decision']??'');
 $note=trim((string)($_POST['review_note']??''));
 try{
  if(!in_array($decision,['approved','rejected'],true))throw new RuntimeException('Invalid decision.');
  $pdo->beginTransaction();
  $q=$pdo->prepare("SELECT * FROM deposits WHERE id=? AND status='pending' FOR UPDATE");
  $q->execute([$id]);$deposit=$q->fetch();
  if(!$deposit)throw new RuntimeException('Deposit is not pending.');
  if($decision==='approved'){
   $u=$pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');$u->execute([$deposit['user_id']]);
   if(!$u->fetch())throw new RuntimeException('User not found.');
   $pdo->prepare('UPDATE users SET balance=balance+?,total_deposits=total_deposits+? WHERE id=?')->execute([$deposit['amount'],$deposit['amount'],$deposit['user_id']]);
   wallet_ledger($pdo,(int)$deposit['user_id'],'deposit',0,(float)$deposit['amount'],'deposit',$id,'Admin-approved deposit');
   transaction($pdo,(int)$deposit['user_id'],'earning',(float)$deposit['amount'],'completed','Approved wallet deposit');
   notify($pdo,(int)$deposit['user_id'],'Deposit approved','Your wallet balance was credited.','deposit');
  }else{
   notify($pdo,(int)$deposit['user_id'],'Deposit rejected','Your deposit request was rejected. '.($note!==''?$note:''),'deposit');
  }
  $pdo->prepare("UPDATE deposits SET status=?,reviewed_by=?,reviewed_at=NOW(),review_note=? WHERE id=?")->execute([$decision,$admin['id'],$note,$id]);
  $pdo->commit();
  flash('success',$decision==='approved'?'Deposit approved and wallet credited.':'Deposit rejected.');
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());}
 redirect('/admin/deposits.php');
}
$pageTitle='Deposit Requests';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/admin_nav.php';
$pending=$pdo->query("SELECT d.*,u.name,u.email,m.name method_name,m.account_details FROM deposits d JOIN users u ON u.id=d.user_id JOIN deposit_methods m ON m.id=d.method_id WHERE d.status='pending' ORDER BY d.id ASC")->fetchAll();
$history=$pdo->query("SELECT d.*,u.name,u.email,m.name method_name,a.name admin_name FROM deposits d JOIN users u ON u.id=d.user_id JOIN deposit_methods m ON m.id=d.method_id LEFT JOIN admins a ON a.id=d.reviewed_by WHERE d.status!='pending' ORDER BY d.reviewed_at DESC LIMIT 100")->fetchAll();
?>
<section class="card"><h2>Pending deposits</h2><?php if($pending):?><div class="activation-request-list"><?php foreach($pending as $row):?><article class="activation-request"><div class="activation-request-head"><div><span class="badge pending">Pending review</span><h3><?=e($row['name'])?></h3><small class="muted"><?=e($row['email'])?></small></div><strong><?=money((float)$row['amount'])?></strong></div><div class="activation-payment-grid"><div><small>Method</small><strong><?=e($row['method_name'])?></strong></div><div><small>Paid to</small><strong><?=e($row['account_details'])?></strong></div><div><small>Sender</small><strong><?=e($row['sender_details'])?></strong></div><div><small>Reference</small><strong><?=e($row['transaction_reference'])?></strong></div></div><?php if($row['proof_file']):?><p><a class="btn secondary" target="_blank" rel="noopener" href="/<?=e($row['proof_file'])?>">View proof</a></p><?php endif;?>
<form method="post" class="activation-review-form"><?=csrf_field()?><input type="hidden" name="id" value="<?=$row['id']?>"><input class="review-note-input" name="review_note" maxlength="500" placeholder="Review note"><button class="btn" name="decision" value="approved">Approve & Credit</button><button class="btn danger" name="decision" value="rejected">Reject</button></form></article><?php endforeach;?></div><?php else:?><p class="muted">No pending deposits.</p><?php endif;?></section>
<section class="card" style="margin-top:18px"><h2>Deposit history</h2><div class="table-wrap"><table><thead><tr><th>User</th><th>Method</th><th>Amount</th><th>Reference</th><th>Status</th><th>Reviewed by</th><th>Date</th></tr></thead><tbody><?php foreach($history as $row):?><tr><td><?=e($row['name'])?><br><small><?=e($row['email'])?></small></td><td><?=e($row['method_name'])?></td><td><?=money((float)$row['amount'])?></td><td><?=e($row['transaction_reference'])?></td><td><span class="badge <?=e($row['status']==='rejected'?'blocked':'')?>"><?=e($row['status'])?></span></td><td><?=e($row['admin_name']??'—')?></td><td><?=e($row['reviewed_at']??'')?></td></tr><?php endforeach;?></tbody></table></div></section>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

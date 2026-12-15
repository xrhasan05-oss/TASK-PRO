<?php
require_once __DIR__.'/../includes/auth.php';
$admin=require_admin();

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $action=(string)($_POST['action']??'');
 try{
  if(in_array($action,['add_method','update_method'],true)){
   $id=(int)($_POST['method_id']??0);
   $name=trim((string)($_POST['name']??''));
   $account=trim((string)($_POST['account_details']??''));
   $instructions=trim((string)($_POST['instructions']??''));
   $minAmount=(float)($_POST['min_amount']??100);
   $maxAmount=(float)($_POST['max_amount']??100000);
   if($name===''||$account==='')throw new RuntimeException('Method name and account or wallet address are required.');
   if(!is_finite($minAmount)||!is_finite($maxAmount)||$minAmount<0||$maxAmount>=0&&$maxAmount<$minAmount)throw new RuntimeException('Minimum and maximum amounts are invalid.');
   if(strlen($name)>100||strlen($account)>190)throw new RuntimeException('Method name or account details are too long.');
   if($action==='update_method'&&$id>0){
    $stmt=$pdo->prepare('UPDATE deposit_methods SET name=?,account_details=?,instructions=?,min_amount=?,max_amount=? WHERE id=?');
    $stmt->execute([$name,$account,$instructions,$minAmount,$maxAmount,$id]);
   }else{
    $stmt=$pdo->prepare("INSERT INTO deposit_methods(name,account_details,instructions,min_amount,max_amount,status) VALUES(?,?,?,?,?,'active')");
    $stmt->execute([$name,$account,$instructions,$minAmount,$maxAmount]);
   }
   flash('success','Deposit method saved.');
  }elseif($action==='toggle_method'){
   $pdo->prepare("UPDATE deposit_methods SET status=IF(status='active','inactive','active') WHERE id=?")->execute([(int)($_POST['method_id']??0)]);
   flash('success','Deposit method status updated.');
  }elseif($action==='delete_method'){
   $stmt=$pdo->prepare('SELECT COUNT(*) FROM activation_requests WHERE deposit_method_id=?');
   $stmt->execute([(int)($_POST['method_id']??0)]);
   if((int)$stmt->fetchColumn()>0)throw new RuntimeException('This method has payment history. Disable it instead of deleting it.');
   $pdo->prepare('DELETE FROM deposit_methods WHERE id=?')->execute([(int)($_POST['method_id']??0)]);
   flash('success','Deposit method deleted.');
  }elseif($action==='review_request'){
   $requestId=(int)($_POST['request_id']??0);
   $decision=(string)($_POST['decision']??'');
   $note=trim((string)($_POST['review_note']??''));
   if(!in_array($decision,['approved','rejected'],true))throw new RuntimeException('Choose approve or reject.');
   $pdo->beginTransaction();
   $requestOwner=$pdo->prepare("SELECT user_id FROM activation_requests WHERE id=? AND status='pending'");
   $requestOwner->execute([$requestId]);
   $requestUserId=$requestOwner->fetchColumn();
   if(!$requestUserId)throw new RuntimeException('This request has already been reviewed.');
   $userQuery=$pdo->prepare('SELECT id,status FROM users WHERE id=? FOR UPDATE');
   $userQuery->execute([$requestUserId]);
   $target=$userQuery->fetch();
   if(!$target||$target['status']!=='pending')throw new RuntimeException('The user account is not awaiting activation.');
   $requestQuery=$pdo->prepare("SELECT * FROM activation_requests WHERE id=? AND user_id=? AND status='pending' FOR UPDATE");
   $requestQuery->execute([$requestId,$target['id']]);
   $request=$requestQuery->fetch();
   if(!$request)throw new RuntimeException('This request has already been reviewed.');
   if($decision==='approved'){
    $bonus=(float)setting($pdo,'activation_referral_commission','10');
    if($bonus<0||$bonus>(float)$request['amount'])throw new RuntimeException('Referral activation commission must be between zero and the activation fee. Update Settings first.');
    $pdo->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$target['id']]);
    $referralQuery=$pdo->prepare("SELECT id,referrer_id FROM referrals WHERE referred_id=? AND status='pending' FOR UPDATE");
    $referralQuery->execute([$target['id']]);
    $referral=$referralQuery->fetch();
    if($referral){
     if((int)$referral['referrer_id']!==(int)$target['id']&&$bonus>0){
      $referrerLock=$pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
      $referrerLock->execute([$referral['referrer_id']]);
      if($referrerLock->fetch()){
       $pdo->prepare('UPDATE users SET balance=balance+? WHERE id=?')->execute([$bonus,$referral['referrer_id']]);
       transaction($pdo,(int)$referral['referrer_id'],'referral',$bonus,'completed','Referral activation commission');
       $pdo->prepare("UPDATE referrals SET bonus=?,status='completed' WHERE id=?")->execute([$bonus,$referral['id']]);
      }else{
       $pdo->prepare("UPDATE referrals SET status='completed' WHERE id=?")->execute([$referral['id']]);
      }
     }else{
      $pdo->prepare("UPDATE referrals SET bonus=0,status='completed' WHERE id=?")->execute([$referral['id']]);
     }
    }
   }
   $pdo->prepare('UPDATE activation_requests SET status=?,reviewed_by=?,reviewed_at=NOW(),review_note=? WHERE id=?')->execute([$decision,$admin['id'],$note===''?null:$note,$requestId]);
   $pdo->commit();
   flash('success',$decision==='approved'?'Payment verified. Account activated.':'Payment request rejected.');
  }else{
   throw new RuntimeException('Unknown action.');
  }
 }catch(Throwable $e){
  if($pdo->inTransaction())$pdo->rollBack();
  flash('error',$e->getMessage());
 }
 redirect('/admin/activation.php');
}

$pageTitle='Activation & Deposits';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/admin_nav.php';
$editId=(int)($_GET['edit']??0);
$editMethod=null;
if($editId){$stmt=$pdo->prepare('SELECT * FROM deposit_methods WHERE id=?');$stmt->execute([$editId]);$editMethod=$stmt->fetch();}
$methods=$pdo->query('SELECT * FROM deposit_methods ORDER BY id DESC')->fetchAll();
$pending=$pdo->query("SELECT ar.*,u.name user_name,u.email,dm.name method_name,dm.account_details FROM activation_requests ar JOIN users u ON u.id=ar.user_id JOIN deposit_methods dm ON dm.id=ar.deposit_method_id WHERE ar.status='pending' ORDER BY ar.id ASC")->fetchAll();
$history=$pdo->query("SELECT ar.*,u.name user_name,u.email,dm.name method_name,a.name admin_name FROM activation_requests ar JOIN users u ON u.id=ar.user_id JOIN deposit_methods dm ON dm.id=ar.deposit_method_id LEFT JOIN admins a ON a.id=ar.reviewed_by WHERE ar.status<>'pending' ORDER BY ar.reviewed_at DESC LIMIT 50")->fetchAll();
?>
<section class="grid grid-3 admin-summary">
 <div class="card"><small class="muted">Activation fee</small><h2><?=money((float)setting($pdo,'activation_fee','20'))?></h2></div>
 <div class="card"><small class="muted">Pending requests</small><h2><?=count($pending)?></h2></div>
 <div class="card"><small class="muted">Activation referral commission</small><h2><?=money((float)setting($pdo,'activation_referral_commission','10'))?></h2></div>
</section>
<section class="card" style="margin-top:18px">
 <h2>Payment verification queue</h2>
 <?php if($pending):?><div class="activation-request-list"><?php foreach($pending as $request):?><article class="activation-request">
  <div class="activation-request-head"><div><span class="badge pending">Awaiting review</span><h3><?=e($request['user_name'])?></h3><small class="muted"><?=e($request['email'])?></small></div><strong><?=money((float)$request['amount'])?></strong></div>
  <div class="activation-payment-grid"><div><small>Method</small><strong><?=e($request['method_name'])?></strong></div><div><small>Paid to</small><strong><?=e($request['account_details'])?></strong></div><div><small>Sender details</small><strong><?=e($request['sender_details'])?></strong></div><div><small>Transaction reference</small><strong><?=e($request['transaction_reference'])?></strong></div></div>
  <form method="post" class="activation-review-form"><?=csrf_field()?><input type="hidden" name="action" value="review_request"><input type="hidden" name="request_id" value="<?=$request['id']?>"><input class="review-note-input" name="review_note" maxlength="500" placeholder="Optional note for user"><button class="btn" name="decision" value="approved">Verify & Activate</button><button class="btn danger" name="decision" value="rejected">Reject</button></form>
 </article><?php endforeach;?></div><?php else:?><p class="muted">No activation requests are waiting for review.</p><?php endif;?>
</section>
<section class="grid grid-2" style="margin-top:18px">
 <div class="card"><h2><?= $editMethod?'Edit':'Add' ?> deposit method</h2><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="<?=$editMethod?'update_method':'add_method'?>"><input type="hidden" name="method_id" value="<?=$editMethod?(int)$editMethod['id']:0?>">
  <div class="field"><label>Method name</label><input name="name" maxlength="100" required value="<?=e($editMethod['name']??'')?> " placeholder="bKash, Nagad, USDT..."></div>
  <div class="field"><label>Number / wallet address</label><input name="account_details" maxlength="190" required value="<?=e($editMethod['account_details']??'')?> "></div>
  <div class="field"><label>Payment instructions</label><textarea name="instructions" maxlength="2000"><?=e($editMethod['instructions']??'')?></textarea></div>
  <div class="grid grid-2"><div class="field"><label>Minimum deposit</label><input name="min_amount" type="number" min="0" step="0.01" value="<?=$editMethod?(float)$editMethod['min_amount']:'100'?>"></div><div class="field"><label>Maximum deposit</label><input name="max_amount" type="number" min="0" step="0.01" value="<?=$editMethod?(float)$editMethod['max_amount']:'100000'?>"></div></div>
  <button class="btn"><?=$editMethod?'Save changes':'Add deposit method'?></button><?php if($editMethod):?> <a class="btn secondary" href="/admin/activation.php">Cancel edit</a><?php endif;?>
 </form></div>
 <div class="card"><h2>Deposit methods</h2><?php if($methods):?><div class="table-wrap"><table><thead><tr><th>Method / account</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($methods as $method):?><tr><td><strong><?=e($method['name'])?></strong><br><small><?=e($method['account_details'])?></small></td><td><span class="badge <?=e($method['status']==='inactive'?'blocked':'')?>"><?=e($method['status'])?></span></td><td><div class="admin-inline-actions"><a class="btn secondary" href="/admin/activation.php?edit=<?=$method['id']?>">Edit</a><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="toggle_method"><input type="hidden" name="method_id" value="<?=$method['id']?>"><button class="btn secondary"><?= $method['status']==='active'?'Disable':'Enable' ?></button></form><form method="post" onsubmit="return confirm('Delete this payment method?')"><?=csrf_field()?><input type="hidden" name="action" value="delete_method"><input type="hidden" name="method_id" value="<?=$method['id']?>"><button class="btn danger">Delete</button></form></div></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="muted">Add a method before users can request activation.</p><?php endif;?></div>
</section>
<section class="card" style="margin-top:18px"><h2>Reviewed requests</h2><?php if($history):?><div class="table-wrap"><table><thead><tr><th>User</th><th>Method</th><th>Amount</th><th>Reference</th><th>Status</th><th>Reviewed by</th><th>Date</th></tr></thead><tbody><?php foreach($history as $request):?><tr><td><?=e($request['user_name'])?><br><small><?=e($request['email'])?></small></td><td><?=e($request['method_name'])?></td><td><?=money((float)$request['amount'])?></td><td><?=e($request['transaction_reference'])?></td><td><span class="badge <?=e($request['status']==='rejected'?'blocked':'')?>"><?=e($request['status'])?></span></td><td><?=e($request['admin_name']??'—')?></td><td><?=e($request['reviewed_at']??'')?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="muted">No reviewed activation requests yet.</p><?php endif;?></section>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

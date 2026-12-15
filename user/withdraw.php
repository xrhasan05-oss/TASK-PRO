<?php
require_once __DIR__.'/../includes/auth.php';$user=require_user();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$amount=(float)($_POST['amount']??0);$min=(float)setting($pdo,'minimum_withdraw','100');
 try{
  if(($_POST['mode']??'redeem')==='manual'){
   $methodId=(int)($_POST['method_id']??0);$account=trim((string)($_POST['account_details']??''));
   if($methodId<1||$account==='')throw new Exception('Select a withdrawal method and enter account details.');
   $methodQuery=$pdo->prepare("SELECT * FROM withdrawal_methods WHERE id=? AND status='active'");
   $methodQuery->execute([$methodId]);$method=$methodQuery->fetch();
   if(!$method)throw new Exception('This withdrawal method is unavailable.');
   if($amount<(float)$method['min_amount']||$amount>(float)$method['max_amount'])throw new Exception('Amount is outside this method limits.');
   $fee=(float)$method['fee'];$total=$amount+$fee;
   $pdo->beginTransaction();
   $lock=$pdo->prepare('SELECT balance,pending_withdrawal FROM users WHERE id=? FOR UPDATE');$lock->execute([$user['id']]);$wallet=$lock->fetch();
   if((float)$wallet['balance']<$total)throw new Exception('Insufficient available balance, including withdrawal fee.');
   $txn='TXN-'.strtoupper(bin2hex(random_bytes(8)));
   $pdo->prepare('UPDATE users SET balance=balance-?,pending_withdrawal=pending_withdrawal+? WHERE id=?')->execute([$total,$total,$user['id']]);
   $pdo->prepare("INSERT INTO withdrawals(transaction_id,user_id,amount,method_id,account_details,fee,status) VALUES(?,?,?,?,?,?,'pending')")->execute([$txn,$user['id'],$amount,$methodId,$account,$fee]);
   $withdrawalId=(int)$pdo->lastInsertId();
   wallet_ledger($pdo,$user['id'],'withdrawal_pending',$total,0,'withdrawal',$withdrawalId,'Withdrawal request pending');
   transaction($pdo,$user['id'],'withdraw',$amount,'pending','Withdrawal pending: '.$method['name']);
   notify($pdo,$user['id'],'Withdrawal submitted','Your withdrawal is pending admin payment review.','withdrawal');
   $pdo->commit();flash('success','Withdrawal request submitted for admin review.');redirect('/user/withdraw.php');
  }
  if($amount <= 0)throw new Exception('Invalid withdrawal amount.');
  $pdo->beginTransaction();
  $q=$pdo->prepare('SELECT balance FROM users WHERE id=? FOR UPDATE');$q->execute([$user['id']]);$balance=(float)$q->fetchColumn();
  if($balance<$amount)throw new Exception('Insufficient balance.');
  if($amount<$min)throw new Exception('Minimum withdrawal is '.money($min));
  $q=$pdo->prepare("SELECT * FROM redeem_codes WHERE amount=? AND status='available' ORDER BY id ASC LIMIT 1 FOR UPDATE");$q->execute([$amount]);$code=$q->fetch();
  if(!$code)throw new Exception('No redeem code is currently available for this amount.');
  $txn='TXN-'.strtoupper(bin2hex(random_bytes(8)));
  $pdo->prepare('UPDATE redeem_codes SET status=\'used\',used_by=?,used_at=NOW() WHERE id=?')->execute([$user['id'],$code['id']]);
  $pdo->prepare('UPDATE users SET balance=balance-? WHERE id=?')->execute([$amount,$user['id']]);
  $pdo->prepare('INSERT INTO withdrawals(transaction_id,user_id,amount,redeem_code_id,status) VALUES(?,?,?,?,\'completed\')')->execute([$txn,$user['id'],$amount,$code['id']]);
  $pdo->prepare('INSERT INTO transactions(user_id,transaction_id,type,amount,status,description) VALUES(?,?,?,?,?,?)')->execute([$user['id'],$txn,'withdraw',$amount,'completed','Automatic redeem: '.$code['code']]);
  $pdo->commit();flash('success','Withdrawal complete. Your redeem code is ready.');flash('redeem_code',(string)$code['code']);redirect('/user/withdraw.php');
 }catch(Exception $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());redirect('/user/withdraw.php');}
}
$pageTitle='Withdraw';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/user_nav.php';
$amounts=$pdo->query("SELECT amount,COUNT(*) stock FROM redeem_codes WHERE status='available' GROUP BY amount ORDER BY amount")->fetchAll();
$withdrawalMethods=$pdo->query("SELECT * FROM withdrawal_methods WHERE status='active' ORDER BY name")->fetchAll();
$q=$pdo->prepare("SELECT w.*,r.code FROM withdrawals w LEFT JOIN redeem_codes r ON r.id=w.redeem_code_id WHERE w.user_id=? ORDER BY w.id DESC");$q->execute([$user['id']]);$history=$q->fetchAll();
?>
<div class="card hero"><small>Available redeem balance</small><h2><?=money((float)$user['balance'])?></h2></div>
<section class="card"><h2>Request wallet withdrawal</h2><?php if($withdrawalMethods):?><form method="post"><?=csrf_field()?><input type="hidden" name="mode" value="manual"><div class="field"><label>Withdrawal method</label><select name="method_id" required><option value="">Select method</option><?php foreach($withdrawalMethods as $method):?><option value="<?=$method['id']?>"><?=e($method['name'])?> · Fee <?=money((float)$method['fee'])?> · <?=money((float)$method['min_amount'])?>–<?=money((float)$method['max_amount'])?></option><?php endforeach;?></select></div><div class="field"><label>Amount</label><input name="amount" type="number" min="1" step="0.01" required></div><div class="field"><label>Payment account details</label><input name="account_details" maxlength="190" required placeholder="Wallet number or account ID"></div><button class="btn">Submit withdrawal request</button></form><?php else:?><p class="muted">No withdrawal methods are active.</p><?php endif;?></section>
<?php if($redeemCode=flash('redeem_code')):?>
<section class="card redeem-success">
 <div class="redeem-success-copy"><span class="badge">Withdrawal successful</span><strong>Your redeem code</strong><code id="latestRedeemCode"><?=e($redeemCode)?></code></div>
 <button class="btn copy-code" type="button" data-copy="<?=e($redeemCode)?>">Copy code</button>
</section>
<?php endif;?>
<div class="card" style="margin-top:18px"><h3>Automatic Redeem</h3><form method="post"><?=csrf_field()?><div class="field"><label>Choose amount</label><select name="amount" required><?php foreach($amounts as $a):?><option value="<?=$a['amount']?>"><?=money((float)$a['amount'])?> (<?=$a['stock']?> available)</option><?php endforeach;?></select></div><p class="muted">Minimum: <?=money((float)setting($pdo,'minimum_withdraw','100'))?></p><button class="btn">Withdraw & Get Code</button></form><?php if(!$amounts):?><p class="badge blocked">No stock available. Withdrawal is currently unavailable.</p><?php endif;?></div>
<div class="card" style="margin-top:18px"><h3>Withdraw History</h3><div class="table-wrap"><table><tr><th>Transaction</th><th>Amount</th><th>Redeem Code</th><th>Status</th><th>Date</th></tr><?php foreach($history as $h):?><tr><td><?=$h['transaction_id']?></td><td><?=money((float)$h['amount'])?></td><td><div class="redeem-history-code"><strong class="redeem-code"><?=e($h['code'])?></strong><?php if($h['code']):?><button class="btn secondary copy-code" type="button" data-copy="<?=e($h['code'])?>">Copy</button><?php endif;?></div></td><td><?=$h['status']?></td><td><?=$h['created_at']?></td></tr><?php endforeach;?></table></div></div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

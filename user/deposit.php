<?php
require_once __DIR__.'/../includes/auth.php';
$user=require_user();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $methodId=(int)($_POST['method_id']??0);
 $amount=(float)($_POST['amount']??0);
 $reference=trim((string)($_POST['transaction_reference']??''));
 $sender=trim((string)($_POST['sender_details']??''));
 try{
  if($methodId<1||$amount<=0||$reference==='')throw new RuntimeException('Select a method, enter amount and transaction reference.');
  $methodQuery=$pdo->prepare("SELECT * FROM deposit_methods WHERE id=? AND status='active'");
  $methodQuery->execute([$methodId]);
  $method=$methodQuery->fetch();
  if(!$method)throw new RuntimeException('This deposit method is unavailable.');
  if($amount<(float)$method['min_amount']||(float)$method['max_amount']>0&&$amount>(float)$method['max_amount'])throw new RuntimeException('Amount is outside this method limits.');
  $proofFile=null;
  if(!empty($_FILES['proof']['name'])){
   $file=$_FILES['proof'];
   if($file['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Proof upload failed.');
   if($file['size']>3*1024*1024)throw new RuntimeException('Proof must be smaller than 3 MB.');
   $check=getimagesize($file['tmp_name']);
   if($check===false||!in_array($check['mime']??'',['image/jpeg','image/png','image/webp'],true))throw new RuntimeException('Proof must be a JPG, PNG or WebP image.');
   $dir=__DIR__.'/../uploads/deposits';
   if(!is_dir($dir)&&!mkdir($dir,0750,true))throw new RuntimeException('Upload directory could not be created.');
   $proofFile='uploads/deposits/'.bin2hex(random_bytes(16)).'.'.($check['mime']==='image/png'?'png':($check['mime']==='image/webp'?'webp':'jpg'));
   if(!move_uploaded_file($file['tmp_name'],__DIR__.'/../'.$proofFile))throw new RuntimeException('Could not save proof.');
  }
  $pdo->beginTransaction();
  $pending=$pdo->prepare("SELECT id FROM deposits WHERE method_id=? AND transaction_reference=?");
  $pending->execute([$methodId,$reference]);
  if($pending->fetch())throw new RuntimeException('This transaction reference is already used.');
  $stmt=$pdo->prepare("INSERT INTO deposits(user_id,method_id,amount,sender_details,transaction_reference,proof_file,status) VALUES(?,?,?,?,?,?,'pending')");
  $stmt->execute([$user['id'],$methodId,$amount,$sender,$reference,$proofFile]);
  $pdo->commit();
  notify($pdo,$user['id'],'Deposit submitted','Your deposit is pending admin verification.','deposit');
  flash('success','Deposit request submitted for review.');
 }catch(Throwable $e){
  if($pdo->inTransaction())$pdo->rollBack();
  if(isset($proofFile)&&$proofFile&&is_file(__DIR__.'/../'.$proofFile))@unlink(__DIR__.'/../'.$proofFile);
  flash('error',$e->getMessage());
 }
 redirect('/user/deposit.php');
}
$pageTitle='Deposit';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/user_nav.php';
$methods=$pdo->query("SELECT * FROM deposit_methods WHERE status='active' ORDER BY name")->fetchAll();
$history=$pdo->prepare("SELECT d.*,m.name method_name FROM deposits d JOIN deposit_methods m ON m.id=d.method_id WHERE d.user_id=? ORDER BY d.id DESC");$history->execute([$user['id']]);$history=$history->fetchAll();
?>
<section class="deposit-hero"><div><span class="activation-kicker">WALLET DEPOSIT</span><h1>Add funds securely</h1><p>Pay through an active method, then submit the exact transaction reference for admin verification.</p></div><div><small>Current balance</small><strong><?=money((float)$user['balance'])?></strong></div></section>
<section class="grid grid-2 activation-layout">
 <div class="card"><h2>Available payment methods</h2><?php if($methods):?><div class="method-list"><?php foreach($methods as $method):?><article class="method-card"><span class="method-mark">৳</span><div class="method-details"><strong><?=e($method['name'])?></strong><code><?=e($method['account_details'])?></code><?php if(!empty($method['instructions'])):?><small><?=nl2br(e($method['instructions']))?></small><?php endif;?><small><?=money((float)$method['min_amount'])?> – <?=money((float)$method['max_amount'])?></small></div></article><?php endforeach;?></div><?php else:?><p class="muted">No deposit methods are active.</p><?php endif;?></div>
 <div class="card"><h2>Submit deposit</h2><form method="post" enctype="multipart/form-data"><?=csrf_field()?><div class="field"><label>Payment method</label><select name="method_id" required><option value="">Select method</option><?php foreach($methods as $method):?><option value="<?=$method['id']?>"><?=e($method['name'])?></option><?php endforeach;?></select></div><div class="field"><label>Amount</label><input name="amount" type="number" min="1" step="0.01" required></div><div class="field"><label>Sender number / wallet</label><input name="sender_details" maxlength="190" required></div><div class="field"><label>Transaction ID / reference</label><input name="transaction_reference" maxlength="120" required></div><div class="field"><label>Screenshot / proof (optional)</label><input type="file" name="proof" accept="image/jpeg,image/png,image/webp"></div><button class="btn full">Submit deposit request</button></form></div>
</section>
<section class="card activation-history"><h2>Deposit history</h2><?php if($history):?><div class="table-wrap"><table><thead><tr><th>Method</th><th>Amount</th><th>Reference</th><th>Status</th><th>Note</th><th>Date</th></tr></thead><tbody><?php foreach($history as $row):?><tr><td><?=e($row['method_name'])?></td><td><?=money((float)$row['amount'])?></td><td><?=e($row['transaction_reference'])?></td><td><span class="badge <?=e($row['status']==='pending'?'pending':($row['status']==='rejected'?'blocked':''))?>"><?=e(ucfirst($row['status']))?></span></td><td><?=e($row['review_note']??'—')?></td><td><?=e($row['created_at'])?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="muted">No deposits submitted yet.</p><?php endif;?></section>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

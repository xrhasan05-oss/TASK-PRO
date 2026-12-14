<?php
require_once __DIR__.'/../includes/auth.php';
$user=require_user();
if($user['status']==='active')redirect('/user/dashboard.php');

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $methodId=(int)($_POST['method_id']??0);
 $sender=trim((string)($_POST['sender_details']??''));
 $reference=trim((string)($_POST['transaction_reference']??''));
 try{
  if($methodId<1||$sender===''||$reference==='')throw new RuntimeException('Choose a payment method and enter sender details and transaction reference.');
  $pdo->beginTransaction();
  $userLock=$pdo->prepare("SELECT status FROM users WHERE id=? FOR UPDATE");
  $userLock->execute([$user['id']]);
  if($userLock->fetchColumn()!=='pending')throw new RuntimeException('This account no longer requires activation.');
  $pending=$pdo->prepare("SELECT id FROM activation_requests WHERE user_id=? AND status='pending' LIMIT 1 FOR UPDATE");
  $pending->execute([$user['id']]);
  if($pending->fetch())throw new RuntimeException('You already have an activation request awaiting review.');
  $method=$pdo->prepare("SELECT id FROM deposit_methods WHERE id=? AND status='active'");
  $method->execute([$methodId]);
  if(!$method->fetch())throw new RuntimeException('This deposit method is unavailable. Refresh and choose another method.');
  $amount=(float)setting($pdo,'activation_fee','20');
  if($amount<=0)throw new RuntimeException('Account activation is currently unavailable. Please contact support.');
  $insert=$pdo->prepare("INSERT INTO activation_requests(user_id,deposit_method_id,amount,sender_details,transaction_reference,status) VALUES(?,?,?,?,?,'pending')");
  $insert->execute([$user['id'],$methodId,$amount,$sender,$reference]);
  $pdo->commit();
  flash('success','Activation payment submitted. Your account will unlock after admin verification.');
 }catch(PDOException $e){
  if($pdo->inTransaction())$pdo->rollBack();
  flash('error',$e->getCode()==='23000'?'This transaction reference has already been submitted.':'Could not save your activation request.');
 }catch(Throwable $e){
  if($pdo->inTransaction())$pdo->rollBack();
  flash('error',$e->getMessage());
 }
 redirect('/user/activation.php');
}

$pageTitle='Activate Account';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/user_nav.php';
$fee=(float)setting($pdo,'activation_fee','20');
$methods=$pdo->query("SELECT * FROM deposit_methods WHERE status='active' ORDER BY name")->fetchAll();
$requestQuery=$pdo->prepare("SELECT ar.*,dm.name method_name,dm.account_details,dm.instructions FROM activation_requests ar JOIN deposit_methods dm ON dm.id=ar.deposit_method_id WHERE ar.user_id=? ORDER BY ar.id DESC LIMIT 10");
$requestQuery->execute([$user['id']]);
$requests=$requestQuery->fetchAll();
$pendingRequest=false;
foreach($requests as $request){if($request['status']==='pending'){$pendingRequest=true;break;}}
?>
<section class="activation-hero">
 <div class="activation-hero-copy"><span class="activation-kicker">ACCOUNT ACTIVATION</span><h1>One step away from earning.</h1><p>Submit your deposit details. Our admin will verify the payment and unlock your account.</p></div>
 <div class="activation-fee"><small>One-time activation fee</small><strong><?=money($fee)?></strong><span>Manual payment verification</span></div>
</section>
<?php if($pendingRequest):?>
 <div class="card activation-pending-banner"><span class="activation-status-dot"></span><div><strong>Payment is under review</strong><p class="muted">Your account remains locked until the admin verifies your transaction.</p></div></div>
<?php elseif($fee<=0):?>
 <div class="card"><h3>Activation is unavailable</h3><p class="muted">Please contact support to complete your account setup.</p></div>
<?php elseif(!$methods):?>
 <div class="card"><h3>No payment method is available</h3><p class="muted">Please check back later or contact support.</p></div>
<?php else:?>
 <div class="grid grid-2 activation-layout">
  <section class="card">
   <div class="section-title"><span class="section-step">01</span><div><h2>Choose deposit method</h2><p class="muted">Send the exact activation fee to one of these accounts.</p></div></div>
   <div class="method-list">
    <?php foreach($methods as $method):?><article class="method-card"><span class="method-mark" aria-hidden="true">৳</span><div class="method-details"><strong><?=e($method['name'])?></strong><code><?=e($method['account_details'])?></code><?php if(!empty($method['instructions'])):?><small><?=nl2br(e($method['instructions']))?></small><?php endif;?></div></article><?php endforeach;?>
   </div>
  </section>
  <section class="card">
   <div class="section-title"><span class="section-step">02</span><div><h2>Submit payment</h2><p class="muted">Use your actual sender account and payment reference.</p></div></div>
   <?php if($pendingRequest):?><p class="muted">You can submit a new request after the current one is reviewed.</p><?php else:?>
   <form method="post"><?=csrf_field()?>
    <div class="field"><label>Deposit method</label><select name="method_id" required><option value="">Select a method</option><?php foreach($methods as $method):?><option value="<?=$method['id']?>"><?=e($method['name'])?> — <?=e($method['account_details'])?></option><?php endforeach;?></select></div>
    <div class="field"><label>Amount sent</label><input value="<?=e(number_format($fee,2,'.',''))?>" disabled><small class="muted">Send exactly <?=money($fee)?> using the selected method.</small></div>
    <div class="field"><label>Your sender number / wallet</label><input name="sender_details" maxlength="190" required autocomplete="off" placeholder="The account you sent payment from"></div>
    <div class="field"><label>Transaction ID / payment reference</label><input name="transaction_reference" maxlength="120" required autocomplete="off" placeholder="Enter the exact payment reference"></div>
    <button class="btn full" type="submit">Submit for verification</button>
   </form>
   <?php endif;?>
  </section>
 </div>
<?php endif;?>
<section class="card activation-history"><h2>Activation history</h2><?php if($requests):?><div class="table-wrap"><table><thead><tr><th>Method</th><th>Amount</th><th>Reference</th><th>Status</th><th>Review note</th><th>Date</th></tr></thead><tbody><?php foreach($requests as $request):?><tr><td><?=e($request['method_name'])?></td><td><?=money((float)$request['amount'])?></td><td><?=e($request['transaction_reference'])?></td><td><span class="badge <?=e($request['status']==='pending'?'pending':($request['status']==='rejected'?'blocked':''))?>"><?=e(ucfirst($request['status']))?></span></td><td><?=e($request['review_note']??'—')?></td><td><?=e($request['created_at'])?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="muted">No activation request submitted yet.</p><?php endif;?></section>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

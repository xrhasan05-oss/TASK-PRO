<?php
require_once __DIR__.'/includes/bootstrap.php';
$telegram=trim(setting($pdo,'telegram_support',''));
$ticketMessage='';
if(!empty($_SESSION['user_id'])&&$_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $subject=trim((string)($_POST['subject']??''));
 $message=trim((string)($_POST['message']??''));
 if(strlen($subject)<3||strlen($message)<10){
  $ticketMessage='Enter a subject and at least 10 characters of message.';
 }else{
  $stmt=$pdo->prepare("INSERT INTO support_tickets(user_id,subject,message,status) VALUES(?,?,?,'open')");
  $stmt->execute([$_SESSION['user_id'],$subject,$message]);
  $ticketMessage='Support ticket submitted.';
 }
}
$pageTitle='Help & Support';
require_once __DIR__.'/includes/header.php';
?>
<main class="auth-wrap">
 <div style="max-width:980px;width:100%" class="grid grid-2">
  <section class="card">
   <h2>FAQ</h2>
   <p><strong>How do withdrawals work?</strong><br>Manual withdrawals hold the pending balance until admin payment completion.</p>
   <p><strong>How are tasks verified?</strong><br>Submitted tasks remain pending until owner/admin verification.</p>
   <p><strong>Can I claim an ad repeatedly?</strong><br>No. Completion uses a one-time nonce and daily limits.</p>
  </section>
  <section class="card">
   <h2>Support</h2>
   <p>Contact the administrator for account or payment issues.</p>
   <?php if($telegram):?><p><a class="btn" target="_blank" rel="noopener" href="<?=e($telegram)?>">Open Telegram</a></p><?php else:?><p class="muted">Telegram support has not been configured by admin.</p><?php endif;?>
   <?php if(!empty($_SESSION['user_id'])):?>
    <hr style="border:0;border-top:1px solid var(--border);margin:18px 0">
    <form method="post">
     <?=csrf_field()?>
     <?php if($ticketMessage):?><p class="muted"><?=e($ticketMessage)?></p><?php endif;?>
     <div class="field"><label>Subject</label><input name="subject" maxlength="180" required></div>
     <div class="field"><label>Message</label><textarea name="message" maxlength="5000" required></textarea></div>
     <button class="btn full">Submit ticket</button>
    </form>
   <?php endif;?>
  </section>
 </div>
</main>
<?php require_once __DIR__.'/includes/footer.php'; ?>

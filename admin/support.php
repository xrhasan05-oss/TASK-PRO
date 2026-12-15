<?php
require_once __DIR__.'/../includes/auth.php';
$admin=require_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$id=(int)($_POST['id']??0);$reply=trim((string)($_POST['reply']??''));$status=(string)($_POST['status']??'open');
 if(!in_array($status,['open','answered','closed'],true))$status='open';
 $pdo->prepare('UPDATE support_tickets SET admin_reply=?,status=? WHERE id=?')->execute([$reply,$status,$id]);
 flash('success','Support ticket updated.');
 redirect('/admin/support.php');
}
$pageTitle='Support';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/admin_nav.php';
$rows=$pdo->query("SELECT t.*,u.name,u.email FROM support_tickets t JOIN users u ON u.id=t.user_id ORDER BY t.id DESC")->fetchAll();
?>
<section class="card"><h2>User support tickets</h2><?php if($rows):?><div class="activation-request-list"><?php foreach($rows as $row):?><article class="activation-request"><div class="activation-request-head"><div><span class="badge <?=e($row['status']==='open'?'pending':($row['status']==='closed'?'blocked':''))?>"><?=e($row['status'])?></span><h3><?=e($row['subject'])?></h3><small class="muted"><?=e($row['name'])?> · <?=e($row['email'])?></small></div><small><?=e($row['created_at'])?></small></div><p><?=nl2br(e($row['message']))?></p><form method="post" class="activation-review-form"><?=csrf_field()?><input type="hidden" name="id" value="<?=$row['id']?>"><input class="review-note-input" name="reply" value="<?=e($row['admin_reply'])?>" maxlength="5000" placeholder="Admin reply"><select name="status" style="min-height:42px;border:1px solid var(--border);border-radius:11px;padding:8px;background:var(--surface);color:var(--text)"><option value="open" <?=$row['status']==='open'?'selected':''?>>Open</option><option value="answered" <?=$row['status']==='answered'?'selected':''?>>Answered</option><option value="closed" <?=$row['status']==='closed'?'selected':''?>>Closed</option></select><button class="btn">Update ticket</button></form></article><?php endforeach;?></div><?php else:?><p class="muted">No support tickets yet.</p><?php endif;?></section>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

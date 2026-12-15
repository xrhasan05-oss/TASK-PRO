<?php
require_once __DIR__.'/../includes/auth.php';
$user=require_user();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if(($_POST['action']??'')==='read'){$pdo->prepare('UPDATE notifications SET is_read=1 WHERE id=? AND (user_id=? OR user_id IS NULL)')->execute([(int)($_POST['id']??0),$user['id']]);}
 elseif(($_POST['action']??'')==='read_all'){$pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=? OR user_id IS NULL')->execute([$user['id']]);}
 redirect('/user/notifications.php');
}
$pageTitle='Notifications';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/user_nav.php';
$q=$pdo->prepare('SELECT * FROM notifications WHERE user_id=? OR user_id IS NULL ORDER BY id DESC LIMIT 100');$q->execute([$user['id']]);$rows=$q->fetchAll();
?>
<section class="card"><div class="section-title"><div><h2>Notification center</h2><p class="muted">Deposit, withdrawal, task and account updates.</p></div></div><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="read_all"><button class="btn secondary">Mark all as read</button></form><div class="notification-list" style="margin-top:16px"><?php foreach($rows as $row):?><article class="method-card"><span class="method-mark" aria-hidden="true"><?= $row['is_read']?'✓':'!' ?></span><div class="method-details" style="flex:1"><strong><?=e($row['title'])?></strong><small><?=nl2br(e($row['body']))?></small><small><?=e($row['created_at'])?></small></div><?php if(!$row['is_read']):?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?=$row['id']?>"><button class="btn secondary copy-code">Read</button></form><?php endif;?></article><?php endforeach;if(!$rows):?><p class="muted">No notifications yet.</p><?php endif;?></div></section>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

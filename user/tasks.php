<?php
require_once __DIR__.'/../includes/auth.php';$user=require_user();$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$taskId=(int)($_POST['task_id']??0);$proof=trim((string)($_POST['proof']??''));
 try{$pdo->prepare("INSERT INTO task_submissions(user_id,task_id,proof,status,reward) SELECT ?,id,?,'pending',reward FROM tasks WHERE id=? AND status='active'")->execute([$user['id'],$proof,$taskId]);flash('success','Task submitted for verification.');}catch(PDOException $e){flash('error','Task already submitted or unavailable.');}
 redirect('/user/tasks.php');
}
$pageTitle='Tasks';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/user_nav.php';
$q=$pdo->prepare("SELECT t.*, (SELECT status FROM task_submissions s WHERE s.task_id=t.id AND s.user_id=? LIMIT 1) submitted_status FROM tasks t WHERE t.status='active' ORDER BY t.id DESC");
$q->execute([$user['id']]);$tasks=$q->fetchAll();
?>
<div class="grid grid-3"><?php foreach($tasks as $t):?><div class="card"><h3><?=e($t['title'])?></h3><p class="muted"><?=e($t['description'])?></p><strong><?=money((float)$t['reward'])?></strong><?php if($t['submitted_status']):?><p><span class="badge"><?=e($t['submitted_status'])?></span></p><?php else:?><form method="post"><?=csrf_field()?><input type="hidden" name="task_id" value="<?=$t['id']?>"><?php if($t['task_link']):?><p><a class="btn secondary" target="_blank" rel="noopener" href="<?=e($t['task_link'])?>">Open Task</a></p><?php endif?><div class="field"><label>Proof / username (optional)</label><input name="proof"></div><button class="btn">Submit Completion</button></form><?php endif;?></div><?php endforeach;if(!$tasks):?><div class="card">No active tasks available.</div><?php endif;?></div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

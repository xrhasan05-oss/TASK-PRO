<?php
require_once __DIR__.'/../includes/auth.php';$admin=require_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$action=$_POST['action']??'';
 try{$pdo->beginTransaction();
 if($action==='save'){ $title=trim($_POST['title']);$desc=trim($_POST['description']);$link=trim($_POST['task_link']);$reward=(float)$_POST['reward'];$id=(int)($_POST['id']??0);if($title===''||$desc===''||$reward<0)throw new Exception('Invalid task details.');
 if($id)$pdo->prepare("UPDATE tasks SET title=?,description=?,task_link=?,reward=? WHERE id=?")->execute([$title,$desc,$link,$reward,$id]);else$pdo->prepare("INSERT INTO tasks(title,description,task_link,reward) VALUES(?,?,?,?)")->execute([$title,$desc,$link,$reward]);}
 elseif($action==='delete')$pdo->prepare('DELETE FROM tasks WHERE id=?')->execute([(int)$_POST['id']]);
 elseif($action==='approve_task'||$action==='reject_task'){
  $taskId=(int)($_POST['id']??0);
  $taskQuery=$pdo->prepare('SELECT * FROM tasks WHERE id=? FOR UPDATE');
  $taskQuery->execute([$taskId]);$task=$taskQuery->fetch();
  if(!$task)throw new RuntimeException('Task not found.');
  if($action==='approve_task'){
   if($task['status']!=='pending')throw new RuntimeException('Only pending tasks can be approved.');
   $pdo->prepare("UPDATE tasks SET status='active' WHERE id=?")->execute([$taskId]);
   if($task['owner_id'])notify($pdo,(int)$task['owner_id'],'Task approved','Your task is now live in the marketplace.','task');
  }else{
   if(!in_array($task['status'],['pending','active'],true))throw new RuntimeException('This task cannot be rejected.');
   $budget=(float)$task['reserved_budget'];
   if($task['owner_id']&&$budget>0){
    $ownerLock=$pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
    $ownerLock->execute([$task['owner_id']]);if($ownerLock->fetch()){
     $pdo->prepare('UPDATE users SET balance=balance+?,reserved_balance=GREATEST(reserved_balance-?,0) WHERE id=?')->execute([$budget,$budget,$task['owner_id']]);
     wallet_ledger($pdo,(int)$task['owner_id'],'task_reject_refund',0,$budget,'task',$taskId,'Reserved budget refunded');
     notify($pdo,(int)$task['owner_id'],'Task rejected','The task was rejected and the reserved budget was refunded.','task');
    }
   }
   $pdo->prepare("UPDATE tasks SET status='rejected',reserved_budget=0 WHERE id=?")->execute([$taskId]);
  }
 }
 elseif($action==='submission'){
  $sid=(int)($_POST['id']??0);
  $status=($_POST['status']??'')==='approved'?'approved':'rejected';
  $submissionQuery=$pdo->prepare("SELECT * FROM task_submissions WHERE id=? FOR UPDATE");
  $submissionQuery->execute([$sid]);
  $sub=$submissionQuery->fetch();
  if($sub&&$sub['status']==='pending'){
   if($status==='approved'){
    $earningUserQuery=$pdo->prepare('SELECT status,referred_by FROM users WHERE id=? FOR UPDATE');
    $earningUserQuery->execute([$sub['user_id']]);
    $earningUser=$earningUserQuery->fetch();
    if(!$earningUser||$earningUser['status']!=='active')throw new RuntimeException('This user is not active. Do not approve the task reward.');
     $taskLock=$pdo->prepare('SELECT * FROM tasks WHERE id=? FOR UPDATE');$taskLock->execute([$sub['task_id']]);$lockedTask=$taskLock->fetch();
     if(!$lockedTask||$lockedTask['status']!=='active'||(int)$lockedTask['remaining_quantity']<1)throw new RuntimeException('Task is unavailable or already filled.');
    $pdo->prepare('UPDATE users SET balance=balance+? WHERE id=?')->execute([$sub['reward'],$sub['user_id']]);
     $pdo->prepare('UPDATE users SET total_earnings=total_earnings+? WHERE id=?')->execute([(float)$sub['reward'],$sub['user_id']]);
     $pdo->prepare('UPDATE tasks SET remaining_quantity=GREATEST(remaining_quantity-1,0),reserved_budget=GREATEST(reserved_budget-?,0),status=IF(remaining_quantity-1<=0,\'completed\',status) WHERE id=?')->execute([$sub['reward'],$sub['task_id']]);
     if($lockedTask['owner_id']){
      $pdo->prepare('UPDATE users SET reserved_balance=GREATEST(reserved_balance-?,0) WHERE id=?')->execute([$sub['reward'],$lockedTask['owner_id']]);
     }
    transaction($pdo,(int)$sub['user_id'],'task',(float)$sub['reward'],'completed','Task completion reward');
    $percent=(float)setting($pdo,'task_referral_percent','5');
    if($earningUser['referred_by']&&$percent>0){
     $commissionAmount=round((float)$sub['reward']*$percent/100,2);
     if($commissionAmount>0){
      $referrerQuery=$pdo->prepare("SELECT id FROM users WHERE id=? FOR UPDATE");
      $referrerQuery->execute([$earningUser['referred_by']]);
      if($referrerQuery->fetch()){
       $pdo->prepare('INSERT INTO referral_commissions(referrer_id,referred_id,task_submission_id,earning_amount,commission_percent,commission_amount) VALUES(?,?,?,?,?,?)')->execute([$earningUser['referred_by'],$sub['user_id'],$sub['id'],$sub['reward'],$percent,$commissionAmount]);
       $pdo->prepare('UPDATE users SET balance=balance+? WHERE id=?')->execute([$commissionAmount,$earningUser['referred_by']]);
       transaction($pdo,(int)$earningUser['referred_by'],'referral',$commissionAmount,'completed','Task referral commission');
      }
     }
    }
   }
   $pdo->prepare("UPDATE task_submissions SET status=?,appeal_status=CASE WHEN appeal_status='pending' THEN ? ELSE appeal_status END WHERE id=?")->execute([$status,$status==='approved'?'accepted':'rejected',$sid]);
  }
 }
 $pdo->commit();flash('success','Tasks updated.');
 }catch(Exception $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());}redirect('/admin/tasks.php');
}
$pageTitle='Task Management';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/admin_nav.php';
$tasks=$pdo->query("SELECT * FROM tasks ORDER BY id DESC")->fetchAll();$subs=$pdo->query("SELECT s.*,u.name,t.title FROM task_submissions s JOIN users u ON u.id=s.user_id JOIN tasks t ON t.id=s.task_id WHERE s.status='pending' OR s.appeal_status='pending' ORDER BY s.id DESC")->fetchAll();
$pendingOwnerTasks=$pdo->query("SELECT t.*,u.name owner_name,u.email owner_email FROM tasks t LEFT JOIN users u ON u.id=t.owner_id WHERE t.status='pending' ORDER BY t.id DESC")->fetchAll();
?>
<section class="card" style="margin-bottom:18px"><h3>Owner-created task approvals</h3><?php if($pendingOwnerTasks):?><div class="table-wrap"><table><thead><tr><th>Task</th><th>Owner</th><th>Budget</th><th>Quantity</th><th>Proof</th><th>Actions</th></tr></thead><tbody><?php foreach($pendingOwnerTasks as $task):?><tr><td><strong><?=e($task['title'])?></strong><br><small><?=e($task['category'])?></small></td><td><?=e($task['owner_name']??'Admin')?><br><small><?=e($task['owner_email']??'')?></small></td><td><?=money((float)$task['reserved_budget'])?></td><td><?=e((string)$task['quantity'])?></td><td><?=e($task['proof_type'])?></td><td><div class="admin-inline-actions"><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="approve_task"><input type="hidden" name="id" value="<?=$task['id']?>"><button class="btn">Approve</button></form><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="reject_task"><input type="hidden" name="id" value="<?=$task['id']?>"><button class="btn danger">Reject & Refund</button></form></div></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="muted">No owner-created tasks are waiting for approval.</p><?php endif;?></section>
<div class="grid grid-2"><div class="card"><h3>Add Task</h3><form method="post"><?=csrf_field()?> <input type="hidden" name="action" value="save"><div class="field"><label>Title</label><input name="title" required></div><div class="field"><label>Description</label><textarea name="description" required></textarea></div><div class="field"><label>Task link</label><input name="task_link" type="url"></div><div class="field"><label>Reward</label><input name="reward" type="number" step="0.01" min="0" required></div><button class="btn">Add Task</button></form></div><div class="card"><h3>Pending Verifications</h3><?php foreach($subs as $s):?><article class="method-card" style="margin-bottom:10px"><div class="method-details" style="flex:1"><strong><?=e($s['title'])?></strong><small><?=e($s['name'])?></small><?php if($s['proof']):?><small>Proof: <?=e($s['proof'])?></small><?php endif;?><?php if($s['proof_file']):?><small><a target="_blank" rel="noopener" href="/<?=e($s['proof_file'])?>">Open screenshot proof</a></small><?php endif;?><?php if($s['appeal_status']==='pending'):?><small>Appeal: <?=e($s['appeal_text'])?></small><?php endif;?></div><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="submission"><input type="hidden" name="id" value="<?=$s['id']?>"><button class="btn" name="status" value="approved">Approve</button> <button class="btn danger" name="status" value="rejected">Reject</button></form></article><?php endforeach;if(!$subs):?><p class="muted">No pending submissions.</p><?php endif?></div></div>
<div class="card" style="margin-top:18px"><h3>Existing Tasks</h3><div class="table-wrap"><table><tr><th>Title</th><th>Reward</th><th>Edit</th><th>Actions</th></tr><?php foreach($tasks as $t):?><tr><td><?=e($t['title'])?></td><td><?=money((float)$t['reward'])?></td><td><form method="post" style="display:flex;gap:5px"><?=csrf_field()?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=$t['id']?>"><input name="title" value="<?=e($t['title'])?>" required><input name="description" value="<?=e($t['description'])?>" required><input name="task_link" value="<?=e($t['task_link'])?>" placeholder="Link"><input name="reward" type="number" step="0.01" value="<?=$t['reward']?>" required><button class="btn">Save</button></form></td><td><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$t['id']?>"><button class="btn danger" onclick="return confirm('Delete task?')">Delete</button></form></td></tr><?php endforeach?></table></div></div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

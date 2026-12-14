<?php
require_once __DIR__.'/../includes/auth.php';$admin=require_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$action=$_POST['action']??'';
 try{$pdo->beginTransaction();
 if($action==='save'){ $title=trim($_POST['title']);$desc=trim($_POST['description']);$link=trim($_POST['task_link']);$reward=(float)$_POST['reward'];$id=(int)($_POST['id']??0);if($title===''||$desc===''||$reward<0)throw new Exception('Invalid task details.');
 if($id)$pdo->prepare("UPDATE tasks SET title=?,description=?,task_link=?,reward=? WHERE id=?")->execute([$title,$desc,$link,$reward,$id]);else$pdo->prepare("INSERT INTO tasks(title,description,task_link,reward) VALUES(?,?,?,?)")->execute([$title,$desc,$link,$reward]);}
 elseif($action==='delete')$pdo->prepare('DELETE FROM tasks WHERE id=?')->execute([(int)$_POST['id']]);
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
    $pdo->prepare('UPDATE users SET balance=balance+? WHERE id=?')->execute([$sub['reward'],$sub['user_id']]);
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
   $pdo->prepare('UPDATE task_submissions SET status=? WHERE id=?')->execute([$status,$sid]);
  }
 }
 $pdo->commit();flash('success','Tasks updated.');
 }catch(Exception $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());}redirect('/admin/tasks.php');
}
$pageTitle='Task Management';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/admin_nav.php';
$tasks=$pdo->query("SELECT * FROM tasks ORDER BY id DESC")->fetchAll();$subs=$pdo->query("SELECT s.*,u.name,t.title FROM task_submissions s JOIN users u ON u.id=s.user_id JOIN tasks t ON t.id=s.task_id WHERE s.status='pending' ORDER BY s.id DESC")->fetchAll();
?>
<div class="grid grid-2"><div class="card"><h3>Add Task</h3><form method="post"><?=csrf_field()?> <input type="hidden" name="action" value="save"><div class="field"><label>Title</label><input name="title" required></div><div class="field"><label>Description</label><textarea name="description" required></textarea></div><div class="field"><label>Task link</label><input name="task_link" type="url"></div><div class="field"><label>Reward</label><input name="reward" type="number" step="0.01" min="0" required></div><button class="btn">Add Task</button></form></div><div class="card"><h3>Pending Verifications</h3><?php foreach($subs as $s):?><p><strong><?=e($s['title'])?></strong> - <?=e($s['name'])?><form method="post" style="display:inline"><?=csrf_field()?><input type="hidden" name="action" value="submission"><input type="hidden" name="id" value="<?=$s['id']?>"><button class="btn" name="status" value="approved">Approve</button> <button class="btn danger" name="status" value="rejected">Reject</button></form></p><?php endforeach;if(!$subs):?><p class="muted">No pending submissions.</p><?php endif?></div></div>
<div class="card" style="margin-top:18px"><h3>Existing Tasks</h3><div class="table-wrap"><table><tr><th>Title</th><th>Reward</th><th>Edit</th><th>Actions</th></tr><?php foreach($tasks as $t):?><tr><td><?=e($t['title'])?></td><td><?=money((float)$t['reward'])?></td><td><form method="post" style="display:flex;gap:5px"><?=csrf_field()?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=$t['id']?>"><input name="title" value="<?=e($t['title'])?>" required><input name="description" value="<?=e($t['description'])?>" required><input name="task_link" value="<?=e($t['task_link'])?>" placeholder="Link"><input name="reward" type="number" step="0.01" value="<?=$t['reward']?>" required><button class="btn">Save</button></form></td><td><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$t['id']?>"><button class="btn danger" onclick="return confirm('Delete task?')">Delete</button></form></td></tr><?php endforeach?></table></div></div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

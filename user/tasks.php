<?php
require_once __DIR__.'/../includes/auth.php';$user=require_user();$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if(($_POST['action']??'')==='appeal'){
  $submissionId=(int)($_POST['submission_id']??0);$appeal=trim((string)($_POST['appeal_text']??''));
  try{if($appeal==='')throw new RuntimeException('Appeal text is required.');$q=$pdo->prepare("UPDATE task_submissions SET appeal_text=?,appeal_status='pending' WHERE id=? AND user_id=? AND status='rejected' AND appeal_status='none'");$q->execute([$appeal,$submissionId,$user['id']]);if(!$q->rowCount())throw new RuntimeException('Appeal cannot be submitted.');flash('success','Appeal submitted for review.');}catch(Throwable $e){flash('error',$e->getMessage());}redirect('/user/tasks.php');
 }
 $taskId=(int)($_POST['task_id']??0);$proof=trim((string)($_POST['proof']??''));
 try{
  $pdo->beginTransaction();
  $taskQuery=$pdo->prepare("SELECT * FROM tasks WHERE id=? AND status='active' FOR UPDATE");$taskQuery->execute([$taskId]);$task=$taskQuery->fetch();
  if(!$task)throw new RuntimeException('Task is unavailable.');
  if((int)$task['owner_id']===(int)$user['id'])throw new RuntimeException('You cannot submit your own task.');
  $done=$pdo->prepare('SELECT id FROM task_submissions WHERE user_id=? AND task_id=?');$done->execute([$user['id'],$taskId]);
  if($done->fetch())throw new RuntimeException('You have already submitted this task.');
  if((int)$task['remaining_quantity']<1)throw new RuntimeException('This task has no available positions.');
  $proofFile=null;
  if(!empty($_FILES['proof_file']['name'])){
   $file=$_FILES['proof_file'];
   if($file['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Proof upload failed.');
   if($file['size']>4*1024*1024)throw new RuntimeException('Proof image must be smaller than 4 MB.');
   $check=getimagesize($file['tmp_name']);
   if($check===false||!in_array($check['mime']??'',['image/jpeg','image/png','image/webp'],true))throw new RuntimeException('Only JPG, PNG or WebP proof images are allowed.');
   $dir=__DIR__.'/../uploads/submissions';if(!is_dir($dir)&&!mkdir($dir,0750,true))throw new RuntimeException('Upload directory could not be created.');
   $ext=$check['mime']==='image/png'?'png':($check['mime']==='image/webp'?'webp':'jpg');
   $proofFile='uploads/submissions/'.bin2hex(random_bytes(16)).'.'.$ext;
   if(!move_uploaded_file($file['tmp_name'],__DIR__.'/../'.$proofFile))throw new RuntimeException('Could not save proof.');
  }
  $stmt=$pdo->prepare("INSERT INTO task_submissions(user_id,task_id,proof,proof_type,proof_file,status,reward) VALUES(?,?,?,?,?,'pending',?)");
  $stmt->execute([$user['id'],$taskId,$proof,$task['proof_type'],$proofFile,$task['reward']]);
  $pdo->commit();flash('success','Task submitted for verification.');
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if(isset($proofFile)&&$proofFile&&is_file(__DIR__.'/../'.$proofFile))@unlink(__DIR__.'/../'.$proofFile);flash('error',$e->getMessage());}
 redirect('/user/tasks.php');
}
$pageTitle='Tasks';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/user_nav.php';
$q=$pdo->prepare("SELECT t.*, (SELECT status FROM task_submissions s WHERE s.task_id=t.id AND s.user_id=? LIMIT 1) submitted_status,
 (SELECT COUNT(*) FROM task_boosts tb WHERE tb.task_id=t.id AND tb.status='active' AND tb.ends_at>NOW()) boosted
 FROM tasks t WHERE t.status='active' ORDER BY boosted DESC,t.id DESC");
$q->execute([$user['id']]);$tasks=$q->fetchAll();
?>
<div class="grid grid-3"><?php foreach($tasks as $t):?><div class="card"><?php if(!empty($t['boosted'])):?><span class="badge">Boosted</span><?php endif;?>
<h3><?=e($t['title'])?></h3><p class="muted"><?=e($t['description'])?></p><strong><?=money((float)$t['reward'])?></strong> · <small><?=e((string)$t['remaining_quantity'])?> available</small><p><a class="btn secondary" href="/user/task_details.php?id=<?=$t['id']?>">View details</a></p><?php if($t['submitted_status']):?><p><span class="badge"><?=e($t['submitted_status'])?></span></p><?php else:?><form method="post" enctype="multipart/form-data"><?=csrf_field()?><input type="hidden" name="task_id" value="<?=$t['id']?>"><?php if($t['task_link']):?><p><a class="btn secondary" target="_blank" rel="noopener" href="<?=e($t['task_link'])?>">Open Task</a></p><?php endif?><div class="field"><label>Proof / username (optional)</label><input name="proof"></div><?php if(in_array($t['proof_type'],['screenshot','both'],true)):?><div class="field"><label>Screenshot proof</label><input type="file" name="proof_file" accept="image/jpeg,image/png,image/webp"></div><?php endif?><button class="btn">Submit Completion</button></form><?php endif;?></div><?php endforeach;if(!$tasks):?><div class="card">No active tasks available.</div><?php endif;?></div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

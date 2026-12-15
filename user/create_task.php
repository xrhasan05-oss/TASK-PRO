<?php
require_once __DIR__.'/../includes/auth.php';
$user=require_user();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $title=trim((string)($_POST['title']??''));
 $category=trim((string)($_POST['category']??'General'));
 $link=trim((string)($_POST['task_link']??''));
 $description=trim((string)($_POST['description']??''));
 $instructions=trim((string)($_POST['instructions']??''));
 $additional=trim((string)($_POST['additional_info']??''));
 $reward=(float)($_POST['reward']??0);
 $quantity=(int)($_POST['quantity']??0);
 $proofType=(string)($_POST['proof_type']??'screenshot');
 try{
  if(strlen($title)<3||strlen($description)<10||$reward<=0||$quantity<1)throw new RuntimeException('Enter a valid title, description, reward and quantity.');
  if(!in_array($proofType,['screenshot','text','link','both'],true))throw new RuntimeException('Invalid proof type.');
  if($link!==''&&!filter_var($link,FILTER_VALIDATE_URL))throw new RuntimeException('Enter a valid task link.');
  $budget=round($reward*$quantity,2);
  $pdo->beginTransaction();
  $lock=$pdo->prepare('SELECT balance,reserved_balance,status FROM users WHERE id=? FOR UPDATE');
  $lock->execute([$user['id']]);
  $wallet=$lock->fetch();
  if(!$wallet||$wallet['status']!=='active')throw new RuntimeException('Only active accounts can create tasks.');
  if((float)$wallet['balance']<$budget)throw new RuntimeException('Available balance is insufficient. Required budget: '.money($budget));
  $pdo->prepare('UPDATE users SET balance=balance-?,reserved_balance=reserved_balance+? WHERE id=?')->execute([$budget,$budget,$user['id']]);
  $stmt=$pdo->prepare("INSERT INTO tasks(title,description,task_link,reward,owner_id,category,quantity,remaining_quantity,proof_type,instructions,additional_info,reserved_budget,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)");
  $stmt->execute([$title,$description,$link?:null,$reward,$user['id'],$category,$quantity,$quantity,$proofType,$instructions,$additional,$budget,'pending']);
  $taskId=(int)$pdo->lastInsertId();
  transaction($pdo,$user['id'],'task',$budget,'pending','Task budget reserved');
  wallet_ledger($pdo,$user['id'],'task_reserve',$budget,0,'task',$taskId,'Budget reserved for task');
  notify($pdo,$user['id'],'Task submitted','Your task is pending admin approval.','task');
  $pdo->commit();
  flash('success','Task submitted. Budget reserved while it awaits approval.');
 }catch(Throwable $e){
  if($pdo->inTransaction())$pdo->rollBack();
  flash('error',$e->getMessage());
 }
 redirect('/user/create_task.php');
}
$pageTitle='Create Task';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/user_nav.php';
$history=$pdo->prepare("SELECT * FROM tasks WHERE owner_id=? ORDER BY id DESC");
$history->execute([$user['id']]);$history=$history->fetchAll();
$reward=(float)($_POST['reward']??0);
$quantity=(int)($_POST['quantity']??0);
?>
<section class="dashboard-intro"><div><p class="eyebrow">TASK CREATOR</p><h1>Launch a new task</h1><p class="muted">The full budget is reserved until an admin approves or rejects it.</p></div></section>
<section class="grid grid-2 activation-layout"><div class="card"><h2>Task details</h2><form method="post"><?=csrf_field()?><div class="field"><label>Task title</label><input name="title" maxlength="180" required></div><div class="field"><label>Category</label><input name="category" maxlength="80" value="General" required></div><div class="field"><label>Task link</label><input name="task_link" type="url" placeholder="https://"></div><div class="field"><label>Description</label><textarea name="description" maxlength="5000" required></textarea></div><div class="field"><label>Worker instructions</label><textarea name="instructions" maxlength="5000"></textarea></div><div class="field"><label>Additional information</label><textarea name="additional_info" maxlength="2000"></textarea></div></div><div class="card"><h2>Reward & proof</h2><div class="field"><label>Reward per worker</label><input id="taskReward" name="reward" type="number" min="0.01" step="0.01" required></div><div class="field"><label>Number of workers</label><input id="taskQuantity" name="quantity" type="number" min="1" step="1" required></div><div class="field"><label>Proof type</label><select name="proof_type"><option value="screenshot">Screenshot</option><option value="text">Text</option><option value="link">Link</option><option value="both">Screenshot + text</option></select></div><div class="task-budget-preview"><small>Total reserved budget</small><strong id="taskBudgetPreview">৳0.00</strong><small>Available: <?=money((float)$user['balance'])?></small></div><button class="btn full">Submit for admin approval</button></div></form></section>
<section class="card activation-history"><h2>My tasks</h2><?php if($history):?><div class="table-wrap"><table><thead><tr><th>Task</th><th>Reward</th><th>Quantity</th><th>Reserved budget</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach($history as $task):?><tr><td><?=e($task['title'])?></td><td><?=money((float)$task['reward'])?></td><td><?=e((string)$task['quantity'])?></td><td><?=money((float)$task['reserved_budget'])?></td><td><span class="badge <?=e(in_array($task['status'],['pending','inactive'],true)?'pending':($task['status']==='rejected'||$task['status']==='cancelled'?'blocked':''))?>"><?=e(ucfirst($task['status']))?></span></td><td><?=e($task['created_at'])?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="muted">You have not created a task yet.</p><?php endif;?></section>
<script>
document.addEventListener('DOMContentLoaded',()=>{const r=document.getElementById('taskReward'),q=document.getElementById('taskQuantity'),out=document.getElementById('taskBudgetPreview');function u(){const v=(parseFloat(r?.value||0)*parseInt(q?.value||0));out.textContent='৳'+(Number.isFinite(v)?v:0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2})}r?.addEventListener('input',u);q?.addEventListener('input',u)});
</script>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

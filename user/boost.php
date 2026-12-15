<?php
require_once __DIR__.'/../includes/auth.php';
$user=require_user();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$taskId=(int)($_POST['task_id']??0);$packageId=(int)($_POST['package_id']??0);
 try{
  $pdo->beginTransaction();
  $taskQuery=$pdo->prepare("SELECT * FROM tasks WHERE id=? AND owner_id=? AND status='active' FOR UPDATE");$taskQuery->execute([$taskId,$user['id']]);$task=$taskQuery->fetch();
  if(!$task)throw new RuntimeException('Only active tasks owned by you can be boosted.');
  $packageQuery=$pdo->prepare("SELECT * FROM boost_packages WHERE id=? AND status='active' FOR UPDATE");$packageQuery->execute([$packageId]);$package=$packageQuery->fetch();
  if(!$package)throw new RuntimeException('Boost package unavailable.');
  $walletQuery=$pdo->prepare('SELECT balance FROM users WHERE id=? FOR UPDATE');$walletQuery->execute([$user['id']]);$balance=(float)$walletQuery->fetchColumn();
  $price=(float)$package['price'];if($balance<$price)throw new RuntimeException('Available balance is insufficient.');
  $pdo->prepare('UPDATE users SET balance=balance-? WHERE id=?')->execute([$price,$user['id']]);
  $now=$pdo->query('SELECT NOW()')->fetchColumn();
  $pdo->prepare("INSERT INTO task_boosts(task_id,user_id,package_id,package_name,amount,starts_at,ends_at,status) VALUES(?,?,?,?,?,NOW(),DATE_ADD(NOW(),INTERVAL ? MINUTE),'active')")->execute([$taskId,$user['id'],$packageId,$package['name'],$price,(int)$package['duration_minutes']]);
  wallet_ledger($pdo,$user['id'],'task_boost',$price,0,'task',$taskId,'Boost package: '.$package['name']);
  transaction($pdo,$user['id'],'admin',-$price,'completed','Task boost charge');
  notify($pdo,$user['id'],'Task boosted','Your task boost is now active.','task');
  $pdo->commit();flash('success','Task boosted successfully.');
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());}
 redirect('/user/boost.php');
}
$pageTitle='Boost Tasks';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/user_nav.php';
$packages=$pdo->query("SELECT * FROM boost_packages WHERE status='active' ORDER BY price")->fetchAll();
$tasks=$pdo->prepare("SELECT * FROM tasks WHERE owner_id=? AND status='active' ORDER BY id DESC");$tasks->execute([$user['id']]);$tasks=$tasks->fetchAll();
$boosts=$pdo->prepare("SELECT tb.*,t.title FROM task_boosts tb JOIN tasks t ON t.id=tb.task_id WHERE tb.user_id=? ORDER BY tb.id DESC LIMIT 30");$boosts->execute([$user['id']]);$boosts=$boosts->fetchAll();
?>
<section class="dashboard-intro"><div><p class="eyebrow">TASK BOOST</p><h1>Get more visibility</h1><p class="muted">Boost an active task and place it near the top of the marketplace.</p></div></section><section class="grid grid-3"><?php foreach($packages as $p):$minutes=(int)$p['duration_minutes'];if($minutes<60){$durationLabel=$minutes.' minutes';}elseif($minutes%1440===0){$durationLabel=(string)($minutes/1440).' days';}else{$durationLabel=(string)($minutes/60).' hours';}?><div class="card"><span class="activation-kicker"><?=e($p['name'])?></span><h2><?=money((float)$p['price'])?></h2><p class="muted"><?=e($durationLabel)?></p><?php if($tasks):?><form method="post"><?=csrf_field()?><input type="hidden" name="package_id" value="<?=$p['id']?>"><div class="field"><label>Choose task</label><select name="task_id" required><?php foreach($tasks as $t):?><option value="<?=$t['id']?>"><?=e($t['title'])?></option><?php endforeach;?></select></div><button class="btn full">Boost task</button></form><?php else:?><button class="btn full" disabled>No active owned task</button><?php endif;?></div><?php endforeach;?></section><section class="card activation-history"><h2>Boost history</h2><?php if($boosts):?><div class="table-wrap"><table><thead><tr><th>Task</th><th>Package</th><th>Amount</th><th>Starts</th><th>Ends</th><th>Status</th></tr></thead><tbody><?php foreach($boosts as $b):?><tr><td><?=e($b['title'])?></td><td><?=e($b['package_name'])?></td><td><?=money((float)$b['amount'])?></td><td><?=e($b['starts_at'])?></td><td><?=e($b['ends_at'])?></td><td><?=e($b['status'])?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="muted">No boosts purchased yet.</p><?php endif;?></section>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

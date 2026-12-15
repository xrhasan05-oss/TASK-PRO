<?php
require_once __DIR__.'/../includes/auth.php';
$user=require_user();
$taskId=(int)($_GET['id']??0);
$q=$pdo->prepare("SELECT t.*,u.name owner_name,(SELECT COUNT(*) FROM task_submissions s WHERE s.task_id=t.id AND s.user_id=? ) submitted,(SELECT COUNT(*) FROM task_boosts tb WHERE tb.task_id=t.id AND tb.status='active' AND tb.ends_at>NOW()) boosted FROM tasks t LEFT JOIN users u ON u.id=t.owner_id WHERE t.id=?");
$q->execute([$user['id'],$taskId]);$task=$q->fetch();
if(!$task)redirect('/user/tasks.php');
$pageTitle='Task Details';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/user_nav.php';
?>
<section class="grid grid-2 activation-layout"><article class="card"><span class="activation-kicker"><?=e($task['category'])?></span><h1><?=e($task['title'])?></h1><p class="muted"><?=nl2br(e($task['description']))?></p><div class="activation-payment-grid"><div><small>Reward</small><strong><?=money((float)$task['reward'])?></strong></div><div><small>Available positions</small><strong><?=e((string)$task['remaining_quantity'])?></strong></div><div><small>Proof type</small><strong><?=e(ucfirst($task['proof_type']))?></strong></div><div><small>Posted by</small><strong><?=e($task['owner_name']??'Admin')?></strong></div></div><?php if(!empty($task['instructions'])):?><h3>Instructions</h3><p><?=nl2br(e($task['instructions']))?></p><?php endif;?><?php if(!empty($task['additional_info'])):?><h3>Additional information</h3><p><?=nl2br(e($task['additional_info']))?></p><?php endif;?></article><aside class="card"><span class="badge <?=$task['boosted']?'':'pending'?>"><?=$task['boosted']?'Boosted':'Standard task'?></span><h2><?=money((float)$task['reward'])?></h2><p class="muted">Reward for each approved submission.</p><?php if($task['submitted']):?><button class="btn full" disabled>Already submitted</button><?php elseif((int)$task['remaining_quantity']<1):?><button class="btn full" disabled>Positions filled</button><?php elseif((int)$task['owner_id']===(int)$user['id']):?><button class="btn full" disabled>This is your task</button><?php else:?><a class="btn full" href="/user/tasks.php?task=<?=$task['id']?>">Submit this task</a><?php endif;?></aside></section>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

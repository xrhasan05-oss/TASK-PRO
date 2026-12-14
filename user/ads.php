<?php
require_once __DIR__.'/../includes/auth.php';$user=require_user();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$adId=(int)($_POST['ad_id']??0); $nonce=(string)($_POST['nonce']??'');
 if (empty($_SESSION['ad_nonce']) || !hash_equals((string)$_SESSION['ad_nonce'], $nonce)) throw new Exception('Invalid ad completion session.');
 unset($_SESSION['ad_nonce']);
 try{
  $pdo->beginTransaction();
  $stmt=$pdo->prepare("SELECT * FROM ads WHERE id=? AND status='active' FOR UPDATE");$stmt->execute([$adId]);$ad=$stmt->fetch();
  if(!$ad)throw new Exception('Ad unavailable.');
  $count=$pdo->prepare("SELECT COUNT(*) FROM ad_views WHERE user_id=? AND ad_id=? AND view_date=CURDATE()");$count->execute([$user['id'],$adId]);
  if((int)$count->fetchColumn()>=(int)$ad['daily_limit'])throw new Exception('Daily ad limit reached.');
  $view=$pdo->prepare('INSERT INTO ad_views(user_id,ad_id,view_date,nonce) VALUES(?,?,CURDATE(),?)');$view->execute([$user['id'],$adId,$nonce]);
  $pdo->prepare('UPDATE users SET balance=balance+? WHERE id=?')->execute([(float)$ad['reward'],$user['id']]);
  transaction($pdo,(int)$user['id'],'ad',(float)$ad['reward'],'completed','Ad reward: '.$ad['name']);
  $pdo->commit();flash('success','Ad reward added.');
 }catch(Exception $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());}
 redirect('/user/ads.php');
}
$pageTitle='Watch Ads';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/user_nav.php';
$ads=$pdo->query("SELECT * FROM ads WHERE status='active'")->fetchAll();
?>
<div class="grid grid-3"><?php foreach($ads as $ad):
$q=$pdo->prepare("SELECT COUNT(*) FROM ad_views WHERE user_id=? AND ad_id=? AND view_date=CURDATE()");$q->execute([$user['id'],$ad['id']]);$used=(int)$q->fetchColumn();$nonce=bin2hex(random_bytes(16)); $_SESSION['ad_nonce']=$nonce;?>
<div class="card"><h3><?=e($ad['name'])?></h3><p class="muted"><?=e($ad['provider'])?> · Reward <?=money((float)$ad['reward'])?></p><?php if($ad['ad_code']):?><div><?=html_entity_decode($ad['ad_code'])?></div><?php endif?><p><?= $used ?> / <?= (int)$ad['daily_limit'] ?> watched today</p><?php if($used<(int)$ad['daily_limit']):?><form method="post"><?=csrf_field()?> <input type="hidden" name="ad_id" value="<?=$ad['id']?>"><input type="hidden" name="nonce" value="<?=$nonce?>"><button class="btn ad-complete" disabled>Wait 10s</button></form><?php else:?><button class="btn secondary" disabled>Daily Limit Reached</button><?php endif;?></div>
<?php endforeach;if(!$ads):?><div class="card">No ads are currently available.</div><?php endif;?></div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

<?php
require_once __DIR__.'/../includes/auth.php';$user=require_user();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();try{$pdo->beginTransaction();$stmt=$pdo->prepare('SELECT * FROM users WHERE id=? FOR UPDATE');$stmt->execute([$user['id']]);$u=$stmt->fetch();$today=date('Y-m-d');
 if($u['last_login_bonus']===$today)throw new Exception('Daily bonus already claimed.');
 $amount=(float)setting($pdo,'daily_bonus','10');$pdo->prepare('UPDATE users SET balance=balance+?,last_login_bonus=? WHERE id=?')->execute([$amount,$today,$u['id']]);$pdo->prepare('INSERT INTO daily_bonus(user_id,bonus_date,amount) VALUES(?,?,?)')->execute([$u['id'],$today,$amount]);transaction($pdo,$u['id'],'bonus',$amount,'completed','Daily check-in bonus');$pdo->commit();flash('success','Daily bonus claimed: '.money($amount));}catch(Exception $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());}redirect('/user/bonus.php');
}
$pageTitle='Daily Bonus';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/user_nav.php';
$q=$pdo->prepare("SELECT * FROM daily_bonus WHERE user_id=? ORDER BY bonus_date DESC LIMIT 30");$q->execute([$user['id']]);$history=$q->fetchAll();
?>
<div class="card hero"><h2>Today's Bonus: <?=money((float)setting($pdo,'daily_bonus','10'))?></h2><form method="post"><?=csrf_field()?><button class="btn" style="background:white;color:#6157df">Check In Now</button></form></div><div class="card" style="margin-top:18px"><h3>Bonus History</h3><div class="table-wrap"><table><tr><th>Date</th><th>Amount</th></tr><?php foreach($history as $h):?><tr><td><?=$h['bonus_date']?></td><td><?=money((float)$h['amount'])?></td></tr><?php endforeach;?></table></div></div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

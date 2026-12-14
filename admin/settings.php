<?php
require_once __DIR__.'/../includes/auth.php';$admin=require_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $keys=['site_name','minimum_withdraw','daily_bonus','activation_fee','activation_referral_commission','task_referral_percent','telegram_support'];
 try{
  $values=[];
  foreach($keys as $key){
   $value=trim((string)($_POST[$key]??''));
   if(in_array($key,['minimum_withdraw','daily_bonus','activation_fee','activation_referral_commission','task_referral_percent'],true)){
    if(!is_numeric($value)||!is_finite((float)$value)||(float)$value<0)throw new RuntimeException('Amounts and percentages must be valid non-negative numbers.');
    $number=(float)$value;
    if($key==='task_referral_percent'&&$number>100)throw new RuntimeException('Task referral commission cannot exceed 100%.');
    $value=number_format($number,2,'.','');
   }
   $values[$key]=$value;
  }
  if((float)$values['activation_referral_commission']>(float)$values['activation_fee'])throw new RuntimeException('Activation referral commission cannot exceed the activation fee.');
  $q=$pdo->prepare("INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
  foreach($values as $key=>$value)$q->execute([$key,$value]);
  flash('success','Settings saved.');
 }catch(Throwable $e){flash('error',$e->getMessage());}
 redirect('/admin/settings.php');
}
$pageTitle='Website Settings';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/admin_nav.php';
?><div class="card" style="max-width:760px"><form method="post"><?=csrf_field()?><?php foreach(['site_name'=>'Site Name','minimum_withdraw'=>'Minimum Withdrawal','daily_bonus'=>'Daily Bonus Amount','activation_fee'=>'One-time Account Activation Fee','activation_referral_commission'=>'Referral Commission on Activation','task_referral_percent'=>'Commission on Approved Task Earnings (%)','telegram_support'=>'Telegram Support URL'] as $k=>$label):?><div class="field"><label><?=$label?></label><input name="<?=$k?>" value="<?=e(setting($pdo,$k,$k==='activation_referral_commission'?'10':($k==='task_referral_percent'?'5':($k==='activation_fee'?'20':''))))?>" <?=in_array($k,['minimum_withdraw','daily_bonus','activation_fee','activation_referral_commission','task_referral_percent'],true)?'type=number min=0 step=0.01':''?>></div><?php endforeach?><p class="muted">Activation commission cannot exceed the activation fee. Task commission applies only after a task submission is approved by admin.</p><button class="btn">Save Settings</button></form></div><?php require_once __DIR__.'/../includes/footer.php'; ?>

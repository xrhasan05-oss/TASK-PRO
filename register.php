<?php
require_once __DIR__.'/includes/bootstrap.php';
if (!empty($_SESSION['user_id'])) redirect('/user/dashboard.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 $name=trim((string)($_POST['name']??'')); $email=strtolower(trim((string)($_POST['email']??'')));
 $password=(string)($_POST['password']??''); $ref=trim((string)($_POST['referral']??$_GET['ref']??''));
 if (strlen($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8) $error='A valid name, email and 8-character password are required.';
 else {
  try {
   $pdo->beginTransaction();
   $referrer=null;
   if($ref!==''){$q=$pdo->prepare('SELECT id FROM users WHERE referral_code=?');$q->execute([$ref]);$referrer=$q->fetch();}
   $unique='TAM'.strtoupper(bin2hex(random_bytes(5)));
   $code=strtoupper(bin2hex(random_bytes(5)));
   $stmt=$pdo->prepare('INSERT INTO users(unique_user_id,name,email,password_hash,referral_code,referred_by) VALUES(?,?,?,?,?,?)');
   $stmt->execute([$unique,$name,$email,password_hash($password,PASSWORD_DEFAULT),$code,$referrer['id']??null]);
   $newId=(int)$pdo->lastInsertId();
   if($referrer){
    $bonus=(float)setting($pdo,'referral_bonus','20');
    $pdo->prepare('UPDATE users SET balance=balance+? WHERE id=?')->execute([$bonus,$referrer['id']]);
    $pdo->prepare('INSERT INTO referrals(referrer_id,referred_id,bonus) VALUES(?,?,?)')->execute([$referrer['id'],$newId,$bonus]);
    transaction($pdo,(int)$referrer['id'],'referral',$bonus,'completed','Referral bonus');
   }
   $pdo->commit();
   $_SESSION['user_id']=$newId;
   session_regenerate_id(true);
   redirect('/user/dashboard.php');
  } catch(PDOException $e){if($pdo->inTransaction())$pdo->rollBack();$error=str_contains($e->getMessage(),'Duplicate')?'This email is already registered.':'Registration could not be completed.';}
 }
}
$pageTitle='Create account';require_once __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><div class="card auth-card"><h1>Create account</h1><p class="muted">Join <?=e(setting($pdo,'site_name','TASK AD MAISON'))?></p>
<?php if($error):?><p class="badge blocked"><?=e($error)?></p><?php endif;?>
<form method="post"><?=csrf_field()?><div class="field"><label>Full name</label><input name="name" required maxlength="100"></div><div class="field"><label>Email</label><input type="email" name="email" required></div><div class="field"><label>Password</label><input type="password" name="password" minlength="8" required></div><div class="field"><label>Referral code (optional)</label><input name="referral" value="<?=e((string)($_GET['ref']??''))?>"></div><button class="btn full">Create Account</button></form><p><a href="/login.php">Already have an account? Login</a></p></div></div>
<?php require_once __DIR__.'/includes/footer.php'; ?>

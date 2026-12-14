<?php
require_once __DIR__.'/includes/bootstrap.php';
$token=(string)($_GET['token']??$_POST['token']??'');$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$password=(string)($_POST['password']??'');
 if(strlen($password)<8)$error='Password must be at least 8 characters.';
 else{$hash=hash('sha256',$token);$q=$pdo->prepare('UPDATE users SET password_hash=?,reset_token=NULL,reset_expires=NULL WHERE reset_token=? AND reset_expires>NOW()');$q->execute([password_hash($password,PASSWORD_DEFAULT),$hash]);if($q->rowCount())redirect('/login.php');$error='Reset link is invalid or expired.';}
}
$pageTitle='Reset password';require_once __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><div class="card auth-card"><h1>Reset password</h1><?php if($error):?><p class="badge blocked"><?=e($error)?></p><?php endif?><form method="post"><?=csrf_field()?><input type="hidden" name="token" value="<?=e($token)?>"><div class="field"><label>New password</label><input type="password" name="password" minlength="8" required></div><button class="btn full">Update Password</button></form></div></div>
<?php require_once __DIR__.'/includes/footer.php'; ?>

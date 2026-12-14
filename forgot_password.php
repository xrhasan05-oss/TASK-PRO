<?php
require_once __DIR__.'/includes/bootstrap.php';
$message='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$email=strtolower(trim((string)($_POST['email']??'')));
 $stmt=$pdo->prepare('SELECT id FROM users WHERE email=?');$stmt->execute([$email]);$user=$stmt->fetch();
 if($user){$token=bin2hex(random_bytes(32));$pdo->prepare('UPDATE users SET reset_token=?,reset_expires=DATE_ADD(NOW(),INTERVAL 1 HOUR) WHERE id=?')->execute([hash('sha256',$token),$user['id']]);$message='Password reset link: /reset_password.php?token='.$token;}
 else{$message='If the email exists, reset instructions are available.';}
}
$pageTitle='Forgot password';require_once __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><div class="card auth-card"><h1>Forgot password</h1><?php if($message):?><p><?=e($message)?></p><?php endif?><form method="post"><?=csrf_field()?><div class="field"><label>Email</label><input type="email" name="email" required></div><button class="btn full">Continue</button></form></div></div>
<?php require_once __DIR__.'/includes/footer.php'; ?>

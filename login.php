<?php
require_once __DIR__.'/includes/bootstrap.php';
if (!empty($_SESSION['user_id'])) redirect('/user/dashboard.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $email=strtolower(trim((string)($_POST['email']??''))); $password=(string)($_POST['password']??'');
 $_SESSION['login_attempts']=($_SESSION['login_attempts']??0)+1;
 if($_SESSION['login_attempts']>8){$error='Too many login attempts. Please try again later.';}
 else{
 $stmt=$pdo->prepare('SELECT * FROM users WHERE email=?');$stmt->execute([$email]);$user=$stmt->fetch();
 if(!$user || $user['status']!=='active' || !password_verify($password,$user['password_hash'])){$error='Invalid credentials or blocked account.';}
 else{$_SESSION['login_attempts']=0;session_regenerate_id(true);$_SESSION['user_id']=$user['id'];redirect($user['status']==='active'?'/user/dashboard.php':'/user/activation.php');}
 }
}
$pageTitle='Login';require_once __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><div class="card auth-card"><h1>Welcome back</h1><p class="muted">Login to your dashboard</p><?php if($error):?><p class="badge blocked"><?=e($error)?></p><?php endif;?><form method="post"><?=csrf_field()?> <div class="field"><label>Email</label><input type="email" name="email" required></div><div class="field"><label>Password</label><input type="password" name="password" required></div><button class="btn full">Login</button></form><p><a href="/forgot_password.php">Forgot password?</a> · <a href="/register.php">Create account</a></p></div></div>
<?php require_once __DIR__.'/includes/footer.php'; ?>

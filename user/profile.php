<?php
require_once __DIR__.'/../includes/auth.php';$user=require_user();
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$name=trim((string)($_POST['name']??''));$password=(string)($_POST['password']??'');if(strlen($name)>=2){$pdo->prepare('UPDATE users SET name=?'.($password!==''?',password_hash=?':'').' WHERE id=?')->execute($password!==''?[$name,password_hash($password,PASSWORD_DEFAULT),$user['id']]:[$name,$user['id']]);flash('success','Profile updated.');redirect('/user/profile.php');}}
$pageTitle='Profile';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/user_nav.php';
?>
<div class="card" style="max-width:600px"><form method="post"><?=csrf_field()?> <div class="field"><label>Unique User ID</label><input value="<?=$user['unique_user_id']?>" disabled></div><div class="field"><label>Name</label><input name="name" value="<?=e($user['name'])?>" required></div><div class="field"><label>Email</label><input value="<?=e($user['email'])?>" disabled></div><div class="field"><label>New Password (optional)</label><input type="password" name="password" minlength="8"></div><button class="btn">Save Profile</button></form></div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

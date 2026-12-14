<?php
require_once __DIR__.'/../includes/auth.php';$admin=require_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$id=(int)$_POST['id'];$action=$_POST['action']??'';
 try{$pdo->beginTransaction();
 if($action==='status'){$status=$_POST['status']==='blocked'?'blocked':'active';$pdo->prepare('UPDATE users SET status=? WHERE id=?')->execute([$status,$id]);}
 elseif($action==='balance'){ $delta=(float)$_POST['delta'];if(!is_finite($delta)||$delta===0.0)throw new Exception('Invalid amount.');$pdo->prepare('UPDATE users SET balance=balance+? WHERE id=?')->execute([$delta,$id]);transaction($pdo,$id,'admin',$delta,'completed',$delta>0?'Admin balance add':'Admin balance remove');}
 elseif($action==='delete'){$pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);}
 $pdo->commit();flash('success','User updated.');
 }catch(Exception $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());}redirect('/admin/users.php');}
$pageTitle='User Management';require_once __DIR__.'/../includes/header.php';require_once __DIR__.'/../includes/admin_nav.php';
$rows=$pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
?><div class="card"><div class="table-wrap"><table><tr><th>ID</th><th>Name</th><th>Email</th><th>Balance</th><th>Status</th><th>Actions</th></tr><?php foreach($rows as $u):?><tr><td><?=$u['unique_user_id']?></td><td><?=e($u['name'])?></td><td><?=e($u['email'])?></td><td><?=money((float)$u['balance'])?></td><td><span class="badge <?=e($u['status']==='blocked'?'blocked':'')?>"><?=$u['status']?></span></td><td><form method="post" style="display:flex;gap:5px"><?=csrf_field()?><input type="hidden" name="id" value="<?=$u['id']?>"><select name="status"><option value="active">Active</option><option value="blocked">Blocked</option></select><button class="btn" name="action" value="status">Set</button><input name="delta" type="number" step="0.01" placeholder="+/-" style="width:90px"><button class="btn" name="action" value="balance">Balance</button><button class="btn danger" name="action" value="delete" onclick="return confirm('Delete this user?')">Delete</button></form></td></tr><?php endforeach?></table></div></div><?php require_once __DIR__.'/../includes/footer.php'; ?>

<?php
require_once __DIR__.'/../includes/auth.php';
$admin=require_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=(string)($_POST['action']??'');
 try{
  if(in_array($action,['add','update'],true)){
   $id=(int)($_POST['id']??0);$name=trim((string)($_POST['name']??''));$minutes=(int)($_POST['duration_minutes']??0);$price=(float)($_POST['price']??0);
   if($name===''||$minutes<1||$price<0)throw new RuntimeException('Enter a valid package name, duration and price.');
   if($action==='update'){$pdo->prepare('UPDATE boost_packages SET name=?,duration_minutes=?,price=? WHERE id=?')->execute([$name,$minutes,$price,$id]);}else{$pdo->prepare("INSERT INTO boost_packages(name,duration_minutes,price,status) VALUES(?,?,?,'active')")->execute([$name,$minutes,$price]);}
   flash('success','Boost package saved.');
  }elseif($action==='toggle'){$pdo->prepare("UPDATE boost_packages SET status=IF(status='active','inactive','active') WHERE id=?")->execute([(int)($_POST['id']??0)]);flash('success','Package status updated.');
  }elseif($action==='delete'){$pdo->prepare('DELETE FROM boost_packages WHERE id=?')->execute([(int)($_POST['id']??0)]);flash('success','Package deleted.');
  }
 }catch(Throwable $e){flash('error',$e->getMessage());}
 redirect('/admin/boost.php');
}
$pageTitle='Boost Packages';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/admin_nav.php';
$editId=(int)($_GET['edit']??0);$edit=null;if($editId){$q=$pdo->prepare('SELECT * FROM boost_packages WHERE id=?');$q->execute([$editId]);$edit=$q->fetch();}
$packages=$pdo->query('SELECT * FROM boost_packages ORDER BY price')->fetchAll();
$active=$pdo->query("SELECT tb.*,t.title,u.name owner_name FROM task_boosts tb JOIN tasks t ON t.id=tb.task_id JOIN users u ON u.id=tb.user_id WHERE tb.status='active' AND tb.ends_at>NOW() ORDER BY tb.ends_at DESC")->fetchAll();
?>
<section class="grid grid-2"><div class="card"><h2><?=$edit?'Edit':'Create'?> boost package</h2><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="<?=$edit?'update':'add'?>"><input type="hidden" name="id" value="<?=(int)($edit['id']??0)?>"><div class="field"><label>Package name</label><input name="name" maxlength="100" required value="<?=e($edit['name']??'')?>"></div><div class="field"><label>Duration (minutes)</label><input name="duration_minutes" type="number" min="1" value="<?=$edit?(int)$edit['duration_minutes']:'60'?>"></div><div class="field"><label>Price</label><input name="price" type="number" min="0" step="0.01" value="<?=$edit?(float)$edit['price']:'10'?>"></div><button class="btn"><?=$edit?'Save package':'Add package'?></button></form></div><div class="card"><h2>Boost packages</h2><div class="table-wrap"><table><thead><tr><th>Name</th><th>Duration</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($packages as $p):?><tr><td><?=e($p['name'])?></td><td><?=(int)$p['duration_minutes']?> min</td><td><?=money((float)$p['price'])?></td><td><?=e($p['status'])?></td><td><div class="admin-inline-actions"><a class="btn secondary" href="?edit=<?=$p['id']?>">Edit</a><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$p['id']?>"><button class="btn secondary"><?=$p['status']==='active'?'Disable':'Enable'?></button></form><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$p['id']?>"><button class="btn danger">Delete</button></form></div></td></tr><?php endforeach;?></tbody></table></div></div></section><section class="card" style="margin-top:18px"><h2>Active boosts</h2><?php if($active):?><div class="table-wrap"><table><thead><tr><th>Task</th><th>Owner</th><th>Package</th><th>Ends</th></tr></thead><tbody><?php foreach($active as $b):?><tr><td><?=e($b['title'])?></td><td><?=e($b['owner_name'])?></td><td><?=e($b['package_name'])?></td><td><?=e($b['ends_at'])?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="muted">No active task boosts.</p><?php endif;?></section>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

<?php
require_once __DIR__.'/../includes/auth.php';
$admin=require_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $action=(string)($_POST['action']??'');
 try{
  if(in_array($action,['add','update'],true)){
   $id=(int)($_POST['id']??0);$name=trim((string)($_POST['name']??''));$instructions=trim((string)($_POST['instructions']??''));$logo=trim((string)($_POST['logo']??''));$min=(float)($_POST['min_amount']??100);$max=(float)($_POST['max_amount']??100000);$fee=(float)($_POST['fee']??0);
   if($name===''||$min<0||$max<$min||$fee<0)throw new RuntimeException('Enter a valid method name, limits and fee.');
   if($action==='update'){$pdo->prepare('UPDATE withdrawal_methods SET name=?,logo=?,instructions=?,min_amount=?,max_amount=?,fee=? WHERE id=?')->execute([$name,$logo,$instructions,$min,$max,$fee,$id]);}else{$pdo->prepare("INSERT INTO withdrawal_methods(name,logo,instructions,min_amount,max_amount,fee,status) VALUES(?,?,?,?,?,?,'active')")->execute([$name,$logo,$instructions,$min,$max,$fee]);}
   flash('success','Withdrawal method saved.');
  }elseif($action==='toggle'){$pdo->prepare("UPDATE withdrawal_methods SET status=IF(status='active','inactive','active') WHERE id=?")->execute([(int)($_POST['id']??0)]);flash('success','Method status updated.');
  }elseif($action==='delete'){$pdo->prepare('DELETE FROM withdrawal_methods WHERE id=?')->execute([(int)($_POST['id']??0)]);flash('success','Method deleted.');
  }
 }catch(Throwable $e){flash('error',$e->getMessage());}
 redirect('/admin/withdrawal_methods.php');
}
$pageTitle='Withdrawal Methods';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/admin_nav.php';
$editId=(int)($_GET['edit']??0);$edit=null;if($editId){$q=$pdo->prepare('SELECT * FROM withdrawal_methods WHERE id=?');$q->execute([$editId]);$edit=$q->fetch();}
$methods=$pdo->query('SELECT * FROM withdrawal_methods ORDER BY id DESC')->fetchAll();
?>
<section class="grid grid-2"><div class="card"><h2><?=$edit?'Edit':'Add'?> withdrawal method</h2><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="<?=$edit?'update':'add'?>"><input type="hidden" name="id" value="<?=(int)($edit['id']??0)?>"><div class="field"><label>Name</label><input name="name" maxlength="100" required value="<?=e($edit['name']??'')?>"></div><div class="field"><label>Logo URL</label><input name="logo" maxlength="255" value="<?=e($edit['logo']??'')?>"></div><div class="field"><label>Instructions</label><textarea name="instructions"><?=e($edit['instructions']??'')?></textarea></div><div class="grid grid-2"><div class="field"><label>Minimum</label><input name="min_amount" type="number" min="0" step="0.01" value="<?=$edit?(float)$edit['min_amount']:'100'?>"></div><div class="field"><label>Maximum</label><input name="max_amount" type="number" min="0" step="0.01" value="<?=$edit?(float)$edit['max_amount']:'100000'?>"></div></div><div class="field"><label>Fixed fee</label><input name="fee" type="number" min="0" step="0.01" value="<?=$edit?(float)$edit['fee']:'0'?>"></div><button class="btn"><?=$edit?'Save changes':'Add method'?></button></form></div><div class="card"><h2>Withdrawal methods</h2><div class="table-wrap"><table><thead><tr><th>Method</th><th>Limits</th><th>Fee</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($methods as $m):?><tr><td><strong><?=e($m['name'])?></strong></td><td><?=money((float)$m['min_amount'])?>–<?=money((float)$m['max_amount'])?></td><td><?=money((float)$m['fee'])?></td><td><span class="badge <?=e($m['status']==='inactive'?'blocked':'')?>"><?=e($m['status'])?></span></td><td><div class="admin-inline-actions"><a class="btn secondary" href="?edit=<?=$m['id']?>">Edit</a><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$m['id']?>"><button class="btn secondary"><?=$m['status']==='active'?'Disable':'Enable'?></button></form><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$m['id']?>"><button class="btn danger">Delete</button></form></div></td></tr><?php endforeach;?></tbody></table></div></div></section>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

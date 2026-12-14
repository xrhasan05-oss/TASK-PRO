<?php
require_once __DIR__.'/../includes/auth.php';
$admin=require_admin();

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $action=(string)($_POST['action']??'');
 try{
  if(in_array($action,['add','update'],true)){
   $title=trim((string)($_POST['title']??''));
   $body=trim((string)($_POST['body']??''));
   $status=($_POST['status']??'inactive')==='active'?'active':'inactive';
   $isPopup=isset($_POST['is_popup'])?1:0;
   if($title===''||$body==='')throw new RuntimeException('Announcement title and message are required.');
   if(strlen($title)>180)throw new RuntimeException('Announcement title is too long.');
   if($action==='update'&&(int)($_POST['id']??0)>0){
    $stmt=$pdo->prepare('UPDATE announcements SET title=?,body=?,status=?,is_popup=? WHERE id=?');
    $stmt->execute([$title,$body,$status,$isPopup,(int)$_POST['id']]);
   }else{
    $stmt=$pdo->prepare('INSERT INTO announcements(title,body,status,is_popup) VALUES(?,?,?,?)');
    $stmt->execute([$title,$body,$status,$isPopup]);
   }
   flash('success','Announcement saved.');
  }elseif($action==='delete'){
   $pdo->prepare('DELETE FROM announcements WHERE id=?')->execute([(int)($_POST['id']??0)]);
   flash('success','Announcement deleted.');
  }else{
   throw new RuntimeException('Unknown announcement action.');
  }
 }catch(Throwable $e){flash('error',$e->getMessage());}
 redirect('/admin/announcements.php');
}

$pageTitle='Announcements';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/admin_nav.php';
$editId=(int)($_GET['edit']??0);
$edit=null;
if($editId){$stmt=$pdo->prepare('SELECT * FROM announcements WHERE id=?');$stmt->execute([$editId]);$edit=$stmt->fetch();}
$rows=$pdo->query('SELECT * FROM announcements ORDER BY id DESC')->fetchAll();
?>
<div class="grid grid-2">
 <section class="card"><h2><?=$edit?'Edit notice or popup':'Create notice or popup'?></h2>
  <form method="post"><?=csrf_field()?><input type="hidden" name="action" value="<?=$edit?'update':'add'?>"><input type="hidden" name="id" value="<?=(int)($edit['id']??0)?>">
   <div class="field"><label>Title</label><input name="title" maxlength="180" required value="<?=e($edit['title']??'')?>"></div>
   <div class="field"><label>Message</label><textarea name="body" required><?=e($edit['body']??'')?></textarea></div>
   <div class="field"><label>Visibility</label><select name="status"><option value="active" <?=($edit['status']??'active')==='active'?'selected':''?>>Visible</option><option value="inactive" <?=($edit['status']??'')==='inactive'?'selected':''?>>Hidden</option></select></div>
   <label class="checkbox-field"><input type="checkbox" name="is_popup" value="1" <?=!empty($edit['is_popup'])?'checked':''?>> Show as a popup on user dashboard</label>
   <div class="admin-inline-actions" style="margin-top:16px"><button class="btn"><?=$edit?'Save changes':'Publish notice'?></button><?php if($edit):?><a class="btn secondary" href="/admin/announcements.php">Cancel</a><?php endif;?></div>
  </form>
 </section>
 <section class="card"><h2>Published messages</h2>
  <?php if($rows):?><div class="notice-list"><?php foreach($rows as $row):?><article class="notice-item"><div><div class="admin-inline-actions"><strong><?=e($row['title'])?></strong><span class="badge <?=e($row['status']==='inactive'?'blocked':'')?>"><?=e($row['status'])?></span><?php if($row['is_popup']):?><span class="badge">Popup</span><?php endif;?></div><p class="muted"><?=nl2br(e($row['body']))?></p></div><div class="admin-inline-actions"><a class="btn secondary" href="/admin/announcements.php?edit=<?=$row['id']?>">Edit</a><form method="post" onsubmit="return confirm('Delete this announcement?')"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$row['id']?>"><button class="btn danger">Delete</button></form></div></article><?php endforeach;?></div><?php else:?><p class="muted">No announcements yet.</p><?php endif;?>
 </section>
</div>
<?php require_once __DIR__.'/../includes/footer.php'; ?>

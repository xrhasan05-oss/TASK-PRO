<?php
require_once __DIR__.'/../includes/auth.php';
$admin=require_admin();

$releaseFile=__DIR__.'/../uploads/app/releases.json';
$releaseData=['latest'=>null,'previous'=>[]];
if(is_file($releaseFile)){
 $decoded=json_decode((string)file_get_contents($releaseFile),true);
 if(is_array($decoded)){
  $releaseData['latest']=is_array($decoded['latest']??null)?$decoded['latest']:null;
  $releaseData['previous']=is_array($decoded['previous']??null)?$decoded['previous']:[];
 }
}
$latest=$releaseData['latest'];

$pageTitle='APK Release Manager';
require_once __DIR__.'/../includes/header.php';
require_once __DIR__.'/../includes/admin_nav.php';
?>
<section class="apk-admin-grid">
  <div class="card apk-admin-upload">
    <div class="section-title"><span class="section-step">APK</span><div><h2>Publish new Android release</h2><p class="muted">Frontend preview only. Connect secure server-side upload before publishing.</p></div></div>
    <form>
      <div class="field"><label>App version</label><input name="version" value="<?=e((string)($latest['version']??''))?>" placeholder="Example: 2.1.0"></div>
      <div class="field"><label>APK file</label><input type="file" name="apk" accept=".apk,application/vnd.android.package-archive" disabled></div>
      <div class="field"><label>Release date</label><input type="date" name="release_date" value="<?=e((string)($latest['release_date']??''))?>"></div>
      <div class="field"><label>Release notes</label><textarea name="release_notes" placeholder="New features and improvements..."><?=e(implode("\n",(is_array($latest['notes']??null)?$latest['notes']:[])))?></textarea></div>
      <button class="btn full" type="button" disabled>Publish release preview</button>
    </form>
  </div>

  <aside class="card apk-admin-preview">
    <span class="activation-kicker">CURRENT LATEST RELEASE</span>
    <div class="apk-preview-app"><div class="apk-app-icon">TA</div><div><small>TASK-PRO</small><strong>Android application</strong></div></div>
    <div class="apk-preview-version"><small>Version</small><strong><?=e((string)($latest['version']??'Not published'))?></strong></div>
    <div class="apk-spec-grid">
      <div><small>File size</small><strong><?=e((string)($latest['file_size']??'—'))?></strong></div>
      <div><small>Released</small><strong><?=e((string)($latest['release_date']??'—'))?></strong></div>
    </div>
    <span class="badge <?=!empty($latest)?'':'blocked'?>"><?=!empty($latest)?'Published':'No release configured'?></span>
  </aside>
</section>

<section class="card apk-admin-history">
  <h2>Previous APK releases</h2>
  <?php if($releaseData['previous']):?>
    <div class="table-wrap"><table><thead><tr><th>Version</th><th>File size</th><th>Release date</th><th>Status</th><th>Action</th></tr></thead><tbody>
      <?php foreach($releaseData['previous'] as $release):?>
        <tr><td><?=e((string)($release['version']??'—'))?></td><td><?=e((string)($release['file_size']??'—'))?></td><td><?=e((string)($release['release_date']??'—'))?></td><td><span class="badge">Archived</span></td><td><button class="btn secondary" type="button" disabled>Manage</button></td></tr>
      <?php endforeach;?>
    </tbody></table></div>
  <?php else:?>
    <div class="apk-empty-state"><span>◫</span><div><strong>No previous releases</strong><p>Archived APK entries will appear after release publishing is connected.</p></div></div>
  <?php endif;?>
</section>

<?php require_once __DIR__.'/../includes/footer.php'; ?>

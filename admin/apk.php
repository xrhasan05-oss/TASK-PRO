<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin();

$releaseDir = __DIR__ . '/../uploads/app';
$apkDir = __DIR__ . '/../uploads/apk';
$releaseFile = $releaseDir . '/releases.json';

$releaseData = ['latest' => null, 'previous' => []];
if (is_file($releaseFile)) {
    $decoded = json_decode((string)file_get_contents($releaseFile), true);
    if (is_array($decoded)) {
        $releaseData['latest'] = is_array($decoded['latest'] ?? null) ? $decoded['latest'] : null;
        $releaseData['previous'] = is_array($decoded['previous'] ?? null) ? $decoded['previous'] : [];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $version = trim((string)($_POST['version'] ?? ''));
        $releaseDate = trim((string)($_POST['release_date'] ?? date('Y-m-d')));
        $notesRaw = (string)($_POST['release_notes'] ?? '');

        if ($version === '' || !preg_match('/^[0-9A-Za-z._-]{1,32}$/', $version)) {
            throw new RuntimeException('Valid version number is required (example: 1.0.0).');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $releaseDate)) {
            throw new RuntimeException('Valid release date (YYYY-MM-DD) is required.');
        }
        if (empty($_FILES['apk']) || !is_array($_FILES['apk'])) {
            throw new RuntimeException('Please select an APK file.');
        }

        $file = $_FILES['apk'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('APK upload failed (error code: ' . (int)$file['error'] . ').');
        }

        $origName = (string)($file['name'] ?? '');
        if (!str_ends_with(strtolower($origName), '.apk')) {
            throw new RuntimeException('Only .apk files are allowed.');
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Invalid uploaded file.');
        }

        $fh = fopen($tmpPath, 'rb');
        $magic = $fh ? fread($fh, 4) : '';
        if ($fh) fclose($fh);
        if ($magic !== "PK\x03\x04") {
            throw new RuntimeException('Uploaded file is not a valid APK package.');
        }

        if (!is_dir($apkDir) && !mkdir($apkDir, 0755, true)) {
            throw new RuntimeException('Could not create /uploads/apk directory.');
        }
        if (!is_dir($releaseDir) && !mkdir($releaseDir, 0755, true)) {
            throw new RuntimeException('Could not create /uploads/app directory.');
        }

        $safeVersion = preg_replace('/[^0-9A-Za-z._-]/', '-', $version);
        $targetFilename = 'TASK-PRO-v' . $safeVersion . '.apk';
        $targetPath = $apkDir . '/' . $targetFilename;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            throw new RuntimeException('Failed to save APK file to /uploads/apk.');
        }

        $bytes = (int)filesize($targetPath);
        $fileSize = $bytes >= 1048576
            ? number_format($bytes / 1048576, 2) . ' MB'
            : number_format(max(1, $bytes / 1024), 0) . ' KB';

        $notes = array_values(array_filter(
            array_map('trim', preg_split('/\R/', $notesRaw) ?: []),
            static fn(string $line): bool => $line !== ''
        ));

        $previous = $releaseData['previous'];
        if (is_array($releaseData['latest']) && !empty($releaseData['latest']['version'])) {
            $oldLatest = $releaseData['latest'];
            if (($oldLatest['apk_url'] ?? '') !== '/uploads/apk/' . $targetFilename) {
                array_unshift($previous, [
                    'version' => (string)($oldLatest['version'] ?? ''),
                    'file_size' => (string)($oldLatest['file_size'] ?? ''),
                    'release_date' => (string)($oldLatest['release_date'] ?? ''),
                    'apk_url' => (string)($oldLatest['apk_url'] ?? ''),
                ]);
            }
        }

        $newData = [
            'latest' => [
                'version' => $version,
                'file_size' => $fileSize,
                'release_date' => $releaseDate,
                'apk_url' => '/uploads/apk/' . $targetFilename,
                'notes' => $notes,
            ],
            'previous' => array_slice($previous, 0, 10),
        ];

        $json = json_encode($newData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false || file_put_contents($releaseFile, $json, LOCK_EX) === false) {
            throw new RuntimeException('APK saved, but failed to write /uploads/app/releases.json.');
        }

        flash('success', 'APK release v' . $version . ' published.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect('/admin/apk.php');
}

$latest = $releaseData['latest'];
$pageTitle = 'APK Release Manager';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/admin_nav.php';
?>
<section class="apk-admin-grid">
  <div class="card apk-admin-upload">
    <div class="section-title"><span class="section-step">APK</span><div><h2>Publish new Android release</h2><p class="muted">Upload a signed release APK to publish it on the public download page.</p></div></div>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="field"><label>App version</label><input name="version" required value="<?= e((string)($latest['version'] ?? '1.0.0')) ?>" placeholder="Example: 1.0.0"></div>
      <div class="field"><label>APK file</label><input type="file" name="apk" accept=".apk,application/vnd.android.package-archive" required></div>
      <div class="field"><label>Release date</label><input type="date" name="release_date" required value="<?= e((string)($latest['release_date'] ?? date('Y-m-d'))) ?>"></div>
      <div class="field"><label>Release notes (one per line)</label><textarea name="release_notes" placeholder="New features and improvements..."><?= e(implode("\n", (is_array($latest['notes'] ?? null) ? $latest['notes'] : []))) ?></textarea></div>
      <button class="btn full" type="submit">Upload &amp; Publish APK</button>
    </form>
  </div>
  <aside class="card apk-admin-preview">
    <span class="activation-kicker">CURRENT LATEST RELEASE</span>
    <div class="apk-preview-app"><div class="apk-app-icon">TA</div><div><small>TASK-PRO</small><strong>Android application</strong></div></div>
    <div class="apk-preview-version"><small>Version</small><strong><?= e((string)($latest['version'] ?? 'Not published')) ?></strong></div>
    <div class="apk-spec-grid">
      <div><small>File size</small><strong><?= e((string)($latest['file_size'] ?? '—')) ?></strong></div>
      <div><small>Released</small><strong><?= e((string)($latest['release_date'] ?? '—')) ?></strong></div>
    </div>
    <span class="badge <?= !empty($latest) ? '' : 'blocked' ?>"><?= !empty($latest) ? 'Published' : 'No release configured' ?></span>
  </aside>
</section>
<section class="card apk-admin-history">
  <h2>Previous APK releases</h2>
  <?php if ($releaseData['previous']): ?>
    <div class="table-wrap"><table><thead><tr><th>Version</th><th>File size</th><th>Release date</th><th>Status</th><th>Download</th></tr></thead><tbody>
      <?php foreach ($releaseData['previous'] as $release): ?>
        <tr>
          <td><?= e((string)($release['version'] ?? '—')) ?></td>
          <td><?= e((string)($release['file_size'] ?? '—')) ?></td>
          <td><?= e((string)($release['release_date'] ?? '—')) ?></td>
          <td><span class="badge">Archived</span></td>
          <td><?php if (!empty($release['apk_url'])): ?><a class="btn secondary" href="<?= e((string)$release['apk_url']) ?>" download>APK</a><?php else: ?>—<?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?>
    <div class="apk-empty-state"><span>◫</span><div><strong>No previous releases</strong><p>Archived APK entries will appear after publishing multiple versions.</p></div></div>
  <?php endif; ?>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

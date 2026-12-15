<?php
require_once __DIR__.'/includes/bootstrap.php';

$pageTitle='Download Android App';
require_once __DIR__.'/includes/header.php';

$releaseFile = __DIR__.'/uploads/app/releases.json';
$releaseData = [
    'latest' => null,
    'previous' => [],
];
if (is_file($releaseFile)) {
    $decoded = json_decode((string)file_get_contents($releaseFile), true);
    if (is_array($decoded)) {
        $releaseData['latest'] = is_array($decoded['latest'] ?? null) ? $decoded['latest'] : null;
        $releaseData['previous'] = is_array($decoded['previous'] ?? null) ? $decoded['previous'] : [];
    }
}

$latest = $releaseData['latest'];
$version = trim((string)($latest['version'] ?? ''));
$releaseDate = trim((string)($latest['release_date'] ?? ''));
$fileSize = trim((string)($latest['file_size'] ?? ''));
$notes = is_array($latest['notes'] ?? null) ? $latest['notes'] : [];
$apkUrl = trim((string)($latest['apk_url'] ?? ''));
$downloadAvailable = $apkUrl !== '' && str_starts_with($apkUrl, '/uploads/apk/') && is_file(__DIR__.$apkUrl);
$siteName = setting($pdo,'site_name','TASK AD MAISON');

?>
<main class="app-download-page">
  <nav class="app-download-nav" aria-label="App download navigation">
    <a class="brand landing-brand" href="/"><span class="brand-mark">TA</span><span><?=e($siteName)?></span></a>
    <div class="landing-nav-actions">
      <a class="landing-login" href="/login.php">Login</a>
      <a class="btn" href="/register.php">Create account</a>
    </div>
  </nav>

  <section class="apk-hero">
    <div class="apk-hero-copy">
      <span class="landing-kicker"><i></i> Official Android application</span>
      <h1>Work, earn and manage your account <span>anywhere.</span></h1>
      <p>Use the premium TASK-PRO mobile experience for tasks, earnings, deposits, withdrawals and daily activity.</p>

      <div class="apk-download-actions">
        <?php if($downloadAvailable):?>
          <a class="btn apk-download-button" href="<?=e($apkUrl)?>" download>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
            Download APK
          </a>
        <?php else:?>
          <button class="btn apk-download-button" type="button" disabled>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
            APK not published
          </button>
        <?php endif;?>
        <span class="apk-safety"><span>✓</span> Official release</span>
      </div>

      <div class="apk-trust-row">
        <div><span class="trust-icon">↗</span><span><strong>Fast access</strong><small>Mobile optimized</small></span></div>
        <div><span class="trust-icon gold">★</span><span><strong>Premium UI</strong><small>Modern experience</small></span></div>
        <div><span class="trust-icon teal">✓</span><span><strong>Secure</strong><small>Official APK</small></span></div>
      </div>
    </div>

    <div class="apk-phone-stage" aria-label="TASK-PRO Android app preview">
      <div class="apk-orbit apk-orbit-one"></div>
      <div class="apk-orbit apk-orbit-two"></div>
      <div class="apk-phone">
        <div class="phone-speaker"></div>
        <div class="phone-screen">
          <div class="phone-status"><span>9:41</span><span>● ◔ ▰</span></div>
          <div class="phone-head"><span class="phone-avatar">TA</span><div><small>Welcome back</small><strong><?=e($siteName)?></strong></div><span class="phone-bell">●</span></div>
          <div class="phone-wallet"><small>Available balance</small><strong><?=e(setting($pdo,'apk_preview_balance','৳0.00'))?></strong><div><span>Today <b>৳0</b></span><span>Total <b>৳0</b></span></div></div>
          <div class="phone-grid"><span><i>✓</i><small>Tasks</small></span><span><i>▶</i><small>Ads</small></span><span><i>↗</i><small>Deposit</small></span><span><i>৳</i><small>Withdraw</small></span></div>
          <div class="phone-section-title"><strong>Recent activity</strong><small>View all</small></div>
          <div class="phone-activity"><span class="phone-activity-icon">✓</span><div><strong>No activity yet</strong><small>Your earnings will appear here</small></div><b>—</b></div>
        </div>
      </div>
    </div>
  </section>

  <section class="apk-information">
    <article class="apk-release-card">
      <div class="apk-release-head">
        <div class="apk-app-icon">TA</div>
        <div class="apk-app-meta">
          <span>Android application</span>
          <h2><?=e($siteName)?></h2>
        </div>
        <span class="apk-latest-badge <?= !$version?'apk-unpublished':'' ?>"><?=$version?'Latest':'No release'?></span>
      </div>

      <div class="apk-spec-grid">
        <div><small>Latest version</small><strong><?=e($version ?: 'Not published')?></strong></div>
        <div><small>File size</small><strong><?=e($fileSize ?: '—')?></strong></div>
        <div><small>Release date</small><strong><?=e($releaseDate ?: '—')?></strong></div>
        <div><small>Platform</small><strong>Android 7+</strong></div>
      </div>

      <?php if($downloadAvailable):?>
        <a class="btn full apk-card-download" href="<?=e($apkUrl)?>" download>Download <?=e($version)?></a>
      <?php else:?>
        <button class="btn full apk-card-download" type="button" disabled>Download unavailable</button>
      <?php endif;?>
    </article>

    <article class="apk-notes-card">
      <span class="activation-kicker">WHAT'S NEW</span>
      <h2>Latest update</h2>
      <?php if($notes):?>
        <ul class="apk-note-list">
          <?php foreach($notes as $note):?><li><span>✓</span><?=e((string)$note)?></li><?php endforeach;?>
        </ul>
      <?php else:?>
        <div class="apk-empty-notes"><span>◎</span><div><strong>No release notes yet</strong><p>The admin can publish update details with the latest APK.</p></div></div>
      <?php endif;?>
    </article>
  </section>

  <section class="apk-versions">
    <div class="apk-section-heading"><div><span>DOWNLOAD ARCHIVE</span><h2>Previous versions</h2></div></div>
    <?php if($releaseData['previous']):?>
      <div class="apk-version-list">
        <?php foreach($releaseData['previous'] as $release):
          $previousUrl=trim((string)($release['apk_url'] ?? ''));
          $previousAvailable=$previousUrl!==''&&str_starts_with($previousUrl,'/uploads/apk/')&&is_file(__DIR__.$previousUrl);
        ?>
          <article class="apk-version-row">
            <div class="apk-version-icon">TA</div>
            <div class="apk-version-copy"><strong>Version <?=e((string)($release['version'] ?? '—'))?></strong><span><?=e((string)($release['release_date'] ?? '—'))?> · <?=e((string)($release['file_size'] ?? '—'))?></span></div>
            <?php if($previousAvailable):?><a class="btn secondary copy-code" href="<?=e($previousUrl)?>" download>Download</a><?php else:?><button class="btn secondary copy-code" type="button" disabled>Unavailable</button><?php endif;?>
          </article>
        <?php endforeach;?>
      </div>
    <?php else:?>
      <div class="apk-empty-state"><span>↓</span><div><strong>No previous versions</strong><p>Older APK releases will appear here after an admin publishes them.</p></div></div>
    <?php endif;?>
  </section>
</main>

<?php require_once __DIR__.'/includes/footer.php'; ?>

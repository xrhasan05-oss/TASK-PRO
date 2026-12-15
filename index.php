<?php
require_once __DIR__.'/includes/bootstrap.php';
$pageTitle='Earn with tasks and ads';require_once __DIR__.'/includes/header.php';
$siteName=setting($pdo,'site_name','TASK AD MAISON');
?>
<main class="landing-page">
  <nav class="landing-nav" aria-label="Main navigation">
    <a class="brand landing-brand" href="/"><span class="brand-mark">TA</span><span><?=e($siteName)?></span></a>
    <div class="landing-nav-actions">
      <a class="landing-login" href="/app-download.php">Download App</a>
      <a class="landing-login" href="/login.php">Login</a>
      <a class="btn" href="/register.php">Create account</a>
    </div>
  </nav>

  <section class="landing-hero">
    <div class="landing-hero-copy">
      <span class="landing-kicker"><i></i> Verified rewards platform</span>
      <h1>Turn your <span>daily activity</span> into real rewards.</h1>
      <p>Complete approved tasks, watch daily ads and check in every day. Your earnings stay clear, secure and ready to redeem.</p>
      <div class="landing-actions">
        <a class="btn landing-primary" href="/register.php">Start earning <span aria-hidden="true">→</span></a>
        <a class="btn secondary landing-secondary" href="/login.php">Sign in</a>
      </div>
      <div class="landing-proof"><span><strong>Secure</strong> balance protection</span><span><strong>Fast</strong> redeem codes</span></div>
    </div>
    <div class="landing-visual" aria-label="Earnings overview">
      <div class="earning-orbit earning-orbit-one"></div>
      <div class="earning-orbit earning-orbit-two"></div>
      <div class="earning-panel">
        <div class="earning-panel-head"><span>My earnings</span><span class="live-badge"><i></i> Live</span></div>
        <div class="earning-total"><small>Available balance</small><strong>Live balance</strong></div>
        <div class="earning-chart" aria-hidden="true">
          <span style="height:30%"></span><span style="height:46%"></span><span style="height:38%"></span><span style="height:58%"></span><span style="height:72%"></span><span style="height:64%"></span><span class="active" style="height:88%"></span>
        </div>
        <div class="earning-footer"><span><small>Today</small><strong>Earn</strong></span><span><small>Tasks</small><strong>Complete</strong></span><span><small>Redeems</small><strong>Withdraw</strong></span></div>
      </div>
    </div>
  </section>

  <section class="landing-feature-section">
    <div class="landing-section-heading"><span>Everything you need</span><h2>Simple, transparent earning</h2></div>
    <div class="landing-feature-grid">
      <article class="landing-feature-card">
        <span class="landing-feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 12l3 3 5-6"/><circle cx="12" cy="12" r="9"/></svg></span>
        <h3>Verified tasks</h3><p>Complete genuine tasks and receive rewards after secure admin verification.</p>
        <a href="/register.php">Explore tasks <span aria-hidden="true">→</span></a>
      </article>
      <article class="landing-feature-card">
        <span class="landing-feature-icon teal"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M8 9l8 6M16 9l-8 6"/></svg></span>
        <h3>Watch & earn</h3><p>Use available ads within fair daily limits with server-side completion protection.</p>
        <a href="/register.php">Start watching <span aria-hidden="true">→</span></a>
      </article>
      <article class="landing-feature-card">
        <span class="landing-feature-icon amber"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18M7 15h3"/></svg></span>
        <h3>Instant redeem</h3><p>Withdraw from live redeem-code stock through an automatic protected checkout.</p>
        <a href="/register.php">View redeem <span aria-hidden="true">→</span></a>
      </article>
    </div>
  </section>
</main>
<?php require_once __DIR__.'/includes/footer.php'; ?>

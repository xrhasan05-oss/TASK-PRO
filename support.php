<?php
require_once __DIR__.'/includes/bootstrap.php';
$telegram=trim(setting($pdo,'telegram_support',''));
$pageTitle='Help & Support';require_once __DIR__.'/includes/header.php';
?>
<div class="auth-wrap"><div style="max-width:800px;width:100%" class="grid grid-2"><div class="card"><h2>FAQ</h2><p><strong>How do withdrawals work?</strong><br>Choose an amount; the system atomically deducts balance only when matching redeem stock exists.</p><p><strong>How are tasks verified?</strong><br>Submitted tasks remain pending until an administrator approves them.</p><p><strong>Can I claim an ad repeatedly?</strong><br>No. Completion uses a one-time server nonce and daily limits.</p></div><div class="card"><h2>Support</h2><p>Contact the administrator for account or payment issues.</p><?php if($telegram):?><p><a class="btn" target="_blank" rel="noopener" href="<?=e($telegram)?>">Open Telegram</a></p><?php else:?><p class="muted">Telegram support has not been configured by admin.</p><?php endif;?></div></div></div>
<?php require_once __DIR__.'/includes/footer.php'; ?>

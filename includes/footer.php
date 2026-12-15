  </main>
</div>
<div id="toast" class="toast"></div>
<script src="/assets/js/app.js?v=10"></script>
<?php if ($message = flash('success')): ?><script>showToast(<?= json_encode($message) ?>);</script><?php endif; ?>
<?php if ($message = flash('error')): ?><script>showToast(<?= json_encode($message) ?>, true);</script><?php endif; ?>
</body>
</html>

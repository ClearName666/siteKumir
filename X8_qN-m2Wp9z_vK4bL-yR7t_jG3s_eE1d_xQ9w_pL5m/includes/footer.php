<?php
$flashNotification = function_exists('getNotification') ? getNotification() : null;
if ($flashNotification):
?>
<div id="adminFlash" role="status" hidden
     data-type="<?= e($flashNotification['type'] ?? 'info') ?>"><?= e($flashNotification['message'] ?? '') ?></div>
<script src="/assets/js/adminFlash.js?version=<?= e($version_code) ?>" defer></script>
<?php endif; ?>
</body>
</html>

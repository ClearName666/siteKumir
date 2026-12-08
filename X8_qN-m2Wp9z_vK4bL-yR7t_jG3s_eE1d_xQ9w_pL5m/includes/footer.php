<?php
$flashNotification = function_exists('getNotification') ? getNotification() : null;
if ($flashNotification):
    $flashMsgJson = json_encode((string)($flashNotification['message'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    $flashTypeJson = json_encode((string)($flashNotification['type'] ?? 'info'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const msg = <?= $flashMsgJson ?>;
    const type = <?= $flashTypeJson ?>;
    if (window.AdminPanel && typeof window.AdminPanel.showNotification === 'function') {
        window.AdminPanel.showNotification(msg, type);
    } else if (typeof window.showNotification === 'function') {
        window.showNotification(msg, type);
    }
});
</script>
<?php endif; ?>
</body>
</html>

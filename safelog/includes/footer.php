</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

<script>
window.SAFELOG_I18N = <?= json_encode([
    'close' => tr('close'),
    'filter_table' => tr('filter_table'),
    'rows' => tr('rows'),
    'ccp_live_pass' => tr('ccp_live_pass'),
    'ccp_live_fail' => tr('ccp_live_fail'),
    'ccp_live_pass_max' => tr('ccp_live_pass_max'),
    'ccp_live_fail_max' => tr('ccp_live_fail_max'),
    'saving' => tr('saving'),
    'offline_status_online' => tr('offline_status_online'),
    'offline_status_offline' => tr('offline_status_offline'),
    'offline_queued_count' => tr('offline_queued_count'),
    'offline_saved_msg' => tr('offline_saved_msg'),
    'offline_synced_msg' => tr('offline_synced_msg'),
    'offline_sync_failed' => tr('offline_sync_failed'),
], JSON_UNESCAPED_UNICODE) ?>;
window.SAFELOG_OFFLINE = <?= json_encode([
    'syncUrl' => BASE_URL . '/api/offline_sync.php',
    'csrf' => $_SESSION['csrf_token'] ?? '',
], JSON_UNESCAPED_UNICODE) ?>;
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register(<?= json_encode(BASE_URL . '/sw.js') ?>).catch(function () {});
}
</script>

<script src="<?= BASE_URL ?>/assets/js/script.js?v=6"></script>
<script src="<?= BASE_URL ?>/assets/js/offline.js?v=1"></script>

</body>

</html>

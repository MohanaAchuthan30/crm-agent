<?php
if (!defined('WP_UNINSTALL_PLUGIN')) exit;
// Default: preserve the CRM and its encryption key. Erasure is an explicit per-site owner choice.
function crma14_uninstall_site() {
    global $wpdb;
    $settings = get_option('crma14_security_limits', []);
    if (empty($settings['erase_uninstall'])) return;
    foreach (['sessions','customers','messages','otp','limits','knowledge','services','quotes','projects','events','gaps','documents','payments','reports','consents','audit','requirements'] as $name) {
        $table = $wpdb->prefix . 'crma_' . $name;
        if (!preg_match('/^[a-zA-Z0-9_]+$/D', $table)) return;
        if ($wpdb->query("DROP TABLE IF EXISTS `$table`") === false) return;
    }
    // Delete only the CRM option namespaces, not WordPress or connected-plugin settings.
    foreach (['crma_','crma118_','crma119_','crma120_','crma121_','crma1212_','crma1214_','crma122_','crma123_','crma14_','crma14doc_','crma1214doc_'] as $prefix) {
        foreach (['','_transient_','_transient_timeout_'] as $base) {
            $names = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM $wpdb->options WHERE option_name LIKE %s", $wpdb->esc_like($base.$prefix).'%'));
            foreach ($names as $name) delete_option($name);
        }
    }
    foreach (['crma119_daily_cleanup','crma120_release_check','crma14_index_tick','crma14_drive_tick'] as $hook) wp_clear_scheduled_hook($hook);
}
if (is_multisite()) {
    $offset=0;
    do {
        $ids=get_sites(['fields'=>'ids','number'=>100,'offset'=>$offset]);
        foreach ($ids as $id) { switch_to_blog((int)$id); try { crma14_uninstall_site(); } finally { restore_current_blog(); } }
        $offset+=count($ids);
    } while (count($ids)===100);
} else crma14_uninstall_site();

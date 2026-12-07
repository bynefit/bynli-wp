<?php
/**
 * Bynefit Connect — uninstall cleanup. Runs only when the plugin is DELETED
 * (not on deactivate). Removes plugin options + the Client role so nothing is
 * left standing after removal.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) { exit; }

$bynli_connect_options = [
    'bynli_connect_api_key',
    'bynli_connect_api_base',
    'bynli_connect_site_slug',
    'bynli_connect_last_report',
    'bynli_connect_report_history',
    'bynli_connect_verified_at',
    'bynli_connect_visibility',
    'bynli_connect_client_mode',
    'bynli_connect_badge',
    'bynli_connect_inbound_sync',
    'bynli_connect_inbound_backfill',
    'bynli_connect_inbound_notice',
    'bynli_connect_inbound_problem',
    'bynli_connect_browser_key',
    'bynli_connect_beacon_key',
];
foreach ($bynli_connect_options as $bynli_connect_opt) {
    delete_option($bynli_connect_opt);
}
foreach (['bynli_connect_inbound_product', 'bynli_connect_inbound_order', 'bynli_connect_inbound_backfill_step'] as $bynli_connect_hook) {
    wp_unschedule_hook($bynli_connect_hook);
}
delete_transient('bynli_connect_update_check');
delete_post_meta_by_key('_bynefit_inbound_hash');
global $wpdb;
if (isset($wpdb) && is_object($wpdb)) {
    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like('bynefit_product_removed_') . '%'
    ));
}

// Remove the custom Client role. Any users still holding it fall back to no
// role, so a site admin should reassign them before deleting the plugin.
if (function_exists('remove_role') && get_role('bynefit_client')) {
    remove_role('bynefit_client');
}

<?php
if (!defined('WP_UNINSTALL_PLUGIN')) { exit; }
$settings = get_option('fcc_settings', []);
if (empty($settings['delete_on_uninstall'])) { return; }
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall must find all plugin records, including unregistered private post types; static SQL, followed by cache-aware wp_delete_post.
$ids = $wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('fcc_job','fcc_event','fcc_member','fcc_application','fcc_enquiry','fcc_investor','fcc_outgoing')");
foreach ($ids as $id) { delete_option('fcc_cv_pdf_' . (int) $id); wp_delete_post((int) $id, true); }
foreach (['fcc_department', 'fcc_event_category'] as $taxonomy) {
    register_taxonomy($taxonomy, null);
    $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'fields' => 'ids']);
    if (!is_wp_error($terms)) { foreach ($terms as $term) { wp_delete_term($term, $taxonomy); } }
}
foreach (['administrator', 'fcc_manager'] as $name) {
    $role = get_role($name); if (!$role) { continue; }
    foreach (array_keys($role->capabilities) as $cap) { if (str_contains($cap, 'fcc_')) { $role->remove_cap($cap); } }
}
// Keep the manager role itself so existing users are not assigned a deleted role.
delete_option('fcc_settings');
delete_option('fcc_smtp');
delete_option('fcc_turnstile');
delete_option('fcc_version');
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time prepared uninstall enumeration of plugin-owned options; delete_option invalidates caches.
$options = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like('fcc_lock_') . '%', $wpdb->esc_like('_transient_fcc_') . '%', $wpdb->esc_like('_transient_timeout_fcc_') . '%'));
foreach ($options as $option) { delete_option($option); }
wp_clear_scheduled_hook('fcc_daily_cleanup');

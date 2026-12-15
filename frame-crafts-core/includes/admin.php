<?php
if (!defined('ABSPATH')) { exit; }
add_action('admin_menu', function () {
    add_menu_page('IT HOME Toolkit', 'IT HOME Toolkit', 'fcc_manage_entries', 'fcc-dashboard', 'fcc_dashboard', 'dashicons-format-image', 26);
    add_submenu_page('fcc-dashboard', 'Overview', 'Overview', 'fcc_manage_entries', 'fcc-dashboard', 'fcc_dashboard');
    add_submenu_page('fcc-dashboard', 'Departments', 'Departments', 'publish_fcc_jobs', 'edit-tags.php?taxonomy=fcc_department&post_type=fcc_job');
    add_submenu_page('fcc-dashboard', 'Event Categories', 'Event Categories', 'publish_fcc_events', 'edit-tags.php?taxonomy=fcc_event_category&post_type=fcc_event');
    add_submenu_page('fcc-dashboard', 'Settings', 'Settings', 'manage_options', 'fcc-settings', 'fcc_settings_page');
    add_submenu_page('fcc-dashboard', 'SMTP Settings', 'SMTP Settings', 'manage_options', 'fcc-smtp', 'fcc_smtp_page');
});
function fcc_dashboard() {
    if (!current_user_can('fcc_manage_entries')) { return; }
    echo '<div class="wrap fcc-admin"><header class="fcc-admin-hero"><div><span class="fcc-eyebrow">IT HOME · BUSINESS TOOLKIT</span><h1>Everything in one place.</h1><p>Manage your opportunities, events and conversations.</p></div><a class="fcc-author" href="https://ithome.com.bd/" target="_blank" rel="noopener noreferrer">Crafted by <strong>IT HOME ↗</strong></a></header>';
    echo '<section class="fcc-stat-grid" aria-label="Workspace summary">';
    foreach (['fcc_job' => ['Jobs', 'businessperson', 'Manage positions'], 'fcc_event' => ['Events', 'calendar-alt', 'Manage events'], 'fcc_application' => ['Applications', 'id-alt', 'Review applications'], 'fcc_enquiry' => ['Contact Inbox', 'email-alt', 'Open inbox']] as $type => [$label, $icon, $action]) {
        $count = wp_count_posts($type); $total = (int) (($count->publish ?? 0) + ($count->private ?? 0) + ($count->draft ?? 0) + ($count->pending ?? 0) + ($count->future ?? 0));
        $is_inbox = in_array($type, ['fcc_application', 'fcc_enquiry', 'fcc_investor'], true);
        $detail = $is_inbox ? fcc_entry_count($type, 'new') . ' new to review' : ($type === 'fcc_job' ? count(fcc_query('jobs')) . ' accepting applications' : count(fcc_query('events', ['scope' => 'upcoming'])) . ' upcoming or ongoing');
        echo '<a class="fcc-stat-card" href="' . esc_url(admin_url('edit.php?post_type=' . $type)) . '"><div class="fcc-stat-top"><span class="fcc-stat-label">' . esc_html($label) . '</span><span class="dashicons dashicons-' . esc_attr($icon) . '" aria-hidden="true"></span></div><strong class="fcc-stat-number">' . esc_html(number_format_i18n($total)) . '</strong><span class="fcc-stat-detail">' . esc_html($detail) . '</span><span class="fcc-card-link">' . esc_html($action) . ' <span aria-hidden="true">↗</span></span></a>';
    }
    echo '</section><div class="fcc-overview-grid"><section class="fcc-panel"><div class="fcc-panel-heading"><div><span class="fcc-eyebrow">GET STARTED</span><h2>Make your next move</h2></div><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span></div><div class="fcc-action-grid">';
    foreach ([['Add a job', 'Create a new opportunity for your team.', 'post-new.php?post_type=fcc_job', 'edit_fcc_jobs', 'businessperson'], ['Create an event', 'Publish your next exhibition or workshop.', 'post-new.php?post_type=fcc_event', 'edit_fcc_events', 'calendar-alt'], ['Departments', 'Organise your open positions.', 'edit-tags.php?taxonomy=fcc_department&post_type=fcc_job', 'publish_fcc_jobs', 'networking'], ['Event categories', 'Keep exhibitions and workshops organised.', 'edit-tags.php?taxonomy=fcc_event_category&post_type=fcc_event', 'publish_fcc_events', 'category']] as [$label, $description, $url, $cap, $icon]) {
        if (!current_user_can($cap)) { continue; }
        echo '<a class="fcc-quick-action" href="' . esc_url(admin_url($url)) . '"><span class="dashicons dashicons-' . esc_attr($icon) . '" aria-hidden="true"></span><span><strong>' . esc_html($label) . '</strong><small>' . esc_html($description) . '</small></span><span aria-hidden="true">→</span></a>';
    }
    echo '</div></section><section class="fcc-panel fcc-setup-panel"><span class="fcc-eyebrow">YOUR WEBSITE</span><h2>Ready for Elementor Free</h2><p>Find all nine widgets under <strong>IT HOME Toolkit</strong> in the Elementor editor.</p><div class="fcc-widget-tags"><span>Job Listings</span><span>Featured Event</span><span>Events Grid</span><span>Event Gallery</span><span>Gallery + Lightbox</span><span>Contact Form</span><span>Team</span><span>Icon Box</span><span>Blog Posts</span></div><p>Set your notification emails before accepting applications and enquiries.</p>';
    if (current_user_can('manage_options')) { echo '<a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=fcc-settings')) . '">Configure notifications →</a>'; }
    echo '</section></div>';
    foreach (['fcc_application' => ['Recent applications', 'No applications yet', 'New applications will appear here when someone applies.'], 'fcc_enquiry' => ['Recent enquiries', 'Your inbox is clear', 'Messages from your contact form will appear here.']] as $type => [$label, $empty, $description]) {
        $recent = get_posts(['post_type' => $type, 'post_status' => 'private', 'numberposts' => 4, 'orderby' => 'date', 'order' => 'DESC']);
        echo '<section class="fcc-panel fcc-recent-panel"><div class="fcc-panel-heading"><h2>' . esc_html($label) . '</h2><a href="' . esc_url(admin_url('edit.php?post_type=' . $type)) . '">View all →</a></div>';
        if (!$recent) { echo '<div class="fcc-admin-empty"><span class="dashicons dashicons-inbox" aria-hidden="true"></span><strong>' . esc_html($empty) . '</strong><p>' . esc_html($description) . '</p></div>'; }
        else {
            echo '<div class="fcc-recent-list">';
            foreach ($recent as $post) {
                $status = fcc_meta($post->ID, 'entry_status', 'new');
                echo '<a class="fcc-recent-row" href="' . esc_url(get_edit_post_link($post->ID, 'raw')) . '"><span class="fcc-avatar" aria-hidden="true">' . esc_html(wp_html_excerpt(fcc_meta($post->ID, 'name', '?'), 1, '')) . '</span><span class="fcc-recent-person"><strong>' . esc_html(fcc_meta($post->ID, 'name')) . '</strong><small>' . esc_html(fcc_meta($post->ID, $type === 'fcc_application' ? 'job_title' : 'subject')) . '</small></span>' . wp_kses_post(fcc_admin_badge($status)) . '<time>' . esc_html(get_the_date('M j, Y', $post)) . '</time><span aria-hidden="true">↗</span></a>';
            }
            echo '</div>';
        }
        echo '</section>';
    }
    echo '<details class="fcc-panel fcc-shortcodes"><summary>Prefer shortcodes? <span>View the alternatives</span></summary><div class="fcc-shortcode-grid">';
    foreach (['Jobs' => '[fcc_jobs]', 'Featured event' => '[fcc_featured event_id="123"]', 'Event grid' => '[fcc_events scope="upcoming"]', 'Event gallery' => '[fcc_gallery event_id="123"]', 'Image gallery' => '[fcc_images images="21,22,23"]', 'Contact form' => '[fcc_contact]'] as $label => $code) {
        echo '<div><strong>' . esc_html($label) . '</strong><code>' . esc_html($code) . '</code></div>';
    }
    echo '</div></details><footer class="fcc-admin-footer"><span>IT HOME Business Toolkit · ' . esc_html(FCC_VERSION) . '</span><span>Designed &amp; developed by <a href="https://ithome.com.bd/" target="_blank" rel="noopener noreferrer">IT HOME</a></span></footer></div>';
}
function fcc_entry_count($type, $status) {
    $query = new WP_Query(['post_type' => $type, 'post_status' => 'private', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_fcc_entry_status', 'meta_value' => $status]);
    return (int) $query->found_posts;
}
function fcc_admin_badge($status) {
    $labels = ['enabled' => 'Enabled', 'disabled' => 'Disabled', 'accepted' => 'Accepted', 'failed' => 'Failed', 'pending' => 'Pending'] + fcc_entry_statuses('fcc_application') + fcc_entry_statuses('fcc_enquiry');
    return '<span class="fcc-badge fcc-badge-' . esc_attr(sanitize_html_class($status)) . '">' . esc_html($labels[$status] ?? ucfirst($status)) . '</span>';
}
// Use the screen object rather than URL fragments so edit, new and taxonomy
// screens consistently keep the correct parent and submenu selected.
function fcc_admin_menu_target($screen = null) {
    $screen = $screen ?: get_current_screen();
    if (!$screen) { return ''; }
    $taxonomy = $screen->taxonomy ?? '';
    if ($taxonomy === 'fcc_department') { return 'edit-tags.php?taxonomy=fcc_department&post_type=fcc_job'; }
    if ($taxonomy === 'fcc_event_category') { return 'edit-tags.php?taxonomy=fcc_event_category&post_type=fcc_event'; }
    if (in_array($screen->post_type ?? '', ['fcc_job', 'fcc_event', 'fcc_member', 'fcc_application', 'fcc_enquiry', 'fcc_investor'], true)) { return 'edit.php?post_type=' . $screen->post_type; }
    if ($screen->id === 'toplevel_page_fcc-dashboard') { return 'fcc-dashboard'; }
    // WordPress derives the screen prefix from the translated menu title.
    foreach (['fcc-settings', 'fcc-smtp'] as $page) {
        if (str_ends_with($screen->id, '_page_' . $page)) { return $page; }
    }
    return '';
}
add_filter('parent_file', function ($parent) { return fcc_admin_menu_target() ? 'fcc-dashboard' : $parent; }, 100);
add_filter('submenu_file', function ($submenu) { return fcc_admin_menu_target() ?: $submenu; }, 100);
function fcc_custom_admin_screen($screen = null) {
    return in_array(fcc_admin_menu_target($screen), ['fcc-dashboard', 'fcc-settings', 'fcc-smtp'], true);
}
add_filter('admin_body_class', function ($classes) { return $classes . (fcc_custom_admin_screen() ? ' fcc-admin-screen' : ''); });
add_action('admin_menu', function () {
    global $submenu;
    if (empty($submenu['fcc-dashboard'])) { return; }
    $ordered = []; $remaining = $submenu['fcc-dashboard'];
    foreach (['fcc-dashboard', 'edit.php?post_type=fcc_job', 'edit-tags.php?taxonomy=fcc_department&post_type=fcc_job', 'edit.php?post_type=fcc_event', 'edit-tags.php?taxonomy=fcc_event_category&post_type=fcc_event', 'edit.php?post_type=fcc_member', 'edit.php?post_type=fcc_application', 'edit.php?post_type=fcc_enquiry', 'edit.php?post_type=fcc_investor', 'fcc-settings', 'fcc-smtp'] as $slug) {
        foreach ($remaining as $index => $item) { if ($item[2] === $slug) { $ordered[] = $item; unset($remaining[$index]); } }
    }
    $submenu['fcc-dashboard'] = array_merge($ordered, array_values($remaining));
}, 999);
function fcc_entry_statuses($type) {
    if ($type === 'fcc_investor') { return ['new' => 'New', 'reviewing' => 'In Review', 'replied' => 'Replied', 'closed' => 'Closed']; }
    return $type === 'fcc_application' ? ['new' => 'New', 'reviewing' => 'Reviewing', 'shortlisted' => 'Shortlisted', 'hired' => 'Hired', 'rejected' => 'Rejected'] : ['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived'];
}
function fcc_entry_box($post) {
    if (!current_user_can('fcc_manage_entries')) { return; }
    wp_nonce_field('fcc_entry', 'fcc_entry_nonce');
    echo '<table class="form-table">';
    foreach (['name' => 'Full Name', 'email' => 'Email', 'phone' => 'Phone', 'job_title' => 'Applied Position', 'cv' => 'CV / Portfolio Link', 'note' => 'Cover Note', 'subject' => ($post->post_type === 'fcc_investor' ? 'Area of Interest' : 'Subject'), 'organization' => 'Organization / Fund Name', 'message' => 'Message'] as $key => $label) {
        $value = fcc_meta($post->ID, $key); if ($value === '') { continue; }
        echo '<tr><th>' . esc_html($label) . '</th><td style="white-space:pre-wrap;overflow-wrap:anywhere">';
        if ($key === 'cv') { echo '<a target="_blank" rel="noopener noreferrer" href="' . esc_url($value, ['https', 'http']) . '">' . esc_html($value) . '</a>'; }
        elseif ($key === 'email') { echo '<a href="' . esc_url('mailto:' . $value) . '">' . esc_html($value) . '</a>'; }
        else { echo esc_html($value); }
        echo '</td></tr>';
    }
    if (fcc_meta($post->ID, 'cv_filename')) {
        echo '<tr><th>Uploaded CV</th><td><a class="button" href="' . esc_url(fcc_cv_download_url($post->ID)) . '">Download PDF CV</a> ' . esc_html(fcc_meta($post->ID, 'cv_filename')) . ' (' . esc_html(size_format((int) fcc_meta($post->ID, 'cv_size'))) . ')</td></tr>';
    }
    if ($post->post_type === 'fcc_application') {
        echo '<tr><th>Applicant confirmation</th><td>' . esc_html(fcc_meta($post->ID, 'confirmation_status', 'Not sent')) . ' — ' . esc_html(fcc_meta($post->ID, 'confirmation_attempt')) . '<p>' . esc_html(fcc_meta($post->ID, 'confirmation_error')) . '</p><label><input type="checkbox" name="fcc_retry_confirmation" value="1"> Send confirmation again when updating</label><p>Enable applicant confirmations in Settings before retrying.</p></td></tr>';
    }
    echo '<tr><th>Received</th><td>' . esc_html(get_the_date('Y-m-d H:i', $post)) . '</td></tr><tr><th><label for="fcc-entry-status">Status</label></th><td><select id="fcc-entry-status" name="fcc_entry_status">';
    foreach (fcc_entry_statuses($post->post_type) as $key => $label) { echo '<option value="' . esc_attr($key) . '" ' . selected(fcc_meta($post->ID, 'entry_status', 'new'), $key, false) . '>' . esc_html($label) . '</option>'; }
    echo '</select></td></tr><tr><th><label for="fcc-notes">Internal notes</label></th><td><textarea id="fcc-notes" class="large-text" rows="5" name="fcc_internal_notes">' . esc_textarea(fcc_meta($post->ID, 'internal_notes')) . '</textarea></td></tr>';
    echo '<tr><th>Email notification</th><td>' . esc_html(fcc_meta($post->ID, 'email_status', 'pending')) . ' — ' . esc_html(fcc_meta($post->ID, 'email_attempt'));
    echo '<p>' . esc_html(fcc_meta($post->ID, 'email_error')) . '</p><p>“Accepted” means the mail transport accepted the message; it does not confirm delivery to the recipient.</p><label><input type="checkbox" name="fcc_retry_email" value="1"> Send notification again when updating</label></td></tr></table><p>Use Update to save status and internal notes. Use the Send Email panel below to write to this person. Accepted contact replies set the enquiry status to Replied; application workflow status is not changed.</p>';
}
add_action('save_post', function ($id, $post) {
    if (!in_array($post->post_type, ['fcc_application', 'fcc_enquiry', 'fcc_investor'], true) || wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) { return; }
    if (!current_user_can('fcc_manage_entries') || !current_user_can('edit_post', $id) || empty($_POST['fcc_entry_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['fcc_entry_nonce'])), 'fcc_entry')) { return; }
    $status = isset($_POST['fcc_entry_status']) && is_scalar($_POST['fcc_entry_status']) ? sanitize_key($_POST['fcc_entry_status']) : 'new';
    if (isset(fcc_entry_statuses($post->post_type)[$status])) { update_post_meta($id, '_fcc_entry_status', $status); }
    $notes = isset($_POST['fcc_internal_notes']) && is_string($_POST['fcc_internal_notes']) ? sanitize_textarea_field(wp_unslash($_POST['fcc_internal_notes'])) : '';
    update_post_meta($id, '_fcc_internal_notes', $notes);
    if (!empty($_POST['fcc_retry_email'])) { fcc_notify($id); }
    if ($post->post_type === 'fcc_application' && !empty($_POST['fcc_retry_confirmation'])) { fcc_confirm_application($id, true); }
}, 20, 2);
add_filter('manage_fcc_member_posts_columns', function ($columns) {
    $result = [];
    foreach ($columns as $key => $label) {
        $result[$key] = $label;
        if ($key === 'cb') { $result['fcc_portrait'] = __('Photo', 'it-home-business-toolkit'); }
    }
    return $result;
});
add_action('manage_fcc_member_posts_custom_column', function ($column, $id) {
    if ($column !== 'fcc_portrait') { return; }
    $image = get_the_post_thumbnail($id, [64, 64], ['class' => 'fcc-admin-portrait', 'alt' => '', 'loading' => 'lazy']);
    $edit = current_user_can('edit_post', $id) ? get_edit_post_link($id, 'raw') : '';
    if ($edit) {
        // translators: %s: team member name.
        echo '<a class="fcc-admin-portrait-link" href="' . esc_url($edit) . '" aria-label="' . esc_attr(sprintf(__('Edit %s', 'it-home-business-toolkit'), get_the_title($id))) . '">';
    }
    if ($image) { echo wp_kses_post($image); }
    else {
        echo '<span class="fcc-admin-portrait-placeholder"><span class="dashicons dashicons-admin-users" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__('No photo', 'it-home-business-toolkit') . '</span></span>';
    }
    if ($edit) { echo '</a>'; }
}, 10, 2);
add_action('admin_enqueue_scripts', function () {
    $screen = get_current_screen();
    if ($screen && $screen->base === 'edit' && $screen->post_type === 'fcc_member') {
        wp_enqueue_style('fcc-admin-team-list', FCC_URL . 'assets/admin-team-list.css', [], FCC_VERSION);
    }
});
foreach (['fcc_application', 'fcc_enquiry', 'fcc_investor'] as $type) {
    add_filter('manage_' . $type . '_posts_columns', function ($columns) use ($type) {
        $result = ['cb' => $columns['cb'], 'title' => $type === 'fcc_application' ? 'Applicant' : 'Name / Subject', 'fcc_email' => 'Email'];
        if ($type === 'fcc_application') { $result['fcc_job_title'] = 'Position'; }
        return $result + ['fcc_entry_status' => 'Status', 'fcc_email_status' => 'Notification', 'date' => 'Received'];
    });
    add_action('manage_' . $type . '_posts_custom_column', function ($column, $id) {
        if (in_array($column, ['fcc_entry_status', 'fcc_email_status'], true)) { echo wp_kses_post(fcc_admin_badge(fcc_meta($id, substr($column, 4), $column === 'fcc_entry_status' ? 'new' : 'pending'))); }
        elseif (str_starts_with($column, 'fcc_')) { echo esc_html(fcc_meta($id, substr($column, 4))); }
    }, 10, 2);
}
function fcc_admin_filter_values() {
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only, capability-restricted list filters. Export separately verifies fcc_export before using these values.
    return ['status' => isset($_GET['fcc_status']) && is_scalar($_GET['fcc_status']) ? sanitize_key($_GET['fcc_status']) : '',
        'job' => isset($_GET['fcc_job']) && is_scalar($_GET['fcc_job']) ? absint($_GET['fcc_job']) : 0];
    // phpcs:enable WordPress.Security.NonceVerification.Recommended
}
add_action('restrict_manage_posts', function ($type) {
    if (!in_array($type, ['fcc_application', 'fcc_enquiry', 'fcc_investor'], true) || !current_user_can('fcc_manage_entries')) { return; }
    $values = fcc_admin_filter_values();
    echo '<select name="fcc_status" aria-label="Filter by workflow status"><option value="">All statuses</option>';
    foreach (fcc_entry_statuses($type) as $key => $label) { echo '<option value="' . esc_attr($key) . '" ' . selected($values['status'], $key, false) . '>' . esc_html($label) . '</option>'; }
    echo '</select>';
    if ($type === 'fcc_application') {
        echo '<select name="fcc_job" aria-label="Filter by position"><option value="">All positions</option>';
        foreach (get_posts(['post_type' => 'fcc_job', 'post_status' => ['publish', 'draft', 'private', 'trash'], 'numberposts' => -1]) as $job) {
            echo '<option value="' . (int) $job->ID . '" ' . selected($values['job'], $job->ID, false) . '>' . esc_html($job->post_title) . '</option>';
        }
        echo '</select>';
    }
    $args = ['action' => 'fcc_export', 'type' => $type, 'fcc_status' => $values['status'], 'fcc_job' => $values['job']];
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only sanitized filters used to build a nonce-protected export link.
    foreach (['s', 'm', 'post_status'] as $key) { if (isset($_GET[$key]) && is_scalar($_GET[$key])) { $args[$key] = sanitize_text_field(wp_unslash($_GET[$key])); } }
    echo '<a class="button" style="margin-right:8px" href="' . esc_url(wp_nonce_url(add_query_arg($args, admin_url('admin-post.php')), 'fcc_export')) . '">Export filtered CSV</a>';
});
add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !$query->is_main_query() || !in_array($query->get('post_type'), ['fcc_application', 'fcc_enquiry', 'fcc_investor'], true)) { return; }
    $filters = fcc_admin_filter_values(); $meta = [];
    if ($filters['status']) { $meta[] = ['key' => '_fcc_entry_status', 'value' => $filters['status']]; }
    if ($filters['job']) { $meta[] = ['key' => '_fcc_job_id', 'value' => $filters['job']]; }
    if ($meta) { $query->set('meta_query', $meta); }
});
function fcc_csv_cell($value) {
    $value = (string) $value;
    return preg_match('/^[\s]*[=+@\-]/u', $value) ? "'" . $value : $value;
}
add_action('admin_post_fcc_export', function () {
    if (!current_user_can('fcc_manage_entries')) { wp_die('Access denied.', '', ['response' => 403]); }
    check_admin_referer('fcc_export');
    $type = isset($_GET['type']) && is_string($_GET['type']) ? sanitize_key($_GET['type']) : '';
    if (!in_array($type, ['fcc_application', 'fcc_enquiry', 'fcc_investor'], true)) { wp_die('Invalid export.'); }
    $filters = fcc_admin_filter_values();
    $args = ['post_type' => $type, 'post_status' => ['private'], 'posts_per_page' => 200, 'paged' => 1, 'orderby' => 'ID', 'order' => 'ASC', 'suppress_filters' => false];
    if ($filters['status']) { $args['meta_query'][] = ['key' => '_fcc_entry_status', 'value' => $filters['status']]; }
    if ($filters['job']) { $args['meta_query'][] = ['key' => '_fcc_job_id', 'value' => $filters['job']]; }
    foreach (['s', 'm', 'post_status'] as $key) {
        if (isset($_GET[$key]) && is_scalar($_GET[$key])) { $value = sanitize_text_field(wp_unslash($_GET[$key])); if ($key !== 'post_status' || in_array($value, ['private', 'trash'], true)) { $args[$key] = $value; } }
    }
    $keys = $type === 'fcc_application' ? ['name', 'email', 'phone', 'job_title', 'cv', 'cv_filename', 'note', 'entry_status', 'internal_notes', 'email_status', 'confirmation_status'] : ['name', 'email', 'subject', 'message', 'entry_status', 'internal_notes', 'email_status'];
    nocache_headers(); header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="frame-crafts-' . $type . '-' . gmdate('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w'); fprintf($out, "\xEF\xBB\xBF"); fputcsv($out, array_merge(['ID', 'Received'], $keys));
    do {
        $posts = get_posts($args);
        foreach ($posts as $post) {
            $row = [$post->ID, $post->post_date]; foreach ($keys as $key) { $row[] = fcc_csv_cell(fcc_meta($post->ID, $key)); } fputcsv($out, $row);
        }
        $args['paged']++;
    } while (count($posts) === 200);
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing the php://output CSV response stream, not a filesystem file.
    fclose($out); exit;
});
add_action('admin_init', function () {
    register_setting('fcc_settings_group', 'fcc_settings', ['sanitize_callback' => 'fcc_sanitize_settings']);
});
function fcc_sanitize_settings($input) {
    $old = fcc_settings(); $result = $old;
    if (!is_array($input)) { return $old; }
    foreach (['hr_email', 'contact_email', 'investor_email', 'sender_email'] as $key) {
        $value = isset($input[$key]) && is_string($input[$key]) ? sanitize_email($input[$key]) : '';
        if (is_email($value) || ($key === 'sender_email' && !$value)) { $result[$key] = $value; }
        else { add_settings_error('fcc_settings', $key, 'Please enter a valid ' . str_replace('_', ' ', $key) . '.'); }
    }
    foreach (['sender_name', 'hr_subject', 'contact_subject', 'application_success', 'contact_success', 'confirmation_subject'] as $key) {
        $value = isset($input[$key]) && is_string($input[$key]) ? sanitize_text_field($input[$key]) : '';
        $result[$key] = $value ?: $old[$key];
    }
    $result['retention_days'] = isset($input['retention_days']) && is_scalar($input['retention_days']) ? min(36500, absint($input['retention_days'])) : 0;
    $result['delete_on_uninstall'] = empty($input['delete_on_uninstall']) ? 0 : 1;
    $result['application_confirmation'] = empty($input['application_confirmation']) ? 0 : 1;
    $result['confirmation_message'] = isset($input['confirmation_message']) && is_string($input['confirmation_message']) && trim($input['confirmation_message']) !== '' ? sanitize_textarea_field($input['confirmation_message']) : $old['confirmation_message'];
    return $result;
}
function fcc_settings_page() {
    if (!current_user_can('manage_options')) { return; }
    $settings = fcc_settings();
    echo '<div class="wrap fcc-admin"><header class="fcc-admin-page-header"><div><span class="fcc-eyebrow">PREFERENCES</span><h1>Settings</h1><p>Set up notifications, messages and data preferences.</p></div><a class="button" href="' . esc_url(admin_url('admin.php?page=fcc-smtp')) . '">SMTP Settings ↗</a></header>'; settings_errors('general'); settings_errors('fcc_settings');
    echo '<form action="options.php" method="post">'; settings_fields('fcc_settings_group');
    $groups = [
        'Notifications' => ['hr_email' => 'HR notification email', 'contact_email' => 'Contact notification email', 'investor_email' => 'Investor notification email', 'sender_name' => 'Sender name', 'sender_email' => 'Sender email (optional)', 'hr_subject' => 'Application email subject', 'contact_subject' => 'Contact email subject'],
        'Applicant confirmations' => ['confirmation_subject' => 'Confirmation email subject', 'confirmation_message' => 'Confirmation email message'],
        'Confirmation messages' => ['application_success' => 'Application success message', 'contact_success' => 'Contact success message'],
        'Data & privacy' => ['retention_days' => 'Submission retention (days)'],
    ];
    foreach ($groups as $title => $fields) {
        echo '<section class="fcc-panel fcc-settings-card"><div class="fcc-panel-heading"><h2>' . esc_html($title) . '</h2></div><table class="form-table"><tbody>';
        foreach ($fields as $key => $label) {
        if ($key === 'confirmation_message') { echo '<tr><th><label for="fcc-setting-confirmation_message">' . esc_html($label) . '</label></th><td><textarea class="large-text" rows="4" id="fcc-setting-confirmation_message" name="fcc_settings[confirmation_message]">' . esc_textarea($settings[$key]) . '</textarea></td></tr>'; continue; }
        $type = str_ends_with($key, '_email') ? 'email' : ($key === 'retention_days' ? 'number' : 'text');
        echo '<tr><th><label for="fcc-setting-' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td><input class="large-text" type="' . esc_attr($type) . '" id="fcc-setting-' . esc_attr($key) . '" name="fcc_settings[' . esc_attr($key) . ']" value="' . esc_attr($settings[$key]) . '" ' . ($type === 'number' ? 'min="0" max="36500"' : '') . '></td></tr>';
        }
        if ($title === 'Applicant confirmations') { echo '<tr><th>Send confirmation</th><td><label><input type="checkbox" name="fcc_settings[application_confirmation]" value="1" ' . checked($settings['application_confirmation'], 1, false) . '> Email applicants after their application is saved</label><p class="description">Placeholders: {name}, {job}, {reference}. Uses your configured SMTP connection. Delivery failures are shown on the application and do not discard it.</p></td></tr>'; }
        if ($title === 'Data & privacy') { echo '<tr><th>On plugin deletion</th><td><label><input type="checkbox" name="fcc_settings[delete_on_uninstall]" value="1" ' . checked($settings['delete_on_uninstall'], 1, false) . '> Permanently delete plugin content, submissions and settings when deleting the plugin</label></td></tr>'; }
        echo '</tbody></table>';
        if ($title === 'Notifications') { echo '<p class="description">Email subject placeholders: <code>{job}</code>, <code>{subject}</code>, <code>{name}</code>. Configure your connection in <a href="' . esc_url(admin_url('admin.php?page=fcc-smtp')) . '">SMTP Settings</a>. Its From details take priority when enabled.</p>'; }
        if ($title === 'Data & privacy') { echo '<p class="description">Set retention to 0 to keep submissions indefinitely. A positive number permanently erases older submissions in daily batches. Deactivation always keeps records.</p>'; }
        echo '</section>';
    }
    echo '<div class="fcc-form-actions">'; submit_button('Save settings', 'primary', 'submit', false); echo '</div></form>';
    fcc_turnstile_settings_section(); echo '</div>';
}
add_action('admin_enqueue_scripts', function () {
    $screen = get_current_screen();
    // Core list tables, post editors and taxonomies retain WordPress styling,
    // including the user's selected admin colour scheme and responsive layout.
    if (fcc_custom_admin_screen($screen)) { wp_enqueue_style('fcc-admin-ui', FCC_URL . 'assets/admin.css', [], FCC_VERSION); }
    if ($screen && $screen->post_type === 'fcc_event') {
        wp_enqueue_media(); wp_enqueue_script('fcc-admin', FCC_URL . 'assets/admin.js', ['jquery'], FCC_VERSION, true);
    }
});
add_filter('wp_insert_post_data', function ($data) {
    if (in_array($data['post_type'], ['fcc_application', 'fcc_enquiry', 'fcc_investor', 'fcc_outgoing'], true) && $data['post_status'] !== 'trash') { $data['post_status'] = 'private'; }
    return $data;
});
add_filter('posts_search', function ($search, $query) {
    if (!is_admin() || !current_user_can('fcc_manage_entries') || !$query->get('s') || !in_array($query->get('post_type'), ['fcc_application', 'fcc_enquiry', 'fcc_investor'], true)) { return $search; }
    global $wpdb;
    $like = '%' . $wpdb->esc_like($query->get('s')) . '%';
    return $wpdb->prepare(" AND ({$wpdb->posts}.post_title LIKE %s OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} fcc_search WHERE fcc_search.post_id = {$wpdb->posts}.ID AND fcc_search.meta_key IN ('_fcc_name','_fcc_email','_fcc_phone','_fcc_job_title','_fcc_subject') AND fcc_search.meta_value LIKE %s)) ", $like, $like);
}, 10, 2);

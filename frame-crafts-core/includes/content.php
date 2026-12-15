<?php
if (!defined('ABSPATH')) { exit; }

function fcc_roles() {
    $role = get_role('fcc_manager') ?: add_role('fcc_manager', 'IT HOME Toolkit Manager', ['read' => true]);
    foreach (['administrator', 'fcc_manager'] as $name) {
        $r = get_role($name); if (!$r) { continue; }
        $r->add_cap('fcc_manage_entries');
        foreach (['fcc_jobs', 'fcc_events', 'fcc_members', 'fcc_entries'] as $plural) {
            foreach (['edit_', 'edit_others_', 'edit_private_', 'edit_published_', 'publish_', 'read_private_', 'delete_', 'delete_others_', 'delete_private_', 'delete_published_'] as $prefix) {
                $r->add_cap($prefix . $plural);
            }
        }
        if ($name === 'fcc_manager') { $r->add_cap('upload_files'); }
    }
}
function fcc_register_content() {
    register_post_type('fcc_outgoing', [
        'label' => __('IT HOME Toolkit outgoing email', 'it-home-business-toolkit'), 'public' => false, 'publicly_queryable' => false,
        'exclude_from_search' => true, 'show_ui' => false, 'show_in_rest' => false, 'rewrite' => false,
        'supports' => [], 'capability_type' => ['fcc_entry', 'fcc_entries'], 'map_meta_cap' => true,
        'capabilities' => ['create_posts' => 'do_not_allow'],
    ]);
    register_post_type('fcc_member', [
        'labels' => ['name' => 'Team Members', 'singular_name' => __('Team Member', 'it-home-business-toolkit'), 'add_new_item' => __('Add Team Member', 'it-home-business-toolkit'), 'edit_item' => __('Edit Team Member', 'it-home-business-toolkit')],
        'public' => false, 'show_ui' => true, 'show_in_menu' => 'fcc-dashboard', 'show_in_rest' => false,
        'supports' => ['title', 'thumbnail', 'page-attributes'], 'capability_type' => ['fcc_member', 'fcc_members'], 'map_meta_cap' => true,
    ]);
    foreach (['fcc_job' => ['Jobs', 'Job', 'dashicons-businessperson'], 'fcc_event' => ['Events', 'Event', 'dashicons-calendar-alt']] as $type => $info) {
        register_post_type($type, [
            'labels' => ['name' => $info[0], 'singular_name' => $info[1], 'add_new_item' => __('Add ', 'it-home-business-toolkit') . $info[1], 'edit_item' => __('Edit ', 'it-home-business-toolkit') . $info[1]],
            'public' => false, 'show_ui' => true, 'show_in_menu' => 'fcc-dashboard', 'show_in_rest' => false,
            'supports' => $type === 'fcc_job' ? ['title', 'page-attributes'] : ['title', 'thumbnail', 'page-attributes'],
            'capability_type' => [$type, $type . 's'], 'map_meta_cap' => true, 'menu_icon' => $info[2],
        ]);
    }
    foreach (['fcc_department' => ['fcc_job', 'Departments'], 'fcc_event_category' => ['fcc_event', 'Event Categories']] as $tax => $info) {
        register_taxonomy($tax, $info[0], [
            'label' => $info[1], 'public' => false, 'show_ui' => true, 'show_admin_column' => true, 'hierarchical' => true,
            'capabilities' => ['manage_terms' => 'publish_' . $info[0] . 's', 'edit_terms' => 'publish_' . $info[0] . 's', 'delete_terms' => 'publish_' . $info[0] . 's', 'assign_terms' => 'edit_' . $info[0] . 's'],
        ]);
    }
    foreach (['fcc_application' => 'Applications', 'fcc_enquiry' => 'Contact Inbox', 'fcc_investor' => 'Investor Inbox'] as $type => $label) {
        register_post_type($type, [
            'labels' => ['name' => $label, 'singular_name' => $type === 'fcc_application' ? 'Application' : 'Enquiry'],
            'public' => false, 'publicly_queryable' => false, 'exclude_from_search' => true,
            'show_ui' => true, 'show_in_menu' => 'fcc-dashboard', 'show_in_rest' => false,
            'supports' => [], 'capability_type' => ['fcc_entry', 'fcc_entries'], 'map_meta_cap' => true,
            'capabilities' => ['create_posts' => 'do_not_allow'],
        ]);
    }
}
function fcc_meta($id, $key, $default = '') {
    $value = get_post_meta($id, '_fcc_' . $key, true);
    return $value === '' ? $default : $value;
}
function fcc_job_open($id) {
    if (get_post_type($id) !== 'fcc_job' || get_post_status($id) !== 'publish' || fcc_meta($id, 'status', 'open') !== 'open') { return false; }
    $deadline = fcc_meta($id, 'deadline');
    return !$deadline || $deadline >= current_time('Y-m-d');
}
function fcc_event_timestamp($id, $end = false) {
    $date = fcc_meta($id, 'date');
    if (!$date) { return 0; }
    $time = fcc_meta($id, $end ? 'end_time' : 'start_time', $end ? '23:59' : '00:00');
    $end_date = $end ? fcc_meta($id, 'end_date', $date) : $date;
    try { return (new DateTimeImmutable($end_date . ' ' . $time, wp_timezone()))->getTimestamp(); }
    catch (Exception $e) { return 0; }
}
function fcc_fields($type) {
    if ($type === 'fcc_member') {
        return ['role' => ['Role / designation', 'text'], 'bio' => ['Biography / profile', 'textarea'], 'experience' => ['Experience (e.g. 10 Years)', 'text'],
            'phone' => ['Public phone number (optional)', 'text'], 'email' => ['Public email address (optional)', 'email'], 'linkedin' => ['LinkedIn URL (optional)', 'url'],
            'facebook' => ['Facebook URL (optional)', 'url'], 'instagram' => ['Instagram URL (optional)', 'url'], 'website' => ['Website URL (optional)', 'url']];
    }
    if ($type === 'fcc_job') {
        return ['location' => ['Location', 'text'], 'employment_type' => ['Employment type', 'text'], 'experience' => ['Experience (e.g. 3+ Years Exp.)', 'text'],
            'salary' => ['Salary range (e.g. BDT 25,000–35,000)', 'text'], 'salary_negotiable' => ['Salary negotiable', 'checkbox'], 'vacancies' => ['Vacancy count (optional)', 'number'],
            'status' => ['Status', 'status'], 'deadline' => ['Application deadline (optional)', 'date'],
            'responsibilities' => ['Key Responsibilities — one item per line', 'textarea'], 'requirements' => ['Requirements — one item per line', 'textarea'], 'benefits' => ['Benefits — one item per line', 'textarea']];
    }
    return ['description' => ['Short description', 'textarea'], 'date' => ['Start date', 'date'], 'end_date' => ['End date (optional; defaults to start date)', 'date'],
        'start_time' => ['Start time', 'time'], 'end_time' => ['End time', 'time'], 'venue' => ['Venue', 'text'],
        'featured' => ['Featured event', 'checkbox'], 'gallery' => ['Gallery image IDs (comma separated)', 'gallery']];
}
add_action('add_meta_boxes', function () {
    foreach (['fcc_job', 'fcc_event', 'fcc_member'] as $type) {
        add_meta_box('fcc-details', 'IT HOME Toolkit Details', 'fcc_content_box', $type, 'normal', 'high');
    }
    foreach (['fcc_application', 'fcc_enquiry', 'fcc_investor'] as $type) {
        add_meta_box('fcc-entry', 'Submission Details', 'fcc_entry_box', $type, 'normal', 'high');
    }
});
function fcc_content_box($post) {
    wp_nonce_field('fcc_content', 'fcc_content_nonce');
    echo '<table class="form-table"><tbody>';
    foreach (fcc_fields($post->post_type) as $key => [$label, $type]) {
        $value = fcc_meta($post->ID, $key, $key === 'status' ? 'open' : '');
        echo '<tr><th><label for="fcc-' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td>';
        $name = 'fcc[' . $key . ']';
        if ($type === 'textarea') {
            echo '<textarea class="large-text" rows="5" id="fcc-' . esc_attr($key) . '" name="' . esc_attr($name) . '">' . esc_textarea($value) . '</textarea>';
        } elseif ($type === 'status') {
            echo '<select name="' . esc_attr($name) . '" id="fcc-status"><option value="open" ' . selected($value, 'open', false) . '>Open</option><option value="closed" ' . selected($value, 'closed', false) . '>Closed</option></select>';
        } elseif ($type === 'checkbox') {
            echo '<input type="checkbox" value="1" id="fcc-' . esc_attr($key) . '" name="' . esc_attr($name) . '" ' . checked($value, '1', false) . '>';
        } else {
            echo '<input class="regular-text" type="' . esc_attr($type === 'gallery' ? 'text' : $type) . '" id="fcc-' . esc_attr($key) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '"' . ($type === 'number' ? ' min="1" step="1"' : '') . '>';
            if ($type === 'gallery') { echo ' <button type="button" class="button" id="fcc-select-gallery">Select gallery images</button><div id="fcc-gallery-preview"></div>'; }
        }
        echo '</td></tr>';
    }
    echo '</tbody></table><p>' . ($post->post_type === 'fcc_member' ? 'Set the member name as the title and the portrait as the Featured Image. Use Order in Page Attributes to arrange your team.' : 'Use Order in Page Attributes to control display order. Events require a valid date. Times follow the WordPress site timezone.') . '</p>';
}
function fcc_valid_date($value) {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value ? $value : '';
}
add_action('save_post', function ($id, $post) {
    if (!in_array($post->post_type, ['fcc_job', 'fcc_event', 'fcc_member'], true) || wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) { return; }
    if (!current_user_can('edit_post', $id) || empty($_POST['fcc_content_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['fcc_content_nonce'])), 'fcc_content')) { return; }
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each scalar is sanitized below according to its declared field type; arrays never reach storage.
    $data = isset($_POST['fcc']) && is_array($_POST['fcc']) ? wp_unslash($_POST['fcc']) : [];
    foreach (fcc_fields($post->post_type) as $key => [$label, $type]) {
        $raw = isset($data[$key]) && is_scalar($data[$key]) ? (string) $data[$key] : '';
        $value = $type === 'textarea' ? sanitize_textarea_field($raw) : sanitize_text_field($raw);
        if ($type === 'date') { $value = fcc_valid_date($value); }
        if ($type === 'url') { $value = esc_url_raw($raw, ['https', 'http']); }
        if ($type === 'email') { $value = sanitize_email($raw); }
        if ($type === 'time' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value)) { $value = ''; }
        if ($type === 'status') { $value = $value === 'closed' ? 'closed' : 'open'; }
        if ($type === 'checkbox') { $value = $value ? '1' : '0'; }
        if ($type === 'number') { $value = ctype_digit($value) && (int) $value > 0 ? (string) min(100000, (int) $value) : ''; }
        if ($type === 'gallery') { $value = implode(',', array_filter(array_map('absint', explode(',', $value)), function ($image) { return wp_attachment_is_image($image); })); }
        update_post_meta($id, '_fcc_' . $key, $value);
    }
    if ($post->post_type === 'fcc_event') {
        $start = fcc_event_timestamp($id); $end = fcc_event_timestamp($id, true);
        update_post_meta($id, '_fcc_start_timestamp', $start);
        update_post_meta($id, '_fcc_end_timestamp', max($start, $end));
        if (!$start || $end < $start) { set_transient('fcc_event_warning_' . get_current_user_id(), 1, 60); }
    }
}, 10, 2);
add_action('admin_notices', function () {
    if (get_transient('fcc_event_warning_' . get_current_user_id())) {
        delete_transient('fcc_event_warning_' . get_current_user_id());
        echo '<div class="notice notice-warning"><p>Please review the event date/time: a start date is required and the end must not be before the start. Undated events are excluded from frontend listings.</p></div>';
    }
});
add_filter('enter_title_here', function ($placeholder, $post) { return $post->post_type === 'fcc_member' ? 'Team member name' : $placeholder; }, 10, 2);

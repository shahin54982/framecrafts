<?php
if (!defined('ABSPATH')) { exit; }
add_action('wp_ajax_fcc_form_token', 'fcc_form_token');
add_action('wp_ajax_nopriv_fcc_form_token', 'fcc_form_token');
function fcc_form_token() {
    nocache_headers();
    wp_send_json_success(['nonce' => wp_create_nonce('fcc_submit'), 'turnstile' => fcc_turnstile_public_settings()]);
}
add_action('wp_ajax_fcc_submit', 'fcc_submit');
add_action('wp_ajax_nopriv_fcc_submit', 'fcc_submit');
function fcc_submission_data($input) {
    $data = [];
    foreach (['kind', 'name', 'email', 'phone', 'cv', 'note', 'subject', 'message', 'organization', 'interest', 'website', 'request_id'] as $key) {
        $raw = isset($input[$key]) && is_scalar($input[$key]) ? (string) $input[$key] : '';
        $data[$key] = in_array($key, ['note', 'message'], true) ? sanitize_textarea_field($raw) : sanitize_text_field($raw);
    }
    $data['job_id'] = isset($input['job_id']) && is_scalar($input['job_id']) ? absint($input['job_id']) : 0;
    return $data;
}
function fcc_validate_submission($data, $upload = null) {
    if (!in_array($data['kind'], ['application', 'contact', 'investor'], true)) { return new WP_Error('kind', __('Invalid form.', 'it-home-business-toolkit')); }
    if (!$data['name'] || strlen($data['name']) > 200) { return new WP_Error('name', __('Please enter your full name (up to 200 characters).', 'it-home-business-toolkit')); }
    if (!is_email($data['email']) || strlen($data['email']) > 254) { return new WP_Error('email', __('Please enter a valid email address.', 'it-home-business-toolkit')); }
    if (!preg_match('/^[a-zA-Z0-9-]{16,80}$/', $data['request_id'])) { return new WP_Error('request', __('Please reload the form and try again.', 'it-home-business-toolkit')); }
    if ($data['kind'] === 'application') {
        if (!fcc_job_open($data['job_id'])) { return new WP_Error('job', __('This position is no longer accepting applications.', 'it-home-business-toolkit')); }
        if (!preg_match('/^[+0-9()\s.\-]{6,40}$/', $data['phone']) || strlen(preg_replace('/\D/', '', $data['phone'])) < 6) { return new WP_Error('phone', __('Please enter a valid phone number.', 'it-home-business-toolkit')); }
        if (!$data['cv'] && !$upload) { return new WP_Error('cv', __('Please provide a CV / portfolio link or upload a PDF.', 'it-home-business-toolkit')); }
        if ($data['cv'] && (strlen($data['cv']) > 2000 || !wp_http_validate_url($data['cv']))) { return new WP_Error('cv', __('Please enter a valid public https:// or http:// CV / portfolio link.', 'it-home-business-toolkit')); }
        if (strlen($data['note']) > 10000) { return new WP_Error('note', __('Please shorten your cover note to 10,000 characters.', 'it-home-business-toolkit')); }
    } elseif ($data['kind'] === 'investor') {
        if (!isset(fcc_investor_interests()[$data['interest']]) || strlen($data['organization']) > 200 || strlen($data['message']) > 5000) {
            return new WP_Error('investor_fields', 'Choose a valid area of interest and check the length of your message.');
        }
    } else {
        if (!$data['subject'] || strlen($data['subject']) > 250) { return new WP_Error('subject', __('Please enter a subject (up to 250 characters).', 'it-home-business-toolkit')); }
        if (!$data['message'] || strlen($data['message']) > 20000) { return new WP_Error('message', __('Please enter a message (up to 20,000 characters).', 'it-home-business-toolkit')); }
    }
    return true;
}
function fcc_submit() {
    nocache_headers();
    if (strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? ''))) !== 'POST') { wp_send_json_error(['message' => 'POST required.'], 405); }
    if (absint(wp_unslash($_SERVER['CONTENT_LENGTH'] ?? 0)) > 2 * MB_IN_BYTES + 60000) { wp_send_json_error(['message' => 'The submission is too large. PDFs must be 2 MB or smaller.'], 413); }
    $nonce = isset($_POST['nonce']) && is_string($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'fcc_submit')) { wp_send_json_error(['message' => 'Your form session expired. Please submit again.'], 403); }
    $data = fcc_submission_data(wp_unslash($_POST));
    if ($data['kind'] !== 'application' && absint(wp_unslash($_SERVER['CONTENT_LENGTH'] ?? 0)) > 60000) { wp_send_json_error(['message' => 'The submission is too large.'], 413); }
    if ($data['website'] !== '') { wp_send_json_error(['message' => 'Unable to accept this submission.'], 400); }
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- fcc_validate_cv_upload validates upload error, name, actual uploaded file, size, MIME and PDF bytes; binary data must not be text-sanitized.
    $upload = $data['kind'] === 'application' ? fcc_validate_cv_upload($_FILES['cv_file'] ?? null) : null;
    if (is_wp_error($upload)) { wp_send_json_error(['message' => $upload->get_error_message()], 422); }
    $valid = fcc_validate_submission($data, $upload);
    if (is_wp_error($valid)) { wp_send_json_error(['message' => $valid->get_error_message()], 422); }
    $hash = hash_hmac('sha256', $data['kind'] . '|' . $data['request_id'], wp_salt('nonce'));
    $saved = get_transient('fcc_done_' . $hash);
    if ($saved) { wp_send_json_success(['message' => $saved]); }
    $lock = 'fcc_lock_' . $hash;
    // An atomic option prevents two simultaneous requests with the same ID saving twice.
    if (!add_option($lock, time(), '', false)) {
        $time = (int) get_option($lock);
        if ($time < time() - 120) { delete_option($lock); }
        wp_send_json_error(['message' => 'This submission is being processed. Please try again shortly.'], 409);
    }
    $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $rate_key = 'fcc_rate_' . hash_hmac('sha256', $ip . $data['kind'], wp_salt('auth'));
    $rate = (int) get_transient($rate_key);
    if ($rate >= 5) { delete_option($lock); wp_send_json_error(['message' => 'Too many submissions. Please try again in 10 minutes.'], 429); }
    set_transient($rate_key, $rate + 1, 10 * MINUTE_IN_SECONDS);
    $turnstile_token = isset($_POST['turnstile_token']) && is_string($_POST['turnstile_token']) ? sanitize_text_field(wp_unslash($_POST['turnstile_token'])) : '';
    $verification = fcc_verify_turnstile($turnstile_token, $data['kind']);
    if (is_wp_error($verification)) { delete_option($lock); wp_send_json_error(['message' => $verification->get_error_message(), 'verification' => true], 403); }
    $type = $data['kind'] === 'application' ? 'fcc_application' : ($data['kind'] === 'investor' ? 'fcc_investor' : 'fcc_enquiry');
    if ($type === 'fcc_investor') { $data['subject'] = fcc_investor_interests()[$data['interest']]; }
    $id = wp_insert_post(['post_type' => $type, 'post_status' => 'private', 'post_title' => $data['name'] . ' — ' . ($data['kind'] === 'application' ? get_the_title($data['job_id']) : $data['subject'])], true);
    if (is_wp_error($id) || !$id) { delete_option($lock); wp_send_json_error(['message' => 'We could not save your submission. Please try again.'], 500); }
    $keep = $data['kind'] === 'application' ? ['name', 'email', 'phone', 'cv', 'note', 'job_id'] : ['name', 'email', 'subject', 'message'];
    if ($type === 'fcc_investor') { $keep = array_merge($keep, ['organization', 'interest']); }
    foreach ($keep as $key) { update_post_meta($id, '_fcc_' . $key, wp_slash($data[$key])); }
    if ($upload) {
        $stored = add_option('fcc_cv_pdf_' . absint($id), $upload['data'], '', false);
        if (!$stored) { wp_delete_post($id, true); delete_option($lock); wp_send_json_error(['message' => 'Your CV could not be saved. Please try again.'], 500); }
        update_post_meta($id, '_fcc_cv_filename', $upload['name']); update_post_meta($id, '_fcc_cv_size', $upload['size']);
    }
    if ($data['kind'] === 'application') { update_post_meta($id, '_fcc_job_title', get_the_title($data['job_id'])); }
    update_post_meta($id, '_fcc_entry_status', 'new');
    update_post_meta($id, '_fcc_email_status', 'pending');
    $settings = fcc_settings();
    $message = $type === 'fcc_investor' ? 'Thank you. Your investor inquiry has been received.' : $settings[$data['kind'] === 'application' ? 'application_success' : 'contact_success'];
    set_transient('fcc_done_' . $hash, $message, DAY_IN_SECONDS);
    fcc_notify($id);
    if ($data['kind'] === 'application') { fcc_confirm_application($id); }
    delete_option($lock);
    wp_send_json_success(['message' => $message]);
}
function fcc_notify($id) {
    $type = get_post_type($id);
    if (!in_array($type, ['fcc_application', 'fcc_enquiry', 'fcc_investor'], true)) { return false; }
    $settings = fcc_settings(); $application = $type === 'fcc_application';
    $recipient = $settings[$application ? 'hr_email' : ($type === 'fcc_investor' ? 'investor_email' : 'contact_email')];
    $subject = strtr($settings[$application ? 'hr_subject' : 'contact_subject'], ['{job}' => fcc_meta($id, 'job_title'), '{subject}' => fcc_meta($id, 'subject'), '{name}' => fcc_meta($id, 'name')]);
    if ($type === 'fcc_investor') { $subject = 'New investor inquiry: ' . fcc_meta($id, 'subject'); }
    $body = fcc_notification_email($id);
    $headers = ['Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . sanitize_email(fcc_meta($id, 'email'))];
    if (is_email($settings['sender_email'])) { $headers[] = 'From: ' . sanitize_text_field($settings['sender_name']) . ' <' . sanitize_email($settings['sender_email']) . '>'; }
    $error = '';
    $capture = function ($failure) use (&$error) { $error = $failure->get_error_message(); };
    add_action('wp_mail_failed', $capture);
    $sent = wp_mail($recipient, sanitize_text_field($subject), $body, $headers);
    remove_action('wp_mail_failed', $capture);
    update_post_meta($id, '_fcc_email_status', $sent ? 'accepted' : 'failed');
    update_post_meta($id, '_fcc_email_error', $sent ? '' : sanitize_text_field($error ?: 'Mail transport did not accept the notification.'));
    update_post_meta($id, '_fcc_email_attempt', current_time('mysql'));
    return $sent;
}
add_action('fcc_daily_cleanup', function () {
    $days = (int) fcc_settings()['retention_days'];
    if ($days > 0) {
        // Process bounded batches. Retention is disabled by default and explicitly opt-in.
        $ids = get_posts(['post_type' => ['fcc_application', 'fcc_enquiry', 'fcc_investor'], 'post_status' => ['private', 'trash'], 'posts_per_page' => 100,
            'date_query' => [['before' => gmdate('Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS), 'column' => 'post_date_gmt']], 'fields' => 'ids']);
        foreach ($ids as $id) { wp_delete_post($id, true); }
    }
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared, bounded cron lookup of stale atomic lock options; delete_option invalidates each option cache.
    $locks = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) < %d LIMIT 100", $wpdb->esc_like('fcc_lock_') . '%', time() - 600));
    foreach ($locks as $lock) { delete_option($lock); }
});
add_filter('wp_privacy_personal_data_exporters', function ($exporters) {
    $exporters['frame-crafts'] = ['exporter_friendly_name' => 'IT HOME Toolkit submissions', 'callback' => 'fcc_privacy_export']; return $exporters;
});
function fcc_privacy_entries($email, $page) {
    return get_posts(['post_type' => ['fcc_application', 'fcc_enquiry', 'fcc_investor', 'fcc_outgoing'], 'post_status' => ['private', 'trash'], 'posts_per_page' => 50, 'paged' => $page,
        'orderby' => 'ID', 'order' => 'ASC', 'meta_key' => '_fcc_email', 'meta_value' => $email]);
}
function fcc_privacy_export($email, $page = 1) {
    $posts = fcc_privacy_entries($email, $page); $items = [];
    foreach ($posts as $post) {
        $data = [];
        foreach (['name', 'email', 'phone', 'job_title', 'cv', 'cv_filename', 'note', 'subject', 'message', 'entry_status'] as $key) {
            $value = fcc_meta($post->ID, $key); if ($value !== '') { $data[] = ['name' => ucwords(str_replace('_', ' ', $key)), 'value' => $value]; }
        }
        if ($post->post_type === 'fcc_outgoing') {
            $data[] = ['name' => 'Outgoing email subject', 'value' => $post->post_title];
            $data[] = ['name' => 'Outgoing email message', 'value' => $post->post_content];
            $data[] = ['name' => 'Mail transport status', 'value' => fcc_meta($post->ID, 'mail_status')];
        }
        $items[] = ['group_id' => 'fcc-submissions', 'group_label' => 'IT HOME Toolkit submissions', 'item_id' => 'fcc-' . $post->ID, 'data' => $data];
    }
    return ['data' => $items, 'done' => count($posts) < 50];
}
add_filter('wp_privacy_personal_data_erasers', function ($erasers) {
    $erasers['frame-crafts'] = ['eraser_friendly_name' => 'IT HOME Toolkit submissions', 'callback' => function ($email, $page = 1) {
        // Always take the first remaining batch because each processed record is deleted.
        $posts = fcc_privacy_entries($email, 1);
        foreach ($posts as $post) { wp_delete_post($post->ID, true); }
        return ['items_removed' => count($posts) > 0, 'items_retained' => false, 'messages' => [], 'done' => count($posts) < 50];
    }]; return $erasers;
});

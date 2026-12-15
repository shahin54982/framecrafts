<?php
if (!defined('ABSPATH')) { exit; }

function fcc_can_email_entry($id) {
    return current_user_can('fcc_manage_entries') && current_user_can('edit_post', $id)
        && in_array(get_post_type($id), ['fcc_application', 'fcc_enquiry', 'fcc_investor'], true) && get_post_status($id) === 'private';
}
function fcc_outgoing_result($post) {
    return ['id' => $post->ID, 'status' => fcc_meta($post->ID, 'mail_status', 'pending'), 'error' => fcc_meta($post->ID, 'mail_error')];
}
/** A private child record is written before SMTP, providing history and retry deduplication. */
function fcc_send_entry_email($id, $subject, $message, $request_id) {
    if (!fcc_can_email_entry($id)) { return new WP_Error('forbidden', __('You cannot send email for this entry.', 'it-home-business-toolkit')); }
    $smtp = fcc_smtp_settings();
    if (!$smtp['enabled'] || !$smtp['host'] || !is_email($smtp['from_email'])) { return new WP_Error('smtp', __('Configure and enable the built-in SMTP connection before sending.', 'it-home-business-toolkit')); }
    $recipient = sanitize_email(fcc_meta($id, 'email'));
    if (!is_email($recipient)) { return new WP_Error('recipient', __('This entry does not have a valid recipient email.', 'it-home-business-toolkit')); }
    if (!is_string($subject) || !is_string($message) || !is_string($request_id)) { return new WP_Error('invalid', __('Invalid email details.', 'it-home-business-toolkit')); }
    $subject = sanitize_text_field($subject); $message = sanitize_textarea_field($message);
    if (!$subject || strlen($subject) > 800 || preg_match('/\A.{1,200}\z/us', $subject) !== 1 || !$message || strlen($message) > 40000 || preg_match('/\A.{1,10000}\z/us', $message) !== 1 || !preg_match('/^[a-zA-Z0-9-]{16,80}$/', $request_id)) { return new WP_Error('invalid', __('Enter a subject (up to 200 characters) and message (up to 10,000 characters).', 'it-home-business-toolkit')); }
    $hash = hash_hmac('sha256', $id . '|' . get_current_user_id() . '|' . $request_id, wp_salt('auth'));
    $lock = 'fcc_lock_reply_' . $hash;
    if (!add_option($lock, time(), '', false)) { return new WP_Error('busy', __('This email is being processed. Please check its history before retrying.', 'it-home-business-toolkit')); }
    try {
        $existing = get_posts(['post_type' => 'fcc_outgoing', 'post_status' => 'private', 'post_parent' => $id, 'meta_key' => '_fcc_mail_request', 'meta_value' => $hash, 'posts_per_page' => 1]);
        if ($existing) {
            $post = $existing[0];
            if ($post->post_title !== $subject || $post->post_content !== $message) { return new WP_Error('changed', __('A previous send used this request. Check history, then use New message to start another email.', 'it-home-business-toolkit')); }
            return fcc_outgoing_result($post);
        }
        $user = wp_get_current_user();
        $mail_id = wp_insert_post(wp_slash(['post_type' => 'fcc_outgoing', 'post_status' => 'private', 'post_parent' => $id, 'post_author' => $user->ID, 'post_title' => $subject, 'post_content' => $message]), true);
        if (is_wp_error($mail_id) || !$mail_id) { return new WP_Error('save', __('The email history could not be saved. No email was sent.', 'it-home-business-toolkit')); }
        if (!add_post_meta($mail_id, '_fcc_mail_request', $hash, true)) { wp_delete_post($mail_id, true); return new WP_Error('save', __('The email request could not be saved. No email was sent.', 'it-home-business-toolkit')); }
        foreach (['email' => $recipient, 'mail_status' => 'pending', 'mail_from' => $smtp['from_email'], 'mail_from_name' => $smtp['from_name'], 'mail_staff' => $user->display_name] as $key => $value) { update_post_meta($mail_id, '_fcc_' . $key, sanitize_text_field($value)); }
        $settings = fcc_settings();
        $reply_to = $settings[get_post_type($id) === 'fcc_application' ? 'hr_email' : (get_post_type($id) === 'fcc_investor' ? 'investor_email' : 'contact_email')];
        $headers = ['Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . sanitize_email(is_email($reply_to) ? $reply_to : $smtp['from_email'])];
        $error = ''; $capture = function ($failure) use (&$error) { $error = $failure->get_error_message(); };
        add_action('wp_mail_failed', $capture);
        try { $sent = wp_mail($recipient, $subject, fcc_outgoing_email($message), $headers); }
        catch (Throwable $failure) { $sent = false; $error = 'The mail transport could not complete the send. Check SMTP settings and history before trying again.'; }
        finally { remove_action('wp_mail_failed', $capture); }
        update_post_meta($mail_id, '_fcc_mail_status', $sent ? 'accepted' : 'failed');
        update_post_meta($mail_id, '_fcc_mail_error', $sent ? '' : substr(sanitize_text_field($error ?: 'Mail transport did not accept this email.'), 0, 1000));
        if ($sent && in_array(get_post_type($id), ['fcc_enquiry', 'fcc_investor'], true) && fcc_meta($id, 'entry_status') !== 'closed') { update_post_meta($id, '_fcc_entry_status', 'replied'); }
        return fcc_outgoing_result(get_post($mail_id));
    } finally { delete_option($lock); }
}
function fcc_email_history_html($id, $page = 1) {
    if (!fcc_can_email_entry($id)) { return ''; }
    $query = new WP_Query(['post_type' => 'fcc_outgoing', 'post_status' => 'private', 'post_parent' => $id, 'posts_per_page' => 10, 'paged' => max(1, absint($page)), 'orderby' => ['date' => 'DESC', 'ID' => 'DESC']]);
    ob_start();
    echo '<p class="description">Manual emails sent from this entry. Accepted means the SMTP server accepted the message, not confirmed inbox delivery. Failed or pending attempts are retained.</p>';
    if (!$query->posts) { echo '<p>No emails have been sent from this entry yet.</p>'; }
    else {
        echo '<div style="overflow-x:auto"><table class="widefat striped"><thead><tr><th>Sent / attempted</th><th>Staff / sender</th><th>Email</th><th>Status</th></tr></thead><tbody>';
        foreach ($query->posts as $mail) {
            $date = get_post_datetime($mail); $status = fcc_meta($mail->ID, 'mail_status', 'pending');
            echo '<tr><td>' . esc_html($date ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), $date->getTimestamp(), wp_timezone()) : '') . '</td><td>' . esc_html(fcc_meta($mail->ID, 'mail_staff')) . '<br><small>' . esc_html(fcc_meta($mail->ID, 'mail_from')) . '</small></td><td><strong>' . esc_html($mail->post_title) . '</strong><br><small>To: ' . esc_html(fcc_meta($mail->ID, 'email')) . '</small><details style="margin-top:8px"><summary>View message</summary><div style="white-space:pre-wrap;overflow-wrap:anywhere;margin-top:8px">' . esc_html($mail->post_content) . '</div></details></td><td>' . esc_html(ucfirst($status));
            if ($status === 'failed') { echo '<p>' . esc_html(fcc_meta($mail->ID, 'mail_error')) . '</p>'; }
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
        if ($query->max_num_pages > 1) {
            echo '<p class="fcc-history-pages">';
            if ($page > 1) { echo '<button type="button" class="button" data-fcc-mail-page="' . absint($page - 1) . '">Newer emails</button> '; }
            echo '<span>Page ' . absint($page) . ' of ' . absint($query->max_num_pages) . '</span> ';
            if ($page < $query->max_num_pages) { echo '<button type="button" class="button" data-fcc-mail-page="' . absint($page + 1) . '">Older emails</button>'; }
            echo '</p>';
        }
    }
    return ob_get_clean();
}
add_action('add_meta_boxes', function () {
    foreach (['fcc_application', 'fcc_enquiry', 'fcc_investor'] as $type) {
        add_meta_box('fcc-send-email', 'Send Email', 'fcc_email_compose_box', $type, 'normal', 'default');
        add_meta_box('fcc-email-history', 'Email History', function ($post) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fcc_email_history_html escapes every field; keep its data attributes and pagination buttons.
            echo '<div id="fcc-mail-history-content">' . fcc_email_history_html($post->ID) . '</div>';
        }, $type, 'normal', 'default');
    }
});
function fcc_email_compose_box($post) {
    if (!fcc_can_email_entry($post->ID)) { echo '<p>Email is available for private, active applications and enquiries.</p>'; return; }
    $recipient = sanitize_email(fcc_meta($post->ID, 'email')); $smtp = fcc_smtp_settings();
    $settings = fcc_settings(); $reply_to = $settings[get_post_type($post) === 'fcc_application' ? 'hr_email' : (get_post_type($post) === 'fcc_investor' ? 'investor_email' : 'contact_email')];
    if (!is_email($reply_to)) { $reply_to = $smtp['from_email']; }
    $subject = get_post_type($post) === 'fcc_application' ? 'Regarding your application: ' . fcc_meta($post->ID, 'job_title') : 'Re: ' . fcc_meta($post->ID, 'subject');
    $subject = preg_replace('/^(.{0,200}).*$/us', '$1', sanitize_text_field($subject));
    $ready = $smtp['enabled'] && $smtp['host'] && is_email($smtp['from_email']) && is_email($recipient);
    echo '<div data-fcc-mail-composer data-entry="' . absint($post->ID) . '" data-nonce="' . esc_attr(wp_create_nonce('fcc_entry_mail_' . $post->ID)) . '"><p><strong>To:</strong> ' . esc_html($recipient) . '<br><strong>From:</strong> ' . esc_html($smtp['from_name']) . ' &lt;' . esc_html($smtp['from_email']) . '&gt;<br><strong>Replies go to:</strong> ' . esc_html($reply_to) . '</p>';
    if (!$ready) { echo '<p>Configure and enable SMTP with a valid From email before sending. Administrators can do this in IT HOME Toolkit → SMTP Settings.</p>'; }
    echo '<p><label for="fcc-mail-subject"><strong>Subject</strong></label><br><input type="text" class="large-text" id="fcc-mail-subject" data-fcc-mail-subject maxlength="200" value="' . esc_attr($subject) . '" data-default="' . esc_attr($subject) . '"></p><p><label for="fcc-mail-message"><strong>Message</strong></label><br><textarea class="large-text" id="fcc-mail-message" data-fcc-mail-message rows="8" maxlength="10000" placeholder="Write your message..."></textarea></p><p>Plain text and line breaks are supported. The recipient is fixed to this entry. Sending does not save other changes on this page.</p><p><button type="button" class="button button-primary" data-fcc-mail-send ' . disabled(!$ready, true, false) . '>Send Email</button> <button type="button" class="button" data-fcc-mail-clear>New message</button></p><p data-fcc-mail-status role="status" aria-live="polite" tabindex="-1"></p><noscript>Enable JavaScript to send email and browse history.</noscript></div>';
}
function fcc_email_ajax_entry() {
    $id = isset($_POST['entry']) && is_scalar($_POST['entry']) ? absint($_POST['entry']) : 0;
    if (!fcc_can_email_entry($id)) { wp_send_json_error(['message' => 'You cannot access this entry.'], 403); }
    $nonce = isset($_POST['nonce']) && is_string($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'fcc_entry_mail_' . $id)) { wp_send_json_error(['message' => 'Your session expired. Reload the page before sending.'], 403); }
    return $id;
}
add_action('wp_ajax_fcc_send_entry_email', function () {
    if (strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? ''))) !== 'POST') { wp_send_json_error(['message' => 'POST required.'], 405); }
    $id = fcc_email_ajax_entry();
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- fcc_email_ajax_entry verifies the entry nonce and capability before these reads.
    $subject = isset($_POST['subject']) && is_string($_POST['subject']) ? sanitize_text_field(wp_unslash($_POST['subject'])) : '';
    $message = isset($_POST['message']) && is_string($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';
    $request = isset($_POST['request_id']) && is_string($_POST['request_id']) ? sanitize_text_field(wp_unslash($_POST['request_id'])) : '';
    // phpcs:enable WordPress.Security.NonceVerification.Missing
    $result = fcc_send_entry_email($id, $subject, $message, $request);
    if (is_wp_error($result)) { wp_send_json_error(['message' => $result->get_error_message()], $result->get_error_code() === 'forbidden' ? 403 : 400); }
    $text = $result['status'] === 'accepted' ? 'Email accepted by the SMTP server. Check history below.' : ($result['status'] === 'failed' ? 'Email failed. Your draft is kept; check the error in history before trying again.' : 'This attempt is pending. Check history before starting another message.');
    wp_send_json_success(['message' => $text, 'mail' => $result, 'history' => fcc_email_history_html($id), 'entry_status' => fcc_meta($id, 'entry_status', 'new')]);
});
add_action('wp_ajax_fcc_entry_email_history', function () {
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- fcc_email_ajax_entry checks the entry-specific nonce and capability first.
    $id = fcc_email_ajax_entry(); $page = isset($_POST['page']) && is_scalar($_POST['page']) ? max(1, absint($_POST['page'])) : 1;
    wp_send_json_success(['history' => fcc_email_history_html($id, $page)]);
});
add_action('admin_enqueue_scripts', function () {
    $screen = get_current_screen();
    if ($screen && $screen->base === 'post' && in_array($screen->post_type, ['fcc_application', 'fcc_enquiry', 'fcc_investor'], true)) {
        wp_enqueue_script('fcc-entry-email', FCC_URL . 'assets/entry-email.js', [], FCC_VERSION, true);
        wp_localize_script('fcc-entry-email', 'FCCEmail', ['ajax' => admin_url('admin-ajax.php')]);
    }
});
add_action('before_delete_post', function ($id, $post) {
    if (!in_array($post->post_type, ['fcc_application', 'fcc_enquiry', 'fcc_investor'], true)) { return; }
    do {
        $children = get_posts(['post_type' => 'fcc_outgoing', 'post_status' => ['private', 'trash'], 'post_parent' => $id, 'posts_per_page' => 100, 'fields' => 'ids']);
        foreach ($children as $child) { wp_delete_post($child, true); }
    } while (count($children) === 100);
}, 10, 2);

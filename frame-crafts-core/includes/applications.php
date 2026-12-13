<?php
if (!defined('ABSPATH')) { exit; }

function fcc_pdf_bytes_valid($bytes) {
    return is_string($bytes) && strlen($bytes) > 12 && strlen($bytes) <= 2 * MB_IN_BYTES
        && preg_match('/^%PDF-\d\.\d/', $bytes) && str_contains(substr($bytes, -1024), '%%EOF');
}
function fcc_validate_cv_upload($file) {
    if ($file === null) { return null; }
    if (!is_array($file) || !isset($file['error']) || !is_scalar($file['error'])) { return new WP_Error('cv_file', __('Invalid CV upload. Please select your PDF again.', 'it-home-business-toolkit')); }
    if ((int) $file['error'] === UPLOAD_ERR_NO_FILE) { return null; }
    if ((int) $file['error'] !== UPLOAD_ERR_OK) { return new WP_Error('cv_file', __('The CV upload failed. Select a PDF up to 2 MB and try again.', 'it-home-business-toolkit')); }
    $name = isset($file['name']) && is_string($file['name']) ? sanitize_file_name($file['name']) : '';
    $tmp = isset($file['tmp_name']) && is_string($file['tmp_name']) ? $file['tmp_name'] : '';
    if (!$name || strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'pdf' || !is_uploaded_file($tmp)) { return new WP_Error('cv_file', __('Please upload a PDF file.', 'it-home-business-toolkit')); }
    $size = filesize($tmp);
    if (!$size || $size > 2 * MB_IN_BYTES) { return new WP_Error('cv_file', __('Your PDF must be 2 MB or smaller.', 'it-home-business-toolkit')); }
    if (!class_exists('finfo') || (new finfo(FILEINFO_MIME_TYPE))->file($tmp) !== 'application/pdf') { return new WP_Error('cv_file', __('The selected file is not a valid PDF.', 'it-home-business-toolkit')); }
    $bytes = file_get_contents($tmp);
    if (!fcc_pdf_bytes_valid($bytes)) { return new WP_Error('cv_file', __('The selected PDF is incomplete or invalid. Please choose another file.', 'it-home-business-toolkit')); }
    // Stored separately from entry metadata so list views do not load every PDF.
    return ['name' => strlen($name) <= 180 ? $name : 'cv.pdf', 'size' => $size, 'data' => base64_encode($bytes)];
}
function fcc_cv_download_url($id) {
    return wp_nonce_url(admin_url('admin-post.php?action=fcc_download_cv&entry=' . absint($id)), 'fcc_download_cv_' . absint($id));
}
function fcc_cv_download_data($id) {
    if (!current_user_can('fcc_manage_entries') || !current_user_can('edit_post', $id) || get_post_type($id) !== 'fcc_application') { return new WP_Error('forbidden', __('You cannot access this CV.', 'it-home-business-toolkit')); }
    $bytes = base64_decode((string) get_option('fcc_cv_pdf_' . absint($id), ''), true);
    if (!$bytes || !fcc_pdf_bytes_valid($bytes)) { return new WP_Error('missing', __('This CV is not available.', 'it-home-business-toolkit')); }
    return ['data' => $bytes, 'name' => sanitize_file_name(fcc_meta($id, 'cv_filename', 'cv-' . absint($id) . '.pdf'))];
}
add_action('admin_post_fcc_download_cv', function () {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- ID is required to build the entry-specific nonce action; verification immediately follows.
    $id = isset($_GET['entry']) && is_scalar($_GET['entry']) ? absint($_GET['entry']) : 0;
    if (!isset($_GET['_wpnonce']) || !is_string($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'fcc_download_cv_' . $id)) { wp_die('Invalid download link.', '', ['response' => 403]); }
    $file = fcc_cv_download_data($id);
    if (is_wp_error($file)) { wp_die(esc_html($file->get_error_message()), '', ['response' => $file->get_error_code() === 'forbidden' ? 403 : 404]); }
    nocache_headers(); header('Content-Type: application/pdf'); header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: sandbox");
    header('Content-Disposition: attachment; filename="cv-' . $id . '.pdf"; filename*=UTF-8\'\'' . rawurlencode($file['name']));
    header('Content-Length: ' . strlen($file['data']));
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Validated PDF bytes sent as a permission-checked attachment with application/pdf, nosniff and CSP sandbox. HTML escaping corrupts the PDF.
    echo $file['data']; exit;
});
add_action('before_delete_post', function ($id, $post) {
    if ($post->post_type === 'fcc_application') { delete_option('fcc_cv_pdf_' . absint($id)); }
}, 10, 2);

function fcc_confirmation_email($id) {
    $settings = fcc_settings();
    $values = ['{name}' => fcc_meta($id, 'name'), '{job}' => fcc_meta($id, 'job_title'), '{reference}' => '#' . absint($id)];
    $message = strtr($settings['confirmation_message'], $values);
    return '<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="margin:0;background:#f2f6f4;font-family:Arial,Helvetica,sans-serif;color:#13372b;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:28px 12px;"><table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#fff;border:1px solid #dfe9e4;border-radius:14px;overflow:hidden;"><tr><td style="padding:28px 24px;background:#103c2e;color:#fff;font-size:24px;font-weight:bold;">' . esc_html(get_bloginfo('name')) . '</td></tr><tr><td style="padding:28px 24px;"><p style="margin:0 0 12px;color:#26724e;font-size:11px;letter-spacing:1px;font-weight:bold;">APPLICATION RECEIVED</p><h1 style="font-size:25px;line-height:34px;margin:0 0 16px;">Thank you for applying.</h1><p style="font-size:15px;line-height:25px;">' . nl2br(esc_html($message)) . '</p><p style="padding:16px;background:#f4f8f6;font-size:14px;line-height:24px;"><strong>Position:</strong> ' . esc_html(fcc_meta($id, 'job_title')) . '<br><strong>Reference:</strong> #' . absint($id) . '</p><p style="font-size:12px;line-height:20px;color:#657b73;">This confirms receipt of your application. It is not a job offer.</p></td></tr><tr><td style="padding:18px 24px;border-top:1px solid #e6eeeb;font-size:12px;"><a href="' . esc_url(home_url('/')) . '" style="color:#26724e;">' . esc_html(get_bloginfo('name')) . '</a></td></tr></table></td></tr></table></body></html>';
}
function fcc_confirm_application($id, $retry = false) {
    if (get_post_type($id) !== 'fcc_application' || !fcc_settings()['application_confirmation']) { return false; }
    if (!$retry && fcc_meta($id, 'confirmation_status') === 'accepted') { return true; }
    $lock = 'fcc_lock_confirm_' . absint($id);
    if (!add_option($lock, time(), '', false)) { return false; }
    try {
        $settings = fcc_settings(); $recipient = sanitize_email(fcc_meta($id, 'email'));
        if (!is_email($recipient)) { return false; }
        $subject = sanitize_text_field(strtr($settings['confirmation_subject'], ['{name}' => fcc_meta($id, 'name'), '{job}' => fcc_meta($id, 'job_title'), '{reference}' => '#' . absint($id)]));
        $headers = ['Content-Type: text/html; charset=UTF-8'];
        if (is_email($settings['hr_email'])) { $headers[] = 'Reply-To: ' . sanitize_email($settings['hr_email']); }
        if (is_email($settings['sender_email'])) { $headers[] = 'From: ' . sanitize_text_field($settings['sender_name']) . ' <' . sanitize_email($settings['sender_email']) . '>'; }
        $error = ''; $capture = function ($failure) use (&$error) { $error = $failure->get_error_message(); };
        add_action('wp_mail_failed', $capture);
        try { $sent = wp_mail($recipient, $subject, fcc_confirmation_email($id), $headers); }
        finally { remove_action('wp_mail_failed', $capture); }
        update_post_meta($id, '_fcc_confirmation_status', $sent ? 'accepted' : 'failed');
        update_post_meta($id, '_fcc_confirmation_attempt', current_time('mysql'));
        update_post_meta($id, '_fcc_confirmation_error', $sent ? '' : sanitize_text_field($error ?: 'Mail transport did not accept the confirmation.'));
        return $sent;
    } finally { delete_option($lock); }
}

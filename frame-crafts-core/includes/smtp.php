<?php
if (!defined('ABSPATH')) { exit; }

function fcc_smtp_settings() {
    return wp_parse_args(get_option('fcc_smtp', []), [
        'enabled' => 0, 'host' => '', 'port' => 587, 'encryption' => 'tls', 'auth' => 1,
        'username' => '', 'password_cipher' => '', 'from_email' => '', 'from_name' => get_bloginfo('name'),
    ]);
}
function fcc_smtp_encrypt($secret) {
    if (!function_exists('openssl_encrypt')) { return new WP_Error('encryption', __('OpenSSL is required to store an SMTP password securely.', 'it-home-business-toolkit')); }
    $iv = random_bytes(12); $tag = '';
    $key = hash('sha256', wp_salt('auth') . '|' . wp_salt('secure_auth'), true);
    $cipher = openssl_encrypt($secret, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return $cipher === false ? new WP_Error('encryption', __('The SMTP password could not be encrypted.', 'it-home-business-toolkit')) : 'v1:' . base64_encode($iv . $tag . $cipher);
}
function fcc_smtp_decrypt($cipher) {
    if (!$cipher || !str_starts_with($cipher, 'v1:') || !function_exists('openssl_decrypt')) { return ''; }
    $bytes = base64_decode(substr($cipher, 3), true);
    if ($bytes === false || strlen($bytes) < 29) { return ''; }
    $key = hash('sha256', wp_salt('auth') . '|' . wp_salt('secure_auth'), true);
    return openssl_decrypt(substr($bytes, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($bytes, 0, 12), substr($bytes, 12, 16)) ?: '';
}
function fcc_smtp_password($settings = null) {
    if (defined('FCC_SMTP_PASSWORD')) { return (string) FCC_SMTP_PASSWORD; }
    $settings = $settings ?: fcc_smtp_settings();
    return fcc_smtp_decrypt($settings['password_cipher']);
}
function fcc_sanitize_smtp($input) {
    // WordPress can sanitise a newly created option twice in the same request.
    static $prepared = null;
    if ($prepared !== null && $input === $prepared) { return $prepared; }
    $old = fcc_smtp_settings();
    if (!is_array($input)) { return $old; }
    $text = function ($key) use ($input) { return isset($input[$key]) && is_scalar($input[$key]) ? sanitize_text_field((string) $input[$key]) : ''; };
    $result = $old;
    $result['enabled'] = empty($input['enabled']) ? 0 : 1;
    $result['auth'] = empty($input['auth']) ? 0 : 1;
    $result['host'] = trim($text('host'));
    $result['port'] = absint($text('port'));
    $result['encryption'] = in_array($text('encryption'), ['tls', 'ssl', 'none'], true) ? $text('encryption') : 'tls';
    $result['username'] = $text('username');
    $result['from_email'] = sanitize_email($text('from_email'));
    $result['from_name'] = $text('from_name') ?: get_bloginfo('name');
    if (!empty($input['clear_password']) && !defined('FCC_SMTP_PASSWORD')) { $result['password_cipher'] = ''; }
    if (isset($input['new_password']) && is_string($input['new_password']) && $input['new_password'] !== '' && !defined('FCC_SMTP_PASSWORD')) {
        if (strlen($input['new_password']) > 4096) { add_settings_error('fcc_smtp', 'password', 'SMTP password is too long.'); return $old; }
        // Passwords are opaque: do not trim or sanitise significant characters.
        $encrypted = fcc_smtp_encrypt($input['new_password']);
        if (is_wp_error($encrypted)) { add_settings_error('fcc_smtp', 'password', $encrypted->get_error_message()); return $old; }
        $result['password_cipher'] = $encrypted;
    }
    $errors = [];
    if ($result['host'] && !filter_var($result['host'], FILTER_VALIDATE_IP) && !preg_match('/^(?=.{1,253}$)[a-z0-9](?:[a-z0-9.\-]*[a-z0-9])?$/i', $result['host'])) { $errors[] = 'Enter a hostname such as mail.example.com, without a URL or port.'; }
    if ($result['port'] < 1 || $result['port'] > 65535) { $errors[] = 'SMTP port must be between 1 and 65535.'; }
    if ($result['enabled']) {
        if (!$result['host']) { $errors[] = 'Enter an SMTP host before enabling the connection.'; }
        if (!is_email($result['from_email'])) { $errors[] = 'Enter a valid From email address.'; }
        if ($result['auth'] && (!$result['username'] || fcc_smtp_password($result) === '')) { $errors[] = 'Authentication requires both a username and a password.'; }
    }
    if ($errors) { foreach ($errors as $i => $error) { add_settings_error('fcc_smtp', 'smtp_' . $i, $error); } return $old; }
    $prepared = $result;
    return $result;
}
add_action('admin_init', function () { register_setting('fcc_smtp_group', 'fcc_smtp', ['sanitize_callback' => 'fcc_sanitize_smtp']); });

function fcc_configure_smtp($mailer) {
    $settings = fcc_smtp_settings();
    if (!$settings['enabled']) { return; }
    $mailer->isSMTP();
    $host = $settings['host'];
    $mailer->Host = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? '[' . $host . ']' : $host;
    $mailer->Port = (int) $settings['port'];
    $mailer->SMTPAuth = (bool) $settings['auth'];
    $mailer->Username = $settings['auth'] ? $settings['username'] : '';
    $mailer->Password = $settings['auth'] ? fcc_smtp_password($settings) : '';
    $mailer->SMTPSecure = $settings['encryption'] === 'none' ? '' : $settings['encryption'];
    $mailer->SMTPAutoTLS = $settings['encryption'] !== 'none';
    $mailer->Timeout = 15;
    $mailer->SMTPDebug = 0;
    $mailer->SMTPKeepAlive = false;
    $mailer->setFrom($settings['from_email'], $settings['from_name'], false);
}
add_action('phpmailer_init', 'fcc_configure_smtp', 20);

function fcc_smtp_page() {
    if (!current_user_can('manage_options')) { return; }
    $settings = fcc_smtp_settings();
    echo '<div class="wrap fcc-admin"><header class="fcc-admin-page-header"><div><span class="fcc-eyebrow">EMAIL DELIVERY</span><h1>SMTP Settings</h1><p>Connect your mail server. Keep every conversation moving.</p></div>' . wp_kses_post(fcc_admin_badge($settings['enabled'] ? 'enabled' : 'disabled')) . '</header>';
    settings_errors('fcc_smtp');
    $result = get_transient('fcc_smtp_test_' . get_current_user_id());
    if (is_array($result)) {
        delete_transient('fcc_smtp_test_' . get_current_user_id());
        echo '<div class="notice ' . ($result['success'] ? 'notice-success' : 'notice-error') . '"><p>' . esc_html($result['message']) . '</p></div>';
    }
    echo '<div class="fcc-smtp-layout"><form action="options.php" method="post" class="fcc-panel fcc-settings-card">'; settings_fields('fcc_smtp_group');
    echo '<div class="fcc-panel-heading"><div><h2>Mail connection</h2><p>When enabled, this connection sends application notifications, contact enquiries and other WordPress email.</p></div></div><table class="form-table"><tbody><tr><th>SMTP delivery</th><td><label class="fcc-toggle-label"><input type="checkbox" name="fcc_smtp[enabled]" value="1" ' . checked($settings['enabled'], 1, false) . '> Enable built-in SMTP</label></td></tr>';
    fcc_smtp_field('host', 'SMTP host', 'text', $settings['host'], 'mail.example.com');
    fcc_smtp_field('port', 'Port', 'number', $settings['port'], '587');
    echo '<tr><th><label for="fcc-smtp-encryption">Encryption</label></th><td><select id="fcc-smtp-encryption" name="fcc_smtp[encryption]">';
    foreach (['tls' => 'STARTTLS — usually port 587', 'ssl' => 'SSL / TLS — usually port 465', 'none' => 'None — for a trusted local relay'] as $value => $label) { echo '<option value="' . esc_attr($value) . '" ' . selected($settings['encryption'], $value, false) . '>' . esc_html($label) . '</option>'; }
    echo '</select></td></tr><tr><th>Authentication</th><td><label class="fcc-toggle-label"><input type="checkbox" name="fcc_smtp[auth]" value="1" ' . checked($settings['auth'], 1, false) . '> Use SMTP authentication</label></td></tr>';
    fcc_smtp_field('username', 'Username', 'text', $settings['username'], 'you@example.com');
    echo '<tr><th><label for="fcc-smtp-password">Password</label></th><td>';
    if (defined('FCC_SMTP_PASSWORD')) { echo '<p class="description">Password is managed through FCC_SMTP_PASSWORD in wp-config.php.</p>'; }
    else {
        echo '<input id="fcc-smtp-password" class="regular-text" type="password" name="fcc_smtp[new_password]" value="" autocomplete="new-password" placeholder="' . esc_attr($settings['password_cipher'] ? 'Saved — leave blank to keep' : 'Enter SMTP password or app password') . '"><p class="description">Stored encrypted. The saved password is never shown here.</p>';
        if ($settings['password_cipher']) { echo '<label class="fcc-clear-password"><input type="checkbox" name="fcc_smtp[clear_password]" value="1"> Remove saved password</label>'; }
        if ($settings['password_cipher'] && fcc_smtp_password($settings) === '') { echo '<p class="fcc-inline-error">The saved password cannot be decrypted. Please re-enter it; this can happen after changing WordPress security salts.</p>'; }
    }
    echo '</td></tr>';
    fcc_smtp_field('from_email', 'From email', 'email', $settings['from_email'], 'hello@yourdomain.com');
    fcc_smtp_field('from_name', 'From name', 'text', $settings['from_name'], 'IT HOME Toolkit');
    echo '</tbody></table><p class="description">Use the server details supplied by your email provider. When SMTP is enabled, the From details above override the notification sender in general Settings.</p><div class="fcc-form-actions">'; submit_button('Save SMTP settings', 'primary', 'submit', false); echo '</div></form><aside class="fcc-smtp-sidebar"><section class="fcc-panel"><span class="fcc-eyebrow">CHECK YOUR CONNECTION</span><h2>Send a test email</h2><p>Save your connection first, then send a test message.</p><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="fcc_smtp_test">';
    wp_nonce_field('fcc_smtp_test');
    echo '<label class="fcc-field-label" for="fcc-test-recipient">Recipient email</label><input class="large-text" type="email" id="fcc-test-recipient" name="recipient" value="' . esc_attr(wp_get_current_user()->user_email) . '" required><button type="submit" class="button button-primary fcc-test-button" ' . disabled(!$settings['enabled'], true, false) . '>Send test email →</button><p class="description">A successful test confirms the SMTP server accepted the email. Check the recipient’s inbox to confirm delivery.</p></form></section><section class="fcc-panel fcc-setup-panel"><span class="dashicons dashicons-lock" aria-hidden="true"></span><h2>Your credentials stay private</h2><p>Only administrators can change SMTP settings. Passwords are encrypted using your WordPress security salts.</p><p>Use one SMTP connection plugin at a time to avoid conflicting mail settings.</p></section></aside></div></div>';
}
function fcc_smtp_field($key, $label, $type, $value, $placeholder) {
    echo '<tr><th><label for="fcc-smtp-' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td><input class="regular-text" id="fcc-smtp-' . esc_attr($key) . '" name="fcc_smtp[' . esc_attr($key) . ']" type="' . esc_attr($type) . '" value="' . esc_attr($value) . '" placeholder="' . esc_attr($placeholder) . '" ' . ($type === 'number' ? 'min="1" max="65535"' : '') . ' autocomplete="off"></td></tr>';
}
add_action('admin_post_fcc_smtp_test', function () {
    if (!current_user_can('manage_options')) { wp_die('Access denied.', '', ['response' => 403]); }
    if (strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? ''))) !== 'POST') { wp_die('POST required.', '', ['response' => 405]); }
    check_admin_referer('fcc_smtp_test');
    $recipient = isset($_POST['recipient']) && is_string($_POST['recipient']) ? sanitize_email(wp_unslash($_POST['recipient'])) : '';
    $settings = fcc_smtp_settings(); $sent = false; $error = '';
    if (!$settings['enabled']) { $error = 'Save and enable SMTP before sending a test email.'; }
    elseif (!is_email($recipient)) { $error = 'Enter a valid recipient email address.'; }
    else {
        $capture = function ($failure) use (&$error) { $error = $failure->get_error_message(); };
        add_action('wp_mail_failed', $capture);
        $sent = wp_mail($recipient, 'IT HOME Toolkit — SMTP connection test', "Your IT HOME Toolkit SMTP connection test was accepted by your mail server.\n\nSent from: " . home_url());
        remove_action('wp_mail_failed', $capture);
    }
    // Do not put credentials or mail transport diagnostic data in URLs or logs.
    $password = fcc_smtp_password($settings);
    if ($password !== '') { $error = str_replace([$password, base64_encode($password)], '[redacted]', $error); }
    $message = $sent ? 'Test email accepted by the mail server. Please check the recipient’s inbox.' : 'Test failed. ' . sanitize_text_field($error ?: 'The mail transport did not accept the message. Check your host, port and credentials.');
    set_transient('fcc_smtp_test_' . get_current_user_id(), ['success' => (bool) $sent, 'message' => wp_html_excerpt($message, 600, '…')], 5 * MINUTE_IN_SECONDS);
    wp_safe_redirect(admin_url('admin.php?page=fcc-smtp')); exit;
});

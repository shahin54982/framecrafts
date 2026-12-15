<?php
if (!defined('ABSPATH')) { exit; }

function fcc_turnstile_settings() {
    return wp_parse_args(get_option('fcc_turnstile', []), ['enabled' => 0, 'site_key' => '', 'secret_cipher' => '']);
}
function fcc_turnstile_secret($settings = null) {
    if (defined('FCC_TURNSTILE_SECRET')) { return (string) FCC_TURNSTILE_SECRET; }
    $settings = $settings ?: fcc_turnstile_settings();
    return fcc_smtp_decrypt($settings['secret_cipher']);
}
function fcc_turnstile_public_settings() {
    $settings = fcc_turnstile_settings();
    return ['enabled' => (bool) $settings['enabled'], 'siteKey' => $settings['enabled'] ? $settings['site_key'] : ''];
}
function fcc_turnstile_test_key($key) {
    return in_array($key, ['1x00000000000000000000AA', '2x00000000000000000000AB', '1x00000000000000000000BB', '2x00000000000000000000BB', '3x00000000000000000000FF'], true);
}
function fcc_turnstile_local_site() {
    return in_array(wp_get_environment_type(), ['local', 'development'], true) || in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'], true);
}
function fcc_sanitize_turnstile($input) {
    static $prepared = null;
    if ($prepared !== null && $input === $prepared) { return $prepared; }
    $old = fcc_turnstile_settings();
    if (!is_array($input)) { return $old; }
    $result = $old;
    $result['enabled'] = empty($input['enabled']) ? 0 : 1;
    $result['site_key'] = isset($input['site_key']) && is_string($input['site_key']) ? trim(sanitize_text_field($input['site_key'])) : '';
    if ($result['site_key'] && !preg_match('/^[a-zA-Z0-9_-]{10,200}$/', $result['site_key'])) {
        add_settings_error('fcc_turnstile', 'site_key', 'Enter a valid Turnstile Site Key.'); return $old;
    }
    if (!empty($input['clear_secret']) && !defined('FCC_TURNSTILE_SECRET')) { $result['secret_cipher'] = ''; }
    if (isset($input['new_secret']) && is_string($input['new_secret']) && $input['new_secret'] !== '' && !defined('FCC_TURNSTILE_SECRET')) {
        $secret = trim($input['new_secret']);
        if (!preg_match('/^[a-zA-Z0-9_-]{10,200}$/', $secret)) { add_settings_error('fcc_turnstile', 'secret', 'Enter a valid Turnstile Secret Key.'); return $old; }
        $cipher = fcc_smtp_encrypt($secret);
        if (is_wp_error($cipher)) { add_settings_error('fcc_turnstile', 'secret', 'OpenSSL is required to encrypt the Turnstile Secret Key.'); return $old; }
        $result['secret_cipher'] = $cipher;
    }
    if ($result['enabled'] && (!$result['site_key'] || fcc_turnstile_secret($result) === '')) {
        add_settings_error('fcc_turnstile', 'missing_keys', 'Enter both Site Key and Secret Key before enabling Turnstile.'); return $old;
    }
    $test_secret = in_array(fcc_turnstile_secret($result), ['1x0000000000000000000000000000000AA', '2x0000000000000000000000000000000AA', '3x0000000000000000000000000000000AA'], true);
    if ($result['enabled'] && (fcc_turnstile_test_key($result['site_key']) || $test_secret) && !fcc_turnstile_local_site()) {
        add_settings_error('fcc_turnstile', 'test_keys', 'Cloudflare test keys cannot protect a production site. Use keys created for your domain.'); return $old;
    }
    $prepared = $result;
    return $result;
}
add_action('admin_init', function () { register_setting('fcc_turnstile_group', 'fcc_turnstile', ['sanitize_callback' => 'fcc_sanitize_turnstile']); });

function fcc_turnstile_settings_section() {
    if (!current_user_can('manage_options')) { return; }
    $settings = fcc_turnstile_settings();
    echo '<section class="fcc-panel fcc-settings-card" id="fcc-spam-protection"><div class="fcc-panel-heading"><div><span class="fcc-eyebrow">SPAM PROTECTION</span><h2>Cloudflare Turnstile</h2><p>Protect Contact, Apply and Investor Inquiry forms with server-verified bot protection.</p></div>' . wp_kses_post(fcc_admin_badge($settings['enabled'] ? 'enabled' : 'disabled')) . '</div>';
    settings_errors('fcc_turnstile');
    echo '<form action="options.php" method="post">'; settings_fields('fcc_turnstile_group');
    echo '<table class="form-table"><tbody><tr><th>Form protection</th><td><label class="fcc-toggle-label"><input type="checkbox" name="fcc_turnstile[enabled]" value="1" ' . checked($settings['enabled'], 1, false) . '> Enable Turnstile for Contact, Apply and Investor Inquiry forms</label></td></tr><tr><th><label for="fcc-turnstile-site-key">Site Key</label></th><td><input class="large-text" type="text" id="fcc-turnstile-site-key" name="fcc_turnstile[site_key]" value="' . esc_attr($settings['site_key']) . '" autocomplete="off" placeholder="Your public Site Key"></td></tr><tr><th><label for="fcc-turnstile-secret">Secret Key</label></th><td>';
    if (defined('FCC_TURNSTILE_SECRET')) { echo '<p class="description">Secret Key is managed through FCC_TURNSTILE_SECRET in wp-config.php.</p>'; }
    else {
        echo '<input class="large-text" type="password" id="fcc-turnstile-secret" name="fcc_turnstile[new_secret]" value="" autocomplete="new-password" placeholder="' . esc_attr($settings['secret_cipher'] ? 'Saved — leave blank to keep' : 'Your private Secret Key') . '"><p class="description">Stored encrypted. Leave blank to keep the saved key.</p>';
        if ($settings['secret_cipher']) { echo '<label class="fcc-clear-password"><input type="checkbox" name="fcc_turnstile[clear_secret]" value="1"> Remove saved Secret Key</label>'; }
        if ($settings['secret_cipher'] && fcc_turnstile_secret($settings) === '') { echo '<p class="fcc-inline-error">The saved key cannot be decrypted. Re-enter it after changing WordPress security salts.</p>'; }
    }
    // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- This is an administrator setup link for the opt-in Cloudflare Turnstile service documented under External services in readme.txt, not a remotely hosted plugin asset.
    echo '</td></tr></tbody></table><p class="description">Create a <strong>Managed</strong> widget in your <a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener noreferrer">Cloudflare Turnstile dashboard ↗</a> and allow this website’s hostname. No nameserver change is required. When enabled, the forms load Cloudflare’s verification service. Keep the Secret Key private.</p><p class="description">Save your keys, then clear your page/cache plugin’s cache. Existing honeypot and submission limits stay active. If verification is unavailable, submissions remain blocked until verification succeeds.</p><div class="fcc-form-actions">';
    submit_button('Save Turnstile settings', 'primary', 'submit', false); echo '</div></form></section>';
}
function fcc_render_turnstile($kind) {
    $policy = fcc_turnstile_public_settings();
    if (!$policy['enabled']) { return; }
    echo '<div class="fcc-turnstile-wrap"><div data-fcc-turnstile data-site-key="' . esc_attr($policy['siteKey']) . '" data-kind="' . esc_attr($kind) . '"></div><p class="fcc-turnstile-help" aria-live="polite"></p></div>';
}

function fcc_verify_turnstile($token, $kind) {
    $settings = fcc_turnstile_settings();
    if (!$settings['enabled']) { return true; }
    $secret = fcc_turnstile_secret($settings);
    if (!$settings['site_key'] || $secret === '') { return new WP_Error('verification_config', __('Security verification is not configured. Please contact the site administrator.', 'it-home-business-toolkit')); }
    if (!is_string($token) || $token === '' || strlen($token) > 2048) { return new WP_Error('verification_token', __('Please complete the security verification and try again.', 'it-home-business-toolkit')); }
    $test = fcc_turnstile_test_key($settings['site_key']);
    if ($test && !fcc_turnstile_local_site()) { return new WP_Error('verification_config', __('Security verification requires production keys. Please contact the site administrator.', 'it-home-business-toolkit')); }
    $hash = hash_hmac('sha256', $token, wp_salt('nonce'));
    $used = 'fcc_ts_used_' . $hash; $lock = 'fcc_lock_ts_' . $hash;
    if ((!$test && get_transient($used)) || !add_option($lock, time(), '', false)) { return new WP_Error('verification_used', __('This verification has already been used. Please verify again.', 'it-home-business-toolkit')); }
    try {
        if (!$test && get_transient($used)) { return new WP_Error('verification_used', __('This verification has already been used. Please verify again.', 'it-home-business-toolkit')); }
        // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Required verification API for administrator-enabled Cloudflare Turnstile; no plugin code/assets are offloaded. Data and service policies are disclosed in readme.txt.
        $response = wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'timeout' => 12, 'redirection' => 0, 'body' => ['secret' => $secret, 'response' => $token],
        ]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) { return new WP_Error('verification_unavailable', __('Security verification is temporarily unavailable. Please try again.', 'it-home-business-toolkit')); }
        $result = json_decode(wp_remote_retrieve_body($response), true);
        if (!is_array($result) || ($result['success'] ?? false) !== true) { return new WP_Error('verification_failed', __('Security verification failed or expired. Please verify again.', 'it-home-business-toolkit')); }
        // Cloudflare token reuse detection can converge asynchronously; block local
        // immediate replays before a second submission can be stored.
        if (!$test) { set_transient($used, true, 10 * MINUTE_IN_SECONDS); }
        if (!$test) {
            $hostname = strtolower((string) ($result['hostname'] ?? ''));
            $allowed = array_unique(array_filter([wp_parse_url(home_url(), PHP_URL_HOST), wp_parse_url(site_url(), PHP_URL_HOST)]));
            if (!in_array($hostname, array_map('strtolower', $allowed), true) || ($result['action'] ?? '') !== 'fcc_' . $kind) { return new WP_Error('verification_context', __('Security verification did not match this form. Please verify again.', 'it-home-business-toolkit')); }
        }
        return true;
    } finally { delete_option($lock); }
}

<?php
// Test only: all network mail goes to the disposable localhost sink.
$GLOBALS['fcc_extra_checks'] = 0;
function extra_check($valid, $label) { if (!$valid) { throw new RuntimeException('FAIL: ' . $label); } $GLOBALS['fcc_extra_checks']++; echo 'PASS: ' . $label . "\n"; }
class FCC_Test_Redirect extends RuntimeException {}
$old_smtp = get_option('fcc_smtp', null); $old_settings = get_option('fcc_settings', null);
wp_set_current_user(get_user_by('login', 'fcc_testadmin')->ID);
$member = 0;
require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
try {
    $secret = ' disposable-test-password with spaces ';
    $cipher = fcc_smtp_encrypt($secret);
    extra_check(!is_wp_error($cipher) && $cipher !== $secret && fcc_smtp_decrypt($cipher) === $secret, 'SMTP password encryption round trip preserves exact secret');
    extra_check(fcc_smtp_decrypt(substr($cipher, 0, -4) . 'AAAA') === '', 'Tampered encrypted password is rejected');
    $settings = fcc_sanitize_smtp(['enabled' => 1, 'host' => '127.0.0.1', 'port' => 2526, 'encryption' => 'none', 'auth' => 1, 'username' => 'local-test-user', 'new_password' => $secret, 'from_email' => 'sender@example.test', 'from_name' => 'Frame Crafts Test']);
    extra_check($settings['enabled'] === 1 && !str_contains(wp_json_encode($settings), $secret) && fcc_smtp_password($settings) === $secret, 'Sanitised SMTP option contains encrypted credentials only');
    update_option('fcc_smtp', $settings);
    $preserved = fcc_sanitize_smtp(array_merge($settings, ['new_password' => '']));
    extra_check(fcc_smtp_password($preserved) === $secret, 'Empty password input keeps saved password');
    $bad = fcc_sanitize_smtp(array_merge($settings, ['host' => 'smtp.example.test;evil.example.test']));
    extra_check($bad['host'] === '127.0.0.1', 'Malformed SMTP hostname does not replace saved settings');
    $bad = fcc_sanitize_smtp(array_merge($settings, ['port' => 70000]));
    extra_check((int) $bad['port'] === 2526, 'Invalid port does not replace saved settings');
    $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
    fcc_configure_smtp($mailer);
    extra_check($mailer->Mailer === 'smtp' && $mailer->Host === '127.0.0.1' && $mailer->SMTPAuth && $mailer->Password === $secret && $mailer->From === 'sender@example.test', 'PHPMailer receives configured host/authentication/sender');
    foreach (['tls', 'ssl'] as $mode) {
        update_option('fcc_smtp', array_merge($settings, ['encryption' => $mode])); fcc_configure_smtp($mailer);
        extra_check($mailer->SMTPSecure === $mode && $mailer->SMTPAutoTLS, strtoupper($mode) . ' encryption configured without disabling certificate checks');
    }
    update_option('fcc_smtp', $settings);
    remove_all_filters('pre_wp_mail');
    extra_check(wp_mail('recipient@example.test', 'Frame Crafts local SMTP test', 'This test email remains on localhost.'), 'Authenticated SMTP email accepted by local server');
    extra_check(!wp_mail('reject@example.test', 'Local failure test', 'Deliberately rejected by the local test sink.'), 'SMTP server rejection returns failure');
    $redirect = function ($location) { throw new FCC_Test_Redirect($location); };
    add_filter('wp_redirect', $redirect, 1);
    foreach (['recipient@example.test' => true, 'reject@example.test' => false] as $recipient => $expected) {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['recipient' => $recipient, '_wpnonce' => wp_create_nonce('fcc_smtp_test')]; $_REQUEST = $_POST;
        try { do_action('admin_post_fcc_smtp_test'); } catch (FCC_Test_Redirect $response) {
            $result = get_transient('fcc_smtp_test_' . get_current_user_id());
            extra_check($result['success'] === $expected && str_contains($response->getMessage(), 'page=fcc-smtp'), 'Admin test-email action reports ' . ($expected ? 'success' : 'failure') . ' and returns to SMTP menu');
        }
    }
    remove_filter('wp_redirect', $redirect, 1); $_POST = []; $_REQUEST = [];
    $disabled = array_merge($settings, ['enabled' => 0]); update_option('fcc_smtp', $disabled); $mailer->isMail(); fcc_configure_smtp($mailer);
    extra_check($mailer->Mailer === 'mail', 'Disabled SMTP leaves the normal mail transport unchanged');
    foreach ([['fcc_job','', 'edit.php?post_type=fcc_job'], ['fcc_event','', 'edit.php?post_type=fcc_event'], ['fcc_member','', 'edit.php?post_type=fcc_member'], ['fcc_application','', 'edit.php?post_type=fcc_application'], ['fcc_enquiry','', 'edit.php?post_type=fcc_enquiry'], ['fcc_job','fcc_department','edit-tags.php?taxonomy=fcc_department&post_type=fcc_job'], ['fcc_event','fcc_event_category','edit-tags.php?taxonomy=fcc_event_category&post_type=fcc_event']] as [$type, $tax, $expected]) {
        extra_check(fcc_admin_menu_target((object) ['id' => 'edit-' . $type, 'post_type' => $type, 'taxonomy' => $tax]) === $expected, 'Menu route: ' . ($tax ?: $type));
    }
    foreach (['toplevel_page_fcc-dashboard' => 'fcc-dashboard', 'frame-crafts_page_fcc-settings' => 'fcc-settings', 'frame-crafts_page_fcc-smtp' => 'fcc-smtp'] as $id => $expected) { extra_check(fcc_admin_menu_target((object) ['id' => $id]) === $expected, 'Menu route: ' . $expected); }
    extra_check(fcc_admin_menu_target((object) ['id' => 'edit-post', 'post_type' => 'post']) === '', 'Other WordPress screens keep their original menu state');
    extra_check(post_type_exists('fcc_member') && !get_post_type_object('fcc_member')->public && current_user_can('edit_fcc_members'), 'Team CPT and upgraded capabilities are available');
    $member = wp_insert_post(['post_type' => 'fcc_member', 'post_status' => 'publish', 'post_title' => 'Modal Test Member', 'menu_order' => 2]);
    $_POST = ['fcc_content_nonce' => wp_create_nonce('fcc_content'), 'fcc' => ['role' => 'Team Lead', 'bio' => 'Profile biography', 'experience' => '10 Years', 'phone' => '+8801700000000', 'email' => 'member@example.test', 'facebook' => 'https://example.com/facebook', 'linkedin' => 'https://example.com/linkedin', 'instagram' => 'https://example.com/instagram', 'website' => 'https://example.com/']];
    wp_update_post(['ID' => $member]); $_POST = [];
    extra_check(fcc_meta($member, 'experience') === '10 Years' && fcc_meta($member, 'email') === 'member@example.test', 'Team profile fields save through nonce-protected backend');
    $html = do_shortcode('[fcc_team member_ids="' . $member . '"]');
    extra_check(str_contains($html, 'data-fcc-team=') && str_contains($html, '<template') && str_contains($html, 'Modal Test Member'), 'Team cards include a clickable profile and modal template');
    extra_check(str_contains($html, 'Social profiles') && substr_count($html, '<svg') === 4 && strpos($html, 'mailto:member@example.test') < strpos($html, 'Social profiles'), 'Four social icons appear below profile contact details');
    wp_update_post(['ID' => $member, 'post_status' => 'draft']);
    extra_check(!str_contains(do_shortcode('[fcc_team]'), 'Modal Test Member'), 'Draft team members do not appear publicly');
    $widget = \Elementor\Plugin::$instance->widgets_manager->get_widget_types('fcc-team');
    extra_check($widget && is_array($widget->get_controls('show_social')) && is_array($widget->get_controls('profile_width')), 'FC Team widget provides profile and social controls');
    register_setting('fcc_smtp_group', 'fcc_smtp', ['sanitize_callback' => 'fcc_sanitize_smtp']);
    update_option('fcc_smtp', ['enabled' => 1, 'host' => '127.0.0.1', 'port' => 2526, 'encryption' => 'none', 'auth' => 1, 'username' => 'local-test-user', 'new_password' => $secret, 'from_email' => 'sender@example.test', 'from_name' => 'Updated Test']);
    extra_check(fcc_smtp_settings()['from_name'] === 'Updated Test' && fcc_smtp_password() === $secret, 'WordPress Settings API persists encrypted SMTP credentials');
    update_option('fcc_smtp', ['enabled' => 1, 'host' => '127.0.0.1', 'port' => 2526, 'encryption' => 'none', 'auth' => 1, 'username' => 'local-test-user', 'new_password' => '', 'from_email' => 'sender@example.test', 'from_name' => 'Updated Again']);
    extra_check(fcc_smtp_password() === $secret, 'Settings API retains stored password on subsequent blank saves');
    $hr = get_user_by('login', 'fcc_hr_test'); wp_set_current_user($hr->ID);
    extra_check(current_user_can('edit_fcc_members') && !current_user_can('manage_options'), 'Managers can edit team members but cannot change SMTP');
} finally {
    $_POST = [];
    remove_filter('sanitize_option_fcc_smtp', 'fcc_sanitize_smtp');
    if ($member) wp_delete_post($member, true);
    if ($old_smtp === null) delete_option('fcc_smtp'); else update_option('fcc_smtp', $old_smtp);
    if ($old_settings === null) delete_option('fcc_settings'); else update_option('fcc_settings', $old_settings);
}
echo 'TOTAL: ' . $GLOBALS['fcc_extra_checks'] . " admin/SMTP/team checks passed\n";

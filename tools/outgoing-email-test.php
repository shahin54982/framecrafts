<?php
// Disposable local WordPress only. All email is intercepted by the test MU plugin.
if (!defined('DOING_AJAX')) { define('DOING_AJAX', true); }
class FCC_Reply_Test_Die extends RuntimeException {}
add_filter('wp_die_ajax_handler', function () { return function () { throw new FCC_Reply_Test_Die(); }; });
function reply_ajax($action, $data, $method = 'POST') {
    $_POST = wp_slash($data); $_SERVER['REQUEST_METHOD'] = $method;
    ob_start(); try { do_action('wp_ajax_' . $action); } catch (FCC_Reply_Test_Die $end) {} $raw = ob_get_clean(); $_POST = [];
    $result = json_decode($raw, true); if (!is_array($result)) throw new RuntimeException('Invalid reply JSON'); return $result;
}
$GLOBALS['fcc_reply_checks'] = 0;
function reply_check($ok, $label) { if (!$ok) { throw new RuntimeException('FAIL: ' . $label); } $GLOBALS['fcc_reply_checks']++; echo 'PASS: ' . $label . "\n"; }
$old_smtp = get_option('fcc_smtp'); $old_fail = get_option('fcc_test_mail_fail'); $old_live = get_option('fcc_test_mail_live_local');
$admin = get_user_by('login', 'fcc_testadmin')->ID; wp_set_current_user($admin);
$ids = []; $users = []; $captured = [];
$capture = function ($args) use (&$captured) { $captured[] = $args; return $args; }; add_filter('wp_mail', $capture);
try {
    update_option('fcc_test_mail_live_local', false); update_option('fcc_test_mail_fail', false);
    update_option('fcc_smtp', ['enabled' => 1, 'host' => '127.0.0.1', 'port' => 2526, 'from_email' => 'sender@example.test', 'from_name' => 'Frame Crafts']);
    foreach (['fcc_application', 'fcc_enquiry'] as $type) {
        $id = wp_insert_post(['post_type' => $type, 'post_status' => 'private', 'post_title' => 'Synthetic email recipient']); $ids[$type] = $id;
        foreach (['email' => 'recipient@example.test', 'name' => 'Synthetic Recipient', 'subject' => 'A question', 'job_title' => 'Test position', 'entry_status' => 'new'] as $key => $value) { update_post_meta($id, '_fcc_' . $key, $value); }
        $request = wp_generate_uuid4(); $message = "Hello,\nThank you for your interest.\nReference: C:\\notes\\test";
        $result = fcc_send_entry_email($id, 'A message from Frame Crafts', $message, $request);
        reply_check(!is_wp_error($result) && $result['status'] === 'accepted', $type . ' manual email accepted');
        $mail = end($captured); $history = get_post($result['id']);
        reply_check($mail['to'] === 'recipient@example.test' && str_contains($mail['message'], 'Thank you for your interest.'), $type . ' mail goes only to the stored recipient');
        reply_check($history->post_status === 'private' && $history->post_parent === $id && $history->post_content === $message, $type . ' private history preserves message and parent');
        reply_check((int) $history->post_author === $admin && fcc_meta($history->ID, 'mail_staff') === wp_get_current_user()->display_name, $type . ' history records staff identity');
        $count = count($captured); $retry = fcc_send_entry_email($id, 'A message from Frame Crafts', $message, $request);
        reply_check($retry['id'] === $result['id'] && count($captured) === $count, $type . ' duplicate request does not send twice');
        reply_check(is_wp_error(fcc_send_entry_email($id, 'Changed subject', $message, $request)), $type . ' changed payload cannot reuse a sent request');
        reply_check(fcc_meta($id, 'entry_status') === ($type === 'fcc_enquiry' ? 'replied' : 'new'), $type . ' workflow status is handled correctly');
        update_post_meta($result['id'], '_fcc_mail_status', 'pending');
        $pending = fcc_send_entry_email($id, 'A message from Frame Crafts', $message, $request);
        reply_check($pending['status'] === 'pending' && count($captured) === $count, $type . ' pending history is not resent automatically');
        update_post_meta($result['id'], '_fcc_mail_status', 'accepted');
    }
    $entry = $ids['fcc_enquiry'];
    $ajax_data = ['entry' => $entry, 'nonce' => wp_create_nonce('fcc_entry_mail_' . $entry), 'subject' => 'AJAX reply', 'message' => 'Hello from AJAX.', 'request_id' => wp_generate_uuid4(), 'recipient' => 'attacker@example.test'];
    $ajax = reply_ajax('fcc_send_entry_email', $ajax_data);
    reply_check($ajax['success'] && $ajax['data']['mail']['status'] === 'accepted' && str_contains($ajax['data']['history'], 'AJAX reply'), 'AJAX send returns accepted status and refreshed history');
    reply_check(end($captured)['to'] === 'recipient@example.test', 'Tampered recipient parameter cannot redirect email');
    $bad_nonce = $ajax_data; $bad_nonce['nonce'] = 'invalid';
    reply_check(!reply_ajax('fcc_send_entry_email', $bad_nonce)['success'] && !reply_ajax('fcc_entry_email_history', $bad_nonce)['success'], 'Both AJAX endpoints reject invalid nonce');
    $cross = $ajax_data; $cross['entry'] = $ids['fcc_application'];
    reply_check(!reply_ajax('fcc_send_entry_email', $cross)['success'], 'Nonce cannot be reused for another entry');
    reply_check(!reply_ajax('fcc_send_entry_email', $ajax_data, 'GET')['success'], 'AJAX send requires POST');
    reply_check(reply_ajax('fcc_entry_email_history', $ajax_data)['success'], 'Authorised AJAX history request succeeds');
    reply_check(is_wp_error(fcc_send_entry_email($entry, '', 'Message', wp_generate_uuid4())) && is_wp_error(fcc_send_entry_email($entry, 'Subject', '', wp_generate_uuid4())), 'Empty subject and message are rejected');
    reply_check(is_wp_error(fcc_send_entry_email($entry, str_repeat('x', 801), 'Message', wp_generate_uuid4())) && is_wp_error(fcc_send_entry_email($entry, 'Subject', str_repeat('x', 40001), wp_generate_uuid4())), 'Oversized subject and message are rejected');
    reply_check(is_wp_error(fcc_send_entry_email($entry, str_repeat('x', 201), 'Message', wp_generate_uuid4())) && is_wp_error(fcc_send_entry_email($entry, 'Subject', str_repeat('x', 10001), wp_generate_uuid4())), 'Server enforces the same character limits as the composer');
    $unicode = fcc_send_entry_email($entry, 'আপনার আবেদন সম্পর্কে', 'আপনার আগ্রহের জন্য ধন্যবাদ।', wp_generate_uuid4());
    reply_check(!is_wp_error($unicode) && $unicode['status'] === 'accepted', 'Unicode email subjects and messages are supported');
    reply_check(is_wp_error(fcc_send_entry_email($entry, 'Subject', 'Message', 'bad')), 'Invalid request IDs are rejected');
    $smtp = fcc_smtp_settings(); $smtp['enabled'] = 0; update_option('fcc_smtp', $smtp);
    reply_check(is_wp_error(fcc_send_entry_email($entry, 'Subject', 'Message', wp_generate_uuid4())), 'Disabled SMTP blocks sends');
    $smtp['enabled'] = 1; update_option('fcc_smtp', $smtp);
    update_option('fcc_test_mail_fail', true);
    update_post_meta($entry, '_fcc_entry_status', 'new');
    $failed = fcc_send_entry_email($entry, 'Failed transport attempt', 'Keep this failed attempt.', wp_generate_uuid4());
    reply_check($failed['status'] === 'failed' && fcc_meta($failed['id'], 'mail_error') !== '', 'SMTP failure is recorded with error');
    reply_check(fcc_meta($entry, 'entry_status') === 'new', 'Failed contact email does not mark entry Replied');
    update_option('fcc_test_mail_fail', false);
    $safe = fcc_send_entry_email($entry, "Subject\r\nBcc: attacker@example.test", '<script>alert(1)</script>Hello', wp_generate_uuid4());
    $mail = end($captured);
    reply_check(!str_contains($mail['subject'], "\r") && !str_contains($mail['subject'], "\n") && !str_contains($mail['message'], '<script>'), 'Header injection and active HTML are removed');
    $subscriber = wp_insert_user(['user_login' => 'reply-subscriber-' . wp_generate_password(8, false), 'user_pass' => wp_generate_password(), 'role' => 'subscriber']); $users[] = $subscriber;
    wp_set_current_user($subscriber);
    reply_check(is_wp_error(fcc_send_entry_email($entry, 'Subject', 'Message', wp_generate_uuid4())) && fcc_email_history_html($entry) === '', 'Subscriber cannot send or read email history');
    $subscriber_data = $ajax_data; $subscriber_data['nonce'] = wp_create_nonce('fcc_entry_mail_' . $entry);
    reply_check(!reply_ajax('fcc_send_entry_email', $subscriber_data)['success'] && !reply_ajax('fcc_entry_email_history', $subscriber_data)['success'], 'Subscriber AJAX access is rejected even with their own nonce');
    wp_set_current_user(0); reply_check(!fcc_can_email_entry($entry), 'Anonymous visitors cannot use composer');
    $manager = wp_insert_user(['user_login' => 'reply-manager-' . wp_generate_password(8, false), 'user_pass' => wp_generate_password(), 'role' => 'fcc_manager']); $users[] = $manager;
    wp_set_current_user($manager);
    reply_check(fcc_send_entry_email($entry, 'Manager reply', 'Hello from HR.', wp_generate_uuid4())['status'] === 'accepted', 'Frame Crafts Manager can send to an authorised entry');
    wp_set_current_user($admin);
    for ($i = 0; $i < 9; $i++) { fcc_send_entry_email($entry, 'History item ' . $i, 'Synthetic history message.', wp_generate_uuid4()); }
    $page1 = fcc_email_history_html($entry, 1); $page2 = fcc_email_history_html($entry, 2);
    reply_check(str_contains($page1, 'Older emails') && str_contains($page2, 'Newer emails'), 'History is paginated with older/newer controls');
    reply_check(str_contains($page1, 'View message') && str_contains($page2, 'Failed'), 'History includes message details and failed attempts');
    $export = fcc_privacy_export('recipient@example.test');
    reply_check(count(array_filter($export['data'], fn($item) => count(array_filter($item['data'], fn($data) => $data['name'] === 'Outgoing email message')) > 0)) > 0, 'Privacy export includes outgoing message history');
    reply_check(!get_post_type_object('fcc_outgoing')->publicly_queryable && !get_post_type_object('fcc_outgoing')->show_in_rest, 'Outgoing history has no public page or REST exposure');
    ob_start(); fcc_email_compose_box(get_post($entry)); $composer = ob_get_clean();
    reply_check(str_contains($composer, 'data-fcc-mail-send') && str_contains($composer, 'recipient@example.test') && !str_contains($composer, '<form'), 'Composer uses stored recipient without nested forms');
    $preview = '<form id="post"><input id="fcc-entry-status" value="new"><textarea id="fcc-notes">Unsaved internal note</textarea><section class="postbox"><h2 style="padding:12px">Send Email</h2><div class="inside" style="padding:12px">' . $composer . '</div></section><section class="postbox"><h2 style="padding:12px">Email History</h2><div class="inside" style="padding:12px" id="fcc-mail-history-content">' . $page1 . '</div></section></form>';
    file_put_contents(dirname(__DIR__) . '/.test-env/outgoing-markup.html', $preview);
    file_put_contents(dirname(__DIR__) . '/.test-env/outgoing-preview.html', '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="wordpress/wp-includes/css/buttons.css"><link rel="stylesheet" href="wordpress/wp-admin/css/common.css"><link rel="stylesheet" href="wordpress/wp-admin/css/forms.css"><link rel="stylesheet" href="wordpress/wp-admin/css/list-tables.css"><style>body{padding:24px;margin:auto;max-width:1100px;font-family:Arial,sans-serif}#fcc-entry-status,#fcc-notes{display:none}.postbox{background:white;border:1px solid #ccd0d4;margin-bottom:20px}p{line-height:1.6}</style></head><body class="wp-core-ui"><h1>Frame Crafts — Send Email</h1>' . $preview . '</body></html>');
    file_put_contents(dirname(__DIR__) . '/.test-env/outgoing-message-preview.html', fcc_outgoing_email("Hello,\nThank you for your application. We would like to arrange an interview.\n\nKind regards,\nFrame Crafts HR Team"));
    $trashed = $ids['fcc_application']; wp_trash_post($trashed);
    reply_check(!fcc_can_email_entry($trashed), 'Trashed entries cannot send email'); wp_untrash_post($trashed);
    wp_delete_post($entry, true);
    reply_check(!get_posts(['post_type' => 'fcc_outgoing', 'post_status' => 'private', 'post_parent' => $entry, 'numberposts' => -1]), 'Deleting an enquiry removes all email history');
    unset($ids['fcc_enquiry']);
    echo 'TOTAL: ' . $GLOBALS['fcc_reply_checks'] . " outgoing email checks passed\n";
} finally {
    wp_set_current_user($admin); $_POST = []; remove_filter('wp_mail', $capture);
    foreach ($ids as $id) { wp_delete_post($id, true); }
    require_once ABSPATH . 'wp-admin/includes/user.php'; foreach ($users as $id) { if ($id && !is_wp_error($id)) wp_delete_user($id); }
    update_option('fcc_smtp', $old_smtp); update_option('fcc_test_mail_fail', $old_fail); update_option('fcc_test_mail_live_local', $old_live);
}

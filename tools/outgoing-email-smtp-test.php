<?php
// Requires tools/smtp-sink.cjs listening on 127.0.0.1:2526. Never sends outside localhost.
$admin = get_user_by('login', 'fcc_testadmin')->ID; wp_set_current_user($admin);
$old = get_option('fcc_smtp'); $old_live = get_option('fcc_test_mail_live_local'); $entry = 0;
try {
    update_option('fcc_smtp', ['enabled' => 1, 'host' => '127.0.0.1', 'port' => 2526, 'encryption' => 'none', 'auth' => 0, 'from_email' => 'sender@example.test', 'from_name' => 'Frame Crafts']);
    update_option('fcc_test_mail_live_local', true);
    $entry = wp_insert_post(['post_type' => 'fcc_enquiry', 'post_status' => 'private', 'post_title' => 'SMTP integration fixture']);
    update_post_meta($entry, '_fcc_email', 'recipient@example.test');
    $result = fcc_send_entry_email($entry, 'Manual SMTP integration test', 'SMTP proof marker. Hello from Frame Crafts.', wp_generate_uuid4());
    if (is_wp_error($result) || $result['status'] !== 'accepted') throw new RuntimeException('SMTP message was not accepted');
    echo "PASS: Manual email reaches local SMTP transport\n";
    $lines = file(dirname(__DIR__) . '/.test-env/smtp-messages.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES); $sent = json_decode(end($lines), true);
    if (count($sent['recipients']) !== 1 || !str_contains($sent['recipients'][0], 'recipient@example.test') || !str_contains($sent['body'], 'Manual SMTP integration test') || !str_contains($sent['body'], 'SMTP proof marker')) throw new RuntimeException('SMTP envelope/body mismatch');
    echo "PASS: Actual SMTP envelope and HTML message match stored recipient and text\n";
    update_post_meta($entry, '_fcc_email', 'reject@example.test');
    $rejected = fcc_send_entry_email($entry, 'Rejected SMTP test', 'Local rejection only.', wp_generate_uuid4());
    if (is_wp_error($rejected) || $rejected['status'] !== 'failed' || !$rejected['error']) throw new RuntimeException('SMTP rejection was not tracked');
    echo "PASS: Real SMTP recipient rejection is recorded in history\nTOTAL: 3 manual SMTP checks passed\n";
} finally {
    if ($entry) wp_delete_post($entry, true);
    update_option('fcc_smtp', $old); update_option('fcc_test_mail_live_local', $old_live);
}

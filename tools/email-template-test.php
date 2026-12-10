<?php
$GLOBALS['checks'] = 0;
function email_check($ok, $name) { global $checks; if (!$ok) { throw new RuntimeException('FAIL: ' . $name); } echo 'PASS: ' . $name . "\n"; $checks++; }
$ids = [];
$captured = [];
$capture = function ($args) use (&$captured) { $captured[] = $args; return $args; };
add_filter('wp_mail', $capture);
try {
    foreach (['fcc_enquiry', 'fcc_application'] as $type) {
        $id = wp_insert_post(['post_type' => $type, 'post_status' => 'private', 'post_title' => 'Email template fixture']); $ids[] = $id;
        foreach (['name' => 'Sample Visitor', 'email' => 'visitor@example.test', 'subject' => 'A question about your services', 'message' => "Hello Frame Crafts,\nI would like to learn more about your services.\nThank you!", 'phone' => '+880 1700 000000', 'job_title' => 'Marketing Operations Executive', 'cv' => 'https://example.test/portfolio', 'note' => "Hello,\nI would love to join the team. My experience includes customer relations and digital marketing."] as $key => $value) { update_post_meta($id, '_fcc_' . $key, $value); }
        $html = fcc_notification_email($id);
        email_check(str_contains($html, '<!doctype html>') && str_contains($html, 'View in Dashboard'), $type . ' renders full branded HTML');
        email_check(str_contains(html_entity_decode($html, ENT_QUOTES, 'UTF-8'), 'post=' . $id . '&action=edit'), $type . ' dashboard button links to correct private entry');
        email_check(!preg_match('/<script|<link|<img/i', $html), $type . ' requires no external assets or scripts');
        email_check(str_contains($html, $type === 'fcc_enquiry' ? 'CONTACT ENQUIRY' : 'JOB APPLICATION'), $type . ' correct template variant');
        file_put_contents(dirname(__DIR__) . '/.test-env/email-' . $type . '.html', $html);
        email_check(fcc_notify($id), $type . ' notification accepted by disposable mail interceptor');
        $mail = end($captured);
        email_check(in_array('Content-Type: text/html; charset=UTF-8', $mail['headers'], true) && in_array('Reply-To: visitor@example.test', $mail['headers'], true), $type . ' HTML content type and visitor Reply-To retained');
        update_post_meta($id, '_fcc_name', '<img src=x onerror=alert(1)>');
        update_post_meta($id, '_fcc_' . ($type === 'fcc_enquiry' ? 'message' : 'note'), '<script>alert(1)</script>');
        update_post_meta($id, '_fcc_cv', 'javascript:alert(1)');
        $unsafe = fcc_notification_email($id);
        email_check(!str_contains($unsafe, '<script>') && !str_contains($unsafe, '<img') && !str_contains($unsafe, 'href="javascript:'), $type . ' escapes untrusted fields and rejects unsafe CV links');
    }
    echo 'TOTAL: ' . $GLOBALS['checks'] . " email template checks passed\n";
} finally { remove_filter('wp_mail', $capture); foreach ($ids as $id) { wp_delete_post($id, true); } }

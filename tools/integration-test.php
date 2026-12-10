<?php
// Run via wp eval-file against the disposable test site only.
if (!defined('DOING_AJAX')) { define('DOING_AJAX', true); }
class FCC_Test_Die extends RuntimeException {}
add_filter('wp_die_ajax_handler', function () { return function () { throw new FCC_Test_Die(); }; });
$GLOBALS['fcc_checks'] = 0;
function verify($test, $message) { if (!$test) { throw new RuntimeException('FAIL: ' . $message); } $GLOBALS['fcc_checks']++; echo "PASS: $message\n"; }
function submission($data, $nonce = null, $ip = '192.0.2.15') {
    $_POST = wp_slash(array_merge(['nonce' => $nonce ?? wp_create_nonce('fcc_submit')], $data));
    $_SERVER['REQUEST_METHOD'] = 'POST'; $_SERVER['REMOTE_ADDR'] = $ip; $_SERVER['CONTENT_LENGTH'] = 1000;
    ob_start(); try { fcc_submit(); } catch (FCC_Test_Die $e) {} $json = ob_get_clean();
    $result = json_decode($json, true); if (!is_array($result)) { throw new RuntimeException('Invalid JSON: ' . $json); } return $result;
}
$fixture = get_option('fcc_test_fixture'); $job = $fixture['jobs'][0];
foreach (['192.0.2.15', '192.0.2.16', '192.0.2.17'] as $ip) { foreach (['application', 'contact'] as $kind) { delete_transient('fcc_rate_' . hash_hmac('sha256', $ip . $kind, wp_salt('auth'))); } }
$id = 'integration-' . wp_generate_uuid4();
wp_set_current_user(0);
verify(!current_user_can('fcc_manage_entries'), 'Anonymous users cannot manage inboxes');
foreach (['fcc_application', 'fcc_enquiry'] as $type) {
    $object = get_post_type_object($type);
    verify(!$object->public && !$object->publicly_queryable && !$object->show_in_rest, $type . ' is private and not exposed by REST');
}
$application = ['kind' => 'application', 'name' => 'Integration Applicant', 'email' => 'integration@example.com', 'phone' => '+8801700000000', 'cv' => 'https://example.com/cv', 'note' => 'Test only', 'job_id' => $job, 'request_id' => $id];
verify(!submission($application, 'invalid')['success'], 'Invalid nonce rejected');
verify(!submission(array_merge($application, ['email' => 'bad-address']))['success'], 'Invalid email rejected');
verify(!submission(array_merge($application, ['phone' => '      ']))['success'], 'Phone without digits rejected');
verify(!submission(array_merge($application, ['cv' => 'javascript:alert(1)']))['success'], 'Unsafe CV scheme rejected');
verify(!submission(array_merge($application, ['website' => 'spam']))['success'], 'Honeypot rejected');
update_post_meta($job, '_fcc_status', 'closed');
verify(!submission($application)['success'], 'Closed job rejected server-side');
update_post_meta($job, '_fcc_status', 'open');
update_post_meta($job, '_fcc_deadline', '2000-01-01');
verify(!fcc_job_open($job), 'Expired job is closed'); delete_post_meta($job, '_fcc_deadline');
update_option('fcc_test_mail_fail', true);
$before = (int) wp_count_posts('fcc_application')->private;
verify(submission($application)['success'], 'Application accepted even when mail transport fails');
$after = (int) wp_count_posts('fcc_application')->private;
verify($after === $before + 1, 'Application persisted once');
$record = get_posts(['post_type' => 'fcc_application', 'post_status' => 'private', 'meta_key' => '_fcc_email', 'meta_value' => 'integration@example.com', 'numberposts' => 1])[0];
verify(fcc_meta($record->ID, 'email_status') === 'failed', 'Mail failure is visible in admin metadata');
verify(fcc_meta($record->ID, 'job_title') === get_the_title($job), 'Original job title saved with application');
verify(submission($application)['success'] && (int) wp_count_posts('fcc_application')->private === $after, 'Retry with same request ID does not duplicate records');
update_option('fcc_test_mail_fail', false);
verify(fcc_notify($record->ID) && fcc_meta($record->ID, 'email_status') === 'accepted', 'Failed notification can be retried');
$contact = ['kind' => 'contact', 'name' => 'Integration Contact', 'email' => 'contact-test@example.com', 'subject' => 'Test enquiry', 'message' => 'Test message', 'request_id' => 'contact-' . wp_generate_uuid4()];
verify(submission($contact, null, '192.0.2.16')['success'], 'Contact enquiry accepted and saved');
$limited = false;
for ($i = 0; $i < 6; $i++) { $contact['request_id'] = 'rate-' . wp_generate_uuid4(); $response = submission($contact, null, '192.0.2.17'); if (!$response['success'] && str_contains($response['data']['message'], 'Too many')) { $limited = true; } }
verify($limited, 'Submission rate limit is enforced');
$admin = get_user_by('login', 'fcc_testadmin'); wp_set_current_user($admin->ID);
verify(current_user_can('fcc_manage_entries') && current_user_can('edit_post', $record->ID), 'Administrator can manage submissions');
$manager_id = username_exists('fcc_hr_test') ?: wp_create_user('fcc_hr_test', wp_generate_password(), 'hr-test@example.test');
$manager = new WP_User($manager_id); $manager->set_role('fcc_manager'); wp_set_current_user($manager_id);
verify(current_user_can('fcc_manage_entries') && current_user_can('edit_post', $record->ID) && current_user_can('edit_fcc_jobs') && current_user_can('edit_fcc_events'), 'Frame Crafts Manager can manage content and inboxes');
verify(!current_user_can('manage_options'), 'Manager cannot change administrator settings');
$subscriber_id = username_exists('fcc_subscriber_test') ?: wp_create_user('fcc_subscriber_test', wp_generate_password(), 'subscriber@example.test');
$subscriber = new WP_User($subscriber_id); $subscriber->set_role('subscriber'); wp_set_current_user($subscriber_id);
verify(!current_user_can('edit_post', $record->ID) && !current_user_can('read_post', $record->ID), 'Subscriber cannot read or edit private submissions');
wp_set_current_user($admin->ID);
$_POST = ['fcc_entry_nonce' => wp_create_nonce('fcc_entry'), 'fcc_entry_status' => 'shortlisted', 'fcc_internal_notes' => 'Reviewed in integration test'];
wp_update_post(['ID' => $record->ID]); $_POST = [];
verify(fcc_meta($record->ID, 'entry_status') === 'shortlisted' && fcc_meta($record->ID, 'internal_notes') === 'Reviewed in integration test', 'Admin status and notes save correctly');
$export = fcc_privacy_export('integration@example.com');
verify(count($export['data']) >= 1, 'Personal data export includes applications');
verify(fcc_csv_cell('=HYPERLINK("bad")')[0] === "'" && fcc_csv_cell('+8801700000000')[0] === "'", 'CSV formula injection is neutralised');
verify(count(fcc_query('events', ['scope' => 'past'])) >= 4 && count(fcc_query('events', ['scope' => 'upcoming'])) === 0, 'Event past/upcoming queries respect dates');
$new_event = wp_insert_post(['post_type' => 'fcc_event', 'post_title' => 'Timezone test event', 'post_status' => 'publish']);
update_post_meta($new_event, '_fcc_date', '2030-01-01'); update_post_meta($new_event, '_fcc_start_time', '10:00'); update_post_meta($new_event, '_fcc_end_time', '18:00');
verify(fcc_event_timestamp($new_event) === (new DateTimeImmutable('2030-01-01 10:00', new DateTimeZone('Asia/Dhaka')))->getTimestamp(), 'Event timestamps use WordPress site timezone');
verify(count(fcc_query('events', ['scope' => 'upcoming'])) === 1, 'Future event appears in upcoming query');
wp_delete_post($new_event, true);
$widgets = \Elementor\Plugin::$instance->widgets_manager->get_widget_types();
foreach (['fcc-jobs', 'fcc-featured', 'fcc-events', 'fcc-gallery', 'fcc-images', 'fcc-contact'] as $name) {
    verify(isset($widgets[$name]), $name . ' registered in Elementor Free');
    verify(is_array($widgets[$name]->get_controls('accent')), $name . ' Style controls initialise');
    $class = get_class($widgets[$name]); $instance = new $class(['id' => 'test-widget', 'settings' => [], 'elType' => 'widget', 'widgetType' => $name], []);
    verify($instance->get_name() === $name, $name . ' supports Elementor instance reconstruction');
}
verify(isset($widgets['fcc-images']->get_controls()['images']), 'Standalone gallery has Media Library image selection');
wp_update_post(['ID' => $record->ID, 'post_status' => 'publish']);
verify(get_post_status($record->ID) === 'private', 'Submission visibility cannot be changed to public');
$old_title = get_the_title($job); wp_update_post(['ID' => $job, 'post_title' => 'Temporary renamed job']);
verify(fcc_meta($record->ID, 'job_title') === $old_title, 'Application retains title after job is renamed'); wp_update_post(['ID' => $job, 'post_title' => $old_title]);
$original = fcc_meta($job, 'responsibilities'); update_post_meta($job, '_fcc_responsibilities', '<script>alert(1)</script>');
$rendered = do_shortcode('[fcc_jobs]'); verify(!str_contains($rendered, '<script>alert(1)</script>') && str_contains($rendered, '&lt;script&gt;'), 'Frontend job detail output escapes HTML'); update_post_meta($job, '_fcc_responsibilities', $original);
echo 'TOTAL: ' . $GLOBALS['fcc_checks'] . " integration checks passed\n";

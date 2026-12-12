<?php
// Disposable local WordPress only. Mail is intercepted by the local test environment.
$GLOBALS['fcc_career_checks'] = 0;
function career_check($ok, $label) { if (!$ok) { throw new RuntimeException('FAIL: ' . $label); } $GLOBALS['fcc_career_checks']++; echo 'PASS: ' . $label . "\n"; }
$admin = get_user_by('login', 'fcc_testadmin')->ID;
wp_set_current_user($admin);
$old_settings = get_option('fcc_settings'); $old_fail = get_option('fcc_test_mail_fail');
$job = 0; $entry = 0; $subscriber = 0; $manager = 0; $captured = [];
$capture = function ($mail) use (&$captured) { $captured[] = $mail; return $mail; };
add_filter('wp_mail', $capture);
try {
    $job = wp_insert_post(['post_type' => 'fcc_job', 'post_status' => 'publish', 'post_title' => 'Careers test position']);
    $_POST = ['fcc_content_nonce' => wp_create_nonce('fcc_content'), 'fcc' => ['status' => 'open', 'salary' => 'BDT 25,000–35,000', 'salary_negotiable' => '1', 'vacancies' => '3', 'deadline' => wp_date('Y-m-d', time() + DAY_IN_SECONDS, wp_timezone()), 'benefits' => "Festival bonus\nPaid leave"]];
    wp_update_post(['ID' => $job, 'post_title' => 'Careers test position']); $_POST = [];
    career_check(fcc_meta($job, 'salary') === 'BDT 25,000–35,000' && fcc_meta($job, 'salary_negotiable') === '1' && fcc_meta($job, 'vacancies') === '3', 'Backend saves salary, negotiability and vacancy count');
    ob_start(); fcc_render_jobs([], 'career-test'); $html = ob_get_clean();
    career_check(str_contains($html, 'BDT 25,000–35,000 (Negotiable)') && str_contains($html, '<strong>Vacancies:</strong> 3'), 'Frontend displays salary and vacancy count');
    career_check(str_contains($html, '<strong>Deadline:</strong>') && str_contains($html, 'fcc-job-status is-open'), 'Frontend displays deadline and Open status');
    career_check(str_contains($html, '<h4>Benefits</h4>') && str_contains($html, 'Festival bonus') && str_contains($html, 'Paid leave'), 'Benefits appear in expanded job details');
    update_post_meta($job, '_fcc_salary', '');
    ob_start(); fcc_render_jobs([], 'career-test-2'); $negotiable = ob_get_clean();
    career_check(str_contains($negotiable, '<strong>Salary:</strong> Negotiable'), 'Negotiable works without an explicit salary range');
    $pdf = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
    career_check(fcc_pdf_bytes_valid($pdf) && !fcc_pdf_bytes_valid('<?php echo 1;') && !fcc_pdf_bytes_valid('%PDF-1.4 incomplete'), 'PDF byte validation rejects non-PDF and incomplete content');
    career_check(!fcc_pdf_bytes_valid('%PDF-1.4' . str_repeat('x', 2 * MB_IN_BYTES) . '%%EOF'), 'PDF byte validation enforces 2 MB limit');
    career_check(fcc_validate_cv_upload(null) === null && fcc_validate_cv_upload(['error' => UPLOAD_ERR_NO_FILE]) === null, 'Optional absent PDF is handled correctly');
    career_check(is_wp_error(fcc_validate_cv_upload(['error' => UPLOAD_ERR_PARTIAL])) && is_wp_error(fcc_validate_cv_upload(['error' => UPLOAD_ERR_OK, 'name' => 'cv.pdf', 'tmp_name' => __FILE__])), 'Upload errors and local file spoofing are rejected');
    $data = ['kind' => 'application', 'name' => 'Candidate', 'email' => 'candidate@example.test', 'job_id' => $job, 'request_id' => wp_generate_uuid4(), 'phone' => '+8801700000000', 'cv' => '', 'note' => ''];
    career_check(is_wp_error(fcc_validate_submission($data)) && fcc_validate_submission($data, ['name' => 'cv.pdf']) === true, 'Application requires link or validated PDF and accepts PDF-only');
    $entry = wp_insert_post(['post_type' => 'fcc_application', 'post_status' => 'private', 'post_title' => 'Synthetic candidate']);
    foreach (['name' => '<img src=x> Candidate', 'email' => 'candidate@example.test', 'job_title' => 'Careers test position', 'cv_filename' => 'candidate.pdf', 'cv_size' => strlen($pdf)] as $key => $value) { update_post_meta($entry, '_fcc_' . $key, $value); }
    add_option('fcc_cv_pdf_' . $entry, base64_encode($pdf), '', false);
    career_check(!array_key_exists('fcc_cv_pdf_' . $entry, wp_load_alloptions()), 'Private PDFs are excluded from autoloaded options');
    career_check(fcc_cv_download_data($entry)['data'] === $pdf, 'Administrator can retrieve private PDF bytes');
    $subscriber = wp_insert_user(['user_login' => 'cv-subscriber-' . wp_generate_password(8, false), 'user_pass' => wp_generate_password(), 'role' => 'subscriber']);
    wp_set_current_user($subscriber); career_check(is_wp_error(fcc_cv_download_data($entry)), 'Subscriber cannot retrieve private CV');
    wp_set_current_user(0); career_check(is_wp_error(fcc_cv_download_data($entry)), 'Anonymous visitor cannot retrieve private CV');
    $manager = wp_insert_user(['user_login' => 'cv-manager-' . wp_generate_password(8, false), 'user_pass' => wp_generate_password(), 'role' => 'fcc_manager']);
    wp_set_current_user($manager); career_check(fcc_cv_download_data($entry)['data'] === $pdf, 'Frame Crafts Manager can retrieve private CV');
    wp_set_current_user($admin);
    $settings = fcc_settings(); $settings['application_confirmation'] = 1; update_option('fcc_settings', $settings); update_option('fcc_test_mail_fail', false);
    career_check(fcc_confirm_application($entry) && fcc_meta($entry, 'confirmation_status') === 'accepted', 'Applicant confirmation is sent and tracked');
    $mail = end($captured);
    career_check($mail['to'] === 'candidate@example.test' && str_contains($mail['subject'], 'Careers test position'), 'Confirmation is addressed to applicant for the correct position');
    career_check(str_contains($mail['message'], '&lt;img src=x&gt;') && !str_contains($mail['message'], 'wp-admin') && !str_contains($mail['message'], base64_encode($pdf)), 'Confirmation escapes names and does not expose private admin/CV data');
    $count = count($captured); fcc_confirm_application($entry);
    career_check(count($captured) === $count, 'Accepted confirmation is not duplicated by an automatic retry');
    career_check(fcc_confirm_application($entry, true) && count($captured) === $count + 1, 'Explicit admin retry resends confirmation');
    $settings['application_confirmation'] = 0; update_option('fcc_settings', $settings); $count = count($captured);
    career_check(!fcc_confirm_application($entry, true) && count($captured) === $count, 'Confirmation toggle prevents sending');
    $settings['application_confirmation'] = 1; update_option('fcc_settings', $settings); update_option('fcc_test_mail_fail', true);
    career_check(!fcc_confirm_application($entry, true) && fcc_meta($entry, 'confirmation_status') === 'failed' && get_post_status($entry) === 'private', 'Confirmation failure is tracked without losing application');
    $notification = fcc_notification_email($entry);
    career_check(str_contains($notification, 'candidate.pdf') && str_contains($notification, 'Sign in using the dashboard') && !str_contains($notification, base64_encode($pdf)), 'HR email names uploaded PDF without embedding its private bytes');
    ob_start(); fcc_entry_box(get_post($entry)); $admin_html = ob_get_clean();
    career_check(str_contains($admin_html, 'Download PDF CV') && str_contains($admin_html, 'Applicant confirmation'), 'Application backend includes CV download and confirmation tracking');
    career_check(str_contains($html, 'name="cv_file"') && str_contains($html, 'maximum 2 MB') && !preg_match('/name="cv"[^>]* required/', $html), 'Apply form offers optional PDF plus link with instructions');
    $settings['confirmation_subject'] = 'Received: {job}'; $settings['confirmation_message'] = 'Hello {name}, reference {reference}'; $settings['application_confirmation'] = 1;
    $clean = fcc_sanitize_settings($settings);
    career_check($clean['application_confirmation'] === 1 && $clean['confirmation_subject'] === 'Received: {job}', 'Backend sanitises confirmation preferences');
    wp_delete_post($entry, true);
    career_check(get_option('fcc_cv_pdf_' . $entry, false) === false, 'Deleting an application removes its private PDF'); $entry = 0;
    echo 'TOTAL: ' . $GLOBALS['fcc_career_checks'] . " careers checks passed\n";
} finally {
    remove_filter('wp_mail', $capture); $_POST = []; wp_set_current_user($admin);
    update_option('fcc_settings', $old_settings); update_option('fcc_test_mail_fail', $old_fail);
    foreach ([$job, $entry] as $id) { if ($id) { wp_delete_post($id, true); } }
    require_once ABSPATH . 'wp-admin/includes/user.php';
    foreach ([$subscriber, $manager] as $id) { if ($id && !is_wp_error($id)) { wp_delete_user($id); } }
}

<?php
// Isolated site integration tests. Siteverify responses are explicitly mocked.
if (!defined('DOING_AJAX')) define('DOING_AJAX', true);
class FCC_Turnstile_Test_Die extends RuntimeException {}
add_filter('wp_die_ajax_handler', function () { return function () { throw new FCC_Turnstile_Test_Die(); }; });
$GLOBALS['fcc_ts_checks'] = 0;
function ts_check($condition, $label) { if (!$condition) throw new RuntimeException('FAIL: ' . $label); $GLOBALS['fcc_ts_checks']++; echo 'PASS: ' . $label . "\n"; }
function ts_response($body, $code = 200) { return ['headers' => [], 'body' => is_string($body) ? $body : wp_json_encode($body), 'response' => ['code' => $code, 'message' => 'Test']]; }
function ts_submit($data) {
    $_POST = wp_slash(['nonce' => wp_create_nonce('fcc_submit')] + $data);
    $_SERVER['REQUEST_METHOD'] = 'POST'; $_SERVER['REMOTE_ADDR'] = '192.0.2.50'; $_SERVER['CONTENT_LENGTH'] = 2000;
    delete_transient('fcc_rate_' . hash_hmac('sha256', '192.0.2.50' . $data['kind'], wp_salt('auth')));
    ob_start(); try { fcc_submit(); } catch (FCC_Turnstile_Test_Die $e) {} return json_decode(ob_get_clean(), true);
}
$original = get_option('fcc_turnstile', null); $original_home = get_option('home');
$GLOBALS['fcc_ts_reply'] = ts_response(['success' => true, 'hostname' => '127.0.0.1', 'action' => 'fcc_contact']);
$GLOBALS['fcc_ts_calls'] = 0; $GLOBALS['fcc_ts_body'] = [];
$mock = function ($pre, $args, $url) {
    if ($url !== 'https://challenges.cloudflare.com/turnstile/v0/siteverify') return $pre;
    $GLOBALS['fcc_ts_calls']++; $GLOBALS['fcc_ts_body'] = $args['body']; return $GLOBALS['fcc_ts_reply'];
};
add_filter('pre_http_request', $mock, 10, 3);
wp_set_current_user(get_user_by('login', 'fcc_testadmin')->ID);
$secret = 'private_turnstile_test_secret_12345';
$settings = ['enabled' => 1, 'site_key' => 'public_turnstile_test_site_key_123', 'secret_cipher' => fcc_smtp_encrypt($secret)];
try {
    delete_option('fcc_turnstile');
    ts_check(fcc_turnstile_public_settings()['enabled'] === false && fcc_verify_turnstile('', 'contact') === true, 'Turnstile disabled by default; existing forms remain usable');
    ts_check(fcc_sanitize_turnstile(['enabled' => 1, 'site_key' => 'valid_public_key_123'])['enabled'] === 0, 'Cannot enable without Secret Key');
    $clean = fcc_sanitize_turnstile(['enabled' => 1, 'site_key' => $settings['site_key'], 'new_secret' => $secret]);
    ts_check($clean['enabled'] === 1 && !str_contains(wp_json_encode($clean), $secret) && fcc_turnstile_secret($clean) === $secret, 'Secret Key is encrypted in stored settings');
    update_option('fcc_turnstile', $clean);
    $clean2 = fcc_sanitize_turnstile(['enabled' => 1, 'site_key' => $clean['site_key'], 'new_secret' => '']);
    ts_check(fcc_turnstile_secret($clean2) === $secret, 'Blank Secret Key input retains saved key');
    ts_check(fcc_sanitize_turnstile(['enabled' => 1, 'site_key' => '<script>'])['site_key'] === $clean['site_key'], 'Malformed Site Key rejected without losing saved configuration');
    $public = fcc_turnstile_public_settings();
    ts_check(array_keys($public) === ['enabled','siteKey'] && !str_contains(wp_json_encode($public), $secret), 'Frontend policy exposes only enabled state and public Site Key');
    $html = do_shortcode('[fcc_contact]') . do_shortcode('[fcc_jobs]');
    ts_check(substr_count($html, 'data-fcc-turnstile ') === 2 && !str_contains($html, $secret), 'Contact and Apply forms both render protection without leaking Secret Key');
    ob_start(); fcc_turnstile_settings_section(); $admin = ob_get_clean();
    ts_check(str_contains($admin, 'Site Key') && str_contains($admin, 'Secret Key') && !str_contains($admin, $secret) && str_contains($admin, 'type="password"'), 'Admin fields include masked, blank Secret Key input');
    ts_check(is_wp_error(fcc_verify_turnstile('', 'contact')) && $GLOBALS['fcc_ts_calls'] === 0, 'Missing token rejected before external API call');
    ts_check(is_wp_error(fcc_verify_turnstile(str_repeat('x',2049), 'contact')), 'Oversized token rejected');
    $GLOBALS['fcc_ts_reply'] = ts_response(['success'=>false,'error-codes'=>['timeout-or-duplicate']]);
    ts_check(is_wp_error(fcc_verify_turnstile('expired-' . wp_generate_uuid4(), 'contact')), 'Expired or invalid token rejected');
    $GLOBALS['fcc_ts_reply'] = new WP_Error('timeout','Test timeout');
    ts_check(is_wp_error(fcc_verify_turnstile('timeout-' . wp_generate_uuid4(), 'contact')), 'Cloudflare outage fails closed');
    $GLOBALS['fcc_ts_reply'] = ts_response('not-json');
    ts_check(is_wp_error(fcc_verify_turnstile('invalidjson-' . wp_generate_uuid4(), 'contact')), 'Malformed Cloudflare response rejected');
    $GLOBALS['fcc_ts_reply'] = ts_response(['success'=>true],500);
    ts_check(is_wp_error(fcc_verify_turnstile('http500-' . wp_generate_uuid4(), 'contact')), 'HTTP error fails closed');
    $GLOBALS['fcc_ts_reply'] = ts_response(['success'=>true,'hostname'=>'attacker.example','action'=>'fcc_contact']);
    ts_check(is_wp_error(fcc_verify_turnstile('wronghost-' . wp_generate_uuid4(), 'contact')), 'Token from a different hostname rejected');
    $GLOBALS['fcc_ts_reply'] = ts_response(['success'=>true,'hostname'=>'127.0.0.1','action'=>'fcc_application']);
    ts_check(is_wp_error(fcc_verify_turnstile('wrongaction-' . wp_generate_uuid4(), 'contact')), 'Apply token cannot be reused for Contact');
    $GLOBALS['fcc_ts_reply'] = ts_response(['success'=>true,'hostname'=>'127.0.0.1','action'=>'fcc_contact']);
    $token = 'valid-' . wp_generate_uuid4();
    ts_check(fcc_verify_turnstile($token, 'contact') === true, 'Correct hostname and form action accepted');
    ts_check($GLOBALS['fcc_ts_body']['secret'] === $secret && $GLOBALS['fcc_ts_body']['response'] === $token && count($GLOBALS['fcc_ts_body']) === 2, 'Only secret and token sent to official Siteverify endpoint');
    $calls = $GLOBALS['fcc_ts_calls'];
    ts_check(is_wp_error(fcc_verify_turnstile($token,'contact')) && $GLOBALS['fcc_ts_calls'] === $calls, 'Immediate replay rejected locally before a second API call');
    wp_set_current_user(0);
    $data = ['kind'=>'contact','name'=>'Turnstile Test','email'=>'turnstile@example.test','subject'=>'Protected contact','message'=>'Disposable test record','request_id'=>'contact-' . wp_generate_uuid4()];
    $before = (int) wp_count_posts('fcc_enquiry')->private;
    ts_check(!ts_submit($data)['success'] && (int) wp_count_posts('fcc_enquiry')->private === $before, 'Direct contact request without verification cannot save a record');
    $GLOBALS['fcc_ts_reply'] = ts_response(['success'=>false]);
    ts_check(!ts_submit($data + ['turnstile_token'=>'forged-' . wp_generate_uuid4()])['success'] && (int) wp_count_posts('fcc_enquiry')->private === $before, 'Forged token cannot save a contact enquiry');
    $GLOBALS['fcc_ts_reply'] = ts_response(['success'=>true,'hostname'=>'127.0.0.1','action'=>'fcc_contact']);
    $data['turnstile_token'] = 'contact-' . wp_generate_uuid4();
    ts_check(ts_submit($data)['success'] && (int) wp_count_posts('fcc_enquiry')->private === $before+1, 'Verified contact enquiry is saved');
    $calls = $GLOBALS['fcc_ts_calls'];
    ts_check(ts_submit($data)['success'] && (int) wp_count_posts('fcc_enquiry')->private === $before+1 && $GLOBALS['fcc_ts_calls'] === $calls, 'Retry of a completed request stays idempotent without reusing token');
    $job = get_option('fcc_test_fixture')['jobs'][0];
    $apply = ['kind'=>'application','name'=>'Turnstile Applicant','email'=>'ts-applicant@example.test','phone'=>'+8801700000000','cv'=>'https://example.com/cv','job_id'=>$job,'request_id'=>'apply-' . wp_generate_uuid4()];
    $before = (int) wp_count_posts('fcc_application')->private;
    ts_check(!ts_submit($apply)['success'] && (int) wp_count_posts('fcc_application')->private === $before, 'Direct Apply request without verification cannot save an application');
    $GLOBALS['fcc_ts_reply'] = ts_response(['success'=>true,'hostname'=>'127.0.0.1','action'=>'fcc_application']);
    ts_check(ts_submit($apply + ['turnstile_token'=>'apply-' . wp_generate_uuid4()])['success'] && (int) wp_count_posts('fcc_application')->private === $before+1, 'Verified job application is saved');
    wp_set_current_user(get_user_by('login','fcc_testadmin')->ID);
    register_setting('fcc_turnstile_group','fcc_turnstile',['sanitize_callback'=>'fcc_sanitize_turnstile']);
    update_option('fcc_turnstile',['enabled'=>1,'site_key'=>$settings['site_key'],'new_secret'=>$secret]);
    ts_check(fcc_turnstile_secret() === $secret, 'WordPress Settings API saves encrypted Turnstile credentials');
    update_option('fcc_turnstile',['enabled'=>1,'site_key'=>$settings['site_key'],'new_secret'=>'']);
    ts_check(fcc_turnstile_secret() === $secret, 'Settings API keeps Secret Key on later blank saves');
    remove_filter('sanitize_option_fcc_turnstile','fcc_sanitize_turnstile');
    update_option('home','https://framecrafts.example');
    $bad = fcc_sanitize_turnstile(['enabled'=>1,'site_key'=>'1x00000000000000000000AA','new_secret'=>'1x0000000000000000000000000000000AA']);
    ts_check($bad['site_key'] === $settings['site_key'], 'Public test keys cannot be enabled on production domains');
    update_option('home',$original_home);
    $hr = get_user_by('login','fcc_hr_test'); wp_set_current_user($hr->ID); ob_start(); fcc_turnstile_settings_section(); $hidden = ob_get_clean();
    ts_check($hidden === '', 'Non-administrator cannot access Turnstile settings UI');
    update_option('fcc_turnstile',array_merge($settings,['enabled'=>0]));
    ts_check(!str_contains(do_shortcode('[fcc_contact]'),'data-fcc-turnstile') && fcc_verify_turnstile('', 'contact') === true, 'Disabling Turnstile removes widget and server requirement');
} finally {
    remove_filter('pre_http_request',$mock,10); remove_filter('sanitize_option_fcc_turnstile','fcc_sanitize_turnstile');
    update_option('home',$original_home);
    if ($original === null) delete_option('fcc_turnstile'); else update_option('fcc_turnstile',$original);
    $_POST = [];
}
echo 'TOTAL: ' . $GLOBALS['fcc_ts_checks'] . " Turnstile checks passed\n";

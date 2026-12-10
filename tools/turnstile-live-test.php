<?php
// Uses Cloudflare's documented public test keys, never production credentials.
$old = get_option('fcc_turnstile', null);
try {
    update_option('fcc_turnstile', ['enabled'=>1,'site_key'=>'1x00000000000000000000AA','secret_cipher'=>fcc_smtp_encrypt('1x0000000000000000000000000000000AA')]);
    foreach (['contact','application'] as $kind) {
        $result = fcc_verify_turnstile('XXXX.DUMMY.TOKEN.XXXX', $kind);
        if (is_wp_error($result)) throw new RuntimeException('Live ' . $kind . ' verification: ' . $result->get_error_message());
        echo 'PASS: live Cloudflare test-key verification for ' . $kind . "\n";
    }
    update_option('fcc_turnstile', ['enabled'=>1,'site_key'=>'2x00000000000000000000AB','secret_cipher'=>fcc_smtp_encrypt('2x0000000000000000000000000000000AA')]);
    $result = fcc_verify_turnstile('XXXX.DUMMY.TOKEN.XXXX','contact');
    if (!is_wp_error($result) || $result->get_error_code() !== 'verification_failed') throw new RuntimeException('Live rejection test did not return the expected failure.');
    echo "PASS: live Cloudflare failed-token response rejected\n";
} finally {
    if ($old === null) delete_option('fcc_turnstile'); else update_option('fcc_turnstile',$old);
}

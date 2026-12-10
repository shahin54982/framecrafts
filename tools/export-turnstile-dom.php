<?php
$old = get_option('fcc_turnstile', null);
try {
    update_option('fcc_turnstile',['enabled'=>1,'site_key'=>'test_public_site_key_12345','secret_cipher'=>fcc_smtp_encrypt('test_private_secret_key_12345')]);
    file_put_contents(dirname(__DIR__) . '/.test-env/turnstile-enabled.html', do_shortcode('[fcc_contact][fcc_jobs]'));
    update_option('fcc_turnstile',['enabled'=>0,'site_key'=>'','secret_cipher'=>'']);
    file_put_contents(dirname(__DIR__) . '/.test-env/turnstile-disabled.html', do_shortcode('[fcc_contact][fcc_jobs]'));
    echo "Exported real WordPress form markup for DOM tests.\n";
} finally { if ($old === null) delete_option('fcc_turnstile'); else update_option('fcc_turnstile',$old); }

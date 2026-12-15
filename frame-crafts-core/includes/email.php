<?php
if (!defined('ABSPATH')) { exit; }

function fcc_outgoing_email($message) {
    return '<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="margin:0;background:#f2f6f4;color:#13372b;font-family:Arial,Helvetica,sans-serif;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:28px 12px;"><table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#fff;border:1px solid #dfe9e4;border-radius:14px;overflow:hidden;"><tr><td style="padding:28px 24px;background:#103c2e;color:#fff;font-size:24px;font-weight:bold;">' . esc_html(get_bloginfo('name')) . '</td></tr><tr><td style="padding:28px 24px;font-size:15px;line-height:26px;overflow-wrap:anywhere;">' . nl2br(esc_html($message)) . '</td></tr><tr><td style="padding:18px 24px;border-top:1px solid #e6eeeb;color:#657b73;font-size:12px;line-height:20px;">Reply to this email to continue the conversation.<br><a href="' . esc_url(home_url('/')) . '" style="color:#26724e;">' . esc_html(get_bloginfo('name')) . '</a></td></tr></table></td></tr></table></body></html>';
}

/** Self-contained table layout and inline styles for mail clients, without remote assets. */
function fcc_notification_email($id) {
    $application = get_post_type($id) === 'fcc_application';
    $heading = $application ? 'A new application is here.' : 'You have a new enquiry.';
    $intro = $application ? 'A candidate has applied to join your team. Review their details below.' : 'Someone reached out through your website. Their details and message are below.';
    $fields = $application
        ? ['name' => 'Full name', 'email' => 'Email address', 'phone' => 'Phone number', 'job_title' => 'Position', 'cv' => 'CV / Portfolio']
        : ['name' => 'Full name', 'email' => 'Email address', 'subject' => 'Subject'];
    if (get_post_type($id) === 'fcc_investor') {
        $heading = 'New investor inquiry';
        $fields = ['name' => 'Full name', 'email' => 'Work email', 'organization' => 'Organization / fund', 'subject' => 'Area of interest'];
    }
    $rows = '';
    foreach ($fields as $key => $label) {
        $raw = (string) fcc_meta($id, $key);
        $value = $raw !== '' ? esc_html($raw) : 'Not provided';
        if ($key === 'email' && is_email($raw)) {
            $value = '<a href="' . esc_url('mailto:' . $raw) . '" style="color:#1670e8;text-decoration:underline;word-break:break-word;">' . esc_html($raw) . '</a>';
        } elseif ($key === 'cv' && $raw !== '' && preg_match('#^https?://#i', $raw) && esc_url($raw)) {
            $value = '<a href="' . esc_url($raw, ['http', 'https']) . '" style="color:#1670e8;text-decoration:underline;word-break:break-word;">' . esc_html($raw) . '</a>';
        }
        $rows .= '<tr><td style="padding:14px 0;border-bottom:1px solid #e6eeeb;font-size:14px;line-height:22px;word-break:break-word;"><span style="display:block;font-size:11px;line-height:18px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#657b73;">' . esc_html($label) . '</span>' . $value . '</td></tr>';
    }
    if ($application && fcc_meta($id, 'cv_filename')) {
        $rows .= '<tr><td style="padding:14px 0;border-bottom:1px solid #e6eeeb;font-size:14px;line-height:22px;"><strong>Uploaded PDF CV:</strong> ' . esc_html(fcc_meta($id, 'cv_filename')) . '<br>Sign in using the dashboard button below to download the CV.</td></tr>';
    }
    $note = (string) fcc_meta($id, $application ? 'note' : 'message');
    $date = get_post_datetime($id);
    $received = $date ? wp_date(get_option('date_format') . ' · ' . get_option('time_format'), $date->getTimestamp(), wp_timezone()) : '';
    $manage = admin_url('post.php?post=' . absint($id) . '&action=edit');
    $site = home_url('/');
    ob_start();
    ?>
<!doctype html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?php echo esc_html($heading); ?></title></head>
<body style="margin:0;padding:0;background-color:#f2f6f4;color:#13372b;font-family:Arial,Helvetica,sans-serif;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;"><?php echo esc_html($heading . ' ' . $intro); ?></div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f2f6f4;"><tr><td align="center" style="padding:28px 12px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #dfe9e4;border-radius:16px;overflow:hidden;">
<tr><td bgcolor="#103c2e" style="padding:28px 24px;background-color:#103c2e;color:#ffffff;"><a href="<?php echo esc_url($site); ?>" style="color:#ffffff;text-decoration:none;font-size:23px;font-weight:bold;letter-spacing:-0.5px;"><?php echo esc_html(get_bloginfo('name')); ?><span style="color:#85d1af;">.</span></a><p style="margin:8px 0 0;font-size:11px;line-height:18px;letter-spacing:2px;color:#c3e2d3;">WEBSITE NOTIFICATIONS</p></td></tr>
<tr><td style="padding:28px 24px 0;"><span style="display:inline-block;padding:6px 10px;background-color:#eaf5ee;border-radius:5px;font-size:11px;font-weight:bold;letter-spacing:1px;color:#206747;"><?php echo $application ? 'JOB APPLICATION' : (get_post_type($id) === 'fcc_investor' ? 'INVESTOR INQUIRY' : 'CONTACT ENQUIRY'); ?></span><h1 style="margin:18px 0 10px;font-size:26px;line-height:34px;color:#103c2e;"><?php echo esc_html($heading); ?></h1><p style="margin:0;font-size:14px;line-height:23px;color:#60756c;"><?php echo esc_html($intro); ?></p><p style="margin:16px 0 0;font-size:12px;line-height:20px;color:#718279;">#<?php echo absint($id); ?> &nbsp;·&nbsp; <?php echo esc_html($received); ?></p></td></tr>
<tr><td style="padding:8px 24px 24px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="table-layout:fixed;"><?php echo wp_kses_post($rows); ?></table></td></tr>
<tr><td style="padding:0 24px 26px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="table-layout:fixed;background-color:#f4f8f6;border-left:3px solid #27835b;"><tr><td style="padding:18px;font-size:14px;line-height:24px;color:#294c3d;word-break:break-word;"><p style="margin:0 0 8px;font-size:11px;font-weight:bold;letter-spacing:1px;color:#537263;"><?php echo $application ? 'COVER NOTE' : 'MESSAGE'; ?></p><?php echo $note !== '' ? nl2br(esc_html($note)) : 'Not provided'; ?></td></tr></table></td></tr>
<tr><td style="padding:0 24px 28px;"><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td bgcolor="#1670e8" style="border-radius:7px;background-color:#1670e8;mso-padding-alt:14px 20px;"><a href="<?php echo esc_url($manage); ?>" style="display:inline-block;padding:14px 20px;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;">View in Dashboard &rarr;</a></td></tr></table><p style="margin:16px 0 0;font-size:12px;line-height:20px;color:#6c7e74;">Reply to this email to contact the <?php echo $application ? 'applicant' : 'sender'; ?> directly. Dashboard access requires signing in.</p></td></tr>
<tr><td style="padding:20px 24px;border-top:1px solid #e6eeeb;font-size:11px;line-height:19px;color:#75857c;">This notification was sent by <?php echo esc_html(get_bloginfo('name')); ?>.<br><a href="<?php echo esc_url($site); ?>" style="color:#45785d;text-decoration:underline;"><?php echo esc_html(wp_parse_url($site, PHP_URL_HOST)); ?></a></td></tr>
</table></td></tr></table></body></html>
    <?php
    return ob_get_clean();
}

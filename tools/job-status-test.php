<?php
// Disposable local WordPress only; fixtures are removed on completion.
wp_set_current_user(get_user_by('login', 'fcc_testadmin')->ID);
$GLOBALS['fcc_job_checks'] = 0;
function job_check($ok, $label) { if (!$ok) { throw new RuntimeException('FAIL: ' . $label); } $GLOBALS['fcc_job_checks']++; echo 'PASS: ' . $label . "\n"; }
function job_markup($category) { return do_shortcode('[fcc_jobs category="' . $category . '"]'); }
$ids = []; $term = 0;
try {
    $category = wp_insert_term('Job status test ' . wp_generate_uuid4(), 'fcc_department'); $term = $category['term_id'];
    foreach (['open' => 'Senior Frame Designer', 'closed' => 'Sales Executive', 'expired' => 'Production Supervisor', 'closed_future' => 'Lead and Development Officer', 'draft' => 'Hidden draft position'] as $key => $title) {
        $id = wp_insert_post(['post_type' => 'fcc_job', 'post_status' => $key === 'draft' ? 'draft' : 'publish', 'post_title' => $title, 'menu_order' => count($ids)]); $ids[$key] = $id;
        wp_set_object_terms($id, [$term], 'fcc_department');
        foreach (['location' => $key === 'closed_future' ? '136 New Circular Road, Dhaka 1205, Bangladesh' : 'Factory Office', 'employment_type' => 'Full-time', 'experience' => '3+ Years Exp.', 'responsibilities' => "Plan and execute marketing campaigns.\nCoordinate with the team.", 'requirements' => "Strong planning skills.\nGood communication skills."] as $meta => $value) { update_post_meta($id, '_fcc_' . $meta, $value); }
        update_post_meta($id, '_fcc_status', in_array($key, ['closed', 'closed_future'], true) ? 'closed' : 'open');
        foreach (['salary' => 'BDT 25,000–35,000', 'salary_negotiable' => '1', 'vacancies' => '2', 'benefits' => "Festival bonuses\nPaid leave\nTraining opportunities"] as $meta => $value) { update_post_meta($id, '_fcc_' . $meta, $value); }
        if ($key === 'expired') { update_post_meta($id, '_fcc_deadline', wp_date('Y-m-d', time() - DAY_IN_SECONDS, wp_timezone())); }
        if ($key === 'closed_future') { update_post_meta($id, '_fcc_deadline', wp_date('Y-m-d', time() + DAY_IN_SECONDS, wp_timezone())); }
    }
    $html = job_markup($term);
    job_check(count(fcc_query('jobs', ['category' => $term])) === 4, 'All four published jobs are listed regardless of hiring status');
    job_check(str_contains($html, 'Sales Executive') && str_contains($html, 'Production Supervisor'), 'Closed and expired job titles remain visible');
    job_check(!str_contains($html, 'Hidden draft position'), 'Draft position remains hidden');
    job_check(substr_count($html, 'data-fcc-details ') === 4, 'View Details remains available on every published job');
    job_check(substr_count($html, 'class="btn fcc-job-closed" disabled') === 3, 'Closed and expired jobs have disabled Closed buttons');
    job_check(substr_count($html, 'data-fcc-apply=') === 1, 'Only open job has an application trigger');
    job_check(str_contains($html, '<option value="' . $ids['open'] . '">') && !str_contains($html, '<option value="' . $ids['closed'] . '">'), 'Application selector includes open positions only');
    job_check(fcc_job_open($ids['open']) && !fcc_job_open($ids['closed']), 'No deadline keeps open job open and closed job closed');
    job_check(!fcc_job_open($ids['closed_future']), 'Future deadline does not reopen manually closed job');
    job_check(!fcc_job_open($ids['expired']), 'Past deadline blocks applications');
    $request = ['kind' => 'application', 'name' => 'Test Candidate', 'email' => 'candidate@example.test', 'request_id' => wp_generate_uuid4(), 'phone' => '+8801700000000', 'cv' => 'https://example.org/cv', 'note' => ''];
    foreach (['closed', 'expired', 'closed_future'] as $key) { $result = fcc_validate_submission($request + ['job_id' => $ids[$key]]); job_check(is_wp_error($result) && $result->get_error_code() === 'job', 'Server rejects direct application to ' . $key . ' position'); }
    $custom = do_shortcode('[fcc_jobs category="' . $term . '" closed_label="Applications closed"]');
    job_check(substr_count($custom, '>Applications closed</button>') === 3, 'Custom Closed label is supported');
    file_put_contents(dirname(__DIR__) . '/.test-env/job-status-markup.html', $html);
    file_put_contents(dirname(__DIR__) . '/.test-env/job-status-preview.html', '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="../frame-crafts-core/assets/fonts.css"><link rel="stylesheet" href="../frame-crafts-core/assets/frontend.css"><style>body{padding:40px 16px;margin:0}</style></head><body>' . $html . '<script src="../frame-crafts-core/assets/frontend.js"></script></body></html>');
    update_post_meta($ids['open'], '_fcc_status', 'closed'); $all_closed = job_markup($term);
    job_check(substr_count($all_closed, 'class="btn fcc-job-closed" disabled') === 4 && !str_contains($all_closed, 'modal-overlay'), 'All-closed listing stays visible without an application modal');
    $control = \Elementor\Plugin::$instance->widgets_manager->get_widget_types('fcc-jobs')->get_controls()['closed_label'];
    job_check($control['default'] === 'Closed', 'Elementor exposes configurable Closed button text');
    echo 'TOTAL: ' . $GLOBALS['fcc_job_checks'] . " job visibility checks passed\n";
} finally { foreach ($ids as $id) { wp_delete_post($id, true); } if ($term) { wp_delete_term($term, 'fcc_department'); } }

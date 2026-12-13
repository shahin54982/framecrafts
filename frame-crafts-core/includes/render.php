<?php
if (!defined('ABSPATH')) { exit; }
/** Explicit markup policy for the locally generated metadata and social icons. */
function fcc_allowed_inline_html() {
    $allowed = wp_kses_allowed_html('post');
    $allowed['svg'] = ['class' => true, 'viewbox' => true, 'aria-hidden' => true, 'focusable' => true, 'fill' => true, 'xmlns' => true];
    $allowed['path'] = ['d' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true];
    $allowed['circle'] = ['cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true];
    $allowed['ellipse'] = ['cx' => true, 'cy' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true];
    $allowed['rect'] = ['x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true];
    return $allowed;
}
function fcc_icon($name) {
    $paths = [
        'location' => '<path d="M12 22s8-7 8-14A8 8 0 0 0 4 8c0 7 8 14 8 14Z"/><circle cx="12" cy="8" r="2.5" fill="white"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2" stroke="white" stroke-width="2" fill="none"/>',
        'briefcase' => '<path d="M8 3h8v4h5a2 2 0 0 1 2 2v11H1V9a2 2 0 0 1 2-2h5V3Zm2 2v2h4V5h-4Z"/><path d="M1 12h22M10 12v3h4v-3" stroke="white" fill="none"/>',
        'calendar' => '<path d="M3 4h18v18H3V4Z"/><path d="M7 1v6M17 1v6M3 10h18" stroke="white" stroke-width="2"/>',
    ];
    return '<svg class="fcc-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
}
function fcc_event_matches_scope($id, $scope = 'upcoming', $now = null) {
    $start = fcc_event_timestamp($id);
    if (!$start) { return false; }
    $end = max($start, fcc_event_timestamp($id, true));
    $now = $now ?? time();
    return $scope === 'all' || ($scope === 'past' ? $end < $now : $end >= $now);
}
function fcc_query($kind, $settings = []) {
    $args = ['post_type' => $kind === 'jobs' ? 'fcc_job' : 'fcc_event', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC']];
    $tax = $kind === 'jobs' ? 'fcc_department' : 'fcc_event_category';
    if (!empty($settings['category'])) { $args['tax_query'] = [['taxonomy' => $tax, 'field' => 'term_id', 'terms' => absint($settings['category'])]]; }
    $posts = get_posts($args);
    if ($kind !== 'jobs') {
        $now = time(); $scope = $settings['scope'] ?? 'upcoming';
        $posts = array_filter($posts, function ($post) use ($scope, $now) {
            return fcc_event_matches_scope($post->ID, $scope, $now);
        });
        usort($posts, function ($a, $b) use ($scope) {
            $order = fcc_event_timestamp($a->ID) <=> fcc_event_timestamp($b->ID);
            return $scope === 'past' ? -$order : $order;
        });
    }
    $limit = isset($settings['limit']) ? absint($settings['limit']) : 0;
    return array_values($limit ? array_slice($posts, 0, $limit) : $posts);
}
function fcc_render($kind, $settings = []) {
    fcc_assets();
    $uid = wp_unique_id('fcc-');
    echo '<div class="fcc fcc-' . esc_attr($kind) . '" data-fcc-widget="' . esc_attr($kind) . '" id="' . esc_attr($uid) . '">';
    switch ($kind) {
        case 'jobs': fcc_render_jobs($settings, $uid); break;
        case 'featured': fcc_render_featured($settings); break;
        case 'events': fcc_render_events($settings); break;
        case 'gallery': fcc_render_gallery($settings); break;
        case 'images': fcc_render_images($settings); break;
        case 'team': fcc_render_team($settings); break;
        case 'contact': fcc_render_form('contact', [], $uid, $settings); break;
    }
    echo '</div>';
}
function fcc_filters($posts, $taxonomy, $all) {
    $terms = [];
    foreach ($posts as $post) {
        $items = get_the_terms($post->ID, $taxonomy);
        if (is_array($items)) { foreach ($items as $term) { $terms[$term->term_id] = $term; } }
    }
    if (!$terms) { return; }
    ksort($terms, SORT_NUMERIC);
    echo '<div class="job-filters" role="group" aria-label="' . esc_attr($taxonomy === 'fcc_department' ? 'Filter jobs by department' : 'Filter events by category') . '"><button type="button" class="filter-btn active" data-fcc-filter="all" aria-pressed="true">' . esc_html($all) . '</button>';
    foreach ($terms as $term) { echo '<button type="button" class="filter-btn" data-fcc-filter="' . (int) $term->term_id . '" aria-pressed="false">' . esc_html($term->name) . '</button>'; }
    echo '</div>';
}
function fcc_categories($id, $taxonomy) {
    $terms = get_the_terms($id, $taxonomy);
    return is_array($terms) ? implode(' ', array_map(function ($term) { return (int) $term->term_id; }, $terms)) : '';
}
function fcc_lines($text) {
    echo '<ul>';
    foreach (preg_split('/\r\n|\r|\n/', $text) as $line) { if (trim($line) !== '') { echo '<li>' . esc_html(trim($line)) . '</li>'; } }
    echo '</ul>';
}
function fcc_render_jobs($settings, $uid) {
    $jobs = fcc_query('jobs', $settings);
    if (!$jobs) { echo '<p class="fcc-empty">' . esc_html($settings['empty_text'] ?? 'There are no positions listed at the moment. Please check back soon.') . '</p>'; return; }
    if (($settings['show_filters'] ?? 'yes') === 'yes') { fcc_filters($jobs, 'fcc_department', $settings['all_label'] ?? 'All Positions'); }
    echo '<div class="job-list">';
    foreach ($jobs as $job) {
        $details = $uid . '-details-' . $job->ID;
        echo '<article class="job-item job-card" data-fcc-card data-fcc-categories="' . esc_attr(fcc_categories($job->ID, 'fcc_department')) . '"><div class="job-top"><div class="job-info"><h3>' . esc_html($job->post_title) . '</h3><p>';
        $meta = [];
        foreach (['location' => 'location', 'employment_type' => 'clock', 'experience' => 'briefcase'] as $key => $icon) {
            if (fcc_meta($job->ID, $key)) { $meta[] = '<span>' . fcc_icon($icon) . ' ' . esc_html(fcc_meta($job->ID, $key)) . '</span>'; }
        }
        echo wp_kses(implode(' <span aria-hidden="true">·</span> ', $meta), fcc_allowed_inline_html());
        echo '</p>';
        $salary = fcc_meta($job->ID, 'salary');
        if (fcc_meta($job->ID, 'salary_negotiable') === '1') { $salary = $salary ? $salary . ' (Negotiable)' : 'Negotiable'; }
        $extra = [];
        if ($salary) { $extra[] = '<span><strong>Salary:</strong> ' . esc_html($salary) . '</span>'; }
        if (fcc_meta($job->ID, 'vacancies')) { $extra[] = '<span><strong>Vacancies:</strong> ' . esc_html(fcc_meta($job->ID, 'vacancies')) . '</span>'; }
        $deadline = fcc_meta($job->ID, 'deadline');
        if ($deadline && fcc_valid_date($deadline)) { $extra[] = '<span><strong>Deadline:</strong> ' . esc_html(wp_date(get_option('date_format'), (new DateTimeImmutable($deadline, wp_timezone()))->getTimestamp(), wp_timezone())) . '</span>'; }
        $extra[] = '<span class="fcc-job-status ' . (fcc_job_open($job->ID) ? 'is-open' : 'is-closed') . '">' . (fcc_job_open($job->ID) ? 'Open' : 'Closed') . '</span>';
        echo '<div class="fcc-job-extra">' . wp_kses(implode('', $extra), fcc_allowed_inline_html()) . '</div></div><div class="job-actions"><button type="button" class="btn-outline" data-fcc-details aria-expanded="false" aria-controls="' . esc_attr($details) . '" data-open-label="' . esc_attr($settings['details_label'] ?? 'View Details') . '" data-close-label="' . esc_attr($settings['hide_label'] ?? 'Hide Details') . '">' . esc_html($settings['details_label'] ?? 'View Details') . '</button>';
        if (fcc_job_open($job->ID)) {
            echo '<button type="button" class="btn btn-primary" data-fcc-apply="' . (int) $job->ID . '">' . esc_html($settings['apply_label'] ?? 'Apply') . '</button>';
        } else {
            echo '<button type="button" class="btn fcc-job-closed" disabled aria-disabled="true">' . esc_html($settings['closed_label'] ?? 'Closed') . '</button>';
        }
        echo '</div></div><div class="job-details" id="' . esc_attr($details) . '" hidden><div class="job-details-grid"><div><h4>Key Responsibilities</h4>';
        fcc_lines(fcc_meta($job->ID, 'responsibilities'));
        echo '</div><div><h4>Requirements</h4>'; fcc_lines(fcc_meta($job->ID, 'requirements'));
        echo '</div></div>';
        if (trim(fcc_meta($job->ID, 'benefits')) !== '') { echo '<div class="fcc-job-benefits"><h4>Benefits</h4>'; fcc_lines(fcc_meta($job->ID, 'benefits')); echo '</div>'; }
        echo '</div></article>';
    }
    echo '</div>';
    $open_jobs = array_values(array_filter($jobs, function ($job) { return fcc_job_open($job->ID); }));
    if (!$open_jobs) { return; }
    echo '<div class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="' . esc_attr($uid) . '-modal-title" hidden><div class="modal-box" tabindex="-1"><button type="button" class="modal-close" data-fcc-close aria-label="Close application form">×</button><div class="modal-header"><span class="section-tag">' . esc_html($settings['modal_tag'] ?? 'Apply Now') . '</span><h2 id="' . esc_attr($uid) . '-modal-title">' . esc_html($settings['modal_title'] ?? 'Submit Your Application') . '</h2><p>' . esc_html($settings['modal_description'] ?? 'Fill out the form below and our HR team will reach out.') . '</p></div>';
    fcc_render_form('application', $open_jobs, $uid, $settings);
    echo '</div></div>';
}
function fcc_form_field($uid, $key, $label, $type, $placeholder, $required = true, $max = 200) {
    $id = $uid . '-' . $key;
    echo '<div class="form-group"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
    $attrs = ' id="' . esc_attr($id) . '" name="' . esc_attr($key) . '" placeholder="' . esc_attr($placeholder) . '" maxlength="' . (int) $max . '"' . ($required ? ' required' : '');
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribute values in $attrs are individually escaped immediately above; escaping the assembled attributes would corrupt the form.
    if ($type === 'textarea') { echo '<textarea rows="' . ($key === 'message' ? '5' : '3') . '"' . $attrs . '></textarea>'; }
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs contains only static names and escaped values from this function.
    else { echo '<input type="' . esc_attr($type) . '"' . $attrs . (in_array($key, ['name', 'email', 'phone'], true) ? ' autocomplete="' . esc_attr($key === 'phone' ? 'tel' : $key) . '"' : '') . '>'; }
    echo '</div>';
}
function fcc_render_form($kind, $jobs, $uid, $settings) {
    $application = $kind === 'application';
    echo '<form class="fcc-form ' . ($application ? 'emp-form' : 'contact-form') . '"' . ($application ? ' enctype="multipart/form-data"' : '') . ' data-fcc-form="' . esc_attr($kind) . '"><input type="hidden" name="kind" value="' . esc_attr($kind) . '"><div class="fcc-honeypot" aria-hidden="true"><label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
    if ($application) { echo '<div class="emp-form-grid">'; }
    fcc_form_field($uid, 'name', $application ? 'Full Name' : 'Name', 'text', 'Your full name');
    fcc_form_field($uid, 'email', $application ? 'Email Address' : 'Email', 'email', 'you@example.com', true, 254);
    if ($application) {
        fcc_form_field($uid, 'phone', 'Phone Number', 'tel', '+880 1XXX-XXXXXX', true, 40);
        echo '<div class="form-group"><label for="' . esc_attr($uid) . '-position">Position</label><select name="job_id" id="' . esc_attr($uid) . '-position" required><option value="">Select a position</option>';
        foreach ($jobs as $job) { echo '<option value="' . (int) $job->ID . '">' . esc_html($job->post_title) . '</option>'; }
        echo '</select></div></div>';
        fcc_form_field($uid, 'cv', 'CV / Portfolio Link (or upload a PDF below)', 'url', 'https://...', false, 2000);
        echo '<div class="form-group"><label for="' . esc_attr($uid) . '-cv-file">Upload CV (PDF)</label><input type="file" name="cv_file" id="' . esc_attr($uid) . '-cv-file" accept="application/pdf,.pdf" aria-describedby="' . esc_attr($uid) . '-cv-help"><p class="fcc-file-help" id="' . esc_attr($uid) . '-cv-help">Provide a CV link or upload a PDF (maximum 2 MB). Uploaded files are accessible only to authorised staff.</p></div>';
        fcc_form_field($uid, 'note', 'Brief Cover Note', 'textarea', 'Tell us briefly about your relevant experience...', false, 10000);
    } else {
        fcc_form_field($uid, 'subject', 'Subject', 'text', 'How can we help?', true, 250);
        fcc_form_field($uid, 'message', 'Message', 'textarea', 'Write your message here...', true, 20000);
    }
    fcc_render_turnstile($kind);
    echo '<button type="submit" class="btn btn-primary' . ($application ? '' : ' btn-block') . '">' . esc_html($settings['submit_label'] ?? ($application ? 'Submit Application' : 'Submit')) . '</button><p class="form-status" role="status" aria-live="polite" tabindex="-1"></p><noscript>Please enable JavaScript to submit this form.</noscript></form>';
}
function fcc_event_meta($id, $featured = false) {
    $start = fcc_event_timestamp($id); $end = fcc_event_timestamp($id, true);
    $parts = [];
    if ($featured) { $parts[] = fcc_icon('calendar') . ' ' . esc_html(wp_date('F j, Y', $start, wp_timezone())); }
    $time = fcc_meta($id, 'start_time') ? wp_date('g:i A', $start, wp_timezone()) : '';
    if (fcc_meta($id, 'end_time')) { $time .= ' – ' . wp_date(fcc_meta($id, 'end_date') && fcc_meta($id, 'end_date') !== fcc_meta($id, 'date') ? 'M j, g:i A' : 'g:i A', $end, wp_timezone()); }
    $venue = fcc_meta($id, 'venue');
    if ($featured) {
        if ($time) { $parts[] = fcc_icon('clock') . ' ' . esc_html($time); }
        if ($venue) { $parts[] = fcc_icon('location') . ' ' . esc_html($venue); }
    } else {
        if ($venue) { $parts[] = fcc_icon('location') . ' ' . esc_html($venue); }
        if ($time) { $parts[] = fcc_icon('clock') . ' ' . esc_html($time); }
    }
    echo '<div class="' . ($featured ? 'featured-meta' : 'event-meta') . '">';
    echo wp_kses(implode($featured ? '' : ' <span aria-hidden="true">·</span> ', array_map(function ($part) { return '<span>' . $part . '</span>'; }, $parts)), fcc_allowed_inline_html());
    echo '</div>';
}
function fcc_render_featured($settings) {
    $id = absint($settings['event_id'] ?? 0);
    $scope = in_array($settings['scope'] ?? '', ['upcoming', 'past', 'all'], true) ? $settings['scope'] : 'upcoming';
    $posts = $id ? [get_post($id)] : fcc_query('events', ['scope' => $scope]);
    $posts = array_values(array_filter($posts, function ($post) use ($scope, $settings) {
        return $post && $post->post_type === 'fcc_event' && $post->post_status === 'publish' && fcc_event_matches_scope($post->ID, $scope)
            && (($settings['featured_only'] ?? '') !== 'yes' || fcc_meta($post->ID, 'featured') === '1');
    }));
    if (!$posts) { echo '<p class="fcc-empty">' . esc_html($settings['empty_text'] ?? 'No featured event is currently scheduled.') . '</p>'; return; }
    if ($scope === 'past') { fcc_render_event_images($posts, $settings); return; }
    $limit = absint($settings['limit'] ?? 0);
    if ($limit) { $posts = array_slice($posts, 0, $limit); }
    $count = count($posts); $interval = max(3, min(30, (int) ($settings['slide_interval'] ?? 5)));
    echo '<section class="fcc-event-slider" data-fcc-slider data-autoplay="' . (($settings['autoplay'] ?? 'yes') === 'yes' ? 'yes' : 'no') . '" data-interval="' . absint($interval) . '" aria-label="Events" aria-roledescription="carousel" tabindex="0"><div class="fcc-slides">';
    foreach ($posts as $index => $post) {
        echo '<div data-fcc-slide role="group" aria-roledescription="slide" aria-label="' . esc_attr(($index + 1) . ' of ' . $count) . '"' . ($index ? ' hidden' : '') . '>';
        fcc_render_featured_card($post->ID, $settings); echo '</div>';
    }
    echo '</div>';
    if ($count > 1) {
        echo '<div class="fcc-slider-controls"><button type="button" data-fcc-slide-prev aria-label="Previous event">&#8249;</button><div class="fcc-slider-dots" role="group" aria-label="Choose event">';
        foreach ($posts as $index => $post) { echo '<button type="button" data-fcc-slide-to="' . absint($index) . '" aria-label="' . esc_attr('Show event ' . ($index + 1) . ': ' . $post->post_title) . '" aria-current="' . ($index ? 'false' : 'true') . '"></button>'; }
        echo '</div><button type="button" data-fcc-slide-next aria-label="Next event">&#8250;</button><button type="button" class="fcc-slider-play" data-fcc-slide-play aria-label="Pause automatic slides">Pause</button></div><span class="screen-reader-text" data-fcc-slide-status aria-live="polite" aria-atomic="true"></span>';
    }
    echo '</section>';
}
function fcc_render_featured_card($id, $settings) {
    echo '<article class="featured-event"><div class="featured-event-media">' . get_the_post_thumbnail($id, 'large', ['loading' => 'lazy']) . '</div><div class="featured-event-body"><span class="section-tag">' . esc_html($settings['featured_label'] ?? 'Featured Event') . '</span><h3>' . esc_html(get_the_title($id)) . '</h3><p>' . nl2br(esc_html(fcc_meta($id, 'description'))) . '</p>';
    fcc_event_meta($id, true); echo '</div></article>';
}
function fcc_render_events($settings) {
    $posts = fcc_query('events', $settings);
    if (!$posts) { echo '<p class="fcc-empty">' . esc_html($settings['empty_text'] ?? 'No events to show at the moment.') . '</p>'; return; }
    if (($settings['show_filters'] ?? 'yes') === 'yes') { fcc_filters($posts, 'fcc_event_category', $settings['all_label'] ?? 'All Events'); }
    echo '<div class="event-grid">';
    foreach ($posts as $post) {
        $id = $post->ID; $start = fcc_event_timestamp($id); $terms = get_the_terms($id, 'fcc_event_category');
        echo '<article class="event-card" data-fcc-card data-fcc-categories="' . esc_attr(fcc_categories($id, 'fcc_event_category')) . '"><div class="date-badge"><span class="day">' . esc_html(wp_date('d', $start, wp_timezone())) . '</span><span class="month">' . esc_html(wp_date('M', $start, wp_timezone())) . '</span><span class="year">' . esc_html(wp_date('Y', $start, wp_timezone())) . '</span></div><div class="event-info"><span class="event-tag">' . esc_html(is_array($terms) ? implode(', ', wp_list_pluck($terms, 'name')) : '') . '</span><h3>' . esc_html($post->post_title) . '</h3><p>' . nl2br(esc_html(fcc_meta($id, 'description'))) . '</p>';
        fcc_event_meta($id); echo '</div></article>';
    }
    echo '</div>';
}
function fcc_render_gallery($settings) {
    $id = absint($settings['event_id'] ?? 0);
    $scope = in_array($settings['scope'] ?? '', ['upcoming', 'past', 'all'], true) ? $settings['scope'] : 'past';
    $query = ['scope' => $scope, 'category' => $settings['category'] ?? ''];
    $posts = $id ? [get_post($id)] : fcc_query('events', $query);
    $posts = array_values(array_filter($posts, function ($post) use ($scope) { return $post && $post->post_type === 'fcc_event' && $post->post_status === 'publish' && fcc_event_matches_scope($post->ID, $scope); }));
    fcc_render_event_images($posts, $settings);
}
function fcc_render_event_images($posts, $settings) {
    $images = [];
    $sources = [];
    foreach ($posts as $post) {
        if (!$post || $post->post_type !== 'fcc_event' || $post->post_status !== 'publish') { continue; }
        $event_images = array_filter(array_map('absint', explode(',', fcc_meta($post->ID, 'gallery'))), 'wp_attachment_is_image');
        if (!$event_images && wp_attachment_is_image(get_post_thumbnail_id($post->ID))) { $event_images = [get_post_thumbnail_id($post->ID)]; }
        foreach ($event_images as $image) {
            $images[$image] = $image;
            $sources[$image] = array_unique(array_merge($sources[$image] ?? [], array_filter(explode(' ', fcc_categories($post->ID, 'fcc_event_category')))));
        }
    }
    $limit = absint($settings['limit'] ?? 0); if ($limit) { $images = array_slice($images, 0, $limit); }
    if (!$images) { echo '<p class="fcc-empty">' . esc_html($settings['empty_text'] ?? 'Event highlights will appear here.') . '</p>'; return; }
    if (($settings['show_filters'] ?? 'yes') === 'yes') { fcc_filters($posts, 'fcc_event_category', $settings['all_label'] ?? 'All Past Events'); }
    echo '<div class="gallery-grid">';
    foreach ($images as $image) { fcc_gallery_image($image, $settings, implode(' ', $sources[$image])); }
    echo '</div>';
}
function fcc_render_images($settings) {
    $images = $settings['images'] ?? [];
    if (is_string($images)) { $images = array_map(function ($id) { return ['id' => absint($id)]; }, explode(',', $images)); }
    $ids = [];
    if (is_array($images)) { foreach ($images as $image) { if (is_array($image) && !empty($image['id']) && wp_attachment_is_image(absint($image['id']))) { $ids[] = absint($image['id']); } } }
    if (!$ids) { echo '<p class="fcc-empty">' . esc_html($settings['empty_text'] ?? 'Select images to create your gallery.') . '</p>'; return; }
    echo '<div class="gallery-grid">';
    foreach ($ids as $id) { fcc_gallery_image($id, $settings); }
    echo '</div>';
}
function fcc_gallery_image($id, $settings, $categories = null) {
    $image = wp_get_attachment_image($id, 'large', false, ['loading' => 'lazy']);
    if (!$image) { return; }
    echo '<div class="gallery-item"' . ($categories !== null ? ' data-fcc-card data-fcc-categories="' . esc_attr($categories) . '"' : '') . '>';
    $lightbox = ($settings['lightbox'] ?? 'yes') === 'yes';
    $url = wp_get_attachment_image_url($id, 'full');
    if ($lightbox && $url) {
        $alt = get_post_meta($id, '_wp_attachment_image_alt', true);
        $caption = wp_strip_all_tags(wp_get_attachment_caption($id) ?: $alt);
        echo '<a class="fcc-gallery-link" href="' . esc_url($url) . '" data-fcc-lightbox data-elementor-open-lightbox="no" data-fcc-caption="' . esc_attr($caption) . '" aria-haspopup="dialog" aria-label="' . esc_attr($alt ? 'View image: ' . $alt : 'View full-size image') . '">' . wp_kses_post($image) . '</a>';
    } else { echo wp_kses_post($image); }
    echo '</div>';
}
function fcc_render_team($settings) {
    $args = ['post_type' => 'fcc_member', 'post_status' => 'publish', 'posts_per_page' => absint($settings['limit'] ?? 0) ?: -1, 'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC']];
    $selected = $settings['member_ids'] ?? [];
    if (is_string($selected)) { $selected = explode(',', $selected); }
    if (is_array($selected) && array_filter(array_map('absint', $selected))) { $args['post__in'] = array_filter(array_map('absint', $selected)); }
    $members = get_posts($args);
    if (!$members) { echo '<p class="fcc-empty">' . esc_html($settings['empty_text'] ?? 'Our team will be introduced here soon.') . '</p>'; return; }
    if (($settings['show_heading'] ?? 'yes') === 'yes' && ($settings['heading_text'] ?? 'Leadership Team') !== '') { echo '<div class="fcc-team-heading"><h2>' . esc_html($settings['heading_text'] ?? 'Leadership Team') . '</h2><span aria-hidden="true"></span></div>'; }
    echo '<div class="team-grid">';
    foreach ($members as $member) {
        $image = get_the_post_thumbnail($member->ID, 'large', ['loading' => 'lazy']);
        if (!$image) { $image = '<span class="fcc-team-avatar" aria-hidden="true">' . esc_html(wp_html_excerpt($member->post_title, 1, '')) . '</span>'; }
        $profile_id = wp_unique_id('fcc-profile-');
        echo '<article class="team-card"><button type="button" class="fcc-team-trigger" data-fcc-team="' . esc_attr($profile_id) . '" aria-haspopup="dialog" aria-label="' . esc_attr('View profile: ' . $member->post_title) . '"><span class="fcc-team-photo">' . wp_kses_post($image) . '</span><span class="team-body"><span class="fcc-team-name">' . esc_html($member->post_title) . '</span><span class="team-role">' . esc_html(fcc_meta($member->ID, 'role')) . '</span></span></button>';
        echo '<template id="' . esc_attr($profile_id) . '"><div class="fcc-team-profile-layout"><div class="fcc-team-profile-photo">' . wp_kses_post($image) . '</div><div class="fcc-team-profile-info"><h2 class="fcc-team-profile-title">' . esc_html($member->post_title) . '</h2><p class="fcc-team-profile-role">' . esc_html(fcc_meta($member->ID, 'role')) . '</p><div class="fcc-team-bio">' . wp_kses_post(wpautop(esc_html(fcc_meta($member->ID, 'bio')))) . '</div>';
        $experience = fcc_meta($member->ID, 'experience'); $phone = fcc_meta($member->ID, 'phone'); $email = fcc_meta($member->ID, 'email');
        if ($experience || $phone || $email) {
            echo '<dl class="fcc-team-contact">';
            if ($experience) { echo '<div><dt>Experience</dt><dd>' . esc_html($experience) . '</dd></div>'; }
            if ($phone) { echo '<div><dt>Phone</dt><dd><a href="' . esc_url('tel:' . preg_replace('/[^+0-9]/', '', $phone)) . '">' . esc_html($phone) . '</a></dd></div>'; }
            if ($email && is_email($email)) { echo '<div><dt>Email</dt><dd><a href="' . esc_url('mailto:' . $email) . '">' . esc_html($email) . '</a></dd></div>'; }
            echo '</dl>';
        }
        if (($settings['show_social'] ?? 'yes') === 'yes') { fcc_team_social($member); }
        echo '</div></div></template></article>';
    }
    echo '</div>';
}
function fcc_team_social($member) {
    $icons = [
        'linkedin' => '<rect x="2" y="2" width="20" height="20" rx="3"/><path d="M7 10v8M7 6v1M11 18v-8m0 4c0-5 6-5 6 0v4" fill="none" stroke="white" stroke-width="2"/>',
        'facebook' => '<path d="M14 22v-9h3l.5-4H14V7c0-1 .5-2 2-2h2V1h-3c-4 0-6 2-6 6v2H6v4h3v9h5Z"/>',
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.3"/>',
        'website' => '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><ellipse cx="12" cy="12" rx="4" ry="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M3 12h18M5 7h14M5 17h14" fill="none" stroke="currentColor" stroke-width="1.5"/>',
    ];
    $links = '';
    foreach (['facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'website' => 'Website'] as $key => $label) {
        $url = fcc_meta($member->ID, $key); if (!$url) { continue; }
        $links .= '<a href="' . esc_url($url, ['https', 'http']) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr($member->post_title . ' — ' . $label) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $icons[$key] . '</svg></a>';
    }
    if ($links) { echo '<nav class="team-social" aria-label="Social profiles">' . wp_kses($links, fcc_allowed_inline_html()) . '</nav>'; }
}

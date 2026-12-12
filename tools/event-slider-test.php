<?php
// Disposable local WordPress only. Existing event visibility is restored in finally.
wp_set_current_user(get_user_by('login', 'fcc_testadmin')->ID);
$GLOBALS['fcc_event_checks'] = 0;
function event_check($ok, $label) { if (!$ok) { throw new RuntimeException('FAIL: ' . $label); } $GLOBALS['fcc_event_checks']++; echo 'PASS: ' . $label . "\n"; }
function event_output($kind, $settings) { ob_start(); fcc_render($kind, $settings); return ob_get_clean(); }
$ids = []; $old = []; $terms = [];
try {
    $images = get_option('fcc_test_fixture')['images'];
    foreach (get_posts(['post_type' => 'fcc_event', 'post_status' => 'publish', 'numberposts' => -1]) as $post) { $old[$post->ID] = 'publish'; wp_update_post(['ID' => $post->ID, 'post_status' => 'draft']); }
    foreach (['Team trips', 'Office gatherings'] as $name) { $term = wp_insert_term($name . ' test ' . wp_generate_uuid4(), 'fcc_event_category'); $terms[] = $term['term_id']; }
    foreach (['past' => [-5, -4], 'ongoing' => [-1, 1], 'future' => [3, 4], 'later' => [5, 6], 'undated' => [null, null]] as $name => $days) {
        $id = wp_insert_post(['post_type' => 'fcc_event', 'post_status' => 'publish', 'post_title' => 'Slider fixture ' . $name]); $ids[$name] = $id;
        update_post_meta($id, '_fcc_description', 'A memorable Frame Crafts team gathering.');
        update_post_meta($id, '_fcc_featured', '1');
        set_post_thumbnail($id, $images[$name === 'past' ? 0 : 1]);
        wp_set_object_terms($id, [$terms[$name === 'past' ? 0 : 1]], 'fcc_event_category');
        if ($days[0] !== null) {
            update_post_meta($id, '_fcc_date', wp_date('Y-m-d', time() + $days[0] * DAY_IN_SECONDS, wp_timezone()));
            update_post_meta($id, '_fcc_end_date', wp_date('Y-m-d', time() + $days[1] * DAY_IN_SECONDS, wp_timezone()));
        }
    }
    $upcoming = event_output('featured', ['scope' => 'upcoming']);
    event_check(substr_count($upcoming, 'data-fcc-slide role=') === 3, 'Upcoming contains all future and ongoing slides');
    event_check(!str_contains($upcoming, 'Slider fixture past') && !str_contains($upcoming, 'Slider fixture undated'), 'Upcoming excludes past and undated events');
    event_check(strpos($upcoming, '<h3>Slider fixture ongoing') < strpos($upcoming, '<h3>Slider fixture future') && strpos($upcoming, '<h3>Slider fixture future') < strpos($upcoming, '<h3>Slider fixture later'), 'Upcoming slides are date-ordered');
    event_check(str_contains($upcoming, 'data-fcc-slide-next') && substr_count($upcoming, 'data-fcc-slide-to=') === 3, 'Multiple events render arrows and dots');
    $all = event_output('featured', ['scope' => 'all']);
    event_check(substr_count($all, 'data-fcc-slide role=') === 4, 'All includes past and upcoming slides');
    event_check(str_contains(event_output('featured', ['scope' => 'upcoming', 'event_id' => $ids['past']]), 'fcc-empty'), 'Explicit past event cannot bypass Upcoming');
    $single = event_output('featured', ['scope' => 'upcoming', 'event_id' => $ids['future']]);
    event_check(substr_count($single, 'data-fcc-slide role=') === 1 && !str_contains($single, 'data-fcc-slide-next'), 'Single selected event has no slider controls');
    update_post_meta($ids['ongoing'], '_fcc_featured', '0');
    event_check(substr_count(event_output('featured', ['scope' => 'upcoming']), 'data-fcc-slide role=') === 3, 'Default includes events without Featured flag');
    event_check(substr_count(event_output('featured', ['scope' => 'upcoming', 'featured_only' => 'yes']), 'data-fcc-slide role=') === 2, 'Optional Featured-only filter is respected');
    $past = event_output('featured', ['scope' => 'past']);
    event_check(str_contains($past, 'gallery-grid') && !str_contains($past, '<h3>') && !str_contains($past, 'featured-event-body'), 'Past uses images only, without text cards');
    event_check(substr_count($past, 'data-fcc-lightbox') === 1, 'Past uses featured image fallback with lightbox');
    $gallery = event_output('gallery', []);
    event_check(substr_count($gallery, 'data-fcc-lightbox') === 1 && str_contains($gallery, 'All Past Events'), 'Event Gallery defaults to Past with category filters');
    event_check(str_contains(event_output('gallery', ['event_id' => $ids['future']]), 'fcc-empty'), 'Selected future event cannot bypass gallery Past default');
    event_check(substr_count(event_output('gallery', ['scope' => 'upcoming']), 'data-fcc-lightbox') === 1, 'Gallery supports Upcoming and deduplicates shared images');
    $end = max(fcc_event_timestamp($ids['ongoing']), fcc_event_timestamp($ids['ongoing'], true));
    event_check(fcc_event_matches_scope($ids['ongoing'], 'upcoming', $end) && fcc_event_matches_scope($ids['ongoing'], 'past', $end + 1), 'Scope switches from Upcoming to Past after event end');
    update_post_meta($ids['future'], '_fcc_date', wp_date('Y-m-d', time() - 3 * DAY_IN_SECONDS, wp_timezone()));
    update_post_meta($ids['future'], '_fcc_end_date', wp_date('Y-m-d', time() - 2 * DAY_IN_SECONDS, wp_timezone()));
    $moved = event_output('featured', ['scope' => 'upcoming']);
    $newPast = event_output('gallery', []);
    event_check(!str_contains($moved, 'Slider fixture future') && substr_count($newPast, 'data-fcc-lightbox') === 2, 'Expired event leaves slider and enters Past image gallery on render');
    event_check(str_contains($newPast, 'data-fcc-filter="' . $terms[0] . '"') && str_contains($newPast, 'data-fcc-filter="' . $terms[1] . '"'), 'Past gallery exposes event category filters');
    event_check(substr_count(event_output('gallery', ['category' => $terms[0]]), 'data-fcc-lightbox') === 1, 'Gallery category selection filters server results');
    event_check(substr_count(event_output('gallery', ['limit' => 1]), 'data-fcc-lightbox') === 1, 'Gallery maximum image count works');
    wp_update_post(['ID' => $ids['later'], 'post_status' => 'draft']);
    event_check(!str_contains(event_output('featured', ['scope' => 'all']), 'Slider fixture later'), 'Draft events stay private');
    $widgets = \Elementor\Plugin::$instance->widgets_manager;
    event_check($widgets->get_widget_types('fcc-gallery')->get_controls()['scope']['default'] === 'past', 'Elementor Gallery defaults to Past');
    event_check($widgets->get_widget_types('fcc-featured')->get_controls()['autoplay']['default'] === 'yes', 'Elementor exposes slider autoplay control');
    $html = $all . $upcoming . $single . $newPast;
    file_put_contents(dirname(__DIR__) . '/.test-env/event-slider-markup.html', $html);
    file_put_contents(dirname(__DIR__) . '/.test-env/event-slider-preview.html', '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="../frame-crafts-core/assets/fonts.css"><link rel="stylesheet" href="../frame-crafts-core/assets/frontend.css"><style>body{margin:24px auto;max-width:1150px;padding:0 16px}.fcc{margin-bottom:48px}</style></head><body>' . $html . '<script src="../frame-crafts-core/assets/frontend.js"></script></body></html>');
    echo 'TOTAL: ' . $GLOBALS['fcc_event_checks'] . " event slider/gallery checks passed\n";
} finally {
    foreach ($ids as $id) { wp_delete_post($id, true); }
    foreach ($old as $id => $status) { wp_update_post(['ID' => $id, 'post_status' => $status]); }
    foreach ($terms as $term) { wp_delete_term($term, 'fcc_event_category'); }
}

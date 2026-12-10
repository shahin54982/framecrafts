<?php
// Isolated test fixture only. Never included in the distributable plugin.
update_option('timezone_string', 'Asia/Dhaka');
update_option('elementor_unfiltered_files_upload', '0');
wp_set_current_user(1);
$root = dirname(__DIR__);
$reference = 'C:/Users/shahi/OneDrive/Desktop/framecrafts/';
function fixture_doc($file) { $doc = new DOMDocument(); @$doc->loadHTML(file_get_contents($file)); return new DOMXPath($doc); }
$jobs = fixture_doc($reference . 'employment.html');
$job_ids = [];
foreach ($jobs->query('//div[contains(@class,"job-item")]') as $index => $node) {
    $title = $jobs->query('.//h3', $node)->item(0)->textContent;
    $id = wp_insert_post(['post_type' => 'fcc_job', 'post_title' => $title, 'post_status' => 'publish', 'menu_order' => $index]);
    $category = $node->getAttribute('data-category');
    $term = term_exists(ucfirst($category), 'fcc_department') ?: wp_insert_term(ucfirst($category), 'fcc_department');
    wp_set_object_terms($id, [(int) $term['term_id']], 'fcc_department');
    $values = ['location' => ['Factory Office', 'Head Office', 'Production Unit'][$index], 'employment_type' => 'Full-time', 'experience' => ['3+ Years Exp.', '2+ Years Exp.', '4+ Years Exp.'][$index], 'status' => 'open'];
    foreach (['responsibilities', 'requirements'] as $i => $key) {
        $list = $jobs->query('.//div[@class="job-details-grid"]/div', $node)->item($i);
        $lines = []; foreach ($jobs->query('.//li', $list) as $li) { $lines[] = preg_replace('/\s+/', ' ', trim($li->textContent)); }
        $values[$key] = implode("\n", $lines);
    }
    foreach ($values as $key => $value) { update_post_meta($id, '_fcc_' . $key, $value); }
    $job_ids[] = $id;
}
$events = fixture_doc($reference . 'event.html');
$event_ids = [];
$image_urls = [];
foreach ($events->query('//img') as $img) { $image_urls[] = [$img->getAttribute('src'), $img->getAttribute('alt')]; }
$image_ids = [];
foreach ($image_urls as [$url, $alt]) {
    $id = wp_insert_attachment(['post_title' => $alt, 'post_mime_type' => 'image/jpeg', 'guid' => $url, 'post_status' => 'inherit']);
    update_post_meta($id, '_wp_attachment_image_alt', $alt);
    wp_update_attachment_metadata($id, ['width' => 900, 'height' => 600, 'file' => 'test-image.jpg']);
    $image_ids[] = $id;
}
foreach ($events->query('//article[contains(@class,"event-card")]') as $index => $node) {
    $title = $events->query('.//h3', $node)->item(0)->textContent;
    $id = wp_insert_post(['post_type' => 'fcc_event', 'post_title' => $index === 0 ? 'Frame Crafts Expo 2025' : $title, 'post_status' => 'publish']);
    $cat = $node->getAttribute('data-event-category'); $label = ['exhibition' => 'Exhibitions', 'workshop' => 'Workshops', 'tradeshow' => 'Trade Shows'][$cat];
    $term = term_exists($label, 'fcc_event_category') ?: wp_insert_term($label, 'fcc_event_category');
    wp_set_object_terms($id, [(int) $term['term_id']], 'fcc_event_category');
    $description = $events->query('.//div[@class="event-info"]/p', $node)->item(0)->textContent;
    $values = ['description' => preg_replace('/\s+/', ' ', trim($description)), 'date' => ['2025-03-15','2025-04-22','2025-05-10','2025-06-18'][$index], 'start_time' => ['10:00','14:00','11:00','15:00'][$index], 'end_time' => ['18:00','17:00','19:00','18:00'][$index], 'venue' => ['Main Exhibition Hall','Frame Crafts Studio','Design Convention Center','Frame Crafts Studio'][$index], 'featured' => $index === 0 ? '1' : '0', 'gallery' => implode(',', array_slice($image_ids, 1))];
    foreach ($values as $key => $value) { update_post_meta($id, '_fcc_' . $key, $value); }
    set_post_thumbnail($id, $image_ids[0]);
    $event_ids[] = $id;
}
function fixture_widget($type, $settings) { return ['id' => substr(md5($type . json_encode($settings)), 0, 7), 'elType' => 'widget', 'widgetType' => $type, 'settings' => $settings, 'elements' => []]; }
function fixture_page($title, $widgets) {
    $id = wp_insert_post(['post_type' => 'page', 'post_title' => $title, 'post_status' => 'publish']);
    update_post_meta($id, '_elementor_edit_mode', 'builder');
    update_post_meta($id, '_wp_page_template', 'elementor_canvas');
    $elements = [['id' => substr(md5($title),0,7), 'elType' => 'container', 'isInner' => false, 'settings' => ['content_width' => 'boxed', 'boxed_width' => ['unit' => 'px', 'size' => 1352], 'padding' => ['unit' => 'px', 'top' => '48', 'right' => '24', 'bottom' => '48', 'left' => '24'], 'flex_direction' => 'column', 'flex_gap' => ['unit' => 'px', 'size' => 48, 'column' => 48, 'row' => 48]], 'elements' => $widgets]];
    update_post_meta($id, '_elementor_data', wp_slash(wp_json_encode($elements)));
    update_post_meta($id, '_elementor_version', ELEMENTOR_VERSION);
    return $id;
}
$pages = [];
$pages['jobs'] = fixture_page('Jobs Widget Test', [fixture_widget('fcc-jobs', [])]);
$pages['events'] = fixture_page('Events Widget Test', [fixture_widget('fcc-featured', ['event_id' => $event_ids[0]]), fixture_widget('fcc-events', ['scope' => 'all']), fixture_widget('fcc-gallery', ['event_id' => $event_ids[0], 'limit' => 3])]);
$pages['contact'] = fixture_page('Contact Widget Test', [fixture_widget('fcc-contact', [])]);
$pages['gallery'] = fixture_page('Gallery Widget Test', [fixture_widget('fcc-images', ['images' => array_map(function ($id) { return ['id' => $id, 'url' => wp_get_attachment_url($id)]; }, array_slice($image_ids,1))])]);
update_option('fcc_test_fixture', ['jobs' => $job_ids, 'events' => $event_ids, 'images' => $image_ids, 'pages' => $pages]);
echo wp_json_encode(['jobs' => $job_ids, 'events' => $event_ids, 'pages' => $pages]);

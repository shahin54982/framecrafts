<?php
// Team reference fixtures for the isolated local site only.
wp_set_current_user(get_user_by('login', 'fcc_testadmin')->ID);
$doc = new DOMDocument(); @$doc->loadHTML(file_get_contents('C:/Users/shahi/OneDrive/Desktop/framecrafts/team.html')); $xpath = new DOMXPath($doc);
$ids = [];
foreach ($xpath->query('//article[@class="team-card"]') as $i => $node) {
    $name = trim($xpath->query('.//h3', $node)->item(0)->textContent);
    $image_node = $xpath->query('.//img', $node)->item(0);
    $image = wp_insert_attachment(['post_title' => $name, 'post_mime_type' => 'image/jpeg', 'guid' => $image_node->getAttribute('src'), 'post_status' => 'inherit']);
    update_post_meta($image, '_wp_attached_file', 'team-fixture-' . $image . '.jpg');
    update_post_meta($image, '_fcc_test_remote', $image_node->getAttribute('src'));
    update_post_meta($image, '_wp_attachment_image_alt', $name);
    wp_update_attachment_metadata($image, ['width' => 600, 'height' => 600, 'file' => 'team-fixture-' . $image . '.jpg']);
    $id = wp_insert_post(['post_type' => 'fcc_member', 'post_status' => 'publish', 'post_title' => $name, 'menu_order' => $i]);
    set_post_thumbnail($id, $image);
    $fields = ['role' => trim($xpath->query('.//span[@class="team-role"]', $node)->item(0)->textContent), 'bio' => preg_replace('/\s+/', ' ', trim($xpath->query('.//p', $node)->item(0)->textContent)), 'experience' => '10 Years', 'phone' => '+8801700000000', 'email' => 'team@example.test', 'facebook' => 'https://example.com/facebook', 'linkedin' => 'https://example.com/linkedin', 'instagram' => 'https://example.com/instagram', 'website' => 'https://example.com/'];
    foreach ($fields as $key => $value) update_post_meta($id, '_fcc_' . $key, $value);
    $ids[] = $id;
}
$page = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Team Profile Widget Test']);
update_post_meta($page, '_elementor_edit_mode', 'builder'); update_post_meta($page, '_wp_page_template', 'elementor_canvas');
update_post_meta($page, '_elementor_data', wp_slash(wp_json_encode([['id' => 'teamroot', 'elType' => 'container', 'isInner' => false, 'settings' => ['content_width' => 'boxed', 'boxed_width' => ['unit' => 'px', 'size' => 1352], 'padding' => ['unit' => 'px', 'top' => '48', 'right' => '24', 'bottom' => '48', 'left' => '24']], 'elements' => [['id' => 'team001', 'elType' => 'widget', 'widgetType' => 'fcc-team', 'settings' => [], 'elements' => []]]]])));
update_post_meta($page, '_elementor_version', ELEMENTOR_VERSION);
update_option('fcc_team_test_fixture', ['page' => $page, 'members' => $ids]);
echo wp_json_encode(['page' => $page, 'members' => $ids]);

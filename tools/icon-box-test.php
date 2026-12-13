<?php
// Run via wp eval-file against the disposable Elementor installation.
$count = 0;
$check = function ($ok, $message) use (&$count) {
    if (!$ok) { throw new RuntimeException($message); }
    $count++; echo 'PASS: ' . $message . PHP_EOL;
};
$manager = \Elementor\Plugin::$instance->widgets_manager;
$widget = $manager->get_widget_types('fcc-icon-box');
$check($widget instanceof \Elementor\Widget_Icon_Box, 'New widget retains native Icon Box rendering and editor template');
$check($manager->get_widget_types('icon-box')->get_name() === 'icon-box', 'Native Icon Box remains independently available');
$check(count(array_filter(array_keys($manager->get_widget_types()), fn($name) => str_starts_with($name, 'fcc-'))) === 9, 'All nine toolkit widgets register');
wp_set_current_user(get_user_by('login', 'fcc_testadmin')->ID);
set_current_screen('dashboard');
$mode = new ReflectionProperty(\Elementor\Core\Frontend\Performance::class, 'is_frontend');
$mode->setAccessible(true); $mode->setValue(null, null);
\Elementor\Plugin::$instance->editor->set_edit_mode(true);
$controls = $widget->get_controls();
foreach (['selected_icon', 'view', 'shape', 'title_text', 'description_text', 'link', 'title_size', 'icon_size', 'icon_padding', 'icon_space', 'title_bottom_space', 'fcc_card_padding', 'fcc_card_border_border', 'fcc_card_shadow_box_shadow'] as $key) {
    $check(isset($controls[$key]), 'Editor exposes ' . $key);
}
$check(!isset($controls['position']), 'Top/bottom positions cannot silently replace the requested heading row');
$make = function ($settings, $id) use ($manager) {
    $item = \Elementor\Plugin::$instance->elements_manager->create_element_instance(['id' => $id, 'elType' => 'widget', 'widgetType' => 'fcc-icon-box', 'settings' => $settings]);
    ob_start(); $item->print_element(); return ob_get_clean();
};
$html = $make(['title_text' => 'Customer-First Philosophy', 'description_text' => 'Every product we launch is designed to solve a genuine problem and deliver lasting value to our customers.', 'selected_icon' => ['value' => 'fas fa-user-tie', 'library' => 'fa-solid'], 'title_size' => 'h3', 'link' => ['url' => 'https://example.test/about', 'is_external' => 'on']], 'fccib01');
$check(str_contains($html, 'elementor-widget-fcc-icon-box') && str_contains($html, 'elementor-widget-icon-box'), 'Scoped layout and native style classes render together');
$check(str_contains($html, '<h3') && str_contains($html, 'elementor-icon-box-description'), 'Selected heading tag and description render');
$check(str_contains($html, 'https://example.test/about') && str_contains($html, 'target="_blank"'), 'Native link options survive the new layout');
$no_icon = $make(['selected_icon' => ['value' => '', 'library' => ''], 'title_text' => 'Without icon', 'description_text' => 'Still readable'], 'fccib02');
$check(!str_contains($no_icon, 'class="elementor-icon-box-icon"') && str_contains($no_icon, 'Still readable'), 'Content remains available without an icon');
$unsafe = $make(['title_text' => '<script>alert(1)</script>Title', 'description_text' => '<img src="x" onerror="alert(1)">Description'], 'fccib03');
$check(!str_contains($unsafe, '<script>') && !str_contains($unsafe, 'onerror='), 'Native renderer filters unsafe title and description HTML');
file_put_contents(dirname(__DIR__) . '/.test-env/icon-box-markup.html', $html . $no_icon);
echo 'TOTAL: ' . $count . ' Icon Box checks passed' . PHP_EOL;

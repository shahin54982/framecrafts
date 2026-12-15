<?php
/**
 * Plugin Name: IT HOME Business Toolkit
 * Description: Jobs, events, teams, galleries and enquiries with Elementor widgets, private inboxes and optional SMTP.
 * Version: 1.6.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Author: IT HOME
 * Author URI: https://ithome.com.bd/
 * Text Domain: it-home-business-toolkit
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
if (!defined('ABSPATH')) { exit; }
define('FCC_VERSION', '1.6.0');
define('FCC_PATH', plugin_dir_path(__FILE__));
define('FCC_URL', plugin_dir_url(__FILE__));
require_once FCC_PATH . 'includes/content.php';
require_once FCC_PATH . 'includes/email.php';
require_once FCC_PATH . 'includes/forms.php';
require_once FCC_PATH . 'includes/smtp.php';
require_once FCC_PATH . 'includes/applications.php';
require_once FCC_PATH . 'includes/outgoing.php';
require_once FCC_PATH . 'includes/turnstile.php';
require_once FCC_PATH . 'includes/admin.php';
require_once FCC_PATH . 'includes/render.php';
require_once FCC_PATH . 'includes/blog.php';
require_once FCC_PATH . 'includes/investor.php';

function fcc_activate() {
    fcc_roles();
    fcc_register_content();
    update_option('fcc_version', FCC_VERSION, false);
    if (!wp_next_scheduled('fcc_daily_cleanup')) { wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'fcc_daily_cleanup'); }
}
register_activation_hook(__FILE__, 'fcc_activate');
register_deactivation_hook(__FILE__, function () { wp_clear_scheduled_hook('fcc_daily_cleanup'); });
add_action('init', 'fcc_register_content');
add_action('init', function () {
    if (get_option('fcc_version') !== FCC_VERSION) { fcc_roles(); update_option('fcc_version', FCC_VERSION, false); }
}, 5);
add_action('wp_enqueue_scripts', 'fcc_register_assets');
add_action('elementor/frontend/after_register_styles', 'fcc_register_assets');
add_action('elementor/widgets/register', function ($manager) {
    require_once FCC_PATH . 'includes/widgets.php';
    require_once FCC_PATH . 'includes/icon-box.php';
    require_once FCC_PATH . 'includes/blog-widget.php';
    require_once FCC_PATH . 'includes/investor-widgets.php';
    $manager->register(new FCC_Partnership_Cards_Widget());
    $manager->register(new FCC_Investor_Inquiry_Widget());
    $manager->register(new FCC_Blog_Widget());
    $manager->register(new FCC_Icon_Box_Widget());
    foreach (['FCC_Jobs_Widget', 'FCC_Featured_Widget', 'FCC_Events_Widget', 'FCC_Gallery_Widget', 'FCC_Images_Widget', 'FCC_Team_Widget', 'FCC_Contact_Widget'] as $class) { $manager->register(new $class()); }
});
add_action('elementor/elements/categories_registered', function ($manager) {
    $manager->add_category('frame-crafts', ['title' => 'IT HOME Toolkit', 'icon' => 'fa fa-picture-o', 'active' => true]);
});
add_action('elementor/editor/after_enqueue_scripts', function () {
    wp_enqueue_script('fcc-editor', FCC_URL . 'assets/editor.js', [], FCC_VERSION, true);
});
add_action('admin_notices', function () {
    if (current_user_can('activate_plugins') && !did_action('elementor/loaded')) {
        echo '<div class="notice notice-info"><p>IT HOME Business Toolkit: install and activate Elementor to use the widgets. Content, inboxes and shortcodes remain available.</p></div>';
    }
});
foreach (['jobs', 'featured', 'events', 'gallery', 'images', 'team', 'contact'] as $kind) {
    add_shortcode('fcc_' . $kind, function ($atts) use ($kind) {
        ob_start(); fcc_render($kind, (array) $atts); return ob_get_clean();
    });
}

function fcc_settings() {
    return wp_parse_args(get_option('fcc_settings', []), [
        'hr_email' => get_option('admin_email'), 'contact_email' => get_option('admin_email'),
        'investor_email' => get_option('admin_email'),
        'sender_name' => get_bloginfo('name'), 'sender_email' => '',
        'hr_subject' => 'New application: {job}', 'contact_subject' => 'New enquiry: {subject}',
        'application_confirmation' => 1, 'confirmation_subject' => 'Application received: {job}',
        'confirmation_message' => 'Thank you, {name}. We have received your application for {job}. Our HR team will review it and contact you if your profile matches the role.',
        'application_success' => 'Thank you! Your application has been received. Our HR team will contact you soon.',
        'contact_success' => 'Thank you for contacting us! We will get back to you shortly.',
        'retention_days' => 0, 'delete_on_uninstall' => 0,
    ]);
}

function fcc_register_assets() {
    wp_register_style('fcc-blog', FCC_URL . 'assets/blog.css', ['fcc-fonts'], FCC_VERSION);
    wp_register_script('fcc-blog', FCC_URL . 'assets/blog.js', [], FCC_VERSION, true);
    wp_localize_script('fcc-blog', 'FCCBlogStrings', [
        'loading' => __('Loading posts…', 'it-home-business-toolkit'),
        'error' => __('Unable to load posts. Please try again.', 'it-home-business-toolkit'),
        // translators: %d: total number of matching posts.
        'loaded' => __('%d posts found.', 'it-home-business-toolkit'),
    ]);
    wp_register_style('fcc-icon-box', FCC_URL . 'assets/icon-box.css', ['fcc-fonts'], FCC_VERSION);
    wp_register_style('fcc-fonts', FCC_URL . 'assets/fonts.css', [], FCC_VERSION);
    wp_register_style('fcc-core', FCC_URL . 'assets/frontend.css', ['fcc-fonts'], FCC_VERSION);
    wp_register_style('fcc-investor', FCC_URL . 'assets/investor.css', ['fcc-core'], FCC_VERSION);
    wp_register_script('fcc-core', FCC_URL . 'assets/frontend.js', [], FCC_VERSION, true);
    wp_localize_script('fcc-core', 'FCCConfig', ['ajax' => admin_url('admin-ajax.php')]);
}
function fcc_assets() {
    if (!wp_style_is('fcc-core', 'registered')) { fcc_register_assets(); }
    wp_enqueue_style('fcc-core'); wp_enqueue_script('fcc-core');
}

<?php
if (!defined('ABSPATH')) { exit; }
class FCC_Widget extends \Elementor\Widget_Base {
    protected $kind = 'jobs';
    public function get_name() { return 'fcc-' . $this->kind; }
    public function get_title() { return ['jobs' => __('ITH Job Listings', 'it-home-business-toolkit'), 'featured' => __('ITH Featured Event', 'it-home-business-toolkit'), 'events' => __('ITH Events Grid', 'it-home-business-toolkit'), 'gallery' => __('ITH Event Gallery', 'it-home-business-toolkit'), 'images' => __('ITH Gallery', 'it-home-business-toolkit'), 'team' => __('ITH Team', 'it-home-business-toolkit'), 'contact' => __('ITH Contact Form', 'it-home-business-toolkit')][$this->kind]; }
    public function get_icon() { return ['jobs' => 'eicon-person', 'featured' => 'eicon-image-box', 'events' => 'eicon-calendar', 'gallery' => 'eicon-gallery-grid', 'images' => 'eicon-gallery-grid', 'team' => 'eicon-person', 'contact' => 'eicon-form-horizontal'][$this->kind]; }
    public function get_categories() { return ['frame-crafts']; }
    public function get_style_depends() { return ['fcc-core']; }
    public function get_script_depends() { return ['fcc-core']; }
    public function get_keywords() { return ['it home', 'business', 'toolkit', $this->kind]; }
    protected function register_controls() {
        $this->start_controls_section('content', ['label' => __('Content', 'it-home-business-toolkit')]);
        if ($this->kind === 'images') { $this->add_control('images', ['label' => __('Gallery images', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::GALLERY, 'default' => []]); }
        if (in_array($this->kind, ['featured', 'gallery', 'images'], true)) {
            $this->add_control('lightbox', ['label' => __('Open images in lightbox', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'yes']);
        }
        if (in_array($this->kind, ['featured', 'gallery'], true)) {
            $options = ['' => 'Automatic: all events matching filter'];
            foreach (get_posts(['post_type' => 'fcc_event', 'post_status' => 'publish', 'numberposts' => -1]) as $post) { $options[$post->ID] = $post->post_title; }
            $this->add_control('event_id', ['label' => __('Event', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT2, 'options' => $options, 'default' => '']);
        }
        if (in_array($this->kind, ['jobs', 'events', 'gallery'], true)) {
            $taxonomy = $this->kind === 'jobs' ? 'fcc_department' : 'fcc_event_category'; $options = ['' => 'All'];
            $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false]);
            if (is_array($terms)) { foreach ($terms as $term) { $options[$term->term_id] = $term->name; } }
            $this->add_control('category', ['label' => $this->kind === 'jobs' ? 'Department' : 'Category', 'type' => \Elementor\Controls_Manager::SELECT2, 'options' => $options, 'default' => '']);
            $this->add_control('show_filters', ['label' => __('Show filters', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'yes']);
            $this->add_control('all_label', ['label' => __('All filter label', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => $this->kind === 'jobs' ? 'All Positions' : ($this->kind === 'gallery' ? 'All Past Events' : 'All Events')]);
        }
        if (in_array($this->kind, ['featured', 'events', 'gallery'], true)) { $this->add_control('scope', ['label' => __('Show events', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => ['upcoming' => 'Upcoming / ongoing', 'past' => 'Past', 'all' => 'All'], 'default' => $this->kind === 'gallery' ? 'past' : 'upcoming', 'description' => __('Events follow the WordPress site timezone. The filter also applies to a manually selected event.', 'it-home-business-toolkit')]); }
        if ($this->kind === 'featured') {
            $this->add_control('featured_only', ['label' => __('Only events marked Featured', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => '', 'return_value' => 'yes']);
            $this->add_control('autoplay', ['label' => __('Autoplay slider', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'yes', 'condition' => ['scope!' => 'past']]);
            $this->add_control('slide_interval', ['label' => __('Slide interval (seconds)', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::NUMBER, 'default' => 5, 'min' => 3, 'max' => 30, 'condition' => ['scope!' => 'past', 'autoplay' => 'yes']]);
        }
        if (in_array($this->kind, ['jobs', 'featured', 'events', 'gallery', 'team'], true)) { $this->add_control('limit', ['label' => __('Maximum items (0 = all)', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::NUMBER, 'min' => 0, 'default' => $this->kind === 'gallery' ? 3 : 0]); }
        if ($this->kind === 'team') {
            $this->add_control('show_heading', ['label' => __('Show section heading', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'yes']);
            $this->add_control('heading_text', ['label' => __('Section heading', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Leadership Team']);
            $options = []; foreach (get_posts(['post_type' => 'fcc_member', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC']]) as $member) { $options[$member->ID] = $member->post_title; }
            $this->add_control('member_ids', ['label' => __('Select members (empty = all)', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT2, 'options' => $options, 'multiple' => true, 'default' => []]);
            $this->add_control('show_social', ['label' => __('Show social links', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => 'yes', 'return_value' => 'yes']);
        }
        if ($this->kind === 'jobs') {
            $this->add_control('closed_label', ['label' => __('Closed button', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Closed']);
            foreach (['details_label' => ['Details button', 'View Details'], 'hide_label' => ['Hide details button', 'Hide Details'], 'apply_label' => ['Apply button', 'Apply'], 'modal_tag' => ['Modal tag', 'Apply Now'], 'modal_title' => ['Modal title', 'Submit Your Application'], 'modal_description' => ['Modal description', 'Fill out the form below and our HR team will reach out.']] as $key => $info) {
                $this->add_control($key, ['label' => $info[0], 'type' => \Elementor\Controls_Manager::TEXT, 'default' => $info[1]]);
            }
        }
        if (in_array($this->kind, ['jobs', 'contact'], true)) { $this->add_control('submit_label', ['label' => __('Submit button', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => $this->kind === 'jobs' ? 'Submit Application' : 'Submit']); }
        if ($this->kind === 'featured') { $this->add_control('featured_label', ['label' => __('Featured label', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Featured Event']); }
        if ($this->kind !== 'contact') {
            $empty = ['jobs' => 'There are no positions listed at the moment. Please check back soon.', 'featured' => 'No featured event is currently scheduled.', 'events' => 'No events to show at the moment.', 'gallery' => 'Event highlights will appear here.', 'images' => 'Select images to create your gallery.', 'team' => 'Our team will be introduced here soon.'];
            $this->add_control('empty_text', ['label' => __('Empty state message', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => $empty[$this->kind]]);
        }
        $this->end_controls_section();
        $this->start_controls_section('appearance', ['label' => __('Appearance', 'it-home-business-toolkit'), 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        foreach (['accent' => ['Accent / buttons', '--primary-blue'], 'heading' => ['Headings / active filters', '--primary-dark'], 'body' => ['Body text', '--text-muted'], 'border' => ['Border', '--border-light'], 'surface' => ['Card background', '--bg-white'], 'soft' => ['Soft background', '--bg-soft']] as $key => $info) {
            $this->add_control($key, ['label' => $info[0], 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .fcc' => $info[1] . ': {{VALUE}};']]);
        }
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'body_font', 'label' => __('Body typography', 'it-home-business-toolkit'), 'selector' => '{{WRAPPER}} .fcc']);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'title_font', 'label' => __('Title typography', 'it-home-business-toolkit'), 'selector' => '{{WRAPPER}} .fcc h3, {{WRAPPER}} .fcc .fcc-team-name']);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => 'button_font', 'label' => __('Button typography', 'it-home-business-toolkit'), 'selector' => '{{WRAPPER}} .fcc .btn, {{WRAPPER}} .fcc .btn-outline, {{WRAPPER}} .fcc .filter-btn']);
        $this->add_responsive_control('content_width', ['label' => __('Content width', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'size_units' => ['px', '%'], 'range' => ['px' => ['min' => 280, 'max' => 1600], '%' => ['min' => 20, 'max' => 100]], 'selectors' => ['{{WRAPPER}} .fcc .job-list, {{WRAPPER}} .fcc .event-grid, {{WRAPPER}} .fcc .gallery-grid, {{WRAPPER}} .fcc .team-grid' => 'max-width: {{SIZE}}{{UNIT}}; margin-left:auto; margin-right:auto;']]);
        $this->add_responsive_control('gap', ['label' => __('Card gap', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 100]], 'selectors' => ['{{WRAPPER}} .fcc .job-list, {{WRAPPER}} .fcc .event-grid, {{WRAPPER}} .fcc .gallery-grid, {{WRAPPER}} .fcc .team-grid' => 'gap: {{SIZE}}{{UNIT}};']]);
        if (in_array($this->kind, ['featured', 'events', 'gallery', 'images', 'team'], true)) {
            $column_options = ['' => 'Default', '1' => '1', '2' => '2', '3' => '3', '4' => '4'];
            if ($this->kind === 'team') { $column_options += ['5' => '5', '6' => '6']; }
            $this->add_responsive_control('columns', ['label' => __('Columns', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => $column_options, 'selectors' => ['{{WRAPPER}} .fcc .event-grid, {{WRAPPER}} .fcc .gallery-grid, {{WRAPPER}} .fcc .team-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));']]);
        }
        if (in_array($this->kind, ['gallery', 'images'], true)) {
            $this->add_responsive_control('image_height', ['label' => __('Image height', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 80, 'max' => 800]], 'selectors' => ['{{WRAPPER}} .fcc .gallery-item' => 'height: {{SIZE}}px;']]);
            $this->add_control('image_radius', ['label' => __('Image radius', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 100]], 'selectors' => ['{{WRAPPER}} .fcc .gallery-item' => 'border-radius: {{SIZE}}px;']]);
        }
        if ($this->kind === 'team') {
            $this->add_responsive_control('portrait_height', ['label' => __('Portrait height', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 150, 'max' => 650]], 'selectors' => ['{{WRAPPER}} .fcc .fcc-team-photo' => 'height: {{SIZE}}px; aspect-ratio:auto;']]);
            $this->add_control('profile_width', ['label' => __('Profile modal width', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 600, 'max' => 1200]], 'selectors' => ['{{WRAPPER}} .fcc' => '--fcc-profile-width: {{SIZE}}px;']]);
        }
        $this->add_control('radius', ['label' => __('Card radius', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 60]], 'selectors' => ['{{WRAPPER}} .fcc' => '--radius: {{SIZE}}px; --fcc-team-radius: {{SIZE}}px;']]);
        $this->add_responsive_control('card_padding', ['label' => __('Card padding', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => ['px', 'em', '%'], 'selectors' => ['{{WRAPPER}} .fcc .job-item, {{WRAPPER}} .fcc .event-card, {{WRAPPER}} .fcc .contact-form, {{WRAPPER}} .fcc .team-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'card_shadow', 'selector' => '{{WRAPPER}} .fcc .job-item, {{WRAPPER}} .fcc .event-card, {{WRAPPER}} .fcc .featured-event, {{WRAPPER}} .fcc .contact-form, {{WRAPPER}} .fcc .team-card']);
        $this->end_controls_section();
    }
    protected function render() { fcc_render($this->kind, $this->get_settings_for_display()); }
}
class FCC_Jobs_Widget extends FCC_Widget { protected $kind = 'jobs'; }
class FCC_Featured_Widget extends FCC_Widget { protected $kind = 'featured'; }
class FCC_Events_Widget extends FCC_Widget { protected $kind = 'events'; }
class FCC_Gallery_Widget extends FCC_Widget { protected $kind = 'gallery'; }
class FCC_Images_Widget extends FCC_Widget { protected $kind = 'images'; }
class FCC_Team_Widget extends FCC_Widget { protected $kind = 'team'; }
class FCC_Contact_Widget extends FCC_Widget { protected $kind = 'contact'; }

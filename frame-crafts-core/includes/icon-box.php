<?php
if (!defined('ABSPATH')) { exit; }

/** Keep Elementor Free's icon, link, typography and live-preview behaviour. */
class FCC_Icon_Box_Widget extends \Elementor\Widget_Icon_Box {
    public function get_name() { return 'fcc-icon-box'; }
    public function get_title() { return esc_html__('ITH Icon Box', 'it-home-business-toolkit'); }
    public function get_categories() { return ['frame-crafts']; }
    public function get_keywords() { return ['it home', 'icon', 'box', 'heading', 'feature', 'card']; }
    protected function get_html_wrapper_class() {
        return parent::get_html_wrapper_class() . ' elementor-widget-icon-box';
    }
    public function get_style_depends(): array {
        return array_merge(parent::get_style_depends(), ['fcc-icon-box']);
    }
    protected function register_controls() {
        parent::register_controls();
        // This widget deliberately keeps the icon beside the heading on every device.
        $this->remove_responsive_control('position');
        $this->update_responsive_control('content_vertical_alignment', ['condition' => ['selected_icon[value]!' => ''], 'default' => 'middle']);
        $this->update_control('view', ['default' => 'stacked']);
        $this->update_control('shape', ['default' => 'square']);
        $this->update_control('selected_icon', ['default' => ['value' => 'fas fa-user-tie', 'library' => 'fa-solid']]);
        $this->update_control('title_text', ['default' => esc_html__('Customer-First Philosophy', 'it-home-business-toolkit')]);
        $this->update_control('description_text', ['default' => esc_html__('Every product we launch is designed to solve a genuine problem and deliver lasting value to our customers.', 'it-home-business-toolkit')]);
        $this->update_responsive_control('icon_space', ['default' => ['size' => 16, 'unit' => 'px'], 'selectors' => ['{{WRAPPER}} .elementor-icon-box-wrapper' => 'column-gap: {{SIZE}}{{UNIT}};']]);
        $this->update_responsive_control('title_bottom_space', ['default' => ['size' => 8, 'unit' => 'px'], 'selectors' => ['{{WRAPPER}} .elementor-icon-box-wrapper' => 'row-gap: {{SIZE}}{{UNIT}};']]);
        $this->update_responsive_control('icon_size', ['default' => ['size' => 18, 'unit' => 'px']]);
        $this->update_responsive_control('icon_padding', ['default' => ['size' => 15, 'unit' => 'px']]);
        $this->update_control('primary_color', ['default' => '#e8f1ff', 'global' => ['default' => '']]);
        $this->update_control('secondary_color', ['default' => '#1a73e8']);
        $this->update_control('title_color', ['default' => '#0f2e24', 'global' => ['default' => '']]);
        $this->update_control('description_color', ['default' => '#5b6b67', 'global' => ['default' => '']]);
        $this->start_controls_section('fcc_card_style', ['label' => esc_html__('Card', 'it-home-business-toolkit'), 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('fcc_card_background', ['label' => esc_html__('Background', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .elementor-icon-box-wrapper' => 'background-color: {{VALUE}};']]);
        $this->add_responsive_control('fcc_card_padding', ['label' => esc_html__('Padding', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => ['px', 'em', '%'], 'selectors' => ['{{WRAPPER}} .elementor-icon-box-wrapper' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_responsive_control('fcc_card_min_height', ['label' => esc_html__('Minimum height', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 800]], 'selectors' => ['{{WRAPPER}} .elementor-icon-box-wrapper' => 'min-height: {{SIZE}}{{UNIT}};']]);
        $this->add_control('fcc_card_radius', ['label' => esc_html__('Corner radius', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 100]], 'selectors' => ['{{WRAPPER}} .elementor-icon-box-wrapper' => 'border-radius: {{SIZE}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name' => 'fcc_card_border', 'selector' => '{{WRAPPER}} .elementor-icon-box-wrapper']);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'fcc_card_shadow', 'selector' => '{{WRAPPER}} .elementor-icon-box-wrapper']);
        $this->end_controls_section();
    }
}

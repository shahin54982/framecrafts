<?php
if (!defined('ABSPATH')) { exit; }

abstract class FCC_Investor_Widget extends \Elementor\Widget_Base {
    public function get_categories() { return ['frame-crafts']; }
    public function get_icon() { return 'eicon-form-horizontal'; }
    public function get_style_depends() { return ['fcc-investor']; }
    public function get_script_depends() { return ['fcc-core']; }

    protected function intro_controls($heading, $intro) {
        $this->start_controls_section('content', ['label' => 'Content']);
        $this->add_control('heading', ['label' => 'Heading', 'type' => 'text', 'default' => $heading]);
        $this->add_control('intro', ['label' => 'Description', 'type' => 'textarea', 'default' => $intro]);
        $this->add_control('form_anchor', ['label' => 'Form anchor', 'type' => 'text', 'default' => 'investor-inquiry', 'description' => 'Use the same anchor in both widgets. Use a unique anchor for each form on the page.']);
    }
}

class FCC_Partnership_Cards_Widget extends FCC_Investor_Widget {
    public function get_name() { return 'fcc-partnership-cards'; }
    public function get_title() { return 'ITH Partnership Cards'; }
    public function get_icon() { return 'eicon-price-table'; }

    protected function register_controls() {
        $this->intro_controls('Ways to Partner With Frame Crafts', 'Explore opportunities for investors, strategic partners and commercial distributors.');
        $card = new \Elementor\Repeater();
        foreach (['title' => 'Heading', 'description' => 'Description', 'benefits' => 'Benefits, one per line', 'button' => 'Button label'] as $key => $label) {
            $card->add_control($key, ['label' => $label, 'type' => in_array($key, ['description', 'benefits'], true) ? 'textarea' : 'text']);
        }
        $card->add_control('interest', ['label' => 'Area of interest', 'type' => 'select', 'options' => fcc_investor_interests(), 'default' => 'pitch-deck']);
        $card->add_control('featured', ['label' => 'Featured card', 'type' => 'switcher']);
        $this->add_control('cards', ['label' => 'Cards', 'type' => 'repeater', 'fields' => $card->get_controls(), 'default' => fcc_investor_cards(), 'title_field' => '{{{ title }}}']);
        $this->end_controls_section();
    }

    protected function render() { fcc_render_partnerships($this->get_settings_for_display()); }
}

class FCC_Investor_Inquiry_Widget extends FCC_Investor_Widget {
    public function get_name() { return 'fcc-investor-inquiry'; }
    public function get_title() { return 'ITH Investor Inquiry'; }

    protected function register_controls() {
        $this->intro_controls('Ready to Explore Investment Opportunities?', 'Request a corporate presentation or discuss a partnership with our leadership team.');
        $this->add_control('benefits', ['label' => 'Benefits, one per line', 'type' => 'textarea', 'default' => "Corporate pitch deck\nMarket growth overview\nLeadership briefing"]);
        $this->add_control('submit_label', ['label' => 'Submit button label', 'type' => 'text', 'default' => 'Submit Investor Inquiry']);
        $this->end_controls_section();
    }

    protected function render() { fcc_render_investor($this->get_settings_for_display()); }
}

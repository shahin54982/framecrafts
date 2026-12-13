<?php
if (!defined('ABSPATH')) { exit; }

class FCC_Blog_Widget extends \Elementor\Widget_Base {
    public function get_name() { return 'fcc-blog-posts'; }
    public function get_title() { return esc_html__('ITH Blog Posts', 'it-home-business-toolkit'); }
    public function get_icon() { return 'eicon-posts-grid'; }
    public function get_categories() { return ['frame-crafts']; }
    public function get_keywords() { return ['blog', 'posts', 'grid', 'list', 'magazine', 'masonry', 'it home']; }
    public function get_style_depends(): array { return ['fcc-blog']; }
    public function get_script_depends(): array { return ['fcc-blog']; }
    protected function register_controls() {
        $this->start_controls_section('blog_layout', ['label' => __('Layout', 'it-home-business-toolkit')]);
        $this->add_control('layout', ['label' => __('Layout', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'grid', 'options' => [
            'grid' => __('Classic Grid', 'it-home-business-toolkit'), 'list' => __('List', 'it-home-business-toolkit'), 'compact' => __('Compact List', 'it-home-business-toolkit'), 'overlay' => __('Overlay Cards', 'it-home-business-toolkit'),
            'featured' => __('Featured + Grid', 'it-home-business-toolkit'), 'magazine' => __('Magazine', 'it-home-business-toolkit'), 'masonry' => __('Masonry', 'it-home-business-toolkit'), 'minimal' => __('Minimal', 'it-home-business-toolkit')]]);
        $this->add_control('preset', ['label' => __('Design preset', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'brand', 'options' => ['brand' => __('Brand / Clean', 'it-home-business-toolkit'), 'editorial' => __('Editorial', 'it-home-business-toolkit'), 'soft' => __('Soft', 'it-home-business-toolkit'), 'bold' => __('Bold', 'it-home-business-toolkit')]]);
        $this->add_responsive_control('columns', ['label' => __('Columns', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => '3', 'tablet_default' => '2', 'mobile_default' => '1', 'options' => ['1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6'], 'selectors' => ['{{WRAPPER}} .ith-blog' => '--ith-columns: {{VALUE}};'], 'condition' => ['layout!' => ['list', 'compact']]]);
        $this->add_responsive_control('gap', ['label' => __('Card gap', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 100]], 'selectors' => ['{{WRAPPER}} .ith-blog' => '--ith-gap: {{SIZE}}px;']]);
        $this->add_control('image_position', ['label' => __('Image position', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'left', 'options' => ['left' => __('Left', 'it-home-business-toolkit'), 'right' => __('Right', 'it-home-business-toolkit')], 'condition' => ['layout' => ['list', 'compact', 'featured']]]);
        $this->end_controls_section();

        $this->start_controls_section('blog_query', ['label' => __('Posts / Query', 'it-home-business-toolkit')]);
        $this->add_control('per_page', ['label' => __('Posts per page', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::NUMBER, 'default' => 6, 'min' => 1, 'max' => 24]);
        foreach (['categories' => 'category', 'tags' => 'post_tag'] as $key => $taxonomy) {
            $options = []; $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => 300]);
            if (!is_wp_error($terms)) { foreach ($terms as $term) { $options[$term->term_id] = $term->name; } }
            $this->add_control($key, ['label' => $key === 'categories' ? __('Categories', 'it-home-business-toolkit') : __('Tags', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT2, 'multiple' => true, 'options' => $options, 'default' => [], 'description' => __('Empty means all. Categories, tags and authors are combined to narrow the results.', 'it-home-business-toolkit')]);
        }
        $authors = [];
        foreach (get_users(['has_published_posts' => ['post'], 'number' => 200, 'fields' => ['ID', 'display_name']]) as $author) { $authors[$author->ID] = $author->display_name; }
        $this->add_control('authors', ['label' => __('Authors', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT2, 'multiple' => true, 'options' => $authors, 'default' => []]);
        $posts = []; foreach (get_posts(['post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'numberposts' => 200]) as $post) { $posts[$post->ID] = $post->post_title ?: __('Untitled', 'it-home-business-toolkit'); }
        $this->add_control('include', ['label' => __('Hand-picked posts', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT2, 'multiple' => true, 'options' => $posts, 'default' => [], 'description' => __('Choose from the latest 200 posts. For older posts, enter their IDs below. Other query filters still apply.', 'it-home-business-toolkit')]);
        $this->add_control('include_ids', ['label' => __('Additional included post IDs', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::TEXT, 'description' => __('Comma-separated IDs, for example 12,34,56. Leave both include fields empty for latest posts.', 'it-home-business-toolkit')]);
        $this->add_control('exclude', ['label' => __('Exclude posts', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT2, 'multiple' => true, 'options' => $posts, 'default' => []]);
        $this->add_control('exclude_ids', ['label' => __('Additional excluded post IDs', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::TEXT]);
        $this->add_control('exclude_current', ['label' => __('Exclude current post', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => 'yes']);
        $this->add_control('orderby', ['label' => __('Order by', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'date', 'options' => ['date' => __('Publish date', 'it-home-business-toolkit'), 'modified' => __('Last modified', 'it-home-business-toolkit'), 'title' => __('Title', 'it-home-business-toolkit'), 'comment_count' => __('Comment count', 'it-home-business-toolkit'), 'post__in' => __('Hand-picked order', 'it-home-business-toolkit')]]);
        $this->add_control('order', ['label' => __('Order', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'DESC', 'options' => ['DESC' => __('Descending', 'it-home-business-toolkit'), 'ASC' => __('Ascending', 'it-home-business-toolkit')]]);
        $this->end_controls_section();

        $this->start_controls_section('blog_content', ['label' => __('Content', 'it-home-business-toolkit')]);
        $labels = ['image' => __('Featured image', 'it-home-business-toolkit'), 'category' => __('Category', 'it-home-business-toolkit'), 'author' => __('Author', 'it-home-business-toolkit'), 'date' => __('Date', 'it-home-business-toolkit'), 'excerpt' => __('Excerpt', 'it-home-business-toolkit'), 'read_more' => __('Read More link', 'it-home-business-toolkit')];
        foreach ($labels as $key => $label) { $this->add_control('show_' . $key, ['label' => $label, 'type' => \Elementor\Controls_Manager::SWITCHER, 'return_value' => 'yes', 'default' => 'yes'] + ($key === 'image' ? ['condition' => ['layout!' => 'minimal']] : [])); }
        $this->add_control('image_size', ['label' => __('Image quality', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'large', 'options' => ['thumbnail' => __('Thumbnail', 'it-home-business-toolkit'), 'medium' => __('Medium', 'it-home-business-toolkit'), 'large' => __('Large', 'it-home-business-toolkit'), 'full' => __('Full', 'it-home-business-toolkit')], 'condition' => ['show_image' => 'yes', 'layout!' => 'minimal']]);
        $this->add_control('excerpt_words', ['label' => __('Excerpt length (words)', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::NUMBER, 'min' => 0, 'max' => 100, 'default' => 22, 'condition' => ['show_excerpt' => 'yes']]);
        $this->add_control('heading_tag', ['label' => __('Heading HTML tag', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'h3', 'options' => ['h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'DIV']]);
        $this->add_control('new_tab', ['label' => __('Open posts in a new tab', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SWITCHER, 'return_value' => 'yes']);
        $this->add_control('read_label', ['label' => __('Read More text', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __('Read More', 'it-home-business-toolkit'), 'condition' => ['show_read_more' => 'yes']]);
        $this->add_control('empty_text', ['label' => __('Empty state message', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __('No posts found.', 'it-home-business-toolkit')]);
        $this->end_controls_section();

        $this->start_controls_section('blog_navigation', ['label' => __('Filters / Pagination', 'it-home-business-toolkit')]);
        $this->add_control('show_filters', ['label' => __('Show category filters', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SWITCHER, 'return_value' => 'yes']);
        $this->add_control('all_label', ['label' => __('All filter text', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __('All Posts', 'it-home-business-toolkit'), 'condition' => ['show_filters' => 'yes']]);
        $this->add_control('pagination', ['label' => __('Pagination', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'numbers', 'options' => ['numbers' => __('Page numbers', 'it-home-business-toolkit'), 'more' => __('Load More', 'it-home-business-toolkit'), 'none' => __('None', 'it-home-business-toolkit')]]);
        $this->add_control('more_label', ['label' => __('Load More text', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => __('Load More', 'it-home-business-toolkit'), 'condition' => ['pagination' => 'more']]);
        $this->end_controls_section();

        $this->start_controls_section('blog_style', ['label' => __('Card / Colors', 'it-home-business-toolkit'), 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        foreach (['accent' => [__('Accent / links', 'it-home-business-toolkit'), '--ith-accent'], 'title_color' => [__('Title', 'it-home-business-toolkit'), '--ith-title'], 'body_color' => [__('Excerpt', 'it-home-business-toolkit'), '--ith-text'], 'meta_color' => [__('Metadata', 'it-home-business-toolkit'), '--ith-meta'], 'card_color' => [__('Card background', 'it-home-business-toolkit'), '--ith-card'], 'border_color' => [__('Border', 'it-home-business-toolkit'), '--ith-border'], 'category_color' => [__('Category text', 'it-home-business-toolkit'), '--ith-category'], 'category_bg' => [__('Category background', 'it-home-business-toolkit'), '--ith-category-bg'], 'active_color' => [__('Active filter background', 'it-home-business-toolkit'), '--ith-active'], 'active_text' => [__('Active filter text', 'it-home-business-toolkit'), '--ith-active-text'], 'navigation_text' => [__('Navigation text', 'it-home-business-toolkit'), '--ith-nav-text'], 'navigation_background' => [__('Navigation background', 'it-home-business-toolkit'), '--ith-nav-bg'], 'hover_color' => [__('Title hover', 'it-home-business-toolkit'), '--ith-hover']] as $key => $info) {
            $this->add_control($key, ['label' => $info[0], 'type' => \Elementor\Controls_Manager::COLOR, 'selectors' => ['{{WRAPPER}} .ith-blog, {{WRAPPER}} .ith-blog--magazine .ith-blog-card:first-child' => $info[1] . ': {{VALUE}};']]);
        }
        $this->add_responsive_control('content_padding', ['label' => __('Content padding', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::DIMENSIONS, 'size_units' => ['px', 'em', '%'], 'selectors' => ['{{WRAPPER}} .ith-blog-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_control('card_radius', ['label' => __('Card radius', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 60]], 'selectors' => ['{{WRAPPER}} .ith-blog' => '--ith-radius: {{SIZE}}px;']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name' => 'card_border', 'selector' => '{{WRAPPER}} .ith-blog-card']);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'card_shadow', 'selector' => '{{WRAPPER}} .ith-blog-card']);
        $this->add_control('hover_effect', ['label' => __('Hover effect', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'default' => 'lift', 'prefix_class' => 'ith-blog-hover-', 'options' => ['none' => __('None', 'it-home-business-toolkit'), 'lift' => __('Lift', 'it-home-business-toolkit'), 'zoom' => __('Image zoom', 'it-home-business-toolkit')]]);
        $this->add_responsive_control('text_align', ['label' => __('Text alignment', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => ['start' => __('Start', 'it-home-business-toolkit'), 'center' => __('Center', 'it-home-business-toolkit'), 'end' => __('End', 'it-home-business-toolkit')], 'selectors' => ['{{WRAPPER}} .ith-blog-content' => 'text-align: {{VALUE}}; --ith-align: {{VALUE}};']]);
        $this->end_controls_section();

        $this->start_controls_section('blog_typography', ['label' => __('Typography / Spacing', 'it-home-business-toolkit'), 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        foreach (['title_font' => [__('Title', 'it-home-business-toolkit'), '.ith-blog-title'], 'excerpt_font' => [__('Excerpt', 'it-home-business-toolkit'), '.ith-blog-excerpt'], 'meta_font' => [__('Metadata', 'it-home-business-toolkit'), '.ith-blog-meta'], 'category_font' => [__('Category', 'it-home-business-toolkit'), '.ith-blog-categories'], 'link_font' => [__('Read More', 'it-home-business-toolkit'), '.ith-blog-read-more'], 'navigation_font' => [__('Filters / pagination', 'it-home-business-toolkit'), '.ith-blog-filters a, {{WRAPPER}} .ith-blog-page']] as $key => $info) {
            $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => $key, 'label' => $info[0], 'selector' => '{{WRAPPER}} ' . $info[1]]);
        }
        $this->add_responsive_control('content_gap', ['label' => __('Content spacing', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 40]], 'selectors' => ['{{WRAPPER}} .ith-blog' => '--ith-content-gap: {{SIZE}}px;']]);
        $this->add_control('title_lines', ['label' => __('Title lines (0 = unlimited)', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::NUMBER, 'default' => 0, 'min' => 0, 'max' => 8, 'selectors' => ['{{WRAPPER}} .ith-blog-title a' => '-webkit-line-clamp: {{VALUE}};']]);
        $this->end_controls_section();

        $this->start_controls_section('blog_image', ['label' => __('Image', 'it-home-business-toolkit'), 'tab' => \Elementor\Controls_Manager::TAB_STYLE, 'condition' => ['layout!' => 'minimal']]);
        $this->add_responsive_control('image_ratio', ['label' => __('Image ratio', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => ['16 / 9' => '16:9', '4 / 3' => '4:3', '1' => '1:1', '3 / 4' => '3:4'], 'selectors' => ['{{WRAPPER}} .ith-blog' => '--ith-image-ratio: {{VALUE}};'], 'description' => __('Masonry preserves original image proportions.', 'it-home-business-toolkit')]);
        $this->add_responsive_control('list_image_width', ['label' => __('List / featured image width', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'size_units' => ['%'], 'range' => ['%' => ['min' => 15, 'max' => 60]], 'selectors' => ['{{WRAPPER}} .ith-blog' => '--ith-list-image: {{SIZE}}%;'], 'condition' => ['layout' => ['list', 'featured']]]);
        $this->add_responsive_control('compact_image_size', ['label' => __('Compact image size', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 40, 'max' => 180]], 'selectors' => ['{{WRAPPER}} .ith-blog' => '--ith-compact-image: {{SIZE}}px;'], 'condition' => ['layout' => 'compact']]);
        $this->add_control('overlay_strength', ['label' => __('Overlay strength', 'it-home-business-toolkit'), 'type' => \Elementor\Controls_Manager::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 100]], 'selectors' => ['{{WRAPPER}} .ith-blog' => '--ith-overlay: calc({{SIZE}} / 100);'], 'condition' => ['layout' => ['overlay', 'magazine']]]);
        $this->end_controls_section();
    }
    protected function render() { fcc_render_blog($this->get_settings_for_display(), $this->get_id()); }
}

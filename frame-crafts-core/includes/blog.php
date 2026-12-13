<?php
if (!defined('ABSPATH')) { exit; }

function fcc_blog_ids($values) {
    return array_slice(array_values(array_unique(array_filter(array_map('absint', (array) $values)))), 0, 200);
}
function fcc_blog_config($settings) {
    $layouts = ['grid', 'list', 'compact', 'overlay', 'featured', 'magazine', 'masonry', 'minimal'];
    $config = [
        'layout' => in_array($settings['layout'] ?? '', $layouts, true) ? $settings['layout'] : 'grid',
        'preset' => in_array($settings['preset'] ?? '', ['brand', 'editorial', 'soft', 'bold'], true) ? $settings['preset'] : 'brand',
        'per_page' => max(1, min(24, absint($settings['per_page'] ?? 6))),
        'categories' => fcc_blog_ids($settings['categories'] ?? []), 'tags' => fcc_blog_ids($settings['tags'] ?? []),
        'authors' => fcc_blog_ids($settings['authors'] ?? []), 'include' => fcc_blog_ids($settings['include'] ?? []),
        'exclude' => fcc_blog_ids($settings['exclude'] ?? []),
        'orderby' => in_array($settings['orderby'] ?? '', ['date', 'modified', 'title', 'comment_count', 'post__in'], true) ? $settings['orderby'] : 'date',
        'order' => ($settings['order'] ?? '') === 'ASC' ? 'ASC' : 'DESC',
        'pagination' => in_array($settings['pagination'] ?? '', ['numbers', 'more', 'none'], true) ? $settings['pagination'] : 'numbers',
        'excerpt_words' => min(100, absint($settings['excerpt_words'] ?? 22)),
        'heading_tag' => in_array($settings['heading_tag'] ?? '', ['h2', 'h3', 'h4', 'h5', 'h6', 'div'], true) ? $settings['heading_tag'] : 'h3',
        'image_size' => in_array($settings['image_size'] ?? '', ['thumbnail', 'medium', 'large', 'full'], true) ? $settings['image_size'] : 'large',
    ];
    foreach (['include', 'exclude'] as $key) {
        if (!empty($settings[$key . '_ids']) && is_string($settings[$key . '_ids'])) { $config[$key] = fcc_blog_ids(array_merge($config[$key], explode(',', $settings[$key . '_ids']))); }
    }
    foreach (['image', 'category', 'author', 'date', 'excerpt', 'read_more'] as $key) { $config['show_' . $key] = ($settings['show_' . $key] ?? 'yes') === 'yes'; }
    $config['new_tab'] = ($settings['new_tab'] ?? '') === 'yes';
    foreach (['read_label' => __('Read More', 'it-home-business-toolkit'), 'more_label' => __('Load More', 'it-home-business-toolkit'), 'all_label' => __('All Posts', 'it-home-business-toolkit'), 'empty_text' => __('No posts found.', 'it-home-business-toolkit')] as $key => $fallback) {
        $config[$key] = isset($settings[$key]) && is_scalar($settings[$key]) ? sanitize_text_field((string) $settings[$key]) : $fallback;
    }
    if (($settings['exclude_current'] ?? 'yes') === 'yes' && is_singular('post')) { $config['exclude'][] = get_queried_object_id(); }
    return $config;
}
function fcc_blog_query($config, $page = 1, $category = 0) {
    // Only published, non-password-protected blog posts can ever reach this widget or its endpoint.
    $args = ['post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'ignore_sticky_posts' => true,
        'posts_per_page' => $config['per_page'], 'paged' => max(1, min(1000, absint($page))), 'orderby' => $config['orderby'], 'order' => $config['order']];
    if ($config['include']) { $args['post__in'] = array_values(array_diff($config['include'], $config['exclude'])); if (!$args['post__in']) { $args['post__in'] = [0]; } }
    elseif ($config['exclude']) { $args['post__not_in'] = $config['exclude']; }
    if ($config['orderby'] === 'post__in' && !$config['include']) { $args['orderby'] = 'date'; }
    if ($config['authors']) { $args['author__in'] = $config['authors']; }
    foreach (['categories' => 'category', 'tags' => 'post_tag'] as $key => $taxonomy) {
        if ($config[$key]) { $args['tax_query'][] = ['taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $config[$key]]; }
    }
    // The clicked category narrows the configured query; it never replaces the editor's restrictions.
    if ($category) { $args['tax_query'][] = ['taxonomy' => 'category', 'field' => 'term_id', 'terms' => absint($category)]; }
    if (isset($args['tax_query'])) { $args['tax_query']['relation'] = 'AND'; }
    return new WP_Query($args);
}
function fcc_blog_cards($query, $config) {
    if (!$query->posts) { echo '<p class="ith-blog-empty">' . esc_html($config['empty_text']) . '</p>'; return; }
    foreach ($query->posts as $post) {
        $url = get_permalink($post); $title = get_the_title($post); $title = $title !== '' ? $title : __('Untitled', 'it-home-business-toolkit');
        echo '<article class="ith-blog-card">';
        if ($config['show_image'] && $config['layout'] !== 'minimal') {
            echo '<a class="ith-blog-image" href="' . esc_url($url) . '" aria-label="' . esc_attr($title) . '"' . ($config['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '') . ' tabindex="-1" aria-hidden="true">';
            $image = get_the_post_thumbnail($post, $config['image_size'], ['loading' => 'lazy', 'alt' => '']);
            if ($image) { echo wp_kses_post($image); } else { echo '<span class="ith-blog-image-placeholder" aria-hidden="true"></span>'; }
            echo '</a>';
        }
        echo '<div class="ith-blog-content">';
        if ($config['show_category']) {
            $terms = get_the_category($post->ID);
            if ($terms) {
                echo '<div class="ith-blog-categories">';
                foreach (array_slice($terms, 0, 2) as $term) { echo '<a href="' . esc_url(get_category_link($term)) . '">' . esc_html($term->name) . '</a>'; }
                echo '</div>';
            }
        }
        $tag = $config['heading_tag'];
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tag is restricted to h2/h3/h4/h5/h6/div in fcc_blog_config, including for signed AJAX requests.
        echo '<' . $tag . ' class="ith-blog-title"><a href="' . esc_url($url) . '"' . ($config['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . esc_html($title) . '</a></' . $tag . '>';
        if ($config['show_author'] || $config['show_date']) {
            echo '<div class="ith-blog-meta">';
            if ($config['show_author']) { echo '<span>' . esc_html(get_the_author_meta('display_name', $post->post_author)) . '</span>'; }
            if ($config['show_date']) { echo '<time datetime="' . esc_attr(get_the_date('c', $post)) . '">' . esc_html(get_the_date('', $post)) . '</time>'; }
            echo '</div>';
        }
        if ($config['show_excerpt'] && $config['excerpt_words']) {
            $excerpt = wp_trim_words(wp_strip_all_tags(strip_shortcodes(get_the_excerpt($post))), $config['excerpt_words']);
            echo '<p class="ith-blog-excerpt">' . esc_html($excerpt) . '</p>';
        }
        if ($config['show_read_more']) {
            echo '<a class="ith-blog-read-more" href="' . esc_url($url) . '"' . ($config['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . esc_html($config['read_label']) . '<span class="screen-reader-text">: ' . esc_html($title) . '</span><span aria-hidden="true"> →</span></a>';
        }
        echo '</div></article>';
    }
}
function fcc_blog_page_url($id, $page, $category, $base_url = '') {
    $url = add_query_arg(['ith_page_' . $id => $page, 'ith_cat_' . $id => $category], $base_url ?: false);
    return strtok($url, '#') . '#ith-blog-' . $id;
}
function fcc_blog_pagination($query, $config, $id, $page, $category, $base_url = '') {
    $pages = (int) $query->max_num_pages;
    if ($pages < 2 || $config['pagination'] === 'none') { return; }
    echo '<nav class="ith-blog-pagination" aria-label="' . esc_attr__('Blog pagination', 'it-home-business-toolkit') . '">';
    if ($config['pagination'] === 'more') {
        if ($page < $pages) { echo '<a class="ith-blog-page ith-blog-load-more" data-ith-page="' . absint($page + 1) . '" href="' . esc_url(fcc_blog_page_url($id, $page + 1, $category, $base_url)) . '">' . esc_html($config['more_label']) . '</a>'; }
    } else {
        if ($page > 1) { echo '<a class="ith-blog-page" data-ith-page="' . absint($page - 1) . '" href="' . esc_url(fcc_blog_page_url($id, $page - 1, $category, $base_url)) . '" aria-label="' . esc_attr__('Previous page', 'it-home-business-toolkit') . '">←</a>'; }
        $visible = array_unique(array_merge([1, $pages], range(max(1, $page - 2), min($pages, $page + 2)))); sort($visible); $previous = 0;
        foreach ($visible as $number) {
            if ($previous && $number - $previous > 1) { echo '<span class="ith-blog-ellipsis" aria-hidden="true">…</span>'; }
            echo '<a class="ith-blog-page" data-ith-page="' . absint($number) . '" href="' . esc_url(fcc_blog_page_url($id, $number, $category, $base_url)) . '"' . ($number === $page ? ' aria-current="page"' : '') . '>' . absint($number) . '</a>';
            $previous = $number;
        }
        if ($page < $pages) { echo '<a class="ith-blog-page" data-ith-page="' . absint($page + 1) . '" href="' . esc_url(fcc_blog_page_url($id, $page + 1, $category, $base_url)) . '" aria-label="' . esc_attr__('Next page', 'it-home-business-toolkit') . '">→</a>'; }
    }
    echo '</nav>';
}
function fcc_render_blog($settings, $id) {
    $config = fcc_blog_config($settings); $id = sanitize_key($id);
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only pagination/filtering of public posts; no state change or privileged data access.
    $page = isset($_GET['ith_page_' . $id]) && is_scalar($_GET['ith_page_' . $id]) ? max(1, min(1000, absint(wp_unslash($_GET['ith_page_' . $id])))) : 1;
    $category = isset($_GET['ith_cat_' . $id]) && is_scalar($_GET['ith_cat_' . $id]) ? absint(wp_unslash($_GET['ith_cat_' . $id])) : 0;
    // phpcs:enable WordPress.Security.NonceVerification.Recommended
    if (($settings['show_filters'] ?? '') !== 'yes') { $category = 0; }
    $config['filters'] = ($settings['show_filters'] ?? '') === 'yes';
    $json = wp_json_encode($config); $signature = hash_hmac('sha256', $json, wp_salt('auth'));
    $query = fcc_blog_query($config, $page, $category);
    echo '<div id="ith-blog-' . esc_attr($id) . '" class="ith-blog ith-blog--' . esc_attr($config['layout']) . ' ith-blog-preset-' . esc_attr($config['preset']) . (($settings['image_position'] ?? '') === 'right' ? ' ith-blog-image-right' : '') . '" data-ith-blog data-id="' . esc_attr($id) . '" data-config="' . esc_attr($json) . '" data-signature="' . esc_attr($signature) . '" data-category="' . absint($category) . '" data-endpoint="' . esc_url(admin_url('admin-ajax.php')) . '" tabindex="-1">';
    if ($config['filters']) {
        $terms = get_terms(['taxonomy' => 'category', 'hide_empty' => true, 'number' => 100]);
        echo '<nav class="ith-blog-filters" aria-label="' . esc_attr__('Filter blog posts', 'it-home-business-toolkit') . '"><a href="' . esc_url(fcc_blog_page_url($id, 1, 0)) . '" data-ith-category="0"' . (!$category ? ' aria-current="true"' : '') . '>' . esc_html($config['all_label']) . '</a>';
        if (!is_wp_error($terms)) { foreach ($terms as $term) { echo '<a href="' . esc_url(fcc_blog_page_url($id, 1, $term->term_id)) . '" data-ith-category="' . absint($term->term_id) . '"' . ($category === $term->term_id ? ' aria-current="true"' : '') . '>' . esc_html($term->name) . '</a>'; } }
        echo '</nav>';
    }
    echo '<div class="ith-blog-results" data-ith-results>'; fcc_blog_cards($query, $config); echo '</div><div data-ith-pagination>';
    fcc_blog_pagination($query, $config, $id, $page, $category);
    echo '</div><p class="ith-blog-status" role="status" aria-live="polite"></p></div>';
}
add_action('wp_ajax_fcc_blog_fetch', 'fcc_blog_fetch');
add_action('wp_ajax_nopriv_fcc_blog_fetch', 'fcc_blog_fetch');
function fcc_blog_fetch() {
    // This public read-only endpoint uses a signed editor configuration, not an expiring login nonce.
    $json = isset($_POST['config']) && is_string($_POST['config']) ? wp_unslash($_POST['config']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Exact bytes must be HMAC-verified before JSON parsing; re-sanitizing would invalidate the signature.
    $signature = isset($_POST['signature']) && is_string($_POST['signature']) ? sanitize_text_field(wp_unslash($_POST['signature'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Signed public query, no mutation.
    if (strlen($json) > 20000 || !preg_match('/^[a-f0-9]{64}$/', $signature) || !hash_equals(hash_hmac('sha256', $json, wp_salt('auth')), $signature)) { wp_send_json_error(['message' => __('This post list has changed. Refresh the page and try again.', 'it-home-business-toolkit')], 403); }
    $decoded = json_decode($json, true, 16);
    if (!is_array($decoded)) { wp_send_json_error(['message' => __('Invalid post list.', 'it-home-business-toolkit')], 400); }
    // Re-normalize signed settings before use. Internal normalized keys differ from editor controls.
    $settings = $decoded;
    foreach (['image', 'category', 'author', 'date', 'excerpt', 'read_more'] as $key) { $settings['show_' . $key] = !empty($decoded['show_' . $key]) ? 'yes' : ''; }
    $settings['new_tab'] = !empty($decoded['new_tab']) ? 'yes' : ''; $settings['exclude_current'] = '';
    $config = fcc_blog_config($settings);
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- HMAC above restricts the settings to a configuration already published by an editor. All results are public posts.
    $page = isset($_POST['page']) && is_scalar($_POST['page']) ? max(1, min(1000, absint(wp_unslash($_POST['page'])))) : 1;
    $category = !empty($decoded['filters']) && isset($_POST['category']) && is_scalar($_POST['category']) ? absint(wp_unslash($_POST['category'])) : 0;
    $id = isset($_POST['widget']) && is_string($_POST['widget']) ? sanitize_key(wp_unslash($_POST['widget'])) : 'posts';
    $base_url = isset($_POST['base_url']) && is_string($_POST['base_url']) ? esc_url_raw(wp_unslash($_POST['base_url']), ['https', 'http']) : home_url('/');
    // phpcs:enable WordPress.Security.NonceVerification.Missing
    if (wp_parse_url($base_url, PHP_URL_HOST) !== wp_parse_url(home_url('/'), PHP_URL_HOST)) { $base_url = home_url('/'); }
    $query = fcc_blog_query($config, $page, $category);
    ob_start(); fcc_blog_cards($query, $config); $html = ob_get_clean();
    ob_start(); fcc_blog_pagination($query, $config, $id, $page, $category, $base_url); $pagination = ob_get_clean();
    wp_send_json_success(['html' => $html, 'pagination' => $pagination, 'page' => $page, 'pages' => (int) $query->max_num_pages, 'total' => (int) $query->found_posts]);
}

<?php
// Run only in the disposable local WordPress/Elementor installation; uses synthetic public posts.
if (!defined('DOING_AJAX')) { define('DOING_AJAX', true); }
class FCC_Blog_Test_Die extends RuntimeException {}
add_filter('wp_die_ajax_handler', function () { return function () { throw new FCC_Blog_Test_Die(); }; });
$checks = 0; $ids = []; $terms = [];
$check = function ($ok, $message) use (&$checks) { if (!$ok) { throw new RuntimeException('FAIL: ' . $message); } $checks++; echo 'PASS: ' . $message . PHP_EOL; };
$ajax = function ($config, $extra = [], $tamper = false) {
    $json = wp_json_encode($config);
    $_POST = wp_slash(array_merge(['config' => $json, 'signature' => hash_hmac('sha256', $json, wp_salt('auth')), 'page' => 1, 'widget' => 'testblog', 'base_url' => home_url('/blog/')], $extra));
    if ($tamper) { $_POST['config'] .= ' '; }
    ob_start(); try { fcc_blog_fetch(); } catch (FCC_Blog_Test_Die $e) {} return json_decode(ob_get_clean(), true);
};
try {
    $a = wp_insert_term('Blog Check A ' . wp_generate_uuid4(), 'category'); $terms[] = $a['term_id'];
    $b = wp_insert_term('Blog Check B ' . wp_generate_uuid4(), 'category'); $terms[] = $b['term_id'];
    $tag = wp_insert_term('Blog Check Tag ' . wp_generate_uuid4(), 'post_tag');
    for ($i = 1; $i <= 9; $i++) {
        $id = wp_insert_post(['post_type' => 'post', 'post_status' => $i === 8 ? 'private' : ($i === 9 ? 'draft' : 'publish'), 'post_password' => $i === 7 ? 'private-test-password' : '', 'post_title' => 'Blog sample ' . $i, 'post_content' => 'Practical ideas, thoughtful design and stories from our team. Discover what makes each project worth sharing.', 'post_author' => 1]);
        $ids[] = $id; wp_set_post_terms($id, [$i % 2 ? $terms[0] : $terms[1]], 'category');
        if ($i % 2) { wp_set_post_terms($id, [$tag['term_id']], 'post_tag'); }
    }
    $config = fcc_blog_config(['include' => $ids, 'per_page' => 2, 'orderby' => 'post__in']);
    $q = fcc_blog_query($config); $check((int) $q->found_posts === 6 && count($q->posts) === 2, 'Published, non-password posts only; page size respected');
    $check(array_column(fcc_blog_query($config, 2)->posts, 'ID') === [$ids[2], $ids[3]], 'Page two follows hand-picked order without duplicates');
    $filtered = fcc_blog_query($config, 1, $terms[1]); $check((int) $filtered->found_posts === 3, 'Frontend category narrows the selected posts');
    $restricted = fcc_blog_config(['include' => $ids, 'categories' => [$terms[0]], 'per_page' => 24]);
    $check((int) fcc_blog_query($restricted, 1, $terms[1])->found_posts === 0, 'Clicked filter cannot replace configured category restrictions');
    $tagged = fcc_blog_config(['include' => $ids, 'tags' => [$tag['term_id']], 'per_page' => 24]);
    $check((int) fcc_blog_query($tagged)->found_posts === 3, 'Tag filter excludes other posts');
    $excluded = fcc_blog_config(['include' => $ids, 'exclude' => [$ids[0]], 'exclude_ids' => (string) $ids[1], 'per_page' => 24]);
    $check((int) fcc_blog_query($excluded)->found_posts === 4, 'Excluded selected posts and additional IDs stay excluded');
    $manual = fcc_blog_config(['include_ids' => implode(',', [$ids[0], $ids[1]])]);
    $check((int) fcc_blog_query($manual)->found_posts === 2, 'Manual ID inclusion supports posts outside editor dropdown');
    $check(fcc_blog_config(['per_page' => 999, 'heading_tag' => 'script', 'layout' => 'unknown'])['heading_tag'] === 'h3' && fcc_blog_config(['per_page' => 999])['per_page'] === 24, 'Unsafe tags/layout and oversized requests normalize safely');
    $layouts = ['grid', 'list', 'compact', 'overlay', 'featured', 'magazine', 'masonry', 'minimal']; $preview = '';
    foreach ($layouts as $layout) {
        $settings = ['include' => $ids, 'layout' => $layout, 'per_page' => 6, 'show_filters' => 'yes', 'pagination' => 'numbers'];
        ob_start(); fcc_render_blog($settings, 'check' . $layout); $html = ob_get_clean();
        $check(str_contains($html, 'ith-blog--' . $layout) && substr_count($html, '<article') === 6, $layout . ' renders six public cards');
        if ($layout === 'minimal') { $check(!str_contains($html, 'class="ith-blog-image"'), 'Minimal layout omits image markup'); }
        $preview .= '<section><h2>' . esc_html(ucfirst($layout)) . '</h2>' . $html . '</section>';
    }
    $off = fcc_blog_config(['include' => [$ids[0]], 'show_category' => '', 'show_author' => '', 'show_date' => '', 'show_excerpt' => '', 'show_read_more' => '', 'show_image' => '']);
    ob_start(); fcc_blog_cards(fcc_blog_query($off), $off); $html = ob_get_clean();
    $check(!str_contains($html, 'ith-blog-meta') && !str_contains($html, 'ith-blog-image') && !str_contains($html, 'ith-blog-excerpt') && !str_contains($html, 'ith-blog-read-more'), 'Content visibility controls remove corresponding output');
    $config['filters'] = true;
    $result = $ajax($config, ['page' => 2]); $check($result['success'] && $result['data']['page'] === 2 && substr_count($result['data']['html'], '<article') === 2, 'Signed anonymous page requests render page two');
    $filtered = $ajax($config, ['category' => $terms[1]]); $check($filtered['success'] && $filtered['data']['total'] === 3, 'Signed AJAX category filtering matches initial queries');
    $check(!$ajax($config, [], true)['success'], 'Tampered configuration is rejected');
    $config['filters'] = false; $unfiltered = $ajax($config, ['category' => $terms[1]]); $check($unfiltered['data']['total'] === 6, 'Requests cannot enable a disabled frontend category filter');
    $unsafe = $config; $unsafe['read_label'] = '<img onerror=alert(1)>Read';
    $result = $ajax($unsafe); $check(!str_contains($result['data']['html'], 'onerror'), 'Labels are sanitized even after signature verification');
    ob_start(); fcc_blog_pagination($q, $config, 'testblog', 1, 0, home_url('/blog/')); $nav = ob_get_clean();
    $check(str_contains($nav, 'ith_page_testblog=2') && str_contains($nav, 'aria-current="page"'), 'Page-number links work without JavaScript and identify current page');
    $more = $config; $more['pagination'] = 'more';
    ob_start(); fcc_blog_pagination(fcc_blog_query($more, 3), $more, 'testblog', 3, 0); $nav = ob_get_clean();
    $check($nav === '' || !str_contains($nav, 'ith-blog-load-more'), 'Final page has no Load More link');
    $check(fcc_admin_menu_target((object) ['id' => 'it-home-toolkit_page_fcc-smtp']) === 'fcc-smtp' && fcc_custom_admin_screen((object) ['id' => 'translated-title_page_fcc-settings']), 'Renamed/translated Settings and SMTP screens retain custom styling');
    $check(!fcc_custom_admin_screen((object) ['id' => 'edit-fcc_member', 'post_type' => 'fcc_member']), 'Native post lists do not inherit custom settings styles');
    $widget = \Elementor\Plugin::$instance->widgets_manager->get_widget_types('fcc-blog-posts');
    $check($widget instanceof FCC_Blog_Widget, 'Elementor registers ITH Blog Posts');
    wp_set_current_user(get_user_by('login', 'fcc_testadmin')->ID); set_current_screen('dashboard');
    $mode = new ReflectionProperty(\Elementor\Core\Frontend\Performance::class, 'is_frontend'); $mode->setAccessible(true); $mode->setValue(null, null); \Elementor\Plugin::$instance->editor->set_edit_mode(true);
    $controls = $widget->get_controls();
    $check(count($controls['layout']['options']) === 8 && count($controls['preset']['options']) === 4, 'Editor exposes eight layouts and four presets');
    $check(isset($controls['columns_mobile']) || !empty($controls['columns']['is_responsive']), 'Editor exposes native responsive columns for mobile');
    foreach (['categories', 'tags', 'authors', 'include', 'exclude', 'pagination', 'show_filters', 'heading_tag', 'excerpt_words', 'image_size', 'card_border_border', 'title_font_font_family'] as $key) { $check(isset($controls[$key]), 'Editor control available: ' . $key); }
    file_put_contents(dirname(__DIR__) . '/.test-env/blog-preview.html', '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>' . file_get_contents(FCC_PATH . 'assets/blog.css') . ' body{margin:0;background:#f5f7f6;padding:40px;font-family:Arial}section{max-width:1150px;margin:0 auto 70px}section>h2{font-size:28px;color:#0f2e24;margin:0 0 24px}</style></head><body>' . $preview . '</body></html>');
    // Separate fixtures for browser lifecycle tests, independent widget instances and live signatures.
    ob_start(); fcc_render_blog(['include' => $ids, 'per_page' => 2, 'pagination' => 'more', 'show_filters' => 'yes'], 'testmore'); $more_html = ob_get_clean();
    ob_start(); fcc_render_blog(['include' => $ids, 'per_page' => 2, 'show_filters' => 'yes'], 'testnumbers'); $numbers_html = ob_get_clean();
    file_put_contents(dirname(__DIR__) . '/.test-env/blog-dom-markup.html', $more_html . $numbers_html);
    echo 'TOTAL: ' . $checks . ' blog / SMTP checks passed' . PHP_EOL;
} finally {
    foreach ($ids as $id) { wp_delete_post($id, true); }
    foreach ($terms as $term) { wp_delete_term($term, 'category'); }
    if (isset($tag['term_id'])) { wp_delete_term($tag['term_id'], 'post_tag'); }
}

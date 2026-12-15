<?php
if (!defined('ABSPATH')) { exit; }

function fcc_investor_interests() {
    return [
        'pitch-deck' => 'Request Corporate Pitch Deck Only',
        'venture-equity' => 'Venture-Specific Equity',
        'strategic-partner' => 'Ecosystem Strategic Partner',
        'trade-alliance' => 'Commercial & Trade Alliance',
    ];
}

function fcc_investor_cards() {
    return [
        ['interest' => 'venture-equity', 'title' => 'Venture-Specific Equity', 'description' => 'Targeted capital participation in a specific venture.', 'benefits' => "Focused growth exposure\nQuarterly performance reporting\nMilestone-based scaling", 'button' => 'Inquire Now'],
        ['interest' => 'strategic-partner', 'title' => 'Ecosystem Strategic Partner', 'description' => 'Participation across Frame Crafts’ ventures and operations.', 'benefits' => "Diverse revenue exposure\nAccess to upcoming launches\nLeadership and governance updates", 'button' => 'Request Pitch Deck', 'featured' => 'yes'],
        ['interest' => 'trade-alliance', 'title' => 'Commercial & Trade Alliance', 'description' => 'Supply-chain, manufacturing and regional distribution partnerships.', 'benefits' => "Procurement and distribution\nCo-branded retail opportunities\nDedicated account management", 'button' => 'Discuss Alliance'],
    ];
}

function fcc_investor_lines($value, $class) {
    $lines = array_filter(array_map('trim', preg_split('/\R/', $value)), 'strlen');
    if (!$lines) { return; }
    echo '<ul class="' . esc_attr($class) . '">';
    foreach ($lines as $line) { echo '<li>' . esc_html($line) . '</li>'; }
    echo '</ul>';
}

function fcc_render_partnerships($settings) {
    fcc_assets();
    wp_enqueue_style('fcc-investor');
    $target = sanitize_title($settings['form_anchor'] ?? 'investor-inquiry') ?: 'investor-inquiry';
    echo '<section class="fcc fcc-partnerships"><header><h2>' . esc_html($settings['heading'] ?? 'Ways to Partner With Frame Crafts') . '</h2><p>' . esc_html($settings['intro'] ?? '') . '</p></header><div class="fcc-partnership-grid">';
    foreach ($settings['cards'] ?? fcc_investor_cards() as $card) {
        echo '<article class="fcc-partnership-card' . (('yes' === ($card['featured'] ?? '')) ? ' is-featured' : '') . '"><h3>' . esc_html($card['title'] ?? '') . '</h3><p>' . esc_html($card['description'] ?? '') . '</p>';
        fcc_investor_lines($card['benefits'] ?? '', 'fcc-partnership-benefits');
        echo '<a class="btn btn-primary" href="#' . esc_attr($target) . '" data-fcc-interest="' . esc_attr($card['interest'] ?? '') . '">' . esc_html(($card['button'] ?? '') ?: 'Inquire Now') . '</a></article>';
    }
    echo '</div></section>';
}

function fcc_render_investor($settings) {
    fcc_assets();
    wp_enqueue_style('fcc-investor');
    $anchor = sanitize_title($settings['form_anchor'] ?? 'investor-inquiry') ?: 'investor-inquiry';
    $uid = wp_unique_id('fcc-investor-');
    ?>
    <section class="fcc fcc-investor" id="<?php echo esc_attr($anchor); ?>" data-fcc-investor>
        <div class="fcc-investor-copy">
            <h2><?php echo esc_html($settings['heading'] ?? 'Ready to Explore Investment Opportunities?'); ?></h2>
            <p><?php echo esc_html($settings['intro'] ?? 'Request a corporate presentation or discuss a partnership with our leadership team.'); ?></p>
            <?php fcc_investor_lines($settings['benefits'] ?? "Corporate pitch deck\nMarket growth overview\nLeadership briefing", 'fcc-investor-benefits'); ?>
        </div>
        <form class="fcc-form contact-form fcc-investor-form" data-fcc-form="investor">
            <input type="hidden" name="kind" value="investor">
            <div class="fcc-honeypot" aria-hidden="true"><label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <?php
            fcc_form_field($uid, 'name', 'Full Name', 'text', 'Enter your full name');
            fcc_form_field($uid, 'email', 'Work Email', 'email', 'name@company.com', true, 254);
            fcc_form_field($uid, 'organization', 'Organization / Fund Name', 'text', 'Company or investment firm', false, 200);
            ?>
            <div class="form-group"><label for="<?php echo esc_attr($uid); ?>-interest">Area of Interest</label>
                <select name="interest" id="<?php echo esc_attr($uid); ?>-interest" required>
                    <?php foreach (fcc_investor_interests() as $value => $label) : ?>
                        <option value="<?php echo esc_attr($value); ?>"><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php
            fcc_form_field($uid, 'message', 'Brief Message', 'textarea', 'Tell us about your partnership goals…', false, 5000);
            fcc_render_turnstile('investor');
            ?>
            <button type="submit" class="btn btn-primary btn-block"><?php echo esc_html($settings['submit_label'] ?? 'Submit Investor Inquiry'); ?></button>
            <p class="form-status" role="status" aria-live="polite" tabindex="-1"></p>
            <noscript>Please enable JavaScript to submit this form.</noscript>
        </form>
    </section>
    <?php
}

add_shortcode('fcc_investor', function () {
    ob_start(); fcc_render_investor([]); return ob_get_clean();
});
add_shortcode('fcc_partnerships', function () {
    ob_start(); fcc_render_partnerships([]); return ob_get_clean();
});

<?php
if (did_action('elementor/loaded')) { throw new RuntimeException('Elementor is still loaded'); }
if (!post_type_exists('fcc_job') || !post_type_exists('fcc_application')) { throw new RuntimeException('Plugin backend is missing'); }
$html = do_shortcode('[fcc_jobs]');
if (!str_contains($html, 'Senior Frame Designer') || !str_contains($html, 'Submit Your Application')) { throw new RuntimeException('Shortcode fallback failed'); }
echo "PASS: backend and shortcode work without Elementor\n";

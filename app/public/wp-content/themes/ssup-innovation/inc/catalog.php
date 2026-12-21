<?php
defined('ABSPATH') || exit;

function ssup_catalog_field($name, $id = false) {
    return function_exists('get_field') && function_exists('acf_add_options_page') ? (get_field($name, $id) ?: []) : [];
}

function ssup_catalog_sections($sections) {
    $parts = [
        'catalog_hero'=>'hero', 'catalog_browse'=>'browse', 'catalog_signature'=>'cards',
        'catalog_awards'=>'awards', 'detail_awards'=>'awards', 'detail_related'=>'cards',
        'detail_facts'=>'facts', 'detail_overview'=>'split', 'detail_benefits'=>'split',
        'detail_technology'=>'split', 'detail_applications'=>'applications',
    ];
    // Only adjacent split sections share a sticky boundary.
    $in_stack = false;
    foreach ($sections as $section) {
        $layout = $section['acf_fc_layout'] ?? '';
        if (!isset($parts[$layout])) { continue; }
        $split = $parts[$layout] === 'split';
        if ($split !== $in_stack) {
            echo $split ? '<div class="catalog-stack">' : '</div>';
            $in_stack = $split;
        }
        get_template_part('template-parts/catalog/' . $parts[$layout], null, $section);
    }
    if ($in_stack) { echo '</div>'; }
}

function ssup_catalog_contact() {
    if (!ssup_setting('cta_title') && !ssup_setting('cta_link')) { return; }
    echo '<section class="ss-section ss-contact" id="contact">';
    get_template_part('template-parts/home/contact');
    echo '</section>';
}

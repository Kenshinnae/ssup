<?php
defined('ABSPATH') || exit;

function ssup_formula_taxonomies() {
    return array_intersect_key(ssup_taxonomies(), array_flip(['ssup_function', 'ssup_technology', 'ssup_platform', 'ssup_origin', 'ssup_recognition'])) + ['ssup_moq'=>'MOQ'];
}

add_action('init', static function () {
    register_post_type('ssup_formula', [
        'label'=>'Formulation Concepts', 'show_ui'=>true, 'show_in_menu'=>true,
        'menu_icon'=>'dashicons-clipboard', 'supports'=>['title','thumbnail','revisions'],
        'public'=>false, 'publicly_queryable'=>false, 'exclude_from_search'=>true,
        'show_in_rest'=>false, 'has_archive'=>false, 'rewrite'=>false, 'query_var'=>false,
    ]);
    register_taxonomy('ssup_moq', 'ssup_formula', [
        'label'=>'MOQ', 'hierarchical'=>true, 'public'=>false, 'show_ui'=>true,
        'rewrite'=>false, 'query_var'=>false, 'meta_box_cb'=>false,
    ]);
    foreach (ssup_formula_taxonomies() as $taxonomy=>$name) {
        register_taxonomy_for_object_type($taxonomy, 'ssup_formula');
    }
}, 15);

function ssup_is_formula_page() {
    return is_page_template('page-formulations.php');
}

// The listing page is the publication switch. Individual recipes never have public routes.
function ssup_formulations_live() {
    $page = get_page_by_path('formulation-concepts');
    return $page && $page->post_status === 'publish' && !$page->post_password
        && get_page_template_slug($page) === 'page-formulations.php';
}

function ssup_finder_taxonomies() {
    return ssup_is_formula_page() ? ssup_formula_taxonomies() : ssup_taxonomies();
}

function ssup_listing_groups() {
    $groups = ssup_filter_groups();
    if (!ssup_is_formula_page()) { return $groups; }
    foreach ($groups as &$group) {
        $group['taxonomies'] = array_intersect($group['taxonomies'], array_keys(ssup_formula_taxonomies()));
        if ($group['taxonomies'] === ['ssup_recognition']) { $group['label'] = 'Certifications'; }
    }
    unset($group);
    $groups[] = ['id'=>'moq', 'label'=>'MOQ', 'taxonomies'=>['ssup_moq']];
    return $groups;
}

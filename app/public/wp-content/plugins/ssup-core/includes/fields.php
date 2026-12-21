<?php
defined('ABSPATH') || exit;

add_filter('acf/settings/load_json', function ($paths) {
    $paths[] = SSUP_CORE_DIR . 'acf-json';
    return $paths;
});
foreach (['group_ssup_ingredient', 'group_ssup_filter', 'group_ssup_home', 'group_ssup_settings', 'group_ssup_science', 'group_ssup_award', 'group_ssup_event', 'group_ssup_menu', 'group_ssup_catalog', 'group_ssup_profile', 'group_ssup_technology', 'group_ssup_platform', 'group_ssup_about', 'group_ssup_sustainability', 'group_ssup_news', 'group_ssup_article', 'group_ssup_contact', 'group_ssup_formula', 'group_ssup_formulations', 'group_ssup_page_sections', 'group_ssup_extra_sections'] as $ssup_group_key) {
    add_filter('acf/settings/save_json/key=' . $ssup_group_key, function () {
        return SSUP_CORE_DIR . 'acf-json';
    });
}
unset($ssup_group_key);

function ssup_sync_initial_fields() {
    if (!function_exists('acf_import_field_group') || get_option('ssup_fields_installed')) { return; }
    foreach (glob(SSUP_CORE_DIR . 'acf-json/group_*.json') as $file) {
        $group = json_decode(file_get_contents($file), true);
        if ($group && !acf_get_field_group_post($group['key'])) {
            acf_import_field_group($group);
        }
    }
    update_option('ssup_fields_installed', 1, false);
}
add_action('acf/init', 'ssup_sync_initial_fields', 20);

/** Custom categories get selectors automatically; their keys stay stable after renames. */
function ssup_register_dynamic_category_fields() {
    if (!function_exists('acf_add_local_field')) { return; }
    $defaults = ssup_default_category_schema()['taxonomies'];
    foreach (ssup_taxonomies() as $taxonomy => $label) {
        if (isset($defaults[$taxonomy])) { continue; }
        acf_add_local_field([
            'key' => 'field_' . $taxonomy . '_terms', 'parent' => 'group_ssup_ingredient',
            'label' => $label, 'name' => $taxonomy . '_terms', 'type' => 'taxonomy',
            'taxonomy' => $taxonomy, 'field_type' => 'checkbox', 'add_term' => 0,
            'save_terms' => 1, 'load_terms' => 1, 'return_format' => 'id', 'multiple' => 1,
            'menu_order' => 100,
            'instructions' => 'Select every applicable category. Pending categories remain unavailable on the public Finder.',
        ]);
    }
}
add_action('acf/init', 'ssup_register_dynamic_category_fields', 30);

add_filter('acf/load_field_group', function ($group) {
    if ($group['key'] === 'group_ssup_filter') {
        $group['location'] = [];
        foreach (ssup_taxonomies() as $taxonomy => $label) {
            $group['location'][] = [['param' => 'taxonomy', 'operator' => '==', 'value' => $taxonomy]];
        }
    }
    return $group;
});

add_filter('acf/load_field/type=taxonomy', function ($field) {
    $labels = ssup_taxonomies();
    if (isset($labels[$field['taxonomy']]) && $field['key'] === 'field_' . $field['taxonomy'] . '_terms') {
        $field['label'] = $labels[$field['taxonomy']];
    }
    return $field;
});

// Match the order of selectors to the current frontend group/subgroup order.
add_filter('acf/load_fields', function ($fields, $parent) {
    if (($parent['key'] ?? '') !== 'group_ssup_ingredient') { return $fields; }
    $ordinary = [];
    $selectors = [];
    $taxonomies = ssup_taxonomies();
    foreach ($fields as $field) {
        $taxonomy = $field['taxonomy'] ?? '';
        if ($field['type'] === 'taxonomy' && strpos($taxonomy, 'ssup_') === 0 && $field['key'] === 'field_' . $taxonomy . '_terms') {
            if (isset($taxonomies[$taxonomy])) {
                $field['label'] = $taxonomies[$taxonomy];
                $selectors[$taxonomy] = $field;
            }
        } else {
            $ordinary[] = $field;
        }
    }
    foreach ($taxonomies as $taxonomy => $label) {
        if (isset($selectors[$taxonomy])) { $ordinary[] = $selectors[$taxonomy]; }
    }
    return $ordinary;
}, 20, 2);

// ACF JSON/DB definitions may outlive a deleted default category. Never render it again.
add_filter('acf/prepare_field/type=taxonomy', function ($field) {
    $taxonomy = $field['taxonomy'] ?? '';
    if (strpos($taxonomy, 'ssup_') === 0 && ($field['key'] ?? '') === 'field_' . $taxonomy . '_terms' && !isset(ssup_taxonomies()[$taxonomy])) { return false; }
    return $field;
}, 1);

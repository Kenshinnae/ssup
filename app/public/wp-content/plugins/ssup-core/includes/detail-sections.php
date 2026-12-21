<?php
defined('ABSPATH') || exit;

/** Each detail section has a stable ACF group. Only the items inside it can move. */
function ssup_detail_order($post_type) {
    $order = [
        'ssup_science' => ['tech_overview', 'tech_strengths', 'tech_powered'],
        'ssup_ingredient' => [
            'detail_facts', 'detail_overview', 'detail_benefits', 'detail_technology',
            'detail_applications', 'detail_awards', 'detail_related',
        ],
    ];
    return $order[$post_type] ?? [];
}

/**
 * Until the first save, read the original flexible row by layout name. Leave
 * the source metadata intact, including hidden sections and nested repeaters.
 */
function ssup_load_legacy_section($value, $post_id, $field) {
    if (!is_numeric($post_id) || metadata_exists('post', $post_id, '_' . $field['name'])) {
        return $value;
    }
    $layout = substr($field['name'], strlen('ssup_'));
    $prefix = strpos($layout, 'tech_') === 0 ? 'ssup_platform_sections' : 'ssup_detail_sections';
    if (!metadata_exists('post', $post_id, '_' . $prefix)) { return $value; }
    $layouts = (array) get_post_meta($post_id, $prefix, true);
    $index = array_search($layout, $layouts, true);
    $visible = $field['key'] . '_visible';
    if ($index === false) {
        // Awards previously appeared automatically when picked in Introduction.
        $value[$visible] = (int) ($layout === 'detail_awards');
        return $value;
    }
    $state = get_post_meta($post_id, '_' . $prefix . '_layout_meta', true);
    $value[$visible] = (int) !in_array($index, array_map('intval', $state['disabled'] ?? []), true);
    foreach ($field['sub_fields'] as $child) {
        if (!$child['name'] || $child['name'] === 'visible') { continue; }
        $child['name'] = $prefix . '_' . $index . '_' . $child['name'];
        $value[$child['key']] = acf_get_value($post_id, $child);
    }
    return $value;
}

foreach (array_merge(ssup_detail_order('ssup_science'), ssup_detail_order('ssup_ingredient')) as $ssup_layout) {
    add_filter('acf/load_value/key=field_ssup_' . $ssup_layout, 'ssup_load_legacy_section', 20, 3);
}
unset($ssup_layout);

/** Adapt the fixed fields to the existing section templates in template order. */
function ssup_detail_sections($post_id) {
    if (!function_exists('get_field') || !function_exists('acf_add_options_page')) { return []; }
    $rows = [];
    foreach (ssup_detail_order(get_post_type($post_id)) as $layout) {
        $row = get_field('field_ssup_' . $layout, $post_id);
        if (empty($row['visible'])) { continue; }
        unset($row['visible'], $row['']); // Ignore ACF's unnamed instruction fields.
        if (!array_filter($row) && !in_array($layout, ['detail_awards', 'detail_related', 'tech_powered'], true)) {
            continue;
        }
        $rows[] = ['acf_fc_layout' => $layout] + $row;
    }
    return $rows;
}

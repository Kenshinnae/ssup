<?php
/** Run: wp eval-file wp-content/plugins/ssup-core/tests/categories.php */
defined('ABSPATH') || exit;
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') { throw new RuntimeException('Local WP-CLI only.'); }
$original = get_option('ssup_finder_categories', null);
$posts = [];
$terms = [];
$custom_taxonomies = [];
$checks = 0;
$assert = function ($ok, $message) use (&$checks) {
    if (!$ok) { throw new RuntimeException($message); }
    $checks++;
};
try {
    $before = ssup_category_schema();
    $schema = ssup_update_category_schema($before, 'add_group', ['label' => 'QA Main Category', 'order' => 5]);
    $assert(!is_wp_error($schema), 'Main category can be added');
    $group = end($schema['groups']);
    $primary = $group['taxonomies'][0];
    $custom_taxonomies[] = $primary;
    $assert(strlen($primary) <= 32 && preg_match('/^ssup_f_[a-f0-9]+$/', $primary), 'Taxonomy key is generated safely');
    $schema = ssup_update_category_schema($schema, 'add_subgroup', ['group_id' => $group['id'], 'label' => 'QA Subcategory', 'order' => 20]);
    $new_group = end($schema['groups']);
    $secondary = $new_group['taxonomies'][1];
    $custom_taxonomies[] = $secondary;
    $assert(count($new_group['taxonomies']) === 2, 'Subgroup belongs to its main group');
    update_option('ssup_finder_categories', $schema, false);
    ssup_register_content();
    ssup_register_dynamic_category_fields();
    $assert(taxonomy_exists($primary) && taxonomy_exists($secondary), 'New groups register as working taxonomies');
    $assert(is_taxonomy_hierarchical($primary), 'Parent Category is available for new options');
    $assert(ssup_filter_groups()[0]['id'] === $group['id'], 'New group obeys display order');
    $assert(count(array_intersect(array_keys($before['taxonomies']), array_keys(ssup_taxonomies()))) === count($before['taxonomies']), 'Existing taxonomy keys and relationships are preserved');
    $field = acf_get_field('field_' . $primary . '_terms');
    $assert($field && $field['save_terms'] && $field['load_terms'], 'New ACF selector saves and loads real terms');
    $field_keys = wp_list_pluck(acf_get_fields('group_ssup_ingredient'), 'key');
    $assert(in_array('field_' . $primary . '_terms', $field_keys, true) && in_array('field_' . $secondary . '_terms', $field_keys, true), 'Both selectors appear in Ingredient details');
    $term_group = acf_get_field_group('group_ssup_filter');
    $assert(in_array($primary, array_map(function ($rule) { return $rule[0]['value']; }, $term_group['location']), true), 'New terms receive Ready/Pending and order fields');
    $make_term = function ($name, $parent = 0, $pending = false) use ($primary, &$terms) {
        $result = wp_insert_term($name, $primary, ['parent' => $parent]);
        if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); }
        $id = (int) $result['term_id'];
        $terms[] = [$id, $primary];
        update_term_meta($id, 'ssup_filter_status', $pending ? 'pending' : 'ready');
        return get_term($id, $primary);
    };
    $parent = $make_term('QA Parent');
    $child = $make_term('QA Child', $parent->term_id);
    $grandchild = $make_term('QA Grandchild', $child->term_id);
    $pending = $make_term('QA Pending Child', $parent->term_id, true);
    $make_post = function ($title, $ids) use ($primary, &$posts) {
        $id = wp_insert_post(['post_type' => 'ssup_ingredient', 'post_status' => 'publish', 'post_title' => $title]);
        $posts[] = $id;
        update_field('field_' . $primary . '_terms', $ids, $id);
        return $id;
    };
    $one = $make_post('QA Category Ingredient 1', [$parent->term_id, $child->term_id]);
    $two = $make_post('QA Category Ingredient 2', [$grandchild->term_id]);
    $three = $make_post('QA Pending Ingredient', [$pending->term_id]);
    $assert(wp_get_object_terms($two, $primary, ['fields' => 'ids']) === [$grandchild->term_id], 'Dynamic ACF field persists taxonomy relationships');
    $filter = [$primary => [$parent->slug]];
    $assert((int) ssup_find_ingredients($filter)->found_posts === 2, 'Parent includes children and grandchildren, excludes Pending-only assignments');
    $assert((int) ssup_find_ingredients([$primary => [$child->slug]])->found_posts === 2, 'Child includes its grandchildren');
    $assert((int) ssup_find_ingredients([$primary => [$parent->slug, $child->slug]])->found_posts === 2, 'Selecting parent and child does not duplicate results');
    $counts = ssup_facet_counts($filter);
    $assert($counts[$primary][$parent->term_id] === 2, 'Parent counts distinct ingredients across descendants');
    $assert($counts[$primary][$child->term_id] === 2 && $counts[$primary][$grandchild->term_id] === 1, 'Nested counts match actual result sets');
    $tree = ssup_term_tree(ssup_sorted_terms($primary));
    $depths = [];
    foreach ($tree as $row) { $depths[$row['term']->term_id] = $row['depth']; }
    $assert($depths[$parent->term_id] === 0 && $depths[$child->term_id] === 1 && $depths[$grandchild->term_id] === 2, 'Frontend displays nested levels');
    $public_url = ssup_finder_url($filter);
    $assert(strpos($public_url, 'by-qa-main-category=') !== false, 'Dynamic groups get readable query keys');
    $response = wp_remote_get($public_url, ['timeout' => 15]);
    $assert(!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200, 'New configuration is available on the very next public request');
    $html = wp_remote_retrieve_body($response);
    $assert(strpos($html, 'QA Main Category') !== false && strpos($html, 'QA Subcategory') !== false && strpos($html, 'QA Grandchild') !== false, 'Frontend displays the new main, subgroup and nested options');
    $assert(strpos($html, 'data-result-count="2"') !== false && strpos($html, '--filter-depth:2') !== false, 'Live HTML has correct hierarchy and filtered total');
    update_field('field_ssup_filter_status', 'ready', $primary . '_' . $pending->term_id);
    $assert((int) ssup_find_ingredients($filter)->found_posts === 3, 'Setting child Ready updates parent results immediately');
    $assert(ssup_facet_counts($filter)[$primary][$parent->term_id] === 3, 'Setting child Ready updates parent counts immediately');
    $schema = ssup_update_category_schema($schema, 'save_group', ['group_id' => $group['id'], 'label' => 'QA Renamed Main', 'order' => 900]);
    $schema = ssup_update_category_schema($schema, 'save_subgroup', ['taxonomy' => $secondary, 'label' => 'QA Renamed Subgroup', 'order' => 1]);
    update_option('ssup_finder_categories', $schema, false);
    $groups = ssup_filter_groups();
    $renamed = end($groups);
    $assert($renamed['label'] === 'QA Renamed Main' && $renamed['taxonomies'][0] === $secondary, 'Renames and ordering take effect without replacing taxonomy keys');
    $assert(ssup_finder_url($filter) === $public_url, 'Shared URLs stay stable after rename and reorder');
    $assert((int) ssup_find_ingredients($filter)->found_posts === 3, 'Existing saved filter URLs still work after renaming');
    $assert(is_wp_error(ssup_update_category_schema($schema, 'add_group', ['label' => ''])), 'Empty names are rejected');
    $assert(is_wp_error(ssup_update_category_schema($schema, 'add_subgroup', ['group_id' => 'missing', 'label' => 'Test'])), 'Invalid parents are rejected');
    $assert(is_wp_error(ssup_update_category_schema($schema, 'invalid', ['label' => 'Test'])), 'Unknown actions are rejected');
} finally {
    foreach ($posts as $id) { wp_delete_post($id, true); }
    foreach (array_reverse($terms) as $entry) { wp_delete_term($entry[0], $entry[1]); }
    foreach ($custom_taxonomies as $taxonomy) { unregister_taxonomy($taxonomy); }
    if ($original === null) { delete_option('ssup_finder_categories'); } else { update_option('ssup_finder_categories', $original, false); }
}
WP_CLI::success($checks . ' dynamic-category assertions passed; QA configuration and records removed.');

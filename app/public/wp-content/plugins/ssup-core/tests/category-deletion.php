<?php
/** Local-only deletion checks. Never delete existing user categories or ingredients. */
defined('ABSPATH') || exit;
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') { throw new RuntimeException('Local WP-CLI only.'); }
$original_option = get_option('ssup_finder_categories', null);
$original_user = get_current_user_id();
$original_cookie = $_COOKIE[LOGGED_IN_COOKIE] ?? null;
$original_meta = [];
foreach (array_keys(ssup_taxonomies()) as $taxonomy) {
    foreach (ssup_sorted_terms($taxonomy) as $term) $original_meta[$term->term_id] = get_term_meta($term->term_id);
}
$checks = 0; $post_id = 0; $qa_taxonomies = []; $sessions = $token = null;
$assert = function ($ok, $message) use (&$checks) { if (!$ok) throw new RuntimeException($message); $checks++; };
$save = function ($draft) { $result = ssup_save_category_draft($draft); if (is_wp_error($result)) throw new RuntimeException($result->get_error_message()); return $result; };
$remove_group = function ($draft, $id) {
    $draft['groups'] = array_values(array_filter($draft['groups'], function ($group) use ($id) { return $group['id'] !== $id; }));
    $draft['deleted_groups'][] = $id;
    return $draft;
};
$remove_subgroup = function ($draft, $id) {
    foreach ($draft['groups'] as &$group) $group['subgroups'] = array_values(array_filter($group['subgroups'], function ($sub) use ($id) { return $sub['id'] !== $id; }));
    unset($group);
    $draft['deleted_subgroups'][] = $id;
    return $draft;
};
try {
    $admin_id = (int) get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID'])[0];
    wp_set_current_user($admin_id);
    $draft = ssup_category_editor_state();
    $draft['groups'][] = ['id' => 'new-delete-group', 'label' => 'QA Delete Main', 'subgroups' => [
        ['id' => 'new-delete-primary', 'label' => 'QA Delete First', 'terms' => [
            ['id' => 'new-delete-parent', 'name' => 'QA Delete Parent', 'parent' => '0', 'status' => 'ready'],
            ['id' => 'new-delete-child', 'name' => 'QA Delete Child', 'parent' => 'new-delete-parent', 'status' => 'pending'],
        ]],
        ['id' => 'new-delete-second', 'label' => 'QA Delete Second', 'terms' => [['id' => 'new-delete-peer', 'name' => 'QA Retained Peer', 'parent' => '0', 'status' => 'ready']]],
    ]];
    $draft['groups'][] = ['id' => 'new-delete-empty', 'label' => 'QA Delete Empty', 'subgroups' => [['id' => 'new-delete-empty-sub', 'label' => 'QA Empty Subgroup', 'terms' => []]]];
    $saved = $save($draft);
    $group = $saved['groups'][count($saved['groups']) - 2];
    $empty = end($saved['groups']);
    $primary = $group['subgroups'][0]['id']; $secondary = $group['subgroups'][1]['id']; $empty_taxonomy = $empty['subgroups'][0]['id'];
    $qa_taxonomies = [$primary, $secondary, $empty_taxonomy];
    $parent = get_term_by('name', 'QA Delete Parent', $primary);
    $child = get_term_by('name', 'QA Delete Child', $primary);
    $peer = get_term_by('name', 'QA Retained Peer', $secondary);
    $post_id = wp_insert_post(['post_type' => 'ssup_ingredient', 'post_status' => 'draft', 'post_title' => 'QA Delete Relationships', 'post_content' => 'Keep this content']);
    wp_set_object_terms($post_id, [(int) $parent->term_id, (int) $child->term_id], $primary);
    wp_set_object_terms($post_id, [(int) $peer->term_id], $secondary);
    ssup_register_dynamic_category_fields();
    $before = ssup_category_editor_state();
    $bad = $remove_group($before, $group['id']); $bad['deleted_groups'] = [];
    $assert(is_wp_error(ssup_save_category_draft($bad)), 'Implicit category omission is rejected');
    $bad = $before; $bad['deleted_groups'] = [$group['id']];
    $assert(is_wp_error(ssup_save_category_draft($bad)), 'A deleted group cannot also remain in the saved tree');
    $bad = $before; $bad['deleted_subgroups'] = ['category'];
    $assert(is_wp_error(ssup_save_category_draft($bad)), 'Unrelated taxonomy cannot be deleted');
    $bad = $before; $bad['deleted_groups'] = [['malformed']];
    $assert(is_wp_error(ssup_save_category_draft($bad)), 'Malformed deletion IDs are rejected');
    $bad = $remove_group($before, $group['id']); $bad['deleted_groups'][] = $group['id'];
    $assert(is_wp_error(ssup_save_category_draft($bad)), 'Duplicate deletion declaration rejected');
    $all = $before; $all['groups'] = []; $all['deleted_groups'] = array_column($before['groups'], 'id');
    $assert(!is_wp_error(ssup_validate_category_draft($all, $before)), 'Explicit removal of the final category is valid without performing it');
    wp_set_current_user(0);
    $assert(is_wp_error(ssup_save_category_draft($remove_group($before, $empty['id']))), 'Unauthenticated category deletion denied');
    wp_set_current_user($admin_id);
    $capability = get_taxonomy($primary)->cap->delete_terms;
    get_taxonomy($primary)->cap->delete_terms = 'do_not_allow';
    $assert(is_wp_error(ssup_save_category_draft($remove_group($before, $group['id']))), 'Cascade deletion checks the child taxonomy delete capability');
    get_taxonomy($primary)->cap->delete_terms = $capability;
    $fail_after_delete = function ($id) use ($parent) { if ((int) $id === (int) $parent->term_id) throw new RuntimeException('Forced delete rollback'); };
    add_action('delete_term', $fail_after_delete);
    $failed = ssup_save_category_draft($remove_group($before, $group['id']));
    remove_action('delete_term', $fail_after_delete);
    $assert(is_wp_error($failed), 'Late deletion failure is reported');
    $assert(ssup_category_editor_state() === $before, 'Failed cascade restores schema, child parent links, terms and metadata');
    $assert(wp_get_object_terms($post_id, $primary, ['fields' => 'ids', 'orderby' => 'id']) === [(int) $parent->term_id, (int) $child->term_id], 'Rollback restores ingredient relationships');
    $assert(taxonomy_exists($primary) && taxonomy_exists($secondary), 'Rollback keeps taxonomy registrations');
    $saved = $save($remove_subgroup($before, $primary));
    $assert(!isset(ssup_taxonomies()[$primary]) && !taxonomy_exists($primary), 'Deleted subgroup is removed from registry');
    $assert(!get_term($parent->term_id) && !get_term($child->term_id), 'All subgroup options are deleted');
    $remaining = array_values(array_filter($saved['groups'], function ($g) use ($group) { return $g['id'] === $group['id']; }))[0];
    $assert(count($remaining['subgroups']) === 1 && $remaining['subgroups'][0]['id'] === $secondary, 'Sibling subgroup and parent group are preserved');
    $assert(has_term($peer->term_id, $secondary, $post_id), 'Relationships in other categories are preserved');
    $assert(get_post($post_id)->post_content === 'Keep this content', 'Ingredient content remains intact');
    $fields = acf_get_fields('group_ssup_ingredient');
    $assert(!in_array('field_' . $primary . '_terms', array_column($fields, 'key'), true), 'Deleted dynamic selector is absent from ACF');
    $assert(is_wp_error(ssup_save_category_draft($before)), 'Stale editors cannot bring deleted categories back');
    $response = wp_remote_get(ssup_finder_url(), ['timeout' => 15]);
    $html = wp_remote_retrieve_body($response);
    $assert(strpos($html, 'QA Delete First') === false && strpos($html, 'QA Retained Peer') !== false, 'Public Finder immediately uses remaining categories');
    $assert(ssup_normalize_filters([$primary => ['qa-delete-parent']]) === [], 'Old filter URL values for deleted taxonomy are ignored safely');
    // Delete an empty main category through the authenticated HTTP endpoint.
    $sessions = WP_Session_Tokens::get_instance($admin_id); $token = $sessions->create(time() + 120);
    $logged = wp_generate_auth_cookie($admin_id, time() + 120, 'logged_in', $token); $_COOKIE[LOGGED_IN_COOKIE] = $logged;
    $cookies = [new WP_Http_Cookie(['name' => AUTH_COOKIE, 'value' => wp_generate_auth_cookie($admin_id, time() + 120, 'auth', $token)]), new WP_Http_Cookie(['name' => LOGGED_IN_COOKIE, 'value' => $logged])];
    $response = wp_remote_post(admin_url('admin-post.php'), ['timeout' => 15, 'cookies' => $cookies, 'body' => ['action' => 'ssup_save_categories', '_wpnonce' => wp_create_nonce('ssup_save_categories'), 'draft' => wp_json_encode($remove_group($saved, $empty['id']))]]);
    $json = json_decode(wp_remote_retrieve_body($response), true);
    $assert(wp_remote_retrieve_response_code($response) === 200 && !empty($json['success']), 'Empty main deletion works through the real save endpoint');
    wp_cache_delete('ssup_finder_categories', 'options'); wp_cache_delete('alloptions', 'options');
    $assert(!in_array($empty['id'], array_column(ssup_category_editor_state()['groups'], 'id'), true), 'Empty main stays removed after a fresh request');
    $saved = $save($remove_subgroup(ssup_category_editor_state(), $secondary));
    $remaining = array_values(array_filter($saved['groups'], function ($g) use ($group) { return $g['id'] === $group['id']; }))[0];
    $assert($remaining['subgroups'] === [], 'Last subgroup can be removed while main remains editable');
    $html = wp_remote_retrieve_body(wp_remote_get(ssup_finder_url(), ['timeout' => 15]));
    $assert(strpos($html, 'QA Delete Main') === false, 'Empty main is not shown as a broken public filter');
    $saved = $save($remove_group($saved, $group['id']));
    $assert(!in_array($group['id'], array_column($saved['groups'], 'id'), true), 'Main with no subgroups can be deleted');
    $assert(get_post($post_id)->post_status === 'draft', 'Ingredient remains a draft after all category deletions');
    $draft = $saved;
    $draft['groups'][] = ['id' => 'new-cascade-main', 'label' => 'QA Full Cascade', 'subgroups' => [['id' => 'new-cascade-tax', 'label' => 'QA Cascade Options', 'terms' => [['id' => 'new-cascade-option', 'name' => 'QA Cascade Option', 'parent' => '0', 'status' => 'ready']]]]];
    $saved = $save($draft);
    $cascade = end($saved['groups']);
    $cascade_tax = $cascade['subgroups'][0]['id']; $qa_taxonomies[] = $cascade_tax;
    $cascade_term = (int) $cascade['subgroups'][0]['terms'][0]['id'];
    wp_set_object_terms($post_id, [$cascade_term], $cascade_tax);
    $saved = $save($remove_group($saved, $cascade['id']));
    $assert(!taxonomy_exists($cascade_tax) && !get_term($cascade_term), 'Nonempty main deletion cascades to subgroups and their options');
    $assert(get_post($post_id)->post_content === 'Keep this content', 'Successful full cascade preserves ingredient content');
    // Default JSON-backed fields must also disappear when absent from the active registry.
    $virtual = ssup_category_schema();
    unset($virtual['taxonomies']['ssup_function']);
    foreach ($virtual['groups'] as &$g) $g['taxonomies'] = array_values(array_diff($g['taxonomies'], ['ssup_function']));
    unset($g);
    $virtual_option = function () use ($virtual) { return $virtual; };
    add_filter('pre_option_ssup_finder_categories', $virtual_option);
    $assert(acf_prepare_field(acf_get_field('field_ssup_function_terms')) === false, 'Removed default ACF field is hidden without changing its JSON');
    remove_filter('pre_option_ssup_finder_categories', $virtual_option);
} finally {
    if (isset($fail_after_delete)) remove_action('delete_term', $fail_after_delete);
    if (isset($virtual_option)) remove_filter('pre_option_ssup_finder_categories', $virtual_option);
    if ($sessions && $token) $sessions->destroy($token);
    if ($original_cookie === null) unset($_COOKIE[LOGGED_IN_COOKIE]); else $_COOKIE[LOGGED_IN_COOKIE] = $original_cookie;
    if ($post_id) wp_delete_post($post_id, true);
    foreach ($qa_taxonomies as $taxonomy) {
        if (!taxonomy_exists($taxonomy)) register_taxonomy($taxonomy, 'ssup_ingredient', ['hierarchical' => true]);
        foreach (get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false]) as $term) wp_delete_term($term->term_id, $taxonomy);
        unregister_taxonomy($taxonomy);
    }
    foreach ($original_meta as $id => $meta) {
        foreach (['ssup_filter_status', '_ssup_filter_status', 'ssup_filter_order', '_ssup_filter_order'] as $key) {
            delete_term_meta($id, $key);
            foreach ($meta[$key] ?? [] as $value) add_term_meta($id, $key, maybe_unserialize($value));
        }
    }
    if ($original_option === null) delete_option('ssup_finder_categories'); else update_option('ssup_finder_categories', $original_option, false);
    ssup_register_content(); wp_set_current_user($original_user);
}
WP_CLI::success("Category deletion: {$checks} assertions passed; only temporary QA data removed.");

<?php
/** Local end-to-end checks for the one-save category editor. */
defined('ABSPATH') || exit;
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') { throw new RuntimeException('Local WP-CLI only.'); }
$original_option = get_option('ssup_finder_categories', null);
$original_user = get_current_user_id();
$original_cookie = $_COOKIE[LOGGED_IN_COOKIE] ?? null;
$original_meta = [];
$baseline_taxonomies = array_keys(ssup_taxonomies());
foreach ($baseline_taxonomies as $taxonomy) {
    foreach (ssup_sorted_terms($taxonomy) as $term) { $original_meta[$term->term_id] = get_term_meta($term->term_id); }
}
$checks = 0;
$token = $sessions = null;
$extra_taxonomies = [];
$assert = function ($ok, $message) use (&$checks) { if (!$ok) { throw new RuntimeException($message); } $checks++; };
$must_save = function ($draft) { $result = ssup_save_category_draft($draft); if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); } return $result; };
try {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    $admin_id = (int) $admins[0];
    wp_set_current_user($admin_id);
    $baseline = ssup_category_editor_state();
    $draft = $baseline;
    $draft['groups'] = array_reverse($draft['groups']);
    foreach ($draft['groups'] as &$group) {
        if ($group['id'] === 'technology-platform') { $group['subgroups'] = array_reverse($group['subgroups']); }
    }
    unset($group);
    $draft['groups'][] = ['id' => 'new-qa-group', 'label' => 'QA Bulk Category', 'subgroups' => [
        ['id' => 'new-qa-primary', 'label' => 'QA Primary', 'terms' => [
            ['id' => 'new-qa-child', 'name' => 'QA Child', 'parent' => 'new-qa-parent', 'status' => 'pending'],
            ['id' => 'new-qa-parent', 'name' => 'QA Parent', 'parent' => '0', 'status' => 'ready'],
            ['id' => 'new-qa-peer', 'name' => 'QA Peer', 'parent' => '0', 'status' => 'ready'],
        ]],
        ['id' => 'new-qa-secondary', 'label' => 'QA Secondary', 'terms' => []],
    ]];
    $saved = $must_save($draft);
    $qa_group = end($saved['groups']);
    $primary = $qa_group['subgroups'][0]['id'];
    $secondary = $qa_group['subgroups'][1]['id'];
    $extra_taxonomies = [$primary, $secondary];
    $assert($saved['groups'][0]['id'] === end($baseline['groups'])['id'], 'Main group ordering persists from array order');
    $tech = array_values(array_filter($saved['groups'], function ($g) { return $g['id'] === 'technology-platform'; }))[0];
    $assert($tech['subgroups'][0]['id'] === 'ssup_platform', 'Subgroup ordering persists');
    $assert(taxonomy_exists($primary) && taxonomy_exists($secondary), 'One save creates main and subgroups');
    $assert(count($qa_group['subgroups'][0]['terms']) === 3, 'One save creates all nested terms');
    $parent = get_term_by('name', 'QA Parent', $primary);
    $child = get_term_by('name', 'QA Child', $primary);
    $peer = get_term_by('name', 'QA Peer', $primary);
    $assert((int) $child->parent === (int) $parent->term_id && !ssup_term_ready($child), 'Temporary parent IDs resolve, including child before parent');
    $assert(get_term_meta($child->term_id, '_ssup_filter_status', true) === 'field_ssup_filter_status', 'Bulk save remains ACF compatible');
    $assert(is_wp_error(ssup_save_category_draft($draft)), 'Stale snapshots are rejected');
    $draft = $saved;
    $index = count($draft['groups']) - 1;
    $terms =& $draft['groups'][$index]['subgroups'][0]['terms'];
    $terms = [
        ['id' => (string) $peer->term_id, 'name' => 'QA Peer Renamed', 'parent' => '0', 'status' => 'pending'],
        ['id' => (string) $child->term_id, 'name' => 'QA Child', 'parent' => '0', 'status' => 'ready'],
        ['id' => (string) $parent->term_id, 'name' => 'QA Parent', 'parent' => (string) $child->term_id, 'status' => 'ready'],
    ];
    unset($terms);
    $saved = $must_save($draft);
    $assert(ssup_sorted_terms($primary)[0]->term_id === $peer->term_id, 'Term order follows visual array order');
    $assert(get_term($peer->term_id)->slug === $peer->slug && !ssup_term_ready(get_term($peer->term_id)), 'Renaming preserves slug and saves Pending');
    $assert((int) get_term($parent->term_id)->parent === (int) $child->term_id && (int) get_term($child->term_id)->parent === 0, 'Parent reversal works without transient hierarchy cycles');
    $before = ssup_category_editor_state();
    $bad = $before;
    $bad['groups'][0]['label'] = 'Should not save';
    $bad['groups'][$index]['subgroups'][0]['terms'][2]['status'] = 'invalid';
    $assert(is_wp_error(ssup_save_category_draft($bad)), 'Invalid final row rejects whole draft');
    $assert(ssup_category_editor_state() === $before, 'Earlier edits are not partially saved after validation failure');
    $bad = $before; array_pop($bad['groups']);
    $assert(is_wp_error(ssup_save_category_draft($bad)), 'Existing group cannot disappear silently');
    $bad = $before; array_pop($bad['groups'][$index]['subgroups'][0]['terms']);
    $assert(is_wp_error(ssup_save_category_draft($bad)), 'Existing term requires an explicit deletion');
    $bad = $before;
    $bad['groups'][$index]['subgroups'][0]['terms'][0]['parent'] = $bad['groups'][$index]['subgroups'][0]['terms'][0]['id'];
    $assert(is_wp_error(ssup_save_category_draft($bad)), 'Cycle is rejected');
    $bad = $before; $bad['groups'][$index]['subgroups'][0]['terms'][0]['parent'] = (string) ssup_sorted_terms('ssup_function')[0]->term_id;
    $assert(is_wp_error(ssup_save_category_draft($bad)), 'Cross taxonomy parent is rejected');
    $bad = $before; $bad['groups'][0]['label'] = ['malformed'];
    $assert(is_wp_error(ssup_save_category_draft($bad)), 'Malformed nested values are rejected');
    wp_set_current_user(0);
    $assert(is_wp_error(ssup_save_category_draft($before)), 'Unauthenticated mutations are denied');
    wp_set_current_user($admin_id);
    // Force a late WP API failure after schema/term writes to exercise actual rollback.
    $reject_term = function ($term) { return $term === 'QA Forced Failure' ? new WP_Error('qa_failure', 'QA rollback check') : $term; };
    add_filter('pre_insert_term', $reject_term);
    $bad = $before;
    $bad['groups'][0]['label'] = 'Should roll back';
    $bad['groups'][$index]['subgroups'][0]['terms'][] = ['id' => 'new-qa-fail', 'name' => 'QA Forced Failure', 'parent' => '0', 'status' => 'ready'];
    $failed = ssup_save_category_draft($bad);
    remove_filter('pre_insert_term', $reject_term);
    $assert(is_wp_error($failed), 'Late WordPress write failure is reported');
    $assert(ssup_category_editor_state() === $before, 'Transaction rolls back all earlier changes and caches');
    $response = wp_remote_get(ssup_finder_url(), ['timeout' => 15]);
    $html = wp_remote_retrieve_body($response);
    $assert(wp_remote_retrieve_response_code($response) === 200 && strpos($html, 'QA Bulk Category') !== false, 'New categories immediately appear on the public Finder');
    $assert(strpos($html, 'filter-group-physical-form') < strpos($html, 'filter-group-function'), 'Public main order matches saved order');
    $assert(strpos($html, '>Platforms<') < strpos($html, '>Technologies<'), 'Public subgroup order matches saved order');
    $assert(strpos($html, 'proposed') === false, 'Proposed caption is removed');
    foreach (ssup_taxonomies() as $taxonomy => $label) { $assert(get_taxonomy($taxonomy)->show_in_menu === false, 'Individual taxonomy menu hidden: ' . $taxonomy); }
    // Actual authenticated admin-post HTTP, including CSRF and stale revisions.
    $sessions = WP_Session_Tokens::get_instance($admin_id);
    $token = $sessions->create(time() + 300);
    $auth_cookie = wp_generate_auth_cookie($admin_id, time() + 300, 'auth', $token);
    $logged_cookie = wp_generate_auth_cookie($admin_id, time() + 300, 'logged_in', $token);
    $_COOKIE[LOGGED_IN_COOKIE] = $logged_cookie;
    $cookies = [new WP_Http_Cookie(['name' => AUTH_COOKIE, 'value' => $auth_cookie]), new WP_Http_Cookie(['name' => LOGGED_IN_COOKIE, 'value' => $logged_cookie])];
    $post = function ($body) use ($cookies) { return wp_remote_post(admin_url('admin-post.php'), ['timeout' => 20, 'cookies' => $cookies, 'body' => $body]); };
    $body = ['action' => 'ssup_save_categories', '_wpnonce' => 'invalid', 'draft' => wp_json_encode($before)];
    $response = $post($body);
    $assert(wp_remote_retrieve_response_code($response) === 403, 'Bulk endpoint rejects invalid nonce');
    $body['_wpnonce'] = wp_create_nonce('ssup_save_categories');
    $response = $post($body);
    $json = json_decode(wp_remote_retrieve_body($response), true);
    $assert(wp_remote_retrieve_response_code($response) === 200 && !empty($json['success']), 'Real one-save HTTP endpoint returns success and fresh snapshot');
    $body['draft'] = wp_json_encode($baseline);
    $assert(wp_remote_retrieve_response_code($post($body)) === 409, 'Real endpoint rejects stale editor');
    $admin_page = wp_remote_get(admin_url('edit.php?post_type=ssup_ingredient&page=ssup-finder-categories'), ['cookies' => $cookies, 'timeout' => 15]);
    $html = wp_remote_retrieve_body($admin_page);
    $assert(wp_remote_retrieve_response_code($admin_page) === 200 && strpos($html, 'ssup-save-bar') !== false, 'Admin page includes sticky global save');
    $assert(substr_count($html, 'id="ssup-save-all"') === 1 && strpos($html, 'type="number"') === false, 'Exactly one save control and no numeric order input');
    $assert(strpos($html, 'edit-tags.php?taxonomy=ssup_') === false, 'Admin sidebar has no separate category links');
    $assert(strpos($html, 'Show proposed') === false, 'Proposed switch removed from editor');
    // Delete only our QA parent, explicitly reparenting its child in the same save.
    $draft = ssup_category_editor_state();
    $terms =& $draft['groups'][$index]['subgroups'][0]['terms'];
    $terms = array_values(array_filter($terms, function ($t) use ($child) { return $t['id'] !== (string) $child->term_id; }));
    foreach ($terms as &$term) { if ($term['parent'] === (string) $child->term_id) { $term['parent'] = '0'; } }
    unset($term, $terms);
    $draft['deleted'] = [(string) $child->term_id];
    $must_save($draft);
    $assert(!get_term($child->term_id) && (int) get_term($parent->term_id)->parent === 0, 'Staged delete and reparent commit together');
} finally {
    if ($token && $sessions) { $sessions->destroy($token); }
    if ($original_cookie === null) { unset($_COOKIE[LOGGED_IN_COOKIE]); } else { $_COOKIE[LOGGED_IN_COOKIE] = $original_cookie; }
    // Discover any generated fixture taxonomy even if an assertion stopped early.
    foreach (array_diff(array_keys(ssup_taxonomies()), $baseline_taxonomies) as $taxonomy) { $extra_taxonomies[] = $taxonomy; }
    foreach (array_unique($extra_taxonomies) as $taxonomy) {
        foreach (get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false]) as $term) { wp_delete_term($term->term_id, $taxonomy); }
        unregister_taxonomy($taxonomy);
    }
    foreach ($original_meta as $id => $meta) {
        foreach (['ssup_filter_status', '_ssup_filter_status', 'ssup_filter_order', '_ssup_filter_order'] as $key) {
            delete_term_meta($id, $key);
            foreach ($meta[$key] ?? [] as $value) { add_term_meta($id, $key, maybe_unserialize($value)); }
        }
    }
    if ($original_option === null) { delete_option('ssup_finder_categories'); } else { update_option('ssup_finder_categories', $original_option, false); }
    ssup_register_content();
    wp_set_current_user($original_user);
}
WP_CLI::success("Category editor: {$checks} assertions passed.");

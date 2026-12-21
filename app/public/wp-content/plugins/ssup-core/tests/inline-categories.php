<?php
/** Run: wp eval-file wp-content/plugins/ssup-core/tests/inline-categories.php */
defined('ABSPATH') || exit;
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') { throw new RuntimeException('Local WP-CLI only.'); }
$checks = 0;
$created = [];
$post_id = 0;
$original_user = get_current_user_id();
$original_cookie = $_COOKIE[LOGGED_IN_COOKIE] ?? null;
$token = null;
$sessions = null;
$assert = function ($ok, $message) use (&$checks) { if (!$ok) { throw new RuntimeException($message); } $checks++; };
$prefix = 'SSUP Inline QA ' . substr(wp_generate_uuid4(), 0, 8);
$base = ['taxonomy' => 'ssup_function', 'parent_id' => '0', 'filter_status' => 'ready', 'filter_order' => '500'];
$fresh = function ($id) {
    clean_term_cache($id, 'ssup_function');
    wp_cache_delete($id, 'term_meta');
    return get_term($id, 'ssup_function');
};
try {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    $admin_id = (int) $admins[0];
    wp_set_current_user($admin_id);
    $parent = ssup_manage_category_term('add_term', $base + ['term_name' => $prefix . ' Parent']);
    $assert(!is_wp_error($parent), 'Inline add creates a native term');
    $parent_id = $created[] = $parent['term_id'];
    $child_input = array_merge($base, ['term_name' => $prefix . ' Child', 'parent_id' => (string) $parent_id, 'filter_status' => 'pending']);
    $child = ssup_manage_category_term('add_term', $child_input);
    $assert(!is_wp_error($child), 'Inline add supports a child term');
    $child_id = $created[] = $child['term_id'];
    $child_term = $fresh($child_id);
    $old_slug = $child_term->slug;
    $assert((int) $child_term->parent === $parent_id && !ssup_term_ready($child_term), 'Parent and Pending fields are stored');
    $post_id = wp_insert_post(['post_type' => 'ssup_ingredient', 'post_status' => 'publish', 'post_title' => $prefix . ' Ingredient']);
    wp_set_object_terms($post_id, [$child_id], 'ssup_function');
    $parent_filter = ['ssup_function' => [get_term($parent_id)->slug]];
    $assert((int) ssup_find_ingredients($parent_filter)->found_posts === 0, 'Pending child is unavailable through the parent');
    $save = array_merge($child_input, ['term_id' => $child_id, 'term_name' => $prefix . ' Renamed', 'term_revision' => ssup_category_term_revision($child_term), 'filter_status' => 'ready', 'filter_order' => '20']);
    $result = ssup_manage_category_term('save_term', $save);
    $assert(!is_wp_error($result), 'Inline edit succeeds');
    $child_term = $fresh($child_id);
    $assert($child_term->slug === $old_slug && has_term($child_id, 'ssup_function', $post_id), 'Renaming preserves filter URLs and ingredient relationships');
    $assert((int) ssup_find_ingredients($parent_filter)->found_posts === 1, 'Ready change immediately updates frontend filtering');
    $assert(get_term_meta($child_id, '_ssup_filter_status', true) === 'field_ssup_filter_status', 'Native term edits remain compatible with ACF');
    $assert(is_wp_error(ssup_manage_category_term('save_term', $save)), 'Stale edits are rejected');
    $save['term_revision'] = ssup_category_term_revision($child_term);
    $assert(is_wp_error(ssup_manage_category_term('save_term', array_merge($save, ['parent_id' => (string) $child_id]))), 'Self-parent is rejected');
    $parent_save = array_merge($base, ['term_id' => $parent_id, 'term_name' => $prefix . ' Parent', 'parent_id' => (string) $child_id, 'term_revision' => ssup_category_term_revision(get_term($parent_id))]);
    $assert(is_wp_error(ssup_manage_category_term('save_term', $parent_save)), 'Hierarchy cycles are rejected');
    $other = get_terms(['taxonomy' => 'ssup_technology', 'hide_empty' => false, 'number' => 1]);
    $assert(is_wp_error(ssup_manage_category_term('save_term', array_merge($save, ['parent_id' => (string) $other[0]->term_id]))), 'Parent from another taxonomy is rejected');
    $assert(is_wp_error(ssup_manage_category_term('add_term', $base + ['term_name' => $prefix . ' Parent'])), 'Duplicate sibling names are rejected');
    $assert(is_wp_error(ssup_manage_category_term('save_term', array_merge($save, ['filter_status' => 'invalid']))), 'Invalid status is rejected');
    $assert(is_wp_error(ssup_manage_category_term('save_term', array_merge($save, ['filter_order' => '-1']))), 'Negative order is rejected');
    $assert(is_wp_error(ssup_manage_category_term('save_term', array_merge($save, ['term_name' => ['invalid']]))), 'Malformed names are rejected');
    wp_set_current_user(0);
    $assert(is_wp_error(ssup_manage_category_term('save_term', $save)), 'Guest writes are denied');
    wp_set_current_user($admin_id);
    ob_start(); ssup_render_term_manager('ssup_function'); $html = ob_get_clean();
    $assert(strpos($html, 'edit-tags.php') === false && strpos($html, 'data-ssup-term-form') !== false, 'Terms are managed inline without links to a second editor');
    $assert(substr_count($html, '<form ') === substr_count($html, '</form>'), 'Inline editor forms are balanced');
    $delete = ['taxonomy' => 'ssup_function', 'term_id' => $parent_id, 'term_revision' => ssup_category_term_revision(get_term($parent_id))];
    $assert(is_wp_error(ssup_manage_category_term('delete_term', $delete)), 'Deletion requires explicit confirmation');
    $assert(!is_wp_error(ssup_manage_category_term('delete_term', $delete + ['confirm_delete' => '1'])), 'Confirmed deletion succeeds');
    $assert((int) $fresh($child_id)->parent === 0 && get_post($post_id), 'Deleting a parent reparents children and preserves ingredients');

    // Exercise the actual admin-post JSON endpoint using an ephemeral local session.
    // Cookie values stay in memory and this session is destroyed in finally.
    $sessions = WP_Session_Tokens::get_instance($admin_id);
    $expires = time() + 300;
    $token = $sessions->create($expires);
    $logged_in = wp_generate_auth_cookie($admin_id, $expires, 'logged_in', $token);
    $_COOKIE[LOGGED_IN_COOKIE] = $logged_in;
    $cookies = [
        new WP_Http_Cookie(['name' => AUTH_COOKIE, 'value' => wp_generate_auth_cookie($admin_id, $expires, 'auth', $token)]),
        new WP_Http_Cookie(['name' => LOGGED_IN_COOKIE, 'value' => $logged_in]),
    ];
    $nonce = wp_create_nonce('ssup_save_category');
    $send = function ($body) use ($cookies, $nonce) {
        $body = array_merge(['action' => 'ssup_save_category', '_wpnonce' => $nonce, 'ssup_async' => '1'], $body);
        $response = wp_remote_post(admin_url('admin-post.php'), ['cookies' => $cookies, 'body' => $body, 'timeout' => 15, 'redirection' => 0]);
        if (is_wp_error($response)) { throw new RuntimeException($response->get_error_message()); }
        return ['status' => wp_remote_retrieve_response_code($response), 'body' => json_decode(wp_remote_retrieve_body($response), true), 'location' => wp_remote_retrieve_header($response, 'location')];
    };
    $bad_nonce = $send($base + ['category_action' => 'add_term', 'term_name' => $prefix . ' CSRF', '_wpnonce' => 'bad']);
    $assert($bad_nonce['status'] === 403 && $bad_nonce['body']['success'] === false, 'HTTP nonce failures return JSON without mutation');
    $response = $send($base + ['category_action' => 'add_term', 'term_name' => $prefix . ' HTTP']);
    $assert($response['status'] === 200 && !empty($response['body']['success']), 'Actual HTTP add returns JSON success');
    $http_id = $created[] = (int) $response['body']['data']['term_id'];
    $assert(strpos($response['body']['data']['html'], $prefix . ' HTTP') !== false, 'HTTP response includes the updated inline list');
    $http_term = $fresh($http_id);
    $http_save = array_merge($base, ['category_action' => 'save_term', 'term_id' => $http_id, 'term_name' => $prefix . ' HTTP Updated', 'term_revision' => ssup_category_term_revision($http_term), 'filter_status' => 'pending']);
    $response = $send($http_save);
    $assert($response['status'] === 200 && $response['body']['success'], 'Actual HTTP edit returns updated markup without navigation');
    $http_term = $fresh($http_id);
    $assert($http_term->name === $prefix . ' HTTP Updated' && !ssup_term_ready($http_term), 'HTTP edits persist name and status');
    $stale = $send($http_save);
    $assert($stale['status'] === 409 && !$stale['body']['success'], 'HTTP stale editing returns an actionable conflict');
    $http_save['term_revision'] = ssup_category_term_revision($http_term);
    $http_save['ssup_async'] = '0';
    $fallback = $send($http_save);
    $assert($fallback['status'] === 302 && strpos($fallback['location'], 'page=ssup-finder-categories') !== false && strpos($fallback['location'], '#ssup-options-ssup_function') !== false, 'No-JavaScript save returns to the same open editor');
    $response = $send(['taxonomy' => 'ssup_function', 'category_action' => 'delete_term', 'term_id' => $http_id, 'term_revision' => ssup_category_term_revision($fresh($http_id)), 'confirm_delete' => '1']);
    $assert($response['status'] === 200 && $response['body']['success'] && $response['body']['data']['term_id'] === 0, 'HTTP deletion updates the same panel');
    $assert(!$fresh($http_id), 'HTTP deletion removes only the selected term');
    $delete = ['taxonomy' => 'ssup_function', 'term_id' => $child_id, 'term_revision' => ssup_category_term_revision($fresh($child_id)), 'confirm_delete' => '1'];
    ssup_manage_category_term('delete_term', $delete);
    $assert((bool) get_post($post_id) && !has_term($child_id, 'ssup_function', $post_id), 'Deleting an assigned term preserves the ingredient');
} finally {
    if ($sessions && $token) { $sessions->destroy($token); }
    if ($original_cookie === null) { unset($_COOKIE[LOGGED_IN_COOKIE]); } else { $_COOKIE[LOGGED_IN_COOKIE] = $original_cookie; }
    wp_set_current_user($original_user);
    if ($post_id) { wp_delete_post($post_id, true); }
    foreach (array_reverse($created) as $id) { if (term_exists($id, 'ssup_function')) { wp_delete_term($id, 'ssup_function'); } }
}
WP_CLI::success($checks . ' inline category assertions passed; QA data and temporary session removed.');

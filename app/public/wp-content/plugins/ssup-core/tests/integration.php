<?php
/** Run: wp eval-file wp-content/plugins/ssup-core/tests/integration.php */
defined('ABSPATH') || exit;
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') {
    throw new RuntimeException('Run only through WP-CLI on a local environment.');
}
$checks = 0;
$posts = [];
$terms = [];
$original_user = get_current_user_id();
$assert = function ($condition, $message) use (&$checks) {
    if (!$condition) { throw new RuntimeException($message); }
    $checks++;
};
$term = function ($taxonomy, $suffix, $status = 'ready') use (&$terms) {
    $result = wp_insert_term('SSUP QA ' . $suffix, $taxonomy, ['slug' => 'ssup-qa-' . wp_generate_uuid4()]);
    if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); }
    $id = (int) $result['term_id'];
    update_term_meta($id, 'ssup_filter_status', $status);
    $terms[] = [$id, $taxonomy];
    return get_term($id, $taxonomy);
};
$post = function ($title, $assignment, $status = 'publish', $password = '') use (&$posts) {
    $id = wp_insert_post(['post_type' => 'ssup_ingredient', 'post_status' => $status, 'post_title' => $title, 'post_password' => $password], true);
    if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); }
    $posts[] = $id;
    foreach ($assignment as $taxonomy => $ids) { wp_set_object_terms($id, $ids, $taxonomy); }
    return $id;
};
try {
    $assert(post_type_exists('ssup_ingredient'), 'CPT is registered');
    $assert(count(ssup_taxonomies()) === 7 && count(ssup_filter_groups()) === 6, 'Seven taxonomies under six groups');
    $catalog_before = get_terms(['taxonomy' => array_keys(ssup_taxonomies()), 'hide_empty' => false, 'fields' => 'ids']);
    ssup_seed_terms();
    $catalog_after = get_terms(['taxonomy' => array_keys(ssup_taxonomies()), 'hide_empty' => false, 'fields' => 'ids']);
    $assert($catalog_before === $catalog_after, 'Term seeding is idempotent');
    $assert(count($catalog_after) >= 43, 'Reference terms are present');
    $a = $term('ssup_function', 'A');
    $b = $term('ssup_function', 'B');
    $x = $term('ssup_technology', 'X');
    $y = $term('ssup_technology', 'Y');
    $platform = $term('ssup_platform', 'Platform');
    $pending = $term('ssup_origin', 'Pending', 'pending');
    $empty = $term('ssup_function', 'Empty');
    $one = $post('SSUP QA 01', ['ssup_function' => [$a->term_id], 'ssup_technology' => [$x->term_id], 'ssup_platform' => [$platform->term_id]]);
    $two = $post('SSUP QA 02', ['ssup_function' => [$b->term_id], 'ssup_technology' => [$x->term_id]]);
    $three = $post('SSUP QA 03', ['ssup_function' => [$a->term_id, $b->term_id], 'ssup_technology' => [$y->term_id]]);
    $draft = $post('SSUP QA draft', ['ssup_function' => [$a->term_id], 'ssup_technology' => [$x->term_id]], 'draft');
    $protected = $post('SSUP QA protected', ['ssup_function' => [$a->term_id], 'ssup_technology' => [$x->term_id]], 'publish', 'qa-password');
    $private = $post('SSUP QA private', ['ssup_function' => [$a->term_id], 'ssup_technology' => [$x->term_id]], 'private');
    $filters = ssup_normalize_filters(['ssup_function' => [$a->slug, $b->slug], 'ssup_technology' => [$x->slug]]);
    $result = ssup_find_ingredients($filters);
    $assert(array_map('intval', wp_list_pluck($result->posts, 'ID')) === [$one, $two], 'OR within groups, AND across groups, draft/private/password excluded');
    $result = ssup_find_ingredients(['ssup_function' => [$a->slug, $b->slug]]);
    $assert((int) $result->found_posts === 3, 'Multiple matching terms do not duplicate ingredients');
    $result = ssup_find_ingredients($filters + ['ssup_platform' => [$platform->slug]]);
    $assert((int) $result->found_posts === 1, 'Platforms and Technologies are independent AND facets');
    $counts = ssup_facet_counts(['ssup_function' => [$a->slug], 'ssup_technology' => [$x->slug]]);
    $assert(($counts['ssup_function'][$a->term_id] ?? 0) === 1, 'Function count excludes non-public content');
    $assert(($counts['ssup_function'][$b->term_id] ?? 0) === 1, 'Function count ignores its own selection');
    $assert(($counts['ssup_technology'][$y->term_id] ?? 0) === 1, 'Technology count ignores its own selection');
    $assert(($counts['ssup_function'][$empty->term_id] ?? 0) === 0, 'Empty facet count is zero');
    $assert(ssup_normalize_filters(['ssup_origin' => [$pending->slug]]) === [], 'Pending URL filters are rejected');
    $assert(ssup_normalize_filters(['evil' => ['x'], 'ssup_function' => [[$a->slug], '<script>alert(1)</script>']]) === [], 'Malformed, unknown and injected filters are discarded');
    $assert(ssup_normalize_filters('invalid') === [], 'Scalar filters do not cause warnings');
    $assert(ssup_normalize_filters(['ssup_function' => [$a->slug, $a->slug]]) === ['ssup_function' => [$a->slug]], 'Selections are deduplicated');
    wp_set_object_terms($one, [$pending->term_id], 'ssup_origin');
    $assert(!in_array($pending->term_id, wp_list_pluck(ssup_ingredient_badges($one), 'term_id'), true), 'Pending tags are omitted from cards');
    update_term_meta($pending->term_id, 'ssup_filter_status', 'ready');
    $assert(ssup_normalize_filters(['ssup_origin' => [$pending->slug]]) !== [], 'Pending to Ready immediately enables filtering');
    $assert(in_array($pending->term_id, wp_list_pluck(ssup_ingredient_badges($one), 'term_id'), true), 'Ready tags appear on cards');
    wp_update_post(['ID' => $one, 'post_status' => 'draft']);
    $assert((int) ssup_find_ingredients($filters)->found_posts === 1, 'Drafting an ingredient removes it from results');
    $assert((ssup_facet_counts($filters)['ssup_function'][$a->term_id] ?? 0) === 0, 'Drafting an ingredient updates facet counts');
    wp_update_post(['ID' => $one, 'post_status' => 'publish']);
    $assert((int) ssup_find_ingredients(['ssup_function' => [$empty->slug]])->found_posts === 0, 'Empty state query');
    $state_before = $_GET;
    $_GET = ['filters' => ['ssup_function' => [$a->slug]], 'ingredient_page' => '9999'];
    $assert(ssup_finder_state()['page'] === 1, 'Out-of-range pages clamp to last result page');
    $_GET = ['ingredient_page' => ['invalid']];
    $assert(ssup_finder_state()['page'] === 1, 'Malformed page values are safe');
    $_GET = $state_before;
    $url = ssup_finder_url($filters, 2, true);
    parse_str(wp_parse_url($url, PHP_URL_QUERY), $params);
    $assert($params['function'] === $a->slug . ',' . $b->slug && $params['technology'] === $x->slug, 'Compact URLs group slugs, with literal commas');
    $assert(ssup_finder_request($params) === [$filters, 2, true], 'Shareable URL round-trip');
    $assert(ssup_finder_request(['filters'=>$filters, 'ingredient_page'=>'2', 'ingredient_order'=>'desc']) === [$filters,2,true], 'Legacy URL compatibility');
    $assert(ssup_finder_request(['function'=>[$a->slug], 'pg'=>['2'], 'sort'=>['desc']]) === [[],1,false], 'Malformed compact parameters are ignored');
    $assert(ssup_finder_request(['function'=>$a->slug . ',' . $a->slug . ',missing'])[0] === ['ssup_function'=>[$a->slug]], 'Compact links ignore duplicates and unknown terms');
    if (function_exists('update_field')) {
        update_field('field_ssup_short_description', 'ACF round-trip ✓', $one);
        update_field('field_ssup_featured', 1, $one);
        update_field('field_ssup_function_terms', [$b->term_id], $one);
        $assert(get_field('ssup_short_description', $one) === 'ACF round-trip ✓', 'ACF description round-trip');
        $assert((bool) get_field('ssup_featured', $one), 'ACF Featured round-trip');
        $assert(wp_get_object_terms($one, 'ssup_function', ['fields' => 'ids']) === [$b->term_id], 'ACF Save Terms writes real taxonomy relationships');
        wp_set_object_terms($one, [$a->term_id], 'ssup_function');
        acf_flush_value_cache($one, 'ssup_function_terms');
        $assert(array_map('intval', get_field('ssup_function_terms', $one)) === [$a->term_id], 'ACF Load Terms reflects external taxonomy changes');
        $assert((bool) acf_get_field_group_post('group_ssup_ingredient'), 'Ingredient field group is editable in ACF UI');
        $assert((bool) acf_get_field_group_post('group_ssup_filter'), 'Term field group is editable in ACF UI');
    }
    wp_set_current_user(0);
    $request = new WP_REST_Request('POST', '/wp/v2/ingredients');
    $request->set_param('title', 'Unauthorized QA');
    $response = rest_do_request($request);
    $assert(in_array($response->get_status(), [401, 403], true), 'Anonymous REST writes are denied');
    $assert(!current_user_can('edit_post', $one) && !current_user_can('manage_categories'), 'Anonymous users cannot edit ingredients or terms');
} finally {
    wp_set_current_user($original_user);
    foreach ($posts as $id) { wp_delete_post($id, true); }
    foreach ($terms as $entry) { wp_delete_term($entry[0], $entry[1]); }
}
WP_CLI::success($checks . ' integration assertions passed; temporary QA data removed.');

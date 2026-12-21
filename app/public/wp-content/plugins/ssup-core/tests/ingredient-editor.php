<?php
/** Verify picker presentation using the real ACF renderer and native term persistence. */
defined('ABSPATH') || exit;
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') { throw new RuntimeException('Local WP-CLI only.'); }
$original = get_option('ssup_finder_categories', null);
$taxonomy = null;
$post_id = 0;
$checks = 0;
$assert = function ($ok, $message) use (&$checks) { if (!$ok) { throw new RuntimeException($message); } $checks++; };
try {
    $schema = ssup_update_category_schema(ssup_category_schema(), 'add_group', ['label' => 'QA Picker Group', 'order' => 900]);
    $group = end($schema['groups']);
    $taxonomy = $group['taxonomies'][0];
    update_option('ssup_finder_categories', $schema, false);
    ssup_register_content();
    ssup_register_dynamic_category_fields();
    $a = wp_insert_term('Zulu First', $taxonomy)['term_id'];
    $b = wp_insert_term('Alpha Second', $taxonomy)['term_id'];
    $c = wp_insert_term('Nested Child', $taxonomy, ['parent' => $a])['term_id'];
    update_term_meta($a, 'ssup_filter_order', 10);
    update_term_meta($b, 'ssup_filter_order', 20);
    update_term_meta($c, 'ssup_filter_order', 30);
    update_term_meta($b, 'ssup_filter_status', 'pending');
    $post_id = wp_insert_post(['post_type' => 'ssup_ingredient', 'post_status' => 'draft', 'post_title' => 'QA Picker Ingredient']);
    $key = 'field_' . $taxonomy . '_terms';
    update_field($key, [$a, $b], $post_id);
    $field = acf_get_field($key);
    $prepared = acf_prepare_field($field);
    $assert(strpos($prepared['wrapper']['class'], 'ssup-taxonomy-card') !== false, 'New main categories get picker cards automatically');
    $assert($prepared['field_type'] === 'checkbox' && $prepared['save_terms'] && $prepared['load_terms'], 'Multiple selection and native Save/Load Terms are retained');
    $assert($prepared['instructions'] === '', 'Repeated long instructions removed');
    ob_start(); acf_render_fields([$field], $post_id); $html = ob_get_clean();
    $assert(strpos($html, 'ssup-taxonomy-card') !== false && strpos($html, 'ssup-picker-search') !== false, 'Real ACF rendering contains card and search');
    $assert(strpos($html, 'ssup-picked-count') !== false, 'Each card includes a selected counter');
    $assert(strpos($html, 'Zulu First') < strpos($html, 'Alpha Second'), 'Term ordering follows Finder instead of alphabetic sorting');
    $assert(strpos($html, 'ssup-pending-badge') !== false && strpos($html, 'Pending') !== false, 'Pending choices are clearly labelled');
    $assert(strpos($html, 'name="acf[' . $key . '][]"') !== false, 'Checkbox names are unchanged for native ACF saving');
    $dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html); $xpath = new DOMXPath($dom);
    $assert($xpath->query('//input[@type="checkbox" and @checked]')->length === 2, 'Existing saved terms, including Pending, load checked');
    $assert($xpath->query('//input[@type="checkbox" and @disabled]')->length === 0, 'Pending is still selectable in admin');
    $assert($xpath->query('//ul[contains(@class,"children")]//input[@value="' . $c . '"]')->length === 1, 'Parent-child structure remains available');
    update_field($key, [$c], $post_id);
    $assert(wp_get_object_terms($post_id, $taxonomy, ['fields' => 'ids']) === [(int) $c], 'Changed selections persist to native taxonomy relationships');
    update_field($key, [], $post_id);
    $assert(wp_get_object_terms($post_id, $taxonomy, ['fields' => 'ids']) === [], 'All choices can be cleared');
    $unrelated = ['key' => 'field_unrelated', 'taxonomy' => $taxonomy, 'wrapper' => ['class' => 'original'], 'instructions' => 'Keep this'];
    $assert(apply_filters('acf/prepare_field/type=taxonomy', $unrelated) === $unrelated, 'Unrelated ACF fields are not restyled');
    $technology = acf_get_field('field_ssup_technology_terms');
    ob_start(); acf_render_fields([$technology], $post_id); $html = ob_get_clean();
    $assert(strpos($html, 'Technology Platform') !== false, 'Shared main heading is shown above subgroup choices');
    $ordinary = acf_get_field('field_ssup_short_description');
    ob_start(); acf_render_fields([$ordinary], $post_id); $html = ob_get_clean();
    $assert(strpos($html, 'ssup-taxonomy-card') === false, 'Short description layout remains independent');
} finally {
    if ($post_id) wp_delete_post($post_id, true);
    if ($taxonomy) {
        foreach (get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false]) as $term) wp_delete_term($term->term_id, $taxonomy);
        unregister_taxonomy($taxonomy);
    }
    if ($original === null) delete_option('ssup_finder_categories'); else update_option('ssup_finder_categories', $original, false);
}
WP_CLI::success("Ingredient picker: {$checks} assertions passed; QA records removed.");

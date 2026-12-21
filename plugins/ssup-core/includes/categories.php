<?php
defined('ABSPATH') || exit;

/** Existing taxonomy keys are retained so content, ACF values and saved URLs survive. */
function ssup_default_category_schema() {
    return [
        'version' => 1,
        'groups' => [
            ['id' => 'function', 'label' => 'Function', 'order' => 10, 'taxonomies' => ['ssup_function']],
            ['id' => 'technology-platform', 'label' => 'Technology Platform', 'order' => 20, 'taxonomies' => ['ssup_technology', 'ssup_platform']],
            ['id' => 'origin', 'label' => 'Source & origin', 'order' => 30, 'taxonomies' => ['ssup_origin']],
            ['id' => 'recognition', 'label' => 'Certifications & Awards', 'order' => 40, 'taxonomies' => ['ssup_recognition']],
            ['id' => 'application', 'label' => 'Application', 'order' => 50, 'taxonomies' => ['ssup_application']],
            ['id' => 'physical-form', 'label' => 'Physical form', 'order' => 60, 'taxonomies' => ['ssup_physical_form']],
        ],
        'taxonomies' => [
            'ssup_function' => ['label' => 'Function', 'order' => 10],
            'ssup_technology' => ['label' => 'Technologies', 'order' => 10],
            'ssup_platform' => ['label' => 'Platforms', 'order' => 20],
            'ssup_origin' => ['label' => 'Source & origin', 'order' => 10],
            'ssup_recognition' => ['label' => 'Certifications & Awards', 'order' => 10],
            'ssup_application' => ['label' => 'Application', 'order' => 10],
            'ssup_physical_form' => ['label' => 'Physical form', 'order' => 10],
        ],
    ];
}

function ssup_category_schema() {
    $schema = get_option('ssup_finder_categories');
    return is_array($schema) && isset($schema['groups'], $schema['taxonomies']) ? $schema : ssup_default_category_schema();
}

function ssup_filter_groups() {
    $schema = ssup_category_schema();
    $groups = $schema['groups'];
    usort($groups, function ($a, $b) { return ((int) $a['order'] <=> (int) $b['order']) ?: strcmp($a['id'], $b['id']); });
    foreach ($groups as &$group) {
        $group['taxonomies'] = array_values(array_filter($group['taxonomies'], function ($key) use ($schema) { return isset($schema['taxonomies'][$key]); }));
        usort($group['taxonomies'], function ($a, $b) use ($schema) {
            return ((int) $schema['taxonomies'][$a]['order'] <=> (int) $schema['taxonomies'][$b]['order']) ?: strcmp($a, $b);
        });
    }
    unset($group);
    return $groups;
}

function ssup_taxonomies() {
    $schema = ssup_category_schema();
    $taxonomies = [];
    foreach (ssup_filter_groups() as $group) {
        foreach ($group['taxonomies'] as $key) { $taxonomies[$key] = $schema['taxonomies'][$key]['label']; }
    }
    return $taxonomies;
}

/** Pure schema update shared by the nonce-protected admin handler and integration tests. */
function ssup_update_category_schema($schema, $action, $input) {
    $label = isset($input['label']) && is_string($input['label']) ? sanitize_text_field($input['label']) : '';
    $order = isset($input['order']) && is_scalar($input['order']) ? max(0, (int) $input['order']) : 100;
    if (!$label || strlen($label) > 240) { return new WP_Error('ssup_label', 'Enter a category name of up to 240 bytes.'); }
    $group_id = isset($input['group_id']) && is_string($input['group_id']) ? $input['group_id'] : '';
    $group_index = array_search($group_id, array_column($schema['groups'], 'id'), true);
    if ($action === 'add_group' || $action === 'add_subgroup') {
        if ($action === 'add_subgroup' && $group_index === false) { return new WP_Error('ssup_group', 'Category not found.'); }
        do { $token = substr(str_replace('-', '', wp_generate_uuid4()), 0, 12); $taxonomy = 'ssup_f_' . $token; } while (isset($schema['taxonomies'][$taxonomy]) || taxonomy_exists($taxonomy));
        $schema['taxonomies'][$taxonomy] = ['label' => $label, 'order' => $action === 'add_group' ? 10 : $order];
        if ($action === 'add_group') {
            $schema['groups'][] = ['id' => 'group-' . $token, 'label' => $label, 'order' => $order, 'taxonomies' => [$taxonomy], 'proposed' => !empty($input['proposed'])];
        } else {
            $schema['groups'][$group_index]['taxonomies'][] = $taxonomy;
        }
    } elseif ($action === 'save_group') {
        if ($group_index === false) { return new WP_Error('ssup_group', 'Category not found.'); }
        $group = $schema['groups'][$group_index];
        if (count($group['taxonomies']) === 1) {
            $key = $group['taxonomies'][0];
            if ($schema['taxonomies'][$key]['label'] === $group['label']) { $schema['taxonomies'][$key]['label'] = $label; }
        }
        $schema['groups'][$group_index]['label'] = $label;
        $schema['groups'][$group_index]['order'] = $order;
        $schema['groups'][$group_index]['proposed'] = !empty($input['proposed']);
    } elseif ($action === 'save_subgroup') {
        $taxonomy = isset($input['taxonomy']) && is_string($input['taxonomy']) ? $input['taxonomy'] : '';
        if (!isset($schema['taxonomies'][$taxonomy])) { return new WP_Error('ssup_taxonomy', 'Subgroup not found.'); }
        $schema['taxonomies'][$taxonomy]['label'] = $label;
        $schema['taxonomies'][$taxonomy]['order'] = $order;
    } else {
        return new WP_Error('ssup_action', 'Invalid action.');
    }
    return $schema;
}

add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=ssup_ingredient', 'Finder Categories', 'Finder Categories', 'manage_categories', 'ssup-finder-categories', 'ssup_categories_admin_page');
});

add_action('admin_post_ssup_save_category', function () {
    $input = wp_unslash($_POST);
    $async = isset($input['ssup_async']) && $input['ssup_async'] === '1';
    $fail = function ($message, $status = 400) use ($async) {
        if ($async) { wp_send_json_error(['message' => $message], $status); }
        wp_die(esc_html($message), '', ['response' => $status, 'back_link' => true]);
    };
    if (!current_user_can('manage_categories')) { $fail('You do not have permission to manage categories.', 403); }
    $nonce = isset($input['_wpnonce']) && is_string($input['_wpnonce']) ? $input['_wpnonce'] : '';
    if (!wp_verify_nonce($nonce, 'ssup_save_category')) { $fail('This page has expired. Refresh and try again.', 403); }
    $action = isset($input['category_action']) && is_string($input['category_action']) ? $input['category_action'] : '';
    if (in_array($action, ['add_term', 'save_term', 'delete_term'], true)) {
        $result = ssup_manage_category_term($action, $input);
        if (is_wp_error($result)) {
            $error_data = $result->get_error_data();
            $fail($result->get_error_message(), is_array($error_data) ? ($error_data['status'] ?? 400) : 400);
        }
        if ($async) {
            ob_start();
            ssup_render_term_manager($result['taxonomy'], $result['term_id'], true);
            $html = ob_get_clean();
            wp_send_json_success(['html' => $html, 'message' => $result['message'], 'term_id' => $result['term_id']]);
        }
        $url = add_query_arg(['post_type' => 'ssup_ingredient', 'page' => 'ssup-finder-categories', 'updated' => 1, 'focus_taxonomy' => $result['taxonomy'], 'focus_term' => $result['term_id']], admin_url('edit.php'));
        wp_safe_redirect($url . '#ssup-options-' . $result['taxonomy']);
        exit;
    }
    $current = ssup_category_schema();
    $revision = isset($input['schema_revision']) && is_string($input['schema_revision']) ? $input['schema_revision'] : '';
    if (!hash_equals(hash('sha256', wp_json_encode($current)), $revision)) {
        $fail('Categories have changed elsewhere. Refresh Finder Categories before saving again.', 409);
    }
    $schema = ssup_update_category_schema($current, $action, $input);
    if (is_wp_error($schema)) { $fail($schema->get_error_message()); }
    update_option('ssup_finder_categories', $schema, false);
    wp_safe_redirect(add_query_arg(['post_type' => 'ssup_ingredient', 'page' => 'ssup-finder-categories', 'updated' => 1], admin_url('edit.php')));
    exit;
});

function ssup_category_form_fields($action, $group_id = '', $taxonomy = '') {
    wp_nonce_field('ssup_save_category');
    echo '<input type="hidden" name="action" value="ssup_save_category">';
    echo '<input type="hidden" name="category_action" value="' . esc_attr($action) . '">';
    echo '<input type="hidden" name="group_id" value="' . esc_attr($group_id) . '">';
    echo '<input type="hidden" name="taxonomy" value="' . esc_attr($taxonomy) . '">';
    echo '<input type="hidden" name="schema_revision" value="' . esc_attr(hash('sha256', wp_json_encode(ssup_category_schema()))) . '">';
}

function ssup_categories_admin_page() {
    if (current_user_can('manage_categories')) { ssup_render_category_editor(); }
}

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook === 'ssup_ingredient_page_ssup-finder-categories') {
        wp_enqueue_style('ssup-categories-admin', plugins_url('assets/categories-admin.css', SSUP_CORE_DIR . 'ssup-core.php'), [], filemtime(SSUP_CORE_DIR . 'assets/categories-admin.css'));
        wp_enqueue_script('ssup-categories-admin', plugins_url('assets/categories-admin.js', SSUP_CORE_DIR . 'ssup-core.php'), [], filemtime(SSUP_CORE_DIR . 'assets/categories-admin.js'), true);
    }
});

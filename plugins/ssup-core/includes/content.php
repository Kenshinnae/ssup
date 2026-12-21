<?php
defined('ABSPATH') || exit;

function ssup_register_content() {
    register_post_type('ssup_ingredient', [
        'labels' => [
            'name' => 'Our Ingredients', 'singular_name' => 'Ingredient',
            'add_new_item' => 'Add Ingredient', 'edit_item' => 'Edit Ingredient',
            'new_item' => 'New Ingredient', 'view_item' => 'View Ingredient',
            'search_items' => 'Search Ingredients', 'not_found' => 'No ingredients found',
            'all_items' => 'All Ingredients',
        ],
        'public' => true, 'show_in_rest' => true, 'rest_base' => 'ingredients',
        'has_archive' => 'ingredient-finder',
        'rewrite' => ['slug' => 'our-ingredients', 'with_front' => false],
        'menu_icon' => 'dashicons-buddicons-activity', 'menu_position' => 21,
        'supports' => ['title', 'editor', 'thumbnail', 'revisions'],
        'delete_with_user' => false,
    ]);
    foreach (ssup_taxonomies() as $taxonomy => $label) {
        register_taxonomy($taxonomy, 'ssup_ingredient', [
            'label' => $label,
            'labels' => ['name' => $label, 'singular_name' => $label, 'add_new_item' => 'Add ' . $label, 'parent_item' => 'Parent Category', 'parent_item_colon' => 'Parent Category:'],
            'hierarchical' => true, 'public' => false, 'show_ui' => true, 'show_in_menu' => false,
            'show_in_rest' => true, 'show_admin_column' => $taxonomy === 'ssup_function',
            'rewrite' => false, 'query_var' => false,
            'meta_box_cb' => function_exists('acf') ? false : null,
        ]);
    }
}

// Gutenberg otherwise renders a second taxonomy selector alongside ACF.
add_filter('rest_prepare_taxonomy', function ($response, $taxonomy) {
    if (function_exists('acf') && isset(ssup_taxonomies()[$taxonomy->name])) {
        $data = $response->get_data();
        $data['visibility']['show_ui'] = false;
        $response->set_data($data);
    }
    return $response;
}, 10, 2);

function ssup_term_ready($term) {
    return get_term_meta($term->term_id, 'ssup_filter_status', true) !== 'pending';
}

function ssup_sorted_terms($taxonomy, $post_id = 0) {
    $args = ['taxonomy' => $taxonomy, 'hide_empty' => false];
    if ($post_id) { $args['object_ids'] = $post_id; }
    $terms = get_terms($args);
    if (is_wp_error($terms)) { return []; }
    usort($terms, function ($a, $b) {
        $order = (int) get_term_meta($a->term_id, 'ssup_filter_order', true) <=> (int) get_term_meta($b->term_id, 'ssup_filter_order', true);
        return $order ?: strcasecmp($a->name, $b->name);
    });
    return $terms;
}

function ssup_ingredient_badges($post_id) {
    $badges = [];
    foreach (ssup_taxonomies() as $taxonomy => $label) {
        foreach (ssup_sorted_terms($taxonomy, $post_id) as $term) {
            if (ssup_term_ready($term)) { $badges[] = $term; }
        }
    }
    return $badges;
}

/** Preorder display keeps parents and children together while sorting each level. */
function ssup_term_tree($terms) {
    $ids = array_fill_keys(array_map('intval', wp_list_pluck($terms, 'term_id')), true);
    $children = [];
    foreach ($terms as $term) {
        $parent = isset($ids[(int) $term->parent]) ? (int) $term->parent : 0;
        $children[$parent][] = $term;
    }
    $rows = [];
    $seen = [];
    $walk = function ($parent, $depth) use (&$walk, &$rows, &$seen, $children) {
        foreach ($children[$parent] ?? [] as $term) {
            if (isset($seen[$term->term_id])) { continue; }
            $seen[$term->term_id] = true;
            $rows[] = ['term' => $term, 'depth' => $depth];
            $walk((int) $term->term_id, $depth + 1);
        }
    };
    $walk(0, 0);
    // Defensive fallback for legacy data containing an invalid parent cycle.
    foreach ($terms as $term) { if (!isset($seen[$term->term_id])) { $rows[] = ['term' => $term, 'depth' => 0]; } }
    return $rows;
}

/** Ready descendants belong to their ready ancestors, without duplicate IDs. */
function ssup_term_ancestors_inclusive($term, $terms_by_id) {
    $ids = [];
    $seen = [];
    while ($term && !isset($seen[$term->term_id])) {
        $seen[$term->term_id] = true;
        if (ssup_term_ready($term)) { $ids[] = (int) $term->term_id; }
        $term = $terms_by_id[(int) $term->parent] ?? null;
    }
    return $ids;
}

foreach (array_keys(ssup_taxonomies()) as $ssup_tax) {
    add_filter('manage_edit-' . $ssup_tax . '_columns', function ($columns) {
        $columns['ssup_status'] = 'Finder status';
        $columns['ssup_order'] = 'Display order';
        return $columns;
    });
    add_filter('manage_' . $ssup_tax . '_custom_column', function ($content, $column, $id) {
        if ($column === 'ssup_status') { return get_term_meta($id, 'ssup_filter_status', true) === 'pending' ? 'Pending' : 'Ready'; }
        if ($column === 'ssup_order') { return (string) (int) get_term_meta($id, 'ssup_filter_order', true); }
        return $content;
    }, 10, 3);
}
unset($ssup_tax);

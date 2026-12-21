<?php
defined('ABSPATH') || exit;

function ssup_normalize_filters($input) {
    $filters = [];
    if (!is_array($input)) { return $filters; }
    foreach (ssup_finder_taxonomies() as $taxonomy => $label) {
        if (!isset($input[$taxonomy]) || !is_array($input[$taxonomy])) { continue; }
        $requested = array_slice(array_filter($input[$taxonomy], 'is_string'), 0, 100);
        $requested = array_map('sanitize_title', $requested);
        foreach (ssup_sorted_terms($taxonomy) as $term) {
            if (ssup_term_ready($term) && in_array($term->slug, $requested, true)) {
                $filters[$taxonomy][] = $term->slug;
            }
        }
    }
    return $filters;
}

function ssup_tax_query($filters, $exclude = '') {
    $query = ['relation' => 'AND'];
    foreach ($filters as $taxonomy => $slugs) {
        if ($taxonomy !== $exclude && $slugs) {
            $terms = ssup_sorted_terms($taxonomy);
            $terms_by_id = [];
            $selected = [];
            foreach ($terms as $term) {
                $terms_by_id[$term->term_id] = $term;
                if (ssup_term_ready($term) && in_array($term->slug, $slugs, true)) { $selected[] = (int) $term->term_id; }
            }
            $matching = [];
            foreach ($terms as $term) {
                if (ssup_term_ready($term) && array_intersect($selected, ssup_term_ancestors_inclusive($term, $terms_by_id))) { $matching[] = (int) $term->term_id; }
            }
            // Expand explicitly so Pending descendants never leak through a Ready parent.
            $query[] = ['taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => $matching, 'operator' => 'IN', 'include_children' => false];
        }
    }
    return $query;
}

function ssup_find_ingredients($filters, $page = 1, $descending = false) {
    return new WP_Query([
        'post_type' => ssup_is_formula_page() ? 'ssup_formula' : 'ssup_ingredient', 'post_status' => 'publish', 'has_password' => false,
        'posts_per_page' => ssup_is_formula_page() ? 6 : 9, 'paged' => max(1, (int) $page),
        'orderby' => ['title' => $descending ? 'DESC' : 'ASC', 'ID' => 'ASC'],
        'tax_query' => ssup_tax_query($filters), 'ignore_sticky_posts' => true,
    ]);
}

/** Count each facet against all OTHER facets, never the selected terms in itself. */
function ssup_facet_counts($filters) {
    global $wpdb;
    $counts = [];
    foreach (ssup_finder_taxonomies() as $taxonomy => $label) {
        $tax_query = new WP_Tax_Query(ssup_tax_query($filters, $taxonomy));
        $sql = $tax_query->get_sql('p', 'ID');
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT DISTINCT facet_tax.term_id, p.ID AS object_id
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->term_relationships} facet_rel ON facet_rel.object_id = p.ID
            INNER JOIN {$wpdb->term_taxonomy} facet_tax ON facet_tax.term_taxonomy_id = facet_rel.term_taxonomy_id
            {$sql['join']}
            WHERE p.post_type = %s AND p.post_status = 'publish' AND p.post_password = ''
            AND facet_tax.taxonomy = %s {$sql['where']}",
            ssup_is_formula_page() ? 'ssup_formula' : 'ssup_ingredient', $taxonomy
        ));
        $counts[$taxonomy] = [];
        $terms_by_id = [];
        foreach (ssup_sorted_terms($taxonomy) as $term) { $terms_by_id[$term->term_id] = $term; }
        $ancestors = [];
        $matches = [];
        foreach ($rows as $row) {
            $term = $terms_by_id[(int) $row->term_id] ?? null;
            if (!$term || !ssup_term_ready($term)) { continue; }
            if (!isset($ancestors[$term->term_id])) { $ancestors[$term->term_id] = ssup_term_ancestors_inclusive($term, $terms_by_id); }
            foreach ($ancestors[$term->term_id] as $id) { $matches[$id][(int) $row->object_id] = true; }
        }
        foreach ($matches as $id => $posts) { $counts[$taxonomy][$id] = count($posts); }
    }
    return $counts;
}

/** Keep the public query independent of WP taxonomy IDs and reserved WP query vars. */
function ssup_finder_keys($taxonomies = null) {
    if ($taxonomies === null) {
        $taxonomies = ssup_category_schema()['taxonomies'];
        if (ssup_is_formula_page()) { $taxonomies['ssup_moq'] = ['label'=>'MOQ']; }
    }
    $keys = [];
    foreach ($taxonomies as $taxonomy => $data) {
        if (strpos($taxonomy, 'ssup_f_') !== 0) {
            $keys[$taxonomy] = str_replace('_', '-', substr($taxonomy, 5));
        } elseif (!empty($data['finder_key'])) {
            $keys[$taxonomy] = $data['finder_key'];
        }
    }
    // Assign a readable key to each new group, reserving all existing keys first.
    foreach (array_diff_key($taxonomies, $keys) as $taxonomy => $data) {
        $base = 'by-' . (rawurldecode(sanitize_title($data['label'])) ?: 'category');
        $key = $base;
        for ($i = 2; in_array($key, $keys, true); $i++) { $key = $base . '-' . $i; }
        $keys[$taxonomy] = $key;
    }
    return $keys;
}

/** The category editor rebuilds the schema on save. Keep shared links stable on rename/reorder. */
add_filter('pre_update_option_ssup_finder_categories', static function ($schema, $previous) {
    if (empty($schema['taxonomies'])) { return $schema; }
    $old = ssup_finder_keys($previous['taxonomies'] ?? []);
    foreach ($schema['taxonomies'] as $key => $data) {
        if (strpos($key, 'ssup_f_') === 0 && isset($old[$key])) {
            $schema['taxonomies'][$key]['finder_key'] = $old[$key];
        }
    }
    foreach (ssup_finder_keys($schema['taxonomies']) as $key => $alias) {
        if (strpos($key, 'ssup_f_') === 0) { $schema['taxonomies'][$key]['finder_key'] = $alias; }
    }
    return $schema;
}, 10, 2);

function ssup_finder_url($filters = [], $page = 1, $descending = false) {
    if (ssup_is_formula_page()) {
        $id = get_queried_object_id();
        $url = is_preview() ? get_preview_post_link($id) : get_permalink($id);
    } else {
        $url = get_post_type_archive_link('ssup_ingredient');
    }
    $args = [];
    $keys = ssup_finder_keys();
    foreach ($filters as $taxonomy => $slugs) {
        if (empty($slugs) || !isset($keys[$taxonomy])) { continue; }
        // WP stores non-Latin slugs percent-encoded. Encode each once, leaving commas literal.
        $values = array_map(static function ($slug) { return rawurlencode(rawurldecode($slug)); }, $slugs);
        $args[rawurlencode($keys[$taxonomy])] = implode(',', $values);
    }
    if ($descending) { $args['sort'] = 'desc'; }
    if ($page > 1) { $args['pg'] = (int) $page; }
    return $args ? add_query_arg($args, $url) : $url;
}

/** Read both compact URLs and the native checkbox form (also used by older links). */
function ssup_finder_request($params) {
    $input = is_array($params['filters'] ?? null) ? $params['filters'] : [];
    foreach (ssup_finder_keys() as $taxonomy => $key) {
        if (isset($params[$key]) && is_string($params[$key])) {
            $input[$taxonomy] = explode(',', $params[$key], 101);
        }
    }
    $raw = $params['pg'] ?? $params['ingredient_page'] ?? 1;
    $page = is_scalar($raw) ? max(1, min(100000, (int) $raw)) : 1;
    $descending = ($params['sort'] ?? $params['ingredient_order'] ?? '') === 'desc';
    return [ssup_normalize_filters($input), $page, $descending];
}

// A native multi-select GET submits repeated checkbox names. Shorten the URL even without JS.
add_action('template_redirect', static function () {
    if (!ssup_is_formula_page() && !is_page('our-ingredients') && !is_post_type_archive('ssup_ingredient')) { return; }
    if (!isset($_GET['filters']) && !isset($_GET['ingredient_page']) && !isset($_GET['ingredient_order'])) { return; }
    if (($_GET['ssup_fragment'] ?? '') === 'finder') { return; }
    wp_safe_redirect(ssup_finder_url(...ssup_finder_request(wp_unslash($_GET))));
    exit;
});

function ssup_finder_state() {
    [$filters, $page, $descending] = ssup_finder_request(wp_unslash($_GET));
    $query = ssup_find_ingredients($filters, $page, $descending);
    // WordPress omits found_posts for an empty out-of-range result set.
    // Resolve the total from page one before choosing the final valid page.
    if ($page > 1 && !$query->posts) {
        $first = ssup_find_ingredients($filters, 1, $descending);
        $page = max(1, (int) $first->max_num_pages);
        $query = $page === 1 ? $first : ssup_find_ingredients($filters, $page, $descending);
    }
    $last = max(1, (int) $query->max_num_pages);
    if ($page > $last) { $page = $last; $query = ssup_find_ingredients($filters, $page, $descending); }
    return ['formula'=>ssup_is_formula_page(), 'filters' => $filters, 'page' => $page, 'query' => $query, 'descending' => $descending, 'counts' => ssup_facet_counts($filters)];
}

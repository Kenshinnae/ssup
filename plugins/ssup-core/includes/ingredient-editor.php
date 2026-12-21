<?php
defined('ABSPATH') || exit;

function ssup_is_ingredient_taxonomy_field($field) {
    $taxonomy = $field['taxonomy'] ?? '';
    return isset(ssup_taxonomies()[$taxonomy]) && ($field['key'] ?? '') === 'field_' . $taxonomy . '_terms';
}

/** Presentation only: keep ACF field keys, checkbox names and Save/Load Terms intact. */
add_filter('acf/prepare_field/type=taxonomy', function ($field) {
    if (!ssup_is_ingredient_taxonomy_field($field)) { return $field; }
    $field['wrapper']['class'] = trim(($field['wrapper']['class'] ?? '') . ' ssup-taxonomy-card');
    $field['wrapper']['width'] = '';
    $field['instructions'] = '';
    $field['field_type'] = 'checkbox';
    return $field;
});

class SSUP_Ingredient_Term_Walker extends Walker {
    public $tree_type = 'category';
    public $db_fields = ['parent' => 'parent', 'id' => 'term_id'];
    private $field;
    public function __construct($field) { $this->field = $field; }
    public function start_lvl(&$output, $depth = 0, $args = []) { $output .= '<ul class="children acf-bl">'; }
    public function end_lvl(&$output, $depth = 0, $args = []) { $output .= '</ul>'; }
    public function start_el(&$output, $term, $depth = 0, $args = [], $id = 0) {
        $selected = in_array((int) $term->term_id, array_map('intval', (array) $this->field['value']), true);
        $pending = !ssup_term_ready($term);
        $output .= '<li data-id="' . esc_attr($term->term_id) . '" data-ssup-label="' . esc_attr($term->name) . '"><label' . ($selected ? ' class="selected"' : '') . '>';
        $output .= '<input type="checkbox" name="' . esc_attr($this->field['name']) . '" value="' . esc_attr($term->term_id) . '"' . checked($selected, true, false) . '> <span class="ssup-choice-name">' . esc_html($term->name) . '</span>';
        if ($pending) { $output .= '<span class="ssup-pending-badge" title="You can select this option now. It will appear in the Finder when its status is Ready.">Pending</span>'; }
        $output .= '</label>';
    }
    public function end_el(&$output, $term, $depth = 0, $args = []) { $output .= '</li>'; }
}

add_filter('acf/fields/taxonomy/wp_list_categories', function ($args, $field) {
    if (!ssup_is_ingredient_taxonomy_field($field)) { return $args; }
    $ids = array_map('intval', wp_list_pluck(ssup_sorted_terms($field['taxonomy']), 'term_id'));
    $args['include'] = $ids ?: [0];
    $args['orderby'] = 'include';
    $args['walker'] = new SSUP_Ingredient_Term_Walker($field);
    $args['show_option_none'] = 'No options yet. Add options in Finder Categories.';
    return $args;
}, 20, 2);

add_action('acf/render_field/type=taxonomy', function ($field) {
    if (!ssup_is_ingredient_taxonomy_field($field)) { return; }
    foreach (ssup_filter_groups() as $group) {
        if (count($group['taxonomies']) > 1 && in_array($field['taxonomy'], $group['taxonomies'], true)) {
            echo '<p class="ssup-picker-group">' . esc_html($group['label']) . '</p>';
            break;
        }
    }
    echo '<div class="ssup-picker-tools"><label class="screen-reader-text" for="' . esc_attr($field['id'] . '-search') . '">Search options in ' . esc_html($field['label']) . '</label><input type="search" id="' . esc_attr($field['id'] . '-search') . '" class="ssup-picker-search" placeholder="Search options…" autocomplete="off"><span class="ssup-picked-count" role="status" aria-live="polite"></span></div>';
}, 5);

add_action('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, ['post.php', 'post-new.php'], true) || get_current_screen()->post_type !== 'ssup_ingredient') { return; }
    wp_enqueue_style('ssup-ingredient-editor', plugins_url('assets/ingredient-editor.css', SSUP_CORE_DIR . 'ssup-core.php'), [], filemtime(SSUP_CORE_DIR . 'assets/ingredient-editor.css'));
    wp_enqueue_script('ssup-ingredient-editor', plugins_url('assets/ingredient-editor.js', SSUP_CORE_DIR . 'ssup-core.php'), ['acf-input'], filemtime(SSUP_CORE_DIR . 'assets/ingredient-editor.js'), true);
});

<?php
defined('ABSPATH') || exit;

function ssup_register_editorial_types() {
    $types = [
        'ssup_science' => ['Science & Technology', 'Technology', 'dashicons-lightbulb'],
        'ssup_award'   => ['Awards', 'Award', 'dashicons-awards'],
        'ssup_event'   => ['Events', 'Event', 'dashicons-calendar-alt'],
    ];
    foreach ($types as $name => [$plural, $single, $icon]) {
        $science = $name === 'ssup_science';
        register_post_type($name, [
            'labels' => [
                'name' => $plural, 'singular_name' => $single, 'menu_name' => $plural,
                'add_new_item' => "Add $single", 'edit_item' => "Edit $single",
                'all_items' => $plural, 'search_items' => "Search $plural",
            ],
            // Preserve legacy award posts privately. All new edits belong to About.
            'public' => $name !== 'ssup_award', 'publicly_queryable' => $science, 'exclude_from_search' => !$science,
            'show_in_rest' => $name !== 'ssup_award', 'has_archive' => false,
            'rewrite' => $science ? ['slug'=>'technology', 'with_front'=>false] : false,
            'menu_icon' => $icon, 'supports' => ['title', 'thumbnail', 'revisions'],
        ]);
    }
}
add_action('init', 'ssup_register_editorial_types');

/** Regenerate permalinks once for existing installations upgrading from 1.6. */
add_action('init', static function () {
    if (get_option('ssup_science_rewrite') !== 'technology') {
        flush_rewrite_rules(false);
        update_option('ssup_science_rewrite', 'technology', false);
    }
}, 30);

add_action('acf/init', static function () {
    if (!function_exists('acf_add_options_page')) { return; }
    acf_add_options_page([
        'page_title' => 'Theme Settings', 'menu_title' => 'Theme Settings',
        'menu_slug' => 'ssup-settings', 'capability' => 'edit_theme_options',
        'icon_url' => 'dashicons-admin-customizer', 'redirect' => false,
    ]);
}, 5);

// Keep the front page focused on the visual section editor. Ingredients retain Gutenberg.
add_filter('use_block_editor_for_post', static function ($use, $post) {
    $visual = $post->ID === (int) get_option('page_on_front') || in_array(get_page_template_slug($post), ['template-sections.php','page-our-ingredients.php','page-technology.php','page-about.php','page-formulations.php','page-contact.php','page-sustainability.php','page-news.php'], true);
    return $visual && function_exists('acf_get_field_type') && acf_get_field_type('flexible_content') ? false : $use;
}, 10, 2);

/** A curated row always preserves the editor's order, including when every pick is unpublished. */
function ssup_science_items($slot, $selection = []) {
    if ($selection) { return ssup_home_items('ssup_science', $selection); }
    $position = ['key'=>'ssup_science_slot', 'value'=>$slot];
    $match = [$position];
    if ($slot === 'featured') {
        $match = ['relation'=>'OR', $position, ['key'=>'ssup_science_slot', 'compare'=>'NOT EXISTS']];
    }
    return get_posts([
        'post_type'=>'ssup_science', 'post_status'=>'publish', 'has_password'=>false,
        'numberposts'=>-1, 'orderby'=>['menu_order'=>'ASC','title'=>'ASC'],
        'meta_query'=>$match,
    ]);
}

/** Resolve manual picks in editor order. Only an empty selection enables the automatic list. */
function ssup_home_items($type, $selection = [], $limit = 8) {
    $query = [
        'post_type' => $type, 'post_status' => 'publish', 'has_password' => false,
        'numberposts' => $limit, 'ignore_sticky_posts' => true,
        'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
    ];
    if ($selection) {
        $query['post__in'] = array_map('absint', (array) $selection);
        $query['orderby'] = 'post__in';
        $query['numberposts'] = -1;
    } elseif ($type === 'ssup_ingredient') {
        // New ingredients appear automatically. Keep featured items first without excluding unmarked posts.
        $query['meta_query'] = [
            'relation' => 'OR',
            'featured' => ['key'=>'ssup_featured','compare'=>'EXISTS','type'=>'NUMERIC'],
            'unmarked' => ['key'=>'ssup_featured','compare'=>'NOT EXISTS'],
        ];
        $query['orderby'] = ['featured'=>'DESC','date'=>'DESC','ID'=>'ASC'];
    } elseif ($type === 'ssup_event') {
        $query['meta_key'] = 'ssup_event_start';
        $query['meta_value'] = current_time('Ymd');
        $query['meta_compare'] = '>=';
        $query['orderby'] = 'meta_value_num';
        $query['order'] = 'ASC';
    }
    return get_posts($query);
}

add_filter('acf/prepare_field/key=field_ssup_settings_ssup_sample', static function ($field) {
    $field['instructions'] = 'Only the link text is used. The card opens the sample form on the ingredient page. Change availability under Ingredients → Introduction → Allow sample requests.';
    return $field;
});

add_filter('acf/prepare_field/key=field_ssup_home_ingredients_brochure', static function ($field) {
    $field['instructions'] = 'Set the URL to # to show the label without a destination. Add a full URL to enable the link.';
    return $field;
});

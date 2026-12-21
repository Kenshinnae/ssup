<?php
/** About owns each award. Other pages store only stable references to its rows. */
defined('ABSPATH') || exit;

function ssup_about_page_id() {
    $id = (int) get_option('ssup_about_installed');
    if ($id && get_page_template_slug($id) === 'page-about.php') { return $id; }
    $page = get_page_by_path('about');
    if ($page && get_page_template_slug($page) === 'page-about.php') { return $page->ID; }
    // A manually installed About page can have a translated slug.
    $pages = get_posts([
        'post_type'=>'page', 'post_status'=>'publish', 'numberposts'=>1, 'fields'=>'ids',
        'meta_key'=>'_wp_page_template', 'meta_value'=>'page-about.php',
    ]);
    return (int) ($pages[0] ?? 0);
}

// Clear the copy immediately, even if the editor drags it above the original before saving.
add_action('acf/input/admin_enqueue_scripts', static function () {
    if (get_post_type() !== 'page') { return; }
    wp_add_inline_script('acf-input', <<<'JS'
acf.addAction('after_duplicate', function (original, copy) {
    copy.find('[data-key="field_ssup_about_awards_prizes_uid"] input, [data-key="field_ssup_about_awards_prizes_added_order"] input').val('');
});
JS
    );
});

// Run before ACF's repeater handler writes individual subfields. ACF duplicates
// hidden values when copying a row, so copies must get their own identity.
add_filter('acf/update_value', static function ($rows, $post_id, $field) {
    if (($field['key'] ?? '') !== 'field_ssup_about_awards_prizes' || !is_array($rows)) { return $rows; }
    $uid_key = 'field_ssup_about_awards_prizes_uid';
    $order_key = 'field_ssup_about_awards_prizes_added_order';
    $last = 0;
    $seen = [];
    foreach ($rows as $row) {
        $last = max($last, absint($row[$order_key] ?? $row['added_order'] ?? 0));
    }
    foreach ($rows as $i => &$row) {
        if ($i === 'acfcloneindex' || !is_array($row)) { continue; }
        $uid = sanitize_key($row[$uid_key] ?? $row['uid'] ?? '');
        $order = absint($row[$order_key] ?? $row['added_order'] ?? 0);
        if (!$uid || isset($seen[$uid])) {
            $uid = wp_generate_uuid4();
            $order = 0;
        }
        $seen[$uid] = true;
        $row[$uid_key] = $uid;
        $row[$order_key] = $order ?: ++$last;
    }
    unset($row);
    return $rows;
}, 5, 3);

function ssup_award_library() {
    if (!function_exists('get_field') || !function_exists('acf_add_options_page')) { return []; }
    $id = ssup_about_page_id();
    $page = $id ? get_post($id) : null;
    if (!$page || $page->post_status !== 'publish' || $page->post_password !== '') { return []; }
    $awards = [];
    foreach (get_field('ssup_about_sections', $id) ?: [] as $section) {
        if (($section['acf_fc_layout'] ?? '') !== 'about_awards') { continue; }
        foreach (($section['prizes'] ?? []) ?: [] as $row) {
            if (empty($row['uid']) || empty($row['title'])) { continue; }
            $awards[$row['uid']] = $row;
        }
    }
    return $awards;
}

function ssup_latest_awards($limit = 4) {
    $awards = ssup_award_library();
    uasort($awards, static function ($a, $b) {
        return (int) ($b['added_order'] ?? 0) <=> (int) ($a['added_order'] ?? 0);
    });
    return array_slice($awards, 0, absint($limit));
}

function ssup_selected_awards($ids) {
    if (!$ids || !is_array($ids)) { return []; }
    $library = ssup_award_library();
    $items = [];
    foreach ($ids as $uid) {
        if (is_string($uid) && isset($library[$uid])) { $items[$uid] = $library[$uid]; }
    }
    return $items;
}

// Populate the select at render time only. Never persist choices to Local JSON.
function ssup_prepare_award_picker($field) {
    $field['choices'] = [];
    foreach (ssup_award_library() as $uid => $row) {
        $detail = ($row['short_label'] ?? '') ?: ($row['caption'] ?? '');
        $field['choices'][$uid] = wp_strip_all_tags($row['title'] . ($detail ? ' — ' . $detail : ''), true);
    }
    if (!$field['choices']) { $field['instructions'] = 'Add awards to the About page and publish it before selecting awards here.'; }
    $id = ssup_about_page_id();
    if ($id && current_user_can('edit_post', $id)) {
        $field['instructions'] .= ' <a target="_blank" rel="noopener" href="' . esc_url(get_edit_post_link($id, 'raw')) . '">Manage awards on the About page</a>';
    }
    return $field;
}
add_filter('acf/prepare_field/key=field_ssup_catalog_awards_award_ids', 'ssup_prepare_award_picker');
add_filter('acf/prepare_field/key=field_ssup_profile_ssup_profile_award_ids', 'ssup_prepare_award_picker');

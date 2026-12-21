<?php
/** Local WP-CLI --user=1 eval-file .../tests/sections.php with and without --context=admin. */
defined('ABSPATH') || exit;
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || !current_user_can('edit_theme_options')) {
    throw new RuntimeException('Use local WP-CLI as an administrator.');
}
$checks = 0;
$assert = static function ($ok, $label) use (&$checks) {
    if (!$ok) { throw new RuntimeException($label); }
    $checks++;
};
$drafts = [];
$make = static function ($type, $status = 'draft') use (&$drafts) {
    $id = wp_insert_post(['post_type'=>$type, 'post_status'=>$status, 'post_title'=>'SSUP QA ' . wp_generate_uuid4()], true);
    if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); }
    $drafts[] = $id;
    return $id;
};
$before = [$GLOBALS['pagenow'], $_GET, $_POST];
try {
    // Editor copy is English. Content entered by editors may use any language.
    foreach (glob(SSUP_CORE_DIR . 'acf-json/group_ssup_*.json') as $path) {
        $group = json_decode(file_get_contents($path), true);
        $assert(is_array($group), 'Invalid field group ' . basename($path));
        array_walk_recursive($group, static function ($value, $key) use ($path) {
            if (in_array($key, ['label','instructions','message','placeholder'], true)
                && is_string($value) && preg_match('/\p{Thai}/u', $value)) {
                throw new RuntimeException('Expected English editor copy in ' . basename($path) . ' (' . $key . ')');
            }
        });
    }
    foreach (['ssup_science'=>'platform','ssup_ingredient'=>'profile'] as $type=>$name) {
        $fields = acf_get_fields('group_ssup_' . $name);
        $assert(!in_array('flexible_content', array_column($fields,'type'), true), 'Fixed detail editor');
        $actual = [];
        foreach ($fields as $field) {
            if (($field['sub_fields'][0]['name'] ?? '') !== 'visible') { continue; }
            $assert(count($field['sub_fields']) > 1, 'Missing content fields in ' . $field['name']);
            $actual[] = substr($field['name'],5);
        }
        $assert($actual === ssup_detail_order($type), 'Template order');
    }
    $id = $make('ssup_science');
    $old = 'ssup_platform_sections';
    update_post_meta($id, '_' . $old, 'field_ssup_platform_ssup_platform_sections');
    update_post_meta($id, $old, ['tech_strengths','tech_overview']);
    update_post_meta($id, '_' . $old . '_layout_meta', ['disabled'=>[0]]);
    update_post_meta($id, $old . '_0_points', 1);
    update_post_meta($id, $old . '_0_points_0_heading', 'Original point');
    update_post_meta($id, $old . '_1_heading', 'Overview');
    $key = 'field_ssup_tech_strengths';
    $row = get_field($key,$id);
    $assert(!$row['visible'] && $row['points'][0]['heading'] === 'Original point', 'Read hidden legacy repeater');
    foreach ([1,0,1] as $visible) {
        update_field($key, ['visible'=>$visible,'points'=>[['heading'=>'Edited point']]], $id);
        acf_get_store('values')->reset();
        $row = get_field($key,$id);
        $assert((int)$row['visible'] === $visible && $row['points'][0]['heading'] === 'Edited point', 'Save and restore');
        $assert(array_column(ssup_detail_sections($id),'acf_fc_layout') ===
            ($visible ? ['tech_overview','tech_strengths'] : ['tech_overview']), 'Template order after save');
    }
    $assert(get_post_meta($id, $old . '_0_points_0_heading', true) === 'Original point', 'Original metadata');
    $assert(isset(wp_get_theme()->get_page_templates()['template-sections.php']), 'Page Builder template');
    $GLOBALS['pagenow'] = 'post-new.php';
    $_GET['ssup_builder'] = '1';
    if (is_admin()) {
        $page = get_default_post_to_edit('page', true)->ID;
        $drafts[] = $page;
        $assert(!use_block_editor_for_post($page), 'Direct link opens visual editor');
        $groups = array_column(acf_get_field_groups(['post_id'=>$page]),'key');
        $assert(in_array('group_ssup_page_sections',$groups,true) && !in_array('group_ssup_extra_sections',$groups,true), 'Only builder fields');
    } else {
        $page = $make('page','auto-draft');
    }
    $assert((get_page_template_slug($page) === 'template-sections.php') === is_admin(), 'Admin-only builder shortcut');
    unset($_GET['ssup_builder']);
    $assert(!get_page_template_slug($make('page','auto-draft')), 'Default shortcut unchanged');
    foreach (['page_sections','extra_sections','home','about','catalog','technology'] as $name) {
        $layouts = [];
        foreach (acf_get_fields('group_ssup_' . $name) as $field) {
            if ($field['type'] === 'flexible_content') { $layouts = array_column($field['layouts'],'name'); }
        }
        $needed = array_keys(ssup_standard_layouts());
        if ($name === 'home') { $needed = array_merge(array_diff($needed,['standard_faq']),['faq']); }
        $assert(!array_diff($needed,$layouts) && count(array_unique($layouts)) === count($layouts), 'Standard layouts in ' . $name);
    }
    $a = ['acf_fc_layout'=>'standard_text','heading'=>'Text A'];
    $b = ['acf_fc_layout'=>'standard_faq','questions'=>[['question'=>'One?', 'answer'=>'Yes']]];
    $write = static function ($rows) use ($page) {
        update_field('field_ssup_page_sections', $rows, $page);
        $flex = acf_get_field_type('flexible_content');
        unset($flex->layout_meta[$page . ':ssup_page_sections']);
        acf_get_store('values')->reset();
        return array_values(get_field('ssup_page_sections', $page) ?: []);
    };
    $rows = $write([$a,$b,$a]);
    $assert(count($rows) === 3 && $rows[1]['questions'][0]['answer'] === 'Yes', 'Repeat and nest');
    $rows = $write([$b,$a + ['acf_fc_layout_disabled'=>1]]);
    // ACF exposes hidden rows to editors so they can restore their content.
    $assert(count($rows) === (is_admin() ? 2 : 1) && $rows[0]['acf_fc_layout'] === 'standard_faq', 'Remove, reorder and hide');
    $assert(get_post_meta($page,'ssup_page_sections_1_heading',true) === 'Text A', 'Retain hidden content');

    // Intercept writes so this test never changes actual menu assignments.
    $locations = get_nav_menu_locations();
    $writes = [];
    $filter = 'pre_update_option_theme_mods_' . get_stylesheet();
    $capture = static function ($new,$old) use (&$writes) {
        $writes[] = $new['nav_menu_locations'] ?? [];
        return $old;
    };
    add_filter($filter,$capture,10,2);
    $menus = wp_get_nav_menus();
    $target = empty($locations['main']) ? (int) ($menus[0]->term_id ?? 0) : 0;
    $_POST = ['ssup_locations'=>['main'=>(string)$target, 'unknown'=>'1', 'footer'=>'-4']];
    do_action('acf/options_page/save','options','ssup-settings');
    $assert(!$writes, 'Require nonce');
    $_POST['ssup_locations_nonce'] = wp_create_nonce('ssup_menu_locations');
    do_action('acf/options_page/save','options','ssup-settings');
    $assert($writes === [['main'=>$target] + $locations] && get_nav_menu_locations() === $locations, 'Only valid locations');
    remove_filter($filter,$capture,10);
} finally {
    [$GLOBALS['pagenow'], $_GET, $_POST] = $before;
    foreach ($drafts as $draft) { wp_delete_post($draft,true); }
}
WP_CLI::success($checks . ' section and settings checks passed.');

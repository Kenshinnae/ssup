<?php
defined('ABSPATH') || exit;

/** Each placement has its own ACF keys, even for nested repeaters. */
function ssup_component_fields($fields, $prefix) {
    $keys = [];
    $walk = static function ($fields, $prefix) use (&$walk, &$keys) {
        foreach ($fields as $index => &$item) {
            $key = $prefix . '_' . ($item['name'] ?: 'note_' . $index);
            if (isset($item['key'])) { $keys[$item['key']] = $key; }
            $item['key'] = $key;
            if (!empty($item['sub_fields'])) {
                $item['sub_fields'] = $walk($item['sub_fields'], $key);
            }
        }
        return $fields;
    };
    $fields = $walk($fields, $prefix);
    array_walk_recursive($fields, static function (&$value) use ($keys) {
        if (is_string($value) && isset($keys[$value])) { $value = $keys[$value]; }
    });
    return $fields;
}

function ssup_standard_layouts() {
    $title = ['name'=>'heading', 'label'=>'Heading', 'type'=>'text'];
    $body = ['name'=>'body','label'=>'Text','type'=>'wysiwyg','tabs'=>'all','toolbar'=>'basic','media_upload'=>0,'delay'=>1];
    $link = ['name'=>'link','label'=>'Button','type'=>'link','return_format'=>'array'];
    return [
        'standard_text' => ['Text section', [$title, $body, $link]],
        'standard_media' => ['Text and image', [$title, $body,
            ['name'=>'image','label'=>'Image','type'=>'image','return_format'=>'id','preview_size'=>'medium'],
            ['name'=>'side','label'=>'Image position on desktop','type'=>'button_group','choices'=>['left'=>'Left','right'=>'Right'],'default_value'=>'right'], $link]],
        'standard_gallery' => ['Photo gallery', [$title,
            ['name'=>'photos','label'=>'Photos','type'=>'gallery','return_format'=>'id','preview_size'=>'medium',
                'instructions'=>'Drag photos to reorder them. Visitors can click a photo to enlarge it.']]],
        'standard_faq' => ['Frequently asked questions', [$title,
            ['name'=>'questions','label'=>'Questions','type'=>'repeater','layout'=>'block','button_label'=>'Add question',
                'sub_fields'=>[
                    ['name'=>'question','label'=>'Question','type'=>'text','required'=>1],
                    ['name'=>'answer','label'=>'Answer','type'=>'textarea','rows'=>3,'required'=>1],
                ]]]],
        'standard_cta' => ['Call to action', [$title,
            ['name'=>'description','label'=>'Description','type'=>'textarea','rows'=>2], $link]],
    ];
}

// Attach shared layouts before ACF splits local JSON into individual fields.
add_filter('acf/prepare_field_for_import/type=flexible_content', static function ($field) {
    $placements = ['ssup_sections','ssup_catalog_sections','ssup_about_sections','ssup_technology_sections','ssup_page_sections','ssup_extra_sections'];
    $name = $field['name'] ?? '';
    if (!in_array($name, $placements, true) || strpos($field['key'], 'field_ssup_') !== 0) { return $field; }
    $components = ssup_standard_layouts();
    if ($name === 'ssup_sections') { unset($components['standard_faq']); } // Use the existing homepage FAQ.
    if ($name === 'ssup_page_sections') {
        $home = wp_json_file_decode(SSUP_CORE_DIR . 'acf-json/group_ssup_home.json', ['associative'=>true]);
        foreach ($home['fields'][0]['layouts'] ?? [] as $layout) {
            if (in_array($layout['name'], ['faq','contact'], true)) { continue; }
            $components[$layout['name']] = [$layout['label'], $layout['sub_fields']];
        }
    }
    foreach ($components as $type => [$label, $fields]) {
        $key = 'layout_' . $name . '_' . $type;
        if (isset($field['layouts'][$key])) { continue; }
        $field['layouts'][$key] = [
            'key'=>$key, 'name'=>$type, 'label'=>$label, 'display'=>'block',
            'sub_fields'=>ssup_component_fields($fields, 'field_' . $name . '_' . $type),
        ];
    }
    return $field;
}, 5);

// The shortcut opens WordPress's normal auto-draft with the builder already selected.
add_action('wp_insert_post', static function ($id, $post, $update) {
    if ($update || $post->post_type !== 'page' || $post->post_status !== 'auto-draft' ||
        !is_admin() || ($GLOBALS['pagenow'] ?? '') !== 'post-new.php' || ($_GET['ssup_builder'] ?? '') !== '1' ||
        !current_user_can('edit_page', $id)) { return; }
    update_post_meta($id, '_wp_page_template', 'template-sections.php');
}, 10, 3);

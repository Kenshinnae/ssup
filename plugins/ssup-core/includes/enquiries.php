<?php
defined('ABSPATH') || exit;

add_filter('acf/validate_value/key=field_ssup_contact_map_embed_url', static function ($valid, $value) {
    if ($valid !== true || !$value) { return $valid; }
    return is_string($value) && preg_match('~^https://www\.google\.com/maps/embed\?pb=\S+$~D', $value)
        ? true : 'Paste only the src URL starting with https://www.google.com/maps/embed?pb=';
}, 10, 2);

function ssup_enquiry_types() {
    return ['sample'=>'Request a sample', 'visit'=>'Open Lab visit', 'partnership'=>'Partnership enquiry', 'general'=>'General enquiry'];
}

function ssup_form_slots() {
    return ssup_enquiry_types() + ['quick'=>'Contact Sales', 'newsletter'=>'Newsletter'];
}

// IDs are site-specific. The Contact Us editor can replace the defaults after an import.
function ssup_form_ids() {
    static $ids;
    if (isset($ids)) { return $ids; }
    $ids = [];
    if (!shortcode_exists('fluentform') || !class_exists(\FluentForm\App\Models\Form::class)) { return $ids; }
    $page = get_page_by_path('contact-us');
    $defaults = get_option('ssup_fluent_forms', []);
    foreach (ssup_form_slots() as $kind=>$name) {
        $override = $page ? get_post_meta($page->ID, 'ssup_form_'.$kind, true) : '';
        $ids[$kind] = absint($override ?: ($defaults[$kind] ?? 0));
    }
    $active = \FluentForm\App\Models\Form::where('status','published')->whereIn('id',array_values($ids))->get(['id'])->toArray();
    $ids = array_intersect($ids, array_map('intval',wp_list_pluck($active, 'id')));
    return $ids;
}

add_action('acf/init', static function () {
    $fields = [];
    foreach (ssup_form_slots() as $key=>$name) {
        $fields[] = [
            'key'=>'field_ssup_form_'.$key, 'name'=>'ssup_form_'.$key, 'label'=>$name, 'type'=>'select',
            'wrapper'=>['width'=>'50'], 'allow_null'=>1, 'placeholder'=>'Default', 'ui'=>1,
        ];
    }
    acf_add_local_field_group([
        'key'=>'group_ssup_fluent_forms', 'title'=>'Fluent Forms', 'fields'=>$fields,
        'location'=>[[['param'=>'page_template','operator'=>'==','value'=>'page-contact.php']]],
        'description'=>'Choose the form used in each tab, the sales modal and the newsletter footer.',
    ]);
    foreach ($fields as $field) {
        add_filter('acf/load_field/key='.$field['key'], static function ($field) {
            static $options;
            if (class_exists(\FluentForm\App\Models\Form::class)) {
                $options ??= wp_list_pluck(\FluentForm\App\Models\Form::where('status','published')->get(['id','title'])->toArray(), 'title','id');
                $field['choices'] = $options;
                $field['default_value'] = get_option('ssup_fluent_forms',[])[substr($field['name'],10)] ?? '';
            }
            return $field;
        });
    }
    // Preserve pre-migration values but avoid offering two editors for the same text.
    foreach (['contact_submit','contact_success','contact_privacy','contact_notice','ssup_news_label','ssup_news_placeholder','ssup_news_url','ssup_consent'] as $key) {
        add_filter('acf/prepare_field/name='.$key,'__return_false');
    }
});

// Keep existing detail pages available until an editor explicitly opts out.
function ssup_sample_available($id) {
    $post = get_post($id);
    $groups = ['ssup_ingredient'=>'ssup_profile', 'ssup_science'=>'ssup_platform_intro'];
    if (!$id || !$post || !isset($groups[$post->post_type]) || $post->post_status !== 'publish' || $post->post_password !== '') {
        return false;
    }
    return get_post_meta($post->ID, $groups[$post->post_type] . '_allow_sample', true) !== '0';
}

// The hidden field's default value in Fluent Forms controls the subject prefix.
function ssup_request_label($kind) {
    static $labels = [];
    $id = ssup_form_ids()[$kind] ?? 0;
    if (!isset($labels[$id])) {
        $labels[$id] = __('Request Sample', 'ssup-core');
        $form = $id ? \FluentForm\App\Models\Form::find($id) : null;
        $config = json_decode($form->form_fields ?? '', true);
        foreach ($config['fields'] ?? [] as $field) {
            if (($field['attributes']['name'] ?? '') === 'request_subject') {
                $labels[$id] = sanitize_text_field($field['attributes']['value'] ?? '') ?: $labels[$id];
                break;
            }
        }
    }
    return $labels[$id];
}

function ssup_request_subject($kind, $id) {
    $title = $id ? sanitize_text_field(get_post_field('post_title', $id, 'raw')) : '';
    return ssup_request_label($kind) . ($title !== '' ? ' - ' . $title : '');
}

function ssup_ingredient_choices() {
    $options = [];
    foreach (get_posts(['post_type'=>'ssup_ingredient','post_status'=>'publish','has_password'=>false,
        'numberposts'=>-1,'orderby'=>'title','order'=>'ASC']) as $post) {
        if (ssup_sample_available($post->ID)) {
            $options[] = ['value'=>(string)$post->ID, 'label'=>$post->post_title, 'calc_value'=>''];
        }
    }
    return $options;
}

function ssup_form_query_id($key) {
    return isset($_GET[$key]) && is_string($_GET[$key]) && ctype_digit($_GET[$key]) ? (int)$_GET[$key] : 0;
}

add_filter('fluentform/rendering_field_data_input_hidden', static function ($field, $form) {
    if (($field['attributes']['name'] ?? '') !== 'request_subject') { return $field; }
    $kind = array_search((int)$form->id, ssup_form_ids(), true);
    if (!in_array($kind, ['sample', 'quick'], true)) { return $field; }
    $id = $kind === 'quick' ? get_queried_object_id() : ssup_form_query_id('ingredient');
    if (ssup_sample_available($id) && ($kind === 'quick' || get_post_type($id) === 'ssup_ingredient')) {
        $field['attributes']['value'] = ssup_request_subject($kind, $id);
    }
    return $field;
}, 10, 2);

// Fluent Forms also calls this filter while validating the allowable options on submission.
add_filter('fluentform/rendering_field_data_select', static function ($field,$form) {
    $name = $field['attributes']['name'] ?? '';
    $id = (int)($form->id ?? 0);
    if (!$id || !in_array($name,['ingredient','subject'],true)) { return $field; }
    $ids = ssup_form_ids();
    if ($name === 'ingredient' && $id === ($ids['sample'] ?? 0)) {
        $options = ssup_ingredient_choices();
        $field['settings']['advanced_options'] = $options;
        $value = (string)ssup_form_query_id('ingredient');
        if (in_array($value,array_column($options,'value'),true)) { $field['attributes']['value'] = $value; }
    } elseif ($name === 'subject' && $id === ($ids['general'] ?? 0)) {
        $tech = ssup_form_query_id('technology');
        // Fluent Forms posts to a separate endpoint without the detail link's query string.
        $technologies = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
            ? get_posts(['post_type'=>'ssup_science','post_status'=>'publish','has_password'=>false,'numberposts'=>-1])
            : ($tech ? [get_post($tech)] : []);
        foreach ($technologies as $post) {
            if (!$post || $post->post_type !== 'ssup_science' || !ssup_sample_available($post->ID)) { continue; }
            $subject = ssup_request_subject('quick', $post->ID);
            $field['settings']['advanced_options'][] = ['label'=>$subject,'value'=>$subject,'calc_value'=>''];
            if ($tech === $post->ID) { $field['attributes']['value'] = $subject; }
        }
        if (!ssup_formulations_live()) { return $field; }
        $selected = ssup_form_query_id('formula');
        foreach (get_posts(['post_type'=>'ssup_formula','post_status'=>'publish','has_password'=>false,'numberposts'=>-1]) as $post) {
            $field['settings']['advanced_options'][] = ['label'=>$post->post_title,'value'=>$post->post_title,'calc_value'=>''];
            if ($selected === $post->ID) { $field['attributes']['value'] = $post->post_title; }
        }
    }
    return $field;
},10,2);

function ssup_request_post_id($kind, $data) {
    $value = $data[$kind === 'sample' ? 'ingredient' : 'source_id'] ?? '';
    if (!is_scalar($value) || !ctype_digit((string)$value)) { return 0; }
    $id = (int)$value;
    if (!ssup_sample_available($id)) { return 0; }
    if ($kind === 'sample' && get_post_type($id) !== 'ssup_ingredient') { return 0; }
    return $id;
}

add_filter('fluentform/validation_errors', static function ($errors,$data,$form) {
    $ids = ssup_form_ids();
    $id = (int)$form->id;
    if ($id === ($ids['sample'] ?? 0) && !ssup_request_post_id('sample', $data)) {
        $errors['ingredient'][] = 'Please select an available ingredient.';
    }
    if ($id === ($ids['quick'] ?? 0) && !ssup_request_post_id('quick', $data)) {
        $errors['source_id'][] = 'This item is unavailable for sample requests. Please reload the page.';
    }
    if ($id !== ($ids['visit'] ?? 0)) { return $errors; }
    $date = $data['visit_date'] ?? '';
    if ($date !== '' && (!is_string($date) || $date < current_time('Y-m-d') || gmdate('Y-m-d',strtotime($date.' UTC')) !== $date)) {
        $errors['visit_date'][] = 'Select today or a future date.';
    }
    $time = $data['visit_time'] ?? '';
    if ($time !== '' && (!is_string($time) || !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/D',$time))) {
        $errors['visit_time'][] = 'Select a valid time.';
    }
    return $errors;
},10,3);

// Use the current published title for entries and notification smartcodes.
// The title submitted by the browser can be stale or edited.
add_filter('fluentform/insert_response_data', static function ($data, $form_id) {
    $ids = ssup_form_ids();
    foreach (['quick', 'sample'] as $kind) {
        if ((int)$form_id !== ($ids[$kind] ?? 0)) { continue; }
        $id = ssup_request_post_id($kind, $data);
        if (!$id) { return $data; }
        $data['request_subject'] = ssup_request_subject($kind, $id);
        if ($kind === 'quick') {
            $data['source_page'] = sanitize_text_field(get_post_field('post_title', $id, 'raw'));
        }
        break;
    }
    return $data;
}, 20, 2);

add_action('admin_notices', static function () {
    if (current_user_can('manage_options') && count(ssup_form_ids()) < count(ssup_form_slots())) {
        echo '<div class="notice notice-warning"><p>SSUP — Activate Fluent Forms and select all required forms under Pages → Contact Us → Fluent Forms.</p></div>';
    }
});

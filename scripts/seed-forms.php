<?php
/** Run once after seed-pages.php. Existing forms belong to the editor. */
use FluentForm\App\Models\Form;
use FluentForm\App\Models\FormMeta;

defined('WP_CLI') && WP_CLI || exit;
if (wp_get_environment_type() !== 'local' || wp_parse_url(home_url(), PHP_URL_HOST) !== 'ssup.local') {
    WP_CLI::error('Local SSUP only.');
}
if (!class_exists(Form::class) || !function_exists('ssup_enquiry_types')) {
    WP_CLI::error('Activate Fluent Forms and SSUP Core first.');
}
$contact = get_page_by_path('contact-us');
if (!$contact) { WP_CLI::error('Create Contact Us first.'); }
$elements = require WP_PLUGIN_DIR.'/fluentform/app/Services/FormBuilder/DefaultElements.php';
$defaults = $elements['general'] + $elements['advanced'];
$button = [
    'element'=>'button', 'attributes'=>['type'=>'submit','class'=>''],
    'settings'=>['align'=>'left','button_style'=>'default','button_size'=>'md','container_class'=>'','help_message'=>'',
        'background_color'=>'#279989','color'=>'#ffffff','button_ui'=>['type'=>'default','text'=>'Submit Request','img_url'=>'']],
    'editor_options'=>['title'=>'Submit Button'],
];

function ssup_enquiry_fields($kind) {
    $fields = [
        'role'=>['I am a…','select','Select your role',true,['OEM Manufacturer','Brand NPD Team','Formulator','Indie Founder','KOL / Creator','Student','Other']],
        'volume'=>['Estimated Production Volume','select','Select volume',false,['R&D Stage / Lab scale','Indie scale (under 10 kg)','Pilot / Small scale (10–50 kg)','Bulk / Mass market (over 50 kg)']],
        'fullname'=>['Full Name','text','e.g. John Smith',true],
        'company'=>[in_array($kind,['visit','partnership'],true) ? 'Company / Organization' : 'Company / Brand','text','e.g. johncompany',false],
        'job'=>['Job Title / Position','text','Your position',false],
        'email'=>[$kind === 'partnership' ? 'Business Email' : 'Email','email','e.g. john@email.com',true],
        'country'=>['Country','country','Select',false],
        'ingredient'=>['Ingredient of Interest','select','Select Ingredients',true,[]],
        'application'=>['Intended Application','select','Serum / Cream / Mask / Toner / Hair care / other',false,['Serum','Cream','Mask','Toner','Hair care','Other']],
        'visit_date'=>['Preferred Visit Date','date','Select Date',false],
        'visit_time'=>['Preferred Time','time','Select Time',false],
        'visitors'=>['Number of Visitors','number','Number of visitors',false],
        'purpose'=>['Purpose of Visit','text','Purpose of visit',true],
        'phone'=>['Phone Number','tel','e.g. +1 222 444 66',false],
        'business'=>['Partnership Type','select','Select partnership',false,['Research collaboration','Product development','Distribution','Other']],
        'timeline'=>['Expected Timeline','select','Select timeline',false,['Within 3 months','3–6 months','6–12 months','More than a year','To be discussed']],
        'subject'=>['Enquiry Subject','select','Select Subject',false,['Technical support','Product information','Documentation','Other']],
        'message'=>['Message','textarea','Type here…',false],
    ];
    $sets = [
        'sample'=>'request_subject role volume fullname company email country ingredient application message',
        'visit'=>'fullname company job email visit_date visit_time visitors purpose message',
        'partnership'=>'fullname company job email phone country business timeline message',
        'general'=>'fullname company email country subject message',
        'quick'=>'request_subject fullname role volume email source_id source_page',
        'newsletter'=>'email',
    ];
    $fields['request_subject'] = ['Request subject','hidden','Request Sample',false];
    $fields['source_id'] = ['Source ID','hidden','{embed_post.ID}',false];
    $fields['source_page'] = ['Source page','hidden','{embed_post.post_title}',false];
    if ($kind === 'newsletter') {
        $fields['email'][2] = ssup_setting('news_placeholder') ?: 'e.g. john@email.com';
    }
    $out = [];
    foreach (explode(' ', $sets[$kind]) as $key) { $out[$key] = $fields[$key]; }
    return $out;
}

function ssup_seed_ff_key() {
    return 'el_'.wp_rand(1000000000000,9999999999999);
}

$types = ['select'=>'select','country'=>'select_country','number'=>'input_number','textarea'=>'textarea',
    'email'=>'input_email','hidden'=>'input_hidden','date'=>'input_date','time'=>'input_date'];
$mapping = get_option('ssup_fluent_forms', []);
foreach (ssup_enquiry_types()+['quick'=>'Contact Sales','newsletter'=>'Newsletter'] as $kind=>$name) {
    if (!empty($mapping[$kind])) { WP_CLI::log('Keeping '.$name); continue; }
    $fields = [];
    foreach (ssup_enquiry_fields($kind) as $key=>$spec) {
        [$label,$type,$placeholder,$required] = $spec;
        $field = $defaults[$types[$type] ?? 'input_text'];
        $field['uniqElKey'] = ssup_seed_ff_key();
        $field['attributes']['name'] = $key;
        $field['settings']['admin_field_label'] = $label;
        if ($type === 'hidden') {
            $field['attributes']['value'] = $placeholder;
            $fields[] = $field;
            continue;
        }
        $field['settings']['label'] = $label;
        $field['settings']['validation_rules']['required']['value'] = $required;
        $field['settings']['container_class'] = 'field-'.$key;
        if ($type === 'select') {
            $field['settings']['placeholder'] = $placeholder;
            $field['settings']['advanced_options'] = array_map(static function ($option) {
                return ['label'=>$option, 'value'=>$option, 'calc_value'=>''];
            }, $spec[4]);
            if ($key === 'ingredient') {
                $field['settings']['advanced_options'] = ssup_ingredient_choices();
            }
        } else {
            $field['attributes']['placeholder'] = $placeholder;
        }
        if (in_array($type,['text','email','tel','textarea'],true)) {
            $field['attributes']['maxlength'] = $type==='textarea' ? 3000 : 180;
            $field['attributes']['autocomplete'] = ['fullname'=>'name','email'=>'email','company'=>'organization','job'=>'organization-title','phone'=>'tel'][$key] ?? '';
        }
        if ($type === 'date' || $type === 'time') {
            $time = $type === 'time';
            $field['settings']['date_format'] = $time ? 'H:i' : 'Y-m-d';
            $field['settings']['is_time_enabled'] = $time;
            $field['settings']['date_config'] = wp_json_encode($time ?
                ['noCalendar'=>true,'enableTime'=>true,'time_24hr'=>true] : ['minDate'=>'today']);
        }
        if ($type === 'number') {
            $field['settings']['validation_rules']['min']['value'] = 1;
            $field['settings']['validation_rules']['max']['value'] = 9999;
            $field['settings']['number_step'] = 1;
        }
        if ($kind === 'newsletter') { $field['settings']['label_placement'] = 'hide_label'; }
        $fields[] = $field;
    }
    $newsletter = $kind === 'newsletter';
    if ($kind !== 'quick') {
        $consent = $defaults['gdpr_agreement'];
        $consent['uniqElKey'] = ssup_seed_ff_key();
        $consent['attributes']['name'] = 'consent';
        $consent['settings']['admin_field_label'] = 'Consent';
        $consent['settings']['container_class'] = 'field-consent';
        $text = $newsletter ? ssup_setting('consent') : get_field('contact_privacy',$contact->ID);
        $notice = $newsletter ? get_privacy_policy_url() : get_field('contact_notice',$contact->ID);
        $consent['settings']['tnc_html'] = esc_html($text ?: 'I agree to the use of my information to respond to this request.');
        if ($notice) { $consent['settings']['tnc_html'] .= ' <a href="'.esc_url($notice).'" target="_blank" rel="noopener">Privacy Notice</a>'; }
        $fields[] = $consent;
    }
    $submit = $button;
    $submit['uniqElKey'] = ssup_seed_ff_key();
    $submit['settings']['button_ui']['text'] = $newsletter ? (ssup_setting('news_label') ?: 'Subscribe') : (get_field('contact_submit',$contact->ID) ?: 'Submit Request');
    $form = Form::create(Form::prepare([
        'title'=>'SSUP — '.$name, 'status'=>'published',
        'form_fields'=>wp_json_encode(['fields'=>$fields,'submitButton'=>$submit]),
    ]));
    $settings = Form::getFormsDefaultSettings($form->id);
    $settings['confirmation']['messageToShow'] = $newsletter ? 'Thank you for subscribing.' : (get_field('contact_success',$contact->ID) ?: 'Thank you. Your request has been received.');
    // Entries only. No email recipients or third-party integrations on local.
    FormMeta::store($form, [['meta_key'=>'formSettings','value'=>$settings]]);
    $mapping[$kind] = (int)$form->id;
    update_option('ssup_fluent_forms',$mapping);
    WP_CLI::success($form->title.' #'.$form->id);
}

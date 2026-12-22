<?php
/** Local WP-CLI --user=1 eval-file test. Stop Fluent Forms before it inserts any entry. */
defined('ABSPATH') || exit;
if (!defined('WP_CLI') || !WP_CLI || home_url() !== 'http://ssup.local' || !current_user_can('manage_options')) {
    throw new RuntimeException('Run on ssup.local with WP-CLI as an administrator.');
}
$check = static function ($ok, $label) {
    if (!$ok) { throw new RuntimeException($label); }
};
$forms = ssup_form_ids();
$_SERVER['REQUEST_METHOD'] = 'POST';
$ingredient = get_page_by_path('oriental-orchid-pdrn', OBJECT, 'ssup_ingredient');
$technology = get_page_by_path('double-biofermentation', OBJECT, 'ssup_science');
$check($ingredient && $technology && isset($forms['sample'], $forms['quick']), 'Install the local fixtures first.');
$blocked = [];
add_filter('get_post_metadata', static function ($value, $id, $key) use (&$blocked) {
    return isset($blocked[$id]) && $key === $blocked[$id] ? '0' : $value;
}, 10, 3);

// Exercise the actual plugin parsing, validation and entry payload. Never send notifications.
$stop = new RuntimeException('Payload captured');
$payload = null;
add_action('fluentform/before_insert_submission', static function ($entry) use (&$payload, $stop) {
    $payload = json_decode($entry['response'], true);
    throw $stop;
}, -100);
$submit = static function ($kind, $id) use ($check, $forms, $stop, &$payload) {
    $payload = null;
    $title = $id ? 'Request Sample - ' . get_post($id)->post_title : '';
    $data = [
        'fullname'=>'SSUP QA', 'role'=>'Formulator', 'email'=>'qa@example.org', 'consent'=>'on',
        'source_page'=>'Wrong title', 'request_subject'=>'Wrong subject',
        'source_id'=>(string)$id, 'ingredient'=>(string)$id,
    ];
    if ($kind === 'general') { $data['subject'] = $title; }
    try {
        (new \FluentForm\App\Services\Form\SubmissionHandlerService())->handleSubmission($data, $forms[$kind]);
    } catch (\FluentForm\Framework\Validator\ValidationException $error) {
        return false;
    } catch (RuntimeException $error) {
        if ($error !== $stop) { throw $error; }
    }
    $check($payload !== null, 'Missing Fluent Forms payload.');
    $check($payload[$kind === 'general' ? 'subject' : 'request_subject'] === $title, 'Request subject mismatch');
    if ($kind === 'quick') { $check($payload['source_page'] === get_post($id)->post_title, 'Source page mismatch'); }
    return true;
};
$check($submit('sample', $ingredient->ID), 'Missing sample request');
$check(!$submit('sample', $technology->ID), 'Non-ingredient submitted as ingredient');
$check(!$submit('quick', 0), 'Missing detail ID accepted');
$check($submit('general', $technology->ID), 'Missing technology subject on the contact page');
ob_start();
get_template_part('template-parts/ingredient-card', null, ['ingredient_id'=>$ingredient->ID, 'sample'=>'Request Sample']);
$enabled = ob_get_clean();
$check(strpos($enabled, 'href="' . esc_url(get_permalink($ingredient->ID) . '#request-sample') . '"') !== false, 'Missing detail sample link');
$check(strpos($enabled, 'contact-us') === false, 'Card sent a sample request to Contact Us');
foreach ([$ingredient, $technology] as $post) {
    $id = $post->ID;
    $group = $post === $ingredient ? 'ssup_profile' : 'ssup_platform_intro';
    $fields = get_field($group, $id);
    $check(!empty($fields['allow_sample']) && ssup_sample_available($id), 'Expected enabled ACF field');
    $check($submit('quick', $id), 'Missing detail request');
    $blocked[$id] = $group . '_allow_sample';
    $check(!ssup_sample_available($id), 'Ignored disabled switch');
    $check(!$submit('quick', $id), 'Accepted stale sales form');
    $GLOBALS['wp_query'] = new WP_Query(['post_type'=>$post->post_type, 'p'=>$id]);
    $check(is_singular($post->post_type), 'Expected a detail page');
    ob_start();
    ssup_sales_button(ssup_setting('cta_link'), 'catalog-sales');
    ssup_catalog_contact();
    $detail = ob_get_clean();
    $check(!ssup_has_sample_panel($id) && strpos($detail, 'catalog-sales') === false && strpos($detail, 'enquiry=sample') === false, 'Disabled CTA');
    $check(strpos($detail, 'enquiry=general') !== false, 'Missing general contact');
}
$check(!$submit('sample', $ingredient->ID), 'Accepted unavailable ingredient');
$check(!$submit('general', $technology->ID), 'Accepted unavailable technology subject');
$check(!in_array((string)$ingredient->ID, array_column(ssup_ingredient_choices(), 'value'), true), 'Unavailable ingredient option');
ob_start();
get_template_part('template-parts/ingredient-card', null, ['ingredient_id'=>$ingredient->ID, 'sample'=>'Request Sample']);
$card = ob_get_clean();
$check(strpos($card, 'Request Sample') === false && strpos($card, 'View Details') !== false, 'Disabled card actions');
WP_CLI::success('Sample subjects, ACF toggles, card and detail visibility, stale requests and selectors passed.');

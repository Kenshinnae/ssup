<?php defined('ABSPATH') || exit;
foreach (['heading'=>'title','description'=>'description','link'=>'link','image'=>'image','mobile'=>'mobile'] as $key=>$setting) {
    if (empty($args[$key])) { $args[$key] = ssup_setting('cta_' . $setting); }
}
if (!$args['heading'] && !$args['description'] && !$args['link']) { return; }
$primary = $args['link'];
if (empty($primary['url']) || $primary['url'] === '#') {
    $primary['url'] = ssup_contact_url();
}
$secondary = ssup_setting('cta_secondary');
$secondary_class = 'ss-outline';
if (is_singular(['ssup_ingredient', 'ssup_science']) && $secondary) {
    $id = ssup_sample_detail_id();
    if (!$id) {
        $secondary = null;
    } elseif (($secondary['url'] ?? '') === ssup_contact_url('sample')) {
        $secondary['url'] = ssup_sample_url($id);
        if (!empty($GLOBALS['ssup_sales_label'])) { $secondary_class .= ' js-sales'; }
    }
}
ssup_picture($args, 'ss-cover'); ?>
<div class="ss-wrap ss-overlay">
    <?php ssup_intro($args); ssup_button($primary, 'ss-white'); ssup_button($secondary, $secondary_class); ?>
</div>

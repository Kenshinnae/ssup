<?php
/** Template Name: Contact Us */
defined('ABSPATH') || exit;
if (!ssup_inner_open('ss-enquiries')) { return; }
ssup_inner_hero('pastel');
$tabs = function_exists('ssup_enquiry_types') ? ssup_enquiry_types() : [];
$kind = is_string($_GET['enquiry'] ?? null) && isset($tabs[$_GET['enquiry']]) ? $_GET['enquiry'] : 'sample';
$map = ssup_page_value('map_url');
$location = (string) ssup_page_value('contact_location', ssup_setting('address'));
$embed = ssup_page_value('map_embed_url');
if (!is_string($embed) || strpos($embed, 'https://www.google.com/maps/embed?pb=') !== 0) {
    $embed = $location ? 'https://www.google.com/maps?output=embed&q=' . rawurlencode($location) : '';
}
if (!$map) { $map = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($location); }
$phone = ssup_page_value('contact_phone',ssup_setting('phone'));
$email = ssup_setting('email');
$line = ssup_page_value('line_url');
?>
<section class="ss-section ss-wrap contact-grid">
    <div>
        <h2 class="ss-title"><?php echo esc_html(ssup_page_value('contact_title')); ?></h2>
        <p class="ss-lead"><?php echo esc_html(ssup_page_value('contact_intro')); ?></p>
        <?php if ($tabs) : ?>
        <div id="enquiry">
            <h3><?php echo esc_html(ssup_page_value('contact_question')); ?></h3>
            <nav class="tab-strip" aria-label="Enquiry type">
                <?php foreach ($tabs as $key=>$name) : ?>
                    <a href="<?php echo esc_url(ssup_contact_url($key)); ?>" data-open-form="<?php echo esc_attr($key); ?>" <?php if ($kind===$key) { echo 'aria-current="page"'; } ?>><?php echo esc_html(ssup_page_value('tab_'.$key,$name)); ?></a>
                <?php endforeach; ?>
            </nav>
            <?php foreach ($tabs as $key=>$name) {
                get_template_part('template-parts/enquiry',null,['kind'=>$key,'hidden'=>$kind!==$key]);
            } ?>
        </div>
        <?php endif; ?>
    </div>
    <aside class="contact-info">
        <?php if ($embed) : ?>
            <iframe class="contact-map" title="<?php echo esc_attr__('SSUP R&I location on Google Maps', 'ssup-innovation'); ?>"
                    src="<?php echo esc_url($embed); ?>" width="330" height="435" loading="lazy"
                    referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
        <?php endif; ?>
        <h3><?php echo esc_html(ssup_page_value('contact_touch')); ?></h3>
        <?php foreach (['pin'=>[$location,$map],'phone'=>[$phone,'tel:'.preg_replace('/[^0-9+]/','',explode('(',$phone)[0])], 'mail'=>[$email,'mailto:'.$email]] as $icon=>[$text,$link]) :
            if (!$text) { continue; } ?>
            <a class="contact-row" href="<?php echo esc_url($link); ?>"<?php if ($icon==='pin') { echo ' target="_blank" rel="noopener"'; } ?>><img alt="" src="<?php echo esc_url(get_theme_file_uri('assets/icons/contact-'.$icon.'.svg')); ?>"><?php echo esc_html($text); ?></a>
        <?php endforeach; ?>
        <?php if ($line) : ?>
        <a class="contact-line-mobile" href="<?php echo esc_url($line); ?>"><?php echo esc_html(ssup_page_value('line_id') ?: 'Chat with our team on LINE'); ?></a>
        <?php endif; ?>
        <?php if (ssup_page_value('line_qr')) : ?>
        <div class="contact-line">
            <?php echo wp_get_attachment_image(ssup_page_value('line_qr'),'medium'); ?>
            <strong><?php echo nl2br(esc_html(ssup_page_value('line_text'))); ?></strong>
            <p><?php echo esc_html(ssup_page_value('line_hint')); ?></p>
            <a <?php if ($line) { echo 'href="'.esc_url($line).'"'; } ?>><?php echo esc_html(ssup_page_value('line_id')); ?></a>
        </div>
        <?php endif; ?>
    </aside>
</section>
<?php ssup_inner_close(); ?>

<?php
if (ssup_sample_detail_id()) {
    get_template_part('template-parts/sales-panel', null, ['label'=>$GLOBALS['ssup_sales_label'] ?? __('Contact Sales', 'ssup-innovation')]);
}
?>
<footer class="ss-footer">
    <div class="ss-wrap">
        <?php if (ssup_setting('news_heading')) : ?>
        <div class="ss-newsletter">
            <div><strong><?php echo esc_html(ssup_setting('news_heading')); ?></strong>
            <p><?php echo esc_html((string) ssup_setting('news_description')); ?></p></div>
            <?php get_template_part('template-parts/enquiry', null, ['kind'=>'newsletter']); ?>
        </div>
        <?php endif; ?>
        <div class="ss-footer-content">
            <div class="ss-footer-brand">
                <a href="<?php echo esc_url(home_url('/')); ?>"><?php echo wp_get_attachment_image((int) (ssup_setting('footer_logo') ?: ssup_setting('logo')), 'full') ?: esc_html(get_bloginfo('name')); ?></a>
                <p><?php echo nl2br(esc_html((string) ssup_setting('footer_description'))); ?></p>
                <address>
                    <?php
                    $contact = ssup_setting('contact');
                    $label = ssup_setting('footer_contact_label');
                    if ($contact && $label) { $contact['title'] = $label; }
                    ssup_button($contact, 'ss-text');
                    ?>
                    <?php if ($email = ssup_setting('email')) : ?><a href="mailto:<?php echo esc_attr(sanitize_email($email)); ?>"><?php echo esc_html($email); ?></a><?php endif; ?>
                    <?php if ($phone = ssup_setting('phone')) : $ext = ssup_setting('phone_extension'); ?>
                        <a href="tel:<?php echo esc_attr(preg_replace('/[^+0-9]/', '', $phone)); ?>"><?php echo esc_html($phone . ($ext ? ' ext. ' . $ext : '')); ?></a>
                    <?php endif; ?>
                </address>
                <div class="ss-social">
                    <?php foreach (ssup_setting('social') ?: [] as $social) :
                        $name = sanitize_key($social['name']);
                        $image = wp_get_attachment_image((int) $social['image'],'thumbnail');
                        if (!$image && in_array($name,['linkedin','facebook'],true)) {
                            $image = '<img width="24" height="24" alt="" src="' . esc_url(get_theme_file_uri('assets/icons/'.$name.'.svg')) . '">';
                        } ?>
                        <a <?php if ($social['url']) : ?>href="<?php echo esc_url($social['url']); ?>"<?php else : ?>aria-disabled="true"<?php endif; ?> aria-label="<?php echo esc_attr($social['name']); ?>"><?php echo $image ?: esc_html($social['name']); ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php wp_nav_menu(['theme_location'=>'footer','container'=>'nav','container_aria_label'=>'Footer navigation','fallback_cb'=>false,'depth'=>2]); ?>
        </div>
        <div class="ss-legal"><small><?php echo esc_html((string) ssup_setting('copyright')); ?></small>
            <?php wp_nav_menu(['theme_location'=>'legal','container'=>false,'fallback_cb'=>false,'depth'=>1]); ssup_languages(); ?>
        </div>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>

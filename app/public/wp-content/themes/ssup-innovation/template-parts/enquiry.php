<?php
defined('ABSPATH') || exit;
$kind = $args['kind'];
$id = ssup_form_ids_for_theme()[$kind] ?? 0;
?>
<div class="ss-form <?php echo $kind === 'newsletter' ? 'ss-news-form' : 'request-form'; ?>"
     data-kind="<?php echo esc_attr($kind); ?>" <?php if (!empty($args['hidden'])) { echo 'hidden'; } ?>>
    <?php if ($id && $kind === 'sample') :
        $selected = ssup_request_post_id('sample', ['ingredient'=>ssup_form_query_id('ingredient')]); ?>
        <h4 class="sample-subject" aria-live="polite" data-request-label="<?php echo esc_attr(ssup_request_label('sample')); ?>"
            <?php if (!$selected) { echo 'hidden'; } ?>><?php if ($selected) { echo esc_html(ssup_request_subject('sample', $selected)); } ?></h4>
    <?php endif;
    if ($id) {
        echo do_shortcode(sprintf('[fluentform id="%d"]', $id));
    } else { ?>
        <p role="status"><?php esc_html_e('This form is currently unavailable.', 'ssup-innovation'); ?>
            <?php if ($email = sanitize_email((string)ssup_setting('email'))) : ?>
                <a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
            <?php endif; ?>
        </p>
    <?php } ?>
</div>

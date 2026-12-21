<?php
defined('ABSPATH') || exit;
$id = ssup_sample_detail_id();
if (!$id) { return; }
$title = ssup_request_subject('quick', $id);
?>
<dialog id="sales-panel" class="sales-panel" aria-labelledby="sales-title">
    <button type="button" class="sales-tab" data-close-sales
            aria-label="<?php esc_attr_e('Close Contact Sales','ssup-innovation'); ?>"><?php echo esc_html($args['label']); ?></button>
    <div class="sales-body">
        <header>
            <h2 id="sales-title"><?php echo esc_html($title); ?></h2>
            <button type="button" data-close-sales aria-label="<?php esc_attr_e('Close request form','ssup-innovation'); ?>" autofocus>
                <svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5l14 14M5 19L19 5" stroke="currentColor" stroke-width="2" fill="none"/></svg>
            </button>
        </header>
        <?php get_template_part('template-parts/enquiry', null, ['kind'=>'quick']); ?>
    </div>
</dialog>

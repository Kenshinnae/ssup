<?php defined('ABSPATH') || exit;
if (empty($args['uses'])) { return; } ?>
<section class="ss-section catalog-applications" data-section="detail_applications">
    <div class="ss-wrap">
        <?php ssup_intro($args); ?>
        <ul><?php foreach ($args['uses'] as $use) : ?><li><?php echo esc_html($use['label']); ?></li><?php endforeach; ?></ul>
    </div>
</section>

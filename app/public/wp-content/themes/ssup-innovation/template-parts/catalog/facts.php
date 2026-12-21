<?php defined('ABSPATH') || exit;
if (empty($args['facts'])) { return; } ?>
<section class="ss-section catalog-facts" data-section="detail_facts">
    <div class="ss-wrap">
        <h2><?php echo esc_html($args['heading']); ?></h2>
        <dl><?php foreach ($args['facts'] as $fact) : ?>
            <div><dt><?php echo esc_html($fact['value']); ?></dt><dd><?php echo esc_html($fact['label']); ?></dd></div>
        <?php endforeach; ?></dl>
    </div>
</section>

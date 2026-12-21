<?php defined('ABSPATH') || exit;
ssup_picture($args, 'ss-cover', false, 697); ?>
<div class="ss-wrap ss-impact">
    <div><?php ssup_intro($args); ssup_button($args['link'] ?? null, 'ss-white'); ?></div>
    <?php if (!empty($args['highlight']) || !empty($args['caption'])) : ?>
    <aside><strong><?php echo esc_html($args['highlight']); ?></strong><p><?php echo nl2br(esc_html($args['caption'])); ?></p></aside>
    <?php endif; ?>
</div>

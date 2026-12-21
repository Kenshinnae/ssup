<?php defined('ABSPATH') || exit;
if (empty($args['heading']) && empty($args['description'])) { return; } ?>
<div class="ss-wrap ss-heading">
    <?php ssup_intro(['heading' => $args['heading'] ?? '']); ?>
    <?php if (!empty($args['description'])) : ?>
        <blockquote><?php echo nl2br(esc_html($args['description'])); ?></blockquote>
    <?php endif; ?>
</div>

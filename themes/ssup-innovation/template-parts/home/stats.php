<?php defined('ABSPATH') || exit;
if (empty($args['numbers'])) { return; } ?>
<dl class="ss-wrap ss-stat-grid">
    <?php foreach ($args['numbers'] as $entry) : ?>
        <div><dt><?php echo esc_html($entry['label']); ?></dt>
        <dd><span data-count><?php echo esc_html($entry['value']); ?></span><?php echo esc_html($entry['suffix']); ?></dd></div>
    <?php endforeach; ?>
</dl>

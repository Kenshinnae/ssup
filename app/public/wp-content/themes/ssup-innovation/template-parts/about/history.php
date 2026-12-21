<?php defined('ABSPATH') || exit;
if (empty($args['milestones'])) { return; } ?>
<?php if (!empty($args['story_heading'])) : ?>
    <h2 class="ss-wrap ss-title history-heading"><?php echo esc_html($args['story_heading']); ?></h2>
<?php endif; ?>
<?php if (!empty($args['watermark'])) : ?>
    <span class="history-year" aria-hidden="true"><?php echo esc_html($args['watermark']); ?></span>
<?php endif; ?>
<?php if (!empty($args['description'])) : ?>
    <p class="ss-wrap history-intro"><?php echo nl2br(esc_html($args['description'])); ?></p>
<?php endif; ?>
<ol class="history-track" aria-label="<?php esc_attr_e('Research milestones', 'ssup-innovation'); ?>">
    <?php foreach ($args['milestones'] as $event) :
        $image_id = absint($event['image'] ?? 0);
        $photo = wp_get_attachment_image_src($image_id, 'full');
        $below = ($event['position'] ?? '') === 'below'; ?>
        <li class="<?php echo $below ? 'photo-below' : 'photo-above'; ?>">
            <?php if ($photo) :
                // Cover fits the short edge. Size the source before cropping, including
                // the hover zoom. Native lazy sizes="auto" measures only the circle.
                $ratio = max(1, $photo[1] / max(1, $photo[2])) * 1.06;
                $sizes = sprintf('(max-width: 1200px) %dpx, %dpx', ceil(180 * $ratio), ceil(($below ? 200 : 250) * $ratio));
                $sources = wp_get_attachment_image_srcset($image_id, 'full'); ?>
                <span class="history-photo">
                    <img src="<?php echo esc_url($photo[0]); ?>" width="<?php echo (int) $photo[1]; ?>" height="<?php echo (int) $photo[2]; ?>"
                         <?php if ($sources) : ?>srcset="<?php echo esc_attr($sources); ?>" sizes="<?php echo esc_attr($sizes); ?>"<?php endif; ?>
                         alt="<?php echo esc_attr(get_post_meta($image_id, '_wp_attachment_image_alt', true)); ?>" loading="lazy" decoding="async">
                </span>
                <span class="history-connector" aria-hidden="true"></span>
            <?php endif; ?>
            <div class="history-caption">
                <strong><?php echo esc_html($event['year']); ?></strong>
                <?php echo nl2br(esc_html($event['description'] ?? '')); ?>
            </div>
        </li>
    <?php endforeach; ?>
</ol>

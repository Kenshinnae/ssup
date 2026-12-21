<?php
defined('ABSPATH') || exit;
$points = array_filter(($args['points'] ?? []) ?: [], static function ($row) {
    return !empty($row['heading']) || !empty($row['description']);
});
if (!$points) { return; } ?>
<section class="ss-section tech-strengths" data-section="tech_strengths">
    <div class="ss-wrap">
        <?php ssup_picture($args); ?>
        <div>
            <?php ssup_intro($args); ?>
            <ul>
                <?php foreach ($points as $point) : ?>
                    <li>
                        <?php if (!empty($point['heading'])) : ?><h3><?php echo esc_html($point['heading']); ?></h3><?php endif; ?>
                        <?php if (!empty($point['description'])) : ?><p><?php echo nl2br(esc_html($point['description'])); ?></p><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

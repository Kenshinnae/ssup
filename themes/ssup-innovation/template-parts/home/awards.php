<?php defined('ABSPATH') || exit;
$awards = function_exists('ssup_latest_awards') ? ssup_latest_awards() : [];
if (!$awards) { return; } ?>
<?php ssup_picture(['image'=>$args['background'] ?? 0], 'ss-cover'); ?>
<div class="ss-wrap ss-awards-grid">
    <div class="ss-heading"><?php ssup_intro($args); ?></div>
    <?php ssup_picture($args, 'ss-awards-media'); ?>
    <div>

        <ul class="ss-honours">
            <?php foreach ($awards as $award) : ?>
                <li>
                    <div><h3><?php echo esc_html($award['title']); ?></h3>
                    <p><?php echo esc_html(($award['short_label'] ?? '') ?: ($award['caption'] ?? '')); ?></p>
                    <?php ssup_button($award['link'] ?? null, 'ss-text'); ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php ssup_button($args['link'] ?? null); ?>
    </div>
</div>

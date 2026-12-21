<?php defined('ABSPATH') || exit;
$teams = $args['teams'] ?? [];
if (!$teams && empty($args['image']) && empty($args['mobile']) && empty($args['heading'])) { return; }
// Keep the prototype hover swatches with their base colors when teams are reordered.
$hover_colors = [
    '#000000'=>'#453c49', '#626f56'=>'#3e4a36', '#38616b'=>'#334f57', '#279989'=>'#1f8276',
    '#92685f'=>'#724b4c', '#9f7150'=>'#8a5c44', '#7e724e'=>'#62573e',
];
if (!empty($args['image']) || !empty($args['mobile'])) : ?>
    <div class="team-banner">
        <?php ssup_picture($args, 'ss-cover', false, 450); ?>
        <?php if (!empty($args['display_title'])) : ?>
            <span aria-hidden="true"><?php echo esc_html($args['display_title']); ?></span>
        <?php endif; ?>
    </div>
<?php endif; ?>
<div class="team-grid">
    <div class="ss-heading"><?php ssup_intro($args); ?></div>
    <?php foreach ($teams ?: [] as $team) :
        $color = strtolower(sanitize_hex_color($team['color'] ?? '') ?: '#38616b');
        $panel_id = wp_unique_id('team-description-');
        $style = '--team-color:' . $color;
        if (isset($hover_colors[$color])) { $style .= ';--team-hover:' . $hover_colors[$color]; } ?>
        <article style="<?php echo esc_attr($style); ?>">
            <?php ssup_picture($team, 'ss-cover'); ?>
            <div class="team-copy">
                <div class="team-heading">
                    <?php if (!empty($team['icon'])) {
                        echo wp_get_attachment_image((int) $team['icon'], 'thumbnail', false, ['class'=>'team-icon', 'alt'=>'']);
                    } ?>
                    <h3>
                        <span><?php echo esc_html($team['heading']); ?></span>
                        <?php if (!empty($team['description'])) : ?>
                            <button type="button" hidden aria-expanded="true" aria-controls="<?php echo esc_attr($panel_id); ?>"
                                    aria-label="<?php echo esc_attr($team['heading']); ?>"></button>
                        <?php endif; ?>
                    </h3>
                </div>
                <?php if (!empty($team['description'])) : ?>
                    <div class="team-description" id="<?php echo esc_attr($panel_id); ?>">
                        <div><p><?php echo nl2br(esc_html($team['description'])); ?></p></div>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php defined('ABSPATH') || exit;
$layout = $args['acf_fc_layout'];
$about = $layout === 'about_awards';
if ($about) {
    $prizes = ($args['prizes'] ?? []) ?: [];
} elseif (in_array($layout, ['tech_awards', 'sustain_awards'], true)) {
    $prizes = function_exists('ssup_latest_awards') ? ssup_latest_awards() : [];
} else {
    $prizes = function_exists('ssup_selected_awards') ? ssup_selected_awards($args['award_ids'] ?? []) : [];
}
if (!$prizes) { return; }
$carousel = !$about && count($prizes) > 1;
$grid_id = wp_unique_id('award-grid-'); ?>
<section class="ss-section catalog-awards" <?php if ($about) { echo 'id="awards"'; } ?> data-section="<?php echo esc_attr($layout); ?>">
    <?php ssup_picture($args, 'ss-cover'); ?>
    <div class="ss-wrap">
        <div class="ss-heading"><?php ssup_intro($args); ?></div>
        <?php if ($carousel) : ?>
            <div class="prize-rail" role="region" aria-label="<?php esc_attr_e('Awards', 'ssup-innovation'); ?>">
        <?php endif; ?>
        <div class="catalog-prizes" id="<?php echo esc_attr($grid_id); ?>">
        <?php foreach ($prizes as $prize) :
            $caption = ($about ? '' : ($prize['short_label'] ?? '')) ?: ($prize['caption'] ?? '');
            $image = empty($prize['logo']) ? '' : wp_get_attachment_image((int) $prize['logo'], 'medium_large', false, ['alt'=>'', 'sizes'=>'220px']); ?>
            <article>
                <?php if ($image) : ?><div class="prize-logo"><?php echo $image; ?></div><?php endif; ?>
                <h3><?php echo esc_html($prize['title']); ?></h3>
                <?php if ($caption) : ?><p><?php echo nl2br(esc_html($caption)); ?></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
        </div>
        <?php if ($carousel) : ?>
            </div>
        <?php elseif ($about && count($prizes) > 3) : ?>
            <button type="button" class="ss-button ss-white about-awards-more" hidden
                    aria-controls="<?php echo esc_attr($grid_id); ?>">
                <?php echo esc_html(trim($args['load_more_label'] ?? '') ?: __('Load More', 'ssup-innovation')); ?>
            </button>
        <?php endif; ?>
        <?php ssup_button($args['link'] ?? null, 'ss-text'); ?>
    </div>
</section>

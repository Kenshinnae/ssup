<?php defined('ABSPATH') || exit;
$items = ssup_home_items('post', $args['items'] ?? []);
if (!$items) { return; } ?>
<div class="ss-wrap ss-group">
    <div class="ss-heading"><?php ssup_intro($args); ?></div>
    <div class="ss-actions"><?php ssup_button($args['link'] ?? null); ?></div>
    <div class="swiper ss-carousel" data-slider="updates" aria-label="<?php echo esc_attr($args['heading']); ?>">
        <div class="swiper-wrapper">
            <?php foreach ($items as $item) { get_template_part('template-parts/story', null, ['item'=>$item, 'slide'=>true, 'details'=>$args['details'] ?? '']); } ?>
        </div>
        <?php ssup_carousel_controls(count($items)); ?>
    </div>
</div>

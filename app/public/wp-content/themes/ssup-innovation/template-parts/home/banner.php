<?php defined('ABSPATH') || exit;
if (empty($args['slides'])) { return; } ?>
<div class="swiper ss-carousel" data-slider="banner" aria-label="Featured ingredients">
    <div class="swiper-wrapper">
        <?php foreach ($args['slides'] as $slide) : ?>
            <article class="swiper-slide">
                <?php ssup_picture($slide, 'ss-cover'); ?>
                <div class="ss-wrap ss-overlay">
                    <?php ssup_intro($slide); ssup_button($slide['link'] ?? null, 'ss-white'); ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php ssup_carousel_controls(count($args['slides'])); ?>
</div>

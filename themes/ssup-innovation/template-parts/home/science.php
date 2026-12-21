<?php defined('ABSPATH') || exit;
$listing = ($args['acf_fc_layout'] ?? '') === 'tech_featured';
$items = $listing ? ssup_science_items('featured', $args['items'] ?? []) : ssup_home_items('ssup_science', $args['items'] ?? []);
if (!$items) { return; } ?>
<div class="ss-wrap ss-group">
    <?php if (!$listing) : ?>
        <div class="ss-heading"><?php ssup_intro($args); ?></div>
        <div class="ss-actions"><?php ssup_button($args['link'] ?? null); ?></div>
    <?php endif; ?>
    <div class="swiper ss-carousel" data-slider="science" aria-label="<?php echo esc_attr($args['heading']); ?>">
        <div class="swiper-wrapper">
        <?php foreach ($items as $item) :
            $related_ids = get_field('ssup_science_ingredients', $item->ID);
            $related = $related_ids ? ssup_home_items('ssup_ingredient', $related_ids) : [];
            $card = $listing ? ssup_catalog_field('ssup_science_card', $item->ID) : [];
            $link = get_field('ssup_science_link', $item->ID) ?: [];
            $link['title'] = ($link['title'] ?? '') ?: __('Learn More','ssup-innovation');
            if ($listing || empty($link['url'])) {
                $link['url'] = get_permalink($item);
            }
            $description = ($card['description'] ?? '') ?: get_field('ssup_science_description', $item->ID); ?>
            <article class="swiper-slide" data-science="<?php echo esc_attr($item->post_name); ?>">
                <?php if ($listing) :
                    get_template_part('template-parts/technology/image', null, ['item'=>$item, 'card'=>$card, 'featured'=>true]);
                else : ?>
                    <div class="ss-lab-photo"><?php echo get_the_post_thumbnail($item,'full',['sizes'=>'(max-width: 960px) 100vw, 50vw']); ?></div>
                <?php endif; ?>
                <div class="ss-science-info">
                    <span><?php echo esc_html(get_field('ssup_science_type',$item->ID) ?: __('Technology','ssup-innovation')); ?></span>
                    <h3><a href="<?php echo esc_url(get_permalink($item)); ?>"><?php echo esc_html(get_the_title($item)); ?></a></h3>
                    <?php if ($description) : ?><p><?php echo nl2br(esc_html($description)); ?></p><?php endif; ?>
                    <?php ssup_button($link,'ss-text'); ?>
                    <div class="ss-benefits">
                    <?php foreach (get_field('ssup_science_features', $item->ID) ?: [] as $benefit) :
                        $icon = $benefit['icon'] ?? ''; ?>
                        <div>
                            <?php if (!empty($benefit['image'])) { echo wp_get_attachment_image((int) $benefit['image'],'thumbnail'); }
                            elseif (in_array($icon,['microscope','recycle','power','rabbit'],true)) { ?>
                                <img src="<?php echo esc_url(get_theme_file_uri('assets/icons/'.$icon.'.svg')); ?>" loading="lazy" width="32" height="32" alt="">
                            <?php } ?>
                            <span><?php echo esc_html($benefit['label']); ?><small><?php echo esc_html($benefit['description']); ?></small></span>
                        </div>
                    <?php endforeach; ?>
                    </div>
                    <?php if ($related) : ?>
                        <div class="ss-related-header"><h4><?php echo esc_html($args['related'] ?? ''); ?></h4><?php ssup_button($args['more'] ?? null,'ss-text'); ?></div>
                        <div class="ss-related">
                            <?php foreach (array_slice($related,0,3) as $ingredient) : ?>
                                <a href="<?php echo esc_url(get_permalink($ingredient)); ?>"><?php ssup_theme_image($ingredient->ID,'medium'); ?><span><?php echo esc_html(get_the_title($ingredient)); ?><?php if (get_post_meta($ingredient->ID,'ssup_featured',true)) : ?><i class="featured-star" aria-label="Featured"></i><?php endif; ?></span></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
        <?php ssup_carousel_controls(count($items), true); ?>
    </div>
</div>

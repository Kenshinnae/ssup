<?php
defined('ABSPATH') || exit;
$items = ssup_science_items('platform', $args['items'] ?? []);
if (!$items) { return; } ?>
<div class="ss-wrap tech-grid">
    <?php foreach ($items as $item) :
        $card = ssup_catalog_field('ssup_science_card', $item->ID);
        $description = ($card['description'] ?? '') ?: get_field('ssup_science_description', $item->ID);
        $label = get_field('ssup_science_type', $item->ID);
        if ($label === 'Platforms') { $label = __('Platform', 'ssup-innovation'); }
        $url = get_permalink($item); ?>
        <article>
            <?php get_template_part('template-parts/technology/image', null, compact('item','card')); ?>
            <h2><a href="<?php echo esc_url($url); ?>"><?php echo esc_html(get_the_title($item)); ?></a></h2>
            <span><?php echo esc_html($label ?: __('Platform', 'ssup-innovation')); ?></span>
            <?php if ($description) : ?><p><?php echo nl2br(esc_html($description)); ?></p><?php endif; ?>
            <?php ssup_button(['title'=>($args['label'] ?? '') ?: __('Learn More', 'ssup-innovation'), 'url'=>$url], 'ss-text'); ?>
        </article>
    <?php endforeach; ?>
</div>

<?php defined('ABSPATH') || exit;
$id = get_the_ID();
$image = ($args['cover'] ?? 0) ?: get_post_thumbnail_id($id);
$description = get_post_meta($id, 'ssup_short_description', true);
$terms = function_exists('ssup_ingredient_badges') ? ssup_ingredient_badges($id) : [];
$featured = get_post_meta($id, 'ssup_featured', true);
?>
<section class="catalog-summary" data-section="detail_summary">
    <?php if ($image) : ?>
        <a class="catalog-photo" href="<?php echo esc_url(wp_get_attachment_image_url($image, 'full')); ?>" aria-label="<?php echo esc_attr('Enlarge ' . get_the_title()); ?>">
            <?php echo wp_get_attachment_image($image, 'full', false, ['loading'=>'eager', 'fetchpriority'=>'high','sizes'=>'(max-width: 960px) 100vw, 50vw']); ?>
        </a>
        <dialog class="catalog-lightbox" aria-label="<?php echo esc_attr(get_the_title()); ?>">
            <form method="dialog"><button aria-label="Close image" autofocus>×</button></form>
        </dialog>
    <?php else : ?>
        <div class="catalog-photo"><?php ssup_theme_image($id); ?></div>
    <?php endif; ?>
    <div class="catalog-summary-copy">
        <?php if (get_post_meta($id, '_ssup_demo', true)) : ?><p class="demo-notice">Demo content · For local testing only. Categories and awards shown are synthetic test data.</p><?php endif; ?>
        <?php if (!empty($args['label']) || $featured) : ?><p class="catalog-star"><?php echo esc_html(($args['label'] ?? '') ?: 'Featured ingredient'); ?></p><?php endif; ?>
        <h1 class="ss-title"><?php the_title(); ?></h1>
        <?php if ($description) : ?><p class="catalog-tagline"><?php echo esc_html($description); ?></p><?php endif; ?>
        <?php if (!empty($args['heading']) || !empty($args['description'])) : ?>
            <div class="catalog-about">
                <?php if (!empty($args['heading'])) : ?><strong><?php echo esc_html($args['heading']); ?></strong><?php endif; ?>
                <?php if (!empty($args['description'])) : ?><p><?php echo nl2br(esc_html($args['description'])); ?></p><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($args['inci'])) : ?><p class="catalog-inci">INCI: <?php echo esc_html($args['inci']); ?></p><?php endif; ?>
        <?php if ($terms) : ?>
            <div class="catalog-tags">
            <?php foreach ($terms as $term) :
                if (($args['label'] ?? '') === $term->name) { continue; } ?>
                <a class="badge" href="<?php echo esc_url(ssup_finder_url([$term->taxonomy=>[$term->slug]])); ?>"><?php echo esc_html($term->name); ?></a>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($args['badges'])) : ?>
            <div class="catalog-badges">
                <?php if (!empty($args['badge_heading'])) : ?><strong><?php echo esc_html($args['badge_heading']); ?></strong><?php endif; ?>
                <?php foreach ($args['badges'] as $badge) : ?><p class="catalog-star"><?php echo esc_html($badge['label']); ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

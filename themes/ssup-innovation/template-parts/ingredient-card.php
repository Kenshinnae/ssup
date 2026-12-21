<?php
defined('ABSPATH') || exit;
$post_id = $args['ingredient_id'] ?? get_the_ID();
$details = ($args['details'] ?? '') ?: 'View Details';
$badges = ssup_ingredient_badges($post_id);
$description = get_post_meta($post_id, 'ssup_short_description', true);
$featured = (bool) get_post_meta($post_id, 'ssup_featured', true);
$demo = get_post_meta($post_id, '_ssup_demo', true) === '1';
?>
<article class="ingredient-card">
    <a class="card-image-link" href="<?php echo esc_url(get_permalink($post_id)); ?>" tabindex="-1" aria-hidden="true"><?php ssup_theme_image($post_id); ?><?php if ($demo) : ?><span class="demo-label">DEMO</span><?php endif; ?></a>
    <div class="card-content">
        <div class="card-title-row"><h3><a href="<?php echo esc_url(get_permalink($post_id)); ?>"><?php echo esc_html(get_the_title($post_id)); ?></a></h3><?php if ($featured) : ?><span class="featured-star" role="img" aria-label="Featured ingredient">★</span><?php endif; ?></div>
        <?php if ($description) : ?><p class="card-description"><?php echo esc_html($description); ?></p><?php endif; ?>
        <?php if ($badges) : ?><div class="card-badges">
            <?php foreach (array_slice($badges, 0, 2) as $term) : ?><span class="badge"><?php echo esc_html($term->name); ?></span><?php endforeach; ?>
            <?php if (count($badges) > 2) : ?>
                <details class="badge-overflow" name="ssup-more-categories">
                    <summary aria-label="<?php echo esc_attr((count($badges) - 2) . ' more categories for ' . get_the_title($post_id)); ?>">+<?php echo esc_html(count($badges) - 2); ?></summary>
                    <div class="badge-popover">
                        <ul class="badge-list">
                            <?php foreach (array_slice($badges, 2) as $term) : ?>
                                <li class="badge"><?php echo esc_html($term->name); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </details>
            <?php endif; ?>
        </div><?php endif; ?>
    </div>
    <div class="card-footer">
        <?php if (!empty($args['sample']) && function_exists('ssup_sample_available') && ssup_sample_available($post_id)) :
            $sample = ssup_setting('sample') ?: [];
            $sample['title'] = $args['sample'];
            if (empty($sample['url']) || $sample['url'] === ssup_contact_url('sample')) {
                $sample['url'] = ssup_sample_url($post_id);
            }
            ssup_button($sample, 'ss-text', '');
        endif; ?>
        <a class="button" href="<?php echo esc_url(get_permalink($post_id)); ?>" aria-label="<?php echo esc_attr('View details for ' . get_the_title($post_id)); ?>"><?php echo esc_html($details); ?> <span class="button-plus" aria-hidden="true">+</span></a></div>
</article>

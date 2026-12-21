<?php defined('ABSPATH') || exit;
$story = $args['item']; ?>
<article class="<?php echo !empty($args['slide']) ? 'swiper-slide' : 'news-story'; ?>">
    <a href="<?php echo esc_url(get_permalink($story)); ?>">
        <div class="ss-story-image"><?php echo get_the_post_thumbnail($story, 'large'); ?></div>
        <?php ssup_story_category($story->ID); ?>
        <h3><?php echo esc_html(get_the_title($story)); ?></h3>
        <?php ssup_story_date($story->ID); ?>
        <?php if (!empty($args['details'])) : ?><span class="ss-read"><?php echo esc_html($args['details']); ?> →</span><?php endif; ?>
    </a>
</article>

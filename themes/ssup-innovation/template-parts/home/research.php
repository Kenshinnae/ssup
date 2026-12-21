<?php defined('ABSPATH') || exit;
$youtube = ssup_youtube_id($args['youtube'] ?? '');
$video = !empty($args['video']) ? wp_get_attachment_url($args['video']) : '';
?>
<div class="ss-wrap">
    <div class="ss-heading"><?php ssup_intro($args); ?></div>
    <?php if ($video || $youtube || !empty($args['image'])) : ?>
        <div class="ss-player">
            <?php ssup_picture($args, 'ss-cover'); ?>
            <?php if ($video || $youtube) : ?>
                <button type="button" aria-label="Play video" data-youtube="<?php echo esc_attr($youtube); ?>" data-video="<?php echo esc_url($video); ?>"><img src="<?php echo esc_url(get_theme_file_uri('assets/icons/youtube.svg')); ?>" width="70" height="70" alt=""></button>
            <?php else : ?>
                <img class="ss-poster-mark" src="<?php echo esc_url(get_theme_file_uri('assets/icons/youtube.svg')); ?>" width="70" height="70" alt="">
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="ss-actions"><?php ssup_button($args['link'] ?? null, 'ss-outline'); ?></div>
</div>

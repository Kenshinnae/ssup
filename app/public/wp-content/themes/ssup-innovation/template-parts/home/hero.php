<?php defined('ABSPATH') || exit;
ssup_picture($args, 'ss-cover', $args['first_hero'], 630);
if (!empty($args['video']) && ($video = wp_get_attachment_url($args['video']))) : ?>
    <video muted loop playsinline preload="none" aria-hidden="true" data-background data-src="<?php echo esc_url($video); ?>"></video>
    <button type="button" class="ss-motion" aria-label="Pause video">Ⅱ</button>
<?php endif; ?>
<div class="ss-wrap ss-overlay">
    <?php ssup_intro($args, $args['first_hero'] ? 'h1' : 'h2'); ssup_button($args['link'] ?? null, 'ss-teal'); ?>
</div>

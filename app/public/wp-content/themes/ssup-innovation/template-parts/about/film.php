<?php defined('ABSPATH') || exit;
$video = !empty($args['video']) ? wp_get_attachment_url($args['video']) : '';
if (!$video && empty($args['image'])) { return; }
ssup_picture($args, 'ss-cover');
if ($video) : ?>
    <video muted playsinline loop preload="none" aria-hidden="true" data-background data-src="<?php echo esc_url($video); ?>"></video>
    <button type="button" class="ss-motion" aria-label="Play video" hidden>▶</button>
    <noscript><video controls playsinline muted preload="none" src="<?php echo esc_url($video); ?>"></video></noscript>
<?php endif; ?>

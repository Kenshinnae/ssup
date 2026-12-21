<?php
defined('ABSPATH') || exit;
$item = $args['item'];
$card = $args['card'];
$featured = !empty($args['featured']);
$image = absint($card['image'] ?? 0) ?: get_post_thumbnail_id($item);
$focus = is_numeric($card['focus'] ?? null) ? max(0, min(100, (float) $card['focus'])) : 50;
$tint = sanitize_html_class($card['tint'] ?? 'none');
$meta = $featured ? wp_get_attachment_metadata($image) : [];
$landscape = ($meta['width'] ?? 0) > 1.5 * ($meta['height'] ?? 0);
$sizes = $featured ? '(max-width: 960px) min(220vw, 1190px), 1362px' : '(max-width: 700px) 100vw, 570px';
?>
<a class="tech-image tint-<?php echo esc_attr($tint); ?><?php echo $featured ? ' ss-lab-photo' : ''; ?><?php echo $landscape ? ' is-landscape' : ''; ?>"
    href="<?php echo esc_url(get_permalink($item)); ?>" aria-hidden="true" tabindex="-1" style="--focus:<?php echo esc_attr($focus); ?>%">
    <?php echo wp_get_attachment_image($image, 'full', false, ['alt'=>'','sizes'=>$sizes,'loading'=>'lazy']); ?>
</a>

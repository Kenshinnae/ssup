<?php
defined('ABSPATH') || exit;
$type = $args['acf_fc_layout'];
$photos = array_filter(array_map('absint', (array) ($args['photos'] ?? [])), 'wp_attachment_is_image');
$image = (int) ($args['image'] ?? 0);
if ($type === 'standard_gallery' && !$photos) { return; }
if (!$photos && !$image && empty($args['heading']) && empty($args['body']) && empty($args['link']) && empty($args['description'])) { return; }
$classes = $image ? ' has-picture' : '';
if ($image && ($args['side'] ?? '') === 'left') { $classes .= ' image-first'; }
?>
<section class="ss-section ss-standard <?php echo esc_attr(str_replace('_','-',$type) . $classes); ?>" data-section="<?php echo esc_attr($type); ?>">
    <div class="ss-wrap">
        <div class="ss-standard-copy">
            <?php ssup_intro($args); ?>
            <?php if (!empty($args['body'])) : ?><div class="ss-rich"><?php echo wp_kses_post($args['body']); ?></div><?php endif; ?>
            <?php ssup_button($args['link'] ?? null, 'ss-teal'); ?>
        </div>
        <?php if ($image) { echo wp_get_attachment_image($image,'large'); } ?>
        <?php if ($photos) : ?>
            <div class="ss-photo-grid">
                <?php foreach ($photos as $id) :
                    $label = get_post_meta($id, '_wp_attachment_image_alt', true) ?: get_the_title($id);
                    $caption = wp_get_attachment_caption($id); ?>
                    <a href="<?php echo esc_url(wp_get_attachment_image_url($id, 'full')); ?>" data-photo="<?php echo esc_attr($caption); ?>" aria-label="<?php echo esc_attr('Enlarge photo · ' . $label); ?>">
                        <?php echo wp_get_attachment_image($id, 'large', false, ['sizes'=>'(max-width:700px) 48vw, (max-width:1440px) 32vw, 420px']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

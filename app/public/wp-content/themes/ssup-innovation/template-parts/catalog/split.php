<?php defined('ABSPATH') || exit;
$technology = $args['acf_fc_layout'] === 'detail_technology'; ?>
<section class="catalog-split<?php echo $technology ? ' catalog-tech' : ''; ?>" data-section="<?php echo esc_attr($args['acf_fc_layout']); ?>">
    <div class="catalog-copy">
        <?php ssup_intro(['heading'=>$args['heading'], 'eyebrow'=>$args['eyebrow'] ?? '']); ?>
        <?php if (!empty($args['subtitle'])) : ?><strong><?php echo esc_html($args['subtitle']); ?></strong><?php endif; ?>
        <?php if (!empty($args['description'])) : ?><p><?php echo nl2br(esc_html($args['description'])); ?></p><?php endif; ?>
        <?php if (!empty($args['note'])) : ?><em><?php echo esc_html($args['note']); ?></em><?php endif; ?>
        <?php ssup_button($args['link'] ?? null, 'ss-teal'); ?>
    </div>
    <?php ssup_picture($args); ?>
</section>

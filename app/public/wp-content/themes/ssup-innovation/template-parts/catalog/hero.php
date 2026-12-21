<?php defined('ABSPATH') || exit;
$finder = is_post_type_archive('ssup_ingredient'); ?>
<section class="catalog-hero<?php echo $finder ? ' finder-hero' : ''; ?>" data-section="catalog_hero">
    <?php ssup_picture($args, !empty($args['mobile']) ? 'ss-cover has-mobile-cover' : 'ss-cover', true, $finder ? 375 : 630); ?>
    <div class="ss-wrap"><div><?php ssup_intro($args, 'h1'); ?></div></div>
</section>

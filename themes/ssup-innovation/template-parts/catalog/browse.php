<?php defined('ABSPATH') || exit; ?>
<section class="ss-section catalog-browse" data-section="catalog_browse">
    <div class="ss-wrap">
        <a class="catalog-finder-link" href="<?php echo esc_url(ssup_theme_archive_url()); ?>" aria-label="<?php echo esc_attr(($args['heading'] ?? '') ?: 'Ingredient Finder'); ?>">
            <div class="ss-heading"><?php ssup_intro($args); ?></div>
        </a>
        <?php ssup_picture($args, 'ss-cover'); ?>
        <div class="catalog-paths">
            <?php ssup_button($args['function_link'] ?? null); ssup_button($args['technology_link'] ?? null); ?>
        </div>
    </div>
</section>

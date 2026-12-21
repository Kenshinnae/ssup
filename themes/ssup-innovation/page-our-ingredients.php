<?php
/**
 * Template Name: Our Ingredients
 */
defined('ABSPATH') || exit;
get_header(); ?>
<main id="main-content" class="ss-home ss-catalog">
    <?php while (have_posts()) : the_post();
        if (post_password_required()) {
            the_content();
            continue;
        }
        $sections = ssup_catalog_field('ssup_catalog_sections', get_the_ID());
        if ($sections) {
            foreach ($sections as $section) {
                if (!ssup_standard_section($section)) { ssup_catalog_sections([$section]); }
            }
        } else { ?>
            <section class="ss-wrap ss-section">
                <h1 class="ss-title"><?php the_title(); ?></h1>
                <?php the_content(); ?>
                <a class="ss-button" href="<?php echo esc_url(ssup_theme_archive_url()); ?>">Ingredient Finder</a>
            </section>
        <?php }
    endwhile;
    ssup_catalog_contact(); ?>
</main>
<?php get_footer(); ?>

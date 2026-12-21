<?php
defined('ABSPATH') || exit;
get_header();
?>
<main id="main-content" class="ss-home">
<?php
while (have_posts()) :
    the_post();
    $sections = function_exists('acf_add_options_page') && function_exists('ssup_home_items') ? get_field('ssup_sections') : [];
    if (!$sections || !is_array($sections)) :
        ?><div class="ss-wrap ss-section"><h1 class="ss-title"><?php the_title(); ?></h1><?php the_content(); ?><a class="ss-button" href="<?php echo esc_url(ssup_theme_archive_url()); ?>">Our Ingredients</a></div><?php
        continue;
    endif;
    ssup_showcase_sections($sections);
endwhile;
?>
</main>
<?php get_footer(); ?>

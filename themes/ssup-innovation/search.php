<?php
defined('ABSPATH') || exit;
get_header(); ?>
<main id="main-content" class="site-shell general-page">
    <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
        <article>
            <h1><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h1>
            <div class="entry-content"><?php the_content(); ?></div>
        </article>
    <?php endwhile; the_posts_pagination(); else : ?>
        <h1><?php esc_html_e('No results found', 'ssup-innovation'); ?></h1>
        <a class="button home-cta" href="<?php echo esc_url(ssup_theme_archive_url()); ?>">Ingredient Finder</a>
    <?php endif; ?>
</main>
<?php get_footer(); ?>

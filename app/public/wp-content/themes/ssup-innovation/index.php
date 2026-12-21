<?php get_header(); ?>
<main id="main-content" class="site-shell general-page">
    <?php if (is_home() || is_front_page()) : ?>
        <p class="eyebrow">SCIENCE. NATURE. POSSIBILITY.</p><h1>SSUP Innovation<span class="accent-dot">.</span></h1><p class="intro-copy">Explore the ingredients behind your next innovation.</p><a class="button home-cta" href="<?php echo esc_url(ssup_theme_archive_url()); ?>">Explore Our Ingredients <span aria-hidden="true">→</span></a>
    <?php elseif (is_404()) : ?>
        <h1>Page not found</h1><p>Explore our ingredient library to find what you need.</p><a class="button" href="<?php echo esc_url(ssup_theme_archive_url()); ?>">Our Ingredients <span aria-hidden="true">→</span></a>
    <?php else : while (have_posts()) : the_post(); ?>
        <article><h1><?php echo esc_html(get_the_title()); ?></h1><div class="entry-content"><?php the_content(); ?></div></article>
        <?php if (is_page() && !post_password_required()) { ssup_extra_sections(); } ?>
    <?php endwhile; endif; ?>
</main>
<?php get_footer(); ?>

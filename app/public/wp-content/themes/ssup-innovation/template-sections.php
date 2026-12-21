<?php
/** Template Name: SSUP Page Builder */
defined('ABSPATH') || exit;
get_header(); ?>
<main id="main-content" class="ss-home ss-page-builder">
<?php while (have_posts()) :
    the_post();
    if (post_password_required()) {
        echo '<div class="ss-section ss-wrap">' . get_the_password_form() . '</div>';
        continue;
    }
    $sections = array_values(ssup_catalog_field('ssup_page_sections', get_the_ID()));
    $hero = ($sections[0]['acf_fc_layout'] ?? '') === 'hero';
    if ($hero) {
        if (empty($sections[0]['heading'])) { $sections[0]['heading'] = get_the_title(); }
    } else {
        the_title('<h1 class="ss-wrap ss-title ss-page-title">', '</h1>');
    }
    if ($sections && function_exists('ssup_home_items')) {
        ssup_showcase_sections($sections, $hero);
    } else {
        echo '<div class="ss-wrap entry-content">';
        the_content();
        echo '</div>';
    }
endwhile; ?>
</main>
<?php get_footer(); ?>

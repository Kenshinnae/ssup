<?php
defined('ABSPATH') || exit;
get_header(); ?>
<main id="main-content" class="ss-home ss-catalog ss-profile">
    <?php while (have_posts()) : the_post();
        if (post_password_required()) {
            echo '<div class="ss-section ss-wrap">';
            the_title('<h1 class="ss-title">', '</h1>');
            the_content();
            echo '</div>';
            continue;
        }
        $id = get_the_ID();
        $data = ssup_catalog_field('ssup_profile', $id);
        unset($data['badges'], $data['label']);
        $sections = function_exists('ssup_detail_sections') ? ssup_detail_sections($id) : [];
        $chosen = function_exists('ssup_selected_awards') ? ssup_selected_awards($data['award_ids'] ?? []) : [];
        if ($chosen && !empty($data['show_awards'])) {
            $data['label'] = reset($chosen)['title'];
            foreach ($chosen as $prize) {
                $data['badges'][] = ['label' => trim($prize['title'] . ' ' . ($prize['short_label'] ?? ''))];
            }
        }
        // One picker feeds both the introduction and the fixed awards section.
        $position = array_search('detail_awards', array_column($sections, 'acf_fc_layout'), true);
        if ($position !== false) {
            $sections[$position]['award_ids'] = array_keys($chosen);
        }
        $sales = ($data['sales'] ?? null) ?: ssup_setting('cta_link');
        ssup_sales_button($sales, 'catalog-sales ss-teal');
        get_template_part('template-parts/catalog/summary', null, $data);
        if (trim(get_the_content()) !== '') : ?>
            <div class="entry-content ss-section ss-wrap"><?php the_content(); ?></div>
        <?php endif;
        ssup_catalog_sections($sections);
    endwhile; ?>
    <nav class="catalog-back"><a class="ss-button ss-text" href="<?php echo esc_url(ssup_theme_archive_url()); ?>">← Back to Ingredient Finder</a></nav>
    <?php ssup_catalog_contact(); ?>
</main>
<?php get_footer(); ?>

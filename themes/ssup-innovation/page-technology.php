<?php
/**
 * Template Name: Science & Technology
 */
defined('ABSPATH') || exit;
get_header(); ?>
<main id="main-content" class="ss-home ss-catalog tech-index">
<?php while (have_posts()) :
    the_post();
    if (post_password_required()) {
        the_content();
        continue;
    }
    $sections = ssup_catalog_field('ssup_technology_sections');
    $parts = [
        'tech_hero'      => ['ss-hero', 'home/hero'],
        'tech_stats'     => ['ss-stats', 'home/stats'],
        'tech_featured'  => ['ss-science', 'home/science'],
        'tech_platforms' => ['tech-platforms', 'technology/platforms'],
    ];
    $has_hero = in_array('tech_hero', array_column($sections, 'acf_fc_layout'), true);
    if (!$has_hero) { the_title('<h1 class="ss-wrap ss-section ss-title">', '</h1>'); }
    foreach ($sections as $section) :
        if (ssup_standard_section($section)) { continue; }
        $layout = $section['acf_fc_layout'] ?? '';
        if ($layout === 'tech_awards') {
            get_template_part('template-parts/catalog/awards', null, $section);
            continue;
        }
        if (!isset($parts[$layout]) || !function_exists('ssup_science_items')) { continue; }
        [$class, $part] = $parts[$layout];
        $section['first_hero'] = $layout === 'tech_hero';
        if ($section['first_hero'] && empty($section['heading'])) { $section['heading'] = get_the_title(); }
        ob_start();
        get_template_part('template-parts/' . $part, null, $section);
        $markup = trim(ob_get_clean());
        if ($markup !== '') : ?>
            <section class="ss-section <?php echo esc_attr($class); ?>" data-section="<?php echo esc_attr($layout); ?>"><?php echo $markup; ?></section>
        <?php endif;
    endforeach;
endwhile;
ssup_catalog_contact(); ?>
</main>
<?php get_footer(); ?>

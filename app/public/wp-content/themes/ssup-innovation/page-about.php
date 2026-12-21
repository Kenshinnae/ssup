<?php
/**
 * Template Name: About SSUP R&I
 */
defined('ABSPATH') || exit;
get_header(); ?>
<main id="main-content" class="ss-home ss-catalog ss-about">
<?php while (have_posts()) :
    the_post();
    if (post_password_required()) {
        the_content();
        continue;
    }
    $sections = ssup_catalog_field('ssup_about_sections');
    $parts = [
        'about_hero'     => ['ss-hero', 'home/hero'],
        'about_vision'   => ['about-vision', 'about/vision'],
        'about_film'     => ['about-film', 'about/film'],
        'about_team'     => ['about-team', 'about/team'],
        'about_history'  => ['about-history', 'about/history'],
        'about_partners' => ['ss-partners', 'home/partners'],
    ];
    $needs_title = in_array('about_hero', array_column($sections, 'acf_fc_layout'), true);
    if (!$needs_title) { the_title('<h1 class="ss-wrap ss-section ss-title">', '</h1>'); }
    if (!$sections) { the_content(); }
    foreach ($sections as $section) :
        if (ssup_standard_section($section)) { continue; }
        $layout = $section['acf_fc_layout'] ?? '';
        if ($layout === 'about_awards') {
            get_template_part('template-parts/catalog/awards', null, $section);
            continue;
        }
        if (!isset($parts[$layout])) { continue; }
        [$class, $part] = $parts[$layout];
        if ($layout === 'about_hero') {
            if (!empty($section['mobile'])) { $class .= ' has-mobile-cover'; }
            $section['first_hero'] = $needs_title;
            $needs_title = false;
            if (empty($section['heading'])) { $section['heading'] = get_the_title(); }
        }
        ob_start();
        get_template_part('template-parts/' . $part, null, $section);
        $markup = trim(ob_get_clean());
        if ($markup === '') { continue; } ?>
        <section class="ss-section <?php echo esc_attr($class); ?>" data-section="<?php echo esc_attr($layout); ?>">
            <?php echo $markup; ?>
        </section>
    <?php endforeach;
endwhile;
ssup_catalog_contact(); ?>
</main>
<?php get_footer(); ?>

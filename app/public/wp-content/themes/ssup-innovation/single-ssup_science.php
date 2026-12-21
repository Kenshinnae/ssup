<?php
/** Shared Technology and Platform profile. Each entry owns its sections and associations. */
defined('ABSPATH') || exit;
get_header(); ?>
<main id="main-content" class="ss-home ss-catalog tech-detail">
<?php while (have_posts()) :
    the_post();
    if (post_password_required()) {
        the_content();
        continue;
    }
    $id = get_the_ID();
    $intro = ssup_catalog_field('ssup_platform_intro', $id);
    $cover = absint($intro['cover'] ?? 0) ?: get_post_thumbnail_id($id);
    $label = get_post_meta($id, 'ssup_science_type', true);
    if ($label === 'Platforms') { $label = __('Platform', 'ssup-innovation'); }
    $title = ($intro['heading'] ?? '') ?: get_the_title();
    $subtitle = ($intro['description'] ?? '') ?: get_post_meta($id, 'ssup_science_description', true);
    ssup_sales_button(($intro['sales'] ?? null) ?: ssup_setting('cta_link'), 'catalog-sales ss-teal'); ?>
    <section class="tech-intro" data-section="tech_intro">
        <?php if ($cover) : ?>
            <div class="tech-cover"><?php echo wp_get_attachment_image($cover, 'full', false, [
                'loading'=>'eager', 'fetchpriority'=>'high', 'sizes'=>'(max-width: 960px) 100vw, 80vw',
            ]); ?></div>
        <?php endif; ?>
        <div class="tech-intro-copy">
            <?php if ($label) : ?><span><?php echo esc_html($label); ?></span><?php endif; ?>
            <h1 class="ss-title"><?php echo nl2br(esc_html($title)); ?></h1>
            <?php if ($subtitle) : ?><p><?php echo nl2br(esc_html($subtitle)); ?></p><?php endif; ?>
        </div>
    </section>
    <?php foreach (function_exists('ssup_detail_sections') ? ssup_detail_sections($id) : [] as $section) :
        switch ($section['acf_fc_layout'] ?? '') {
            case 'tech_overview': ?>
                <section class="ss-section tech-overview" data-section="tech_overview">
                    <?php get_template_part('template-parts/home/research', null, $section); ?>
                </section>
                <?php break;
            case 'tech_strengths':
                get_template_part('template-parts/technology/strengths', null, $section);
                break;
            case 'tech_powered':
                $section['items'] = ($section['items'] ?? []) ?: ssup_catalog_field('ssup_science_ingredients', $id);
                if ($section['items']) { get_template_part('template-parts/catalog/cards', null, $section); }
                break;
        }
    endforeach;
endwhile;
ssup_catalog_contact(); ?>
</main>
<?php get_footer(); ?>

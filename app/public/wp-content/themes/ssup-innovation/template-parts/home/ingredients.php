<?php defined('ABSPATH') || exit;
$items = $args['posts'] ?? ssup_home_items('ssup_ingredient', $args['items'] ?? [], 8);
if (!$items) { return; }
$functions = [];
if (!empty($args['functions'])) {
    foreach ($args['functions'] as $row) {
        $term = get_term((int) $row['term'], 'ssup_function');
        if ($term && !is_wp_error($term) && ssup_term_ready($term)) {
            $functions[$term->slug] = $row['label'] ?: $term->name;
        }
    }
} elseif (!empty($args['popular']) && taxonomy_exists('ssup_function')) {
    $counts = ssup_facet_counts([])['ssup_function'] ?? [];
    foreach (ssup_sorted_terms('ssup_function') as $term) {
        if (!empty($counts[$term->term_id]) && ssup_term_ready($term)) { $functions[$term->slug] = $term->name; }
        if (count($functions) === 7) { break; }
    }
}
?>
<div class="ss-wrap">
    <div class="ss-heading"><?php ssup_intro($args); ?></div>
    <?php if ($functions && !empty($args['popular'])) : ?>
        <div class="ss-functions">
            <strong><?php echo esc_html($args['popular']); ?></strong>
            <div class="ss-chips">
            <?php foreach ($functions as $slug=>$label) : ?>
                <a href="<?php echo esc_url(ssup_finder_url(['ssup_function'=>[$slug]])); ?>"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
    <div class="swiper ss-carousel" data-slider="ingredients" aria-label="<?php echo esc_attr($args['heading']); ?>">
        <div class="swiper-wrapper">
            <?php foreach ($items as $item) : ?>
                <div class="swiper-slide"><?php get_template_part('template-parts/ingredient-card', null, [
                    'ingredient_id'=>$item->ID, 'details'=>$args['details'] ?? '', 'sample'=>$args['sample'] ?? ''
                ]); ?></div>
            <?php endforeach; ?>
        </div>
        <?php ssup_carousel_controls(count($items)); ?>
    </div>
    <div class="ss-actions"><?php ssup_button($args['link'] ?? null, 'ss-text'); ssup_button($args['brochure'] ?? null, 'ss-outline', '↓'); ?></div>
</div>

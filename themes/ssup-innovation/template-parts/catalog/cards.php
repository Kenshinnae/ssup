<?php defined('ABSPATH') || exit;
if (!function_exists('ssup_home_items')) { return; }
$related = is_singular('ssup_ingredient');
$selected = $args['items'] ?? [];
$items = ssup_home_items('ssup_ingredient', $selected, $related ? 5 : 4);
if ($related) {
    $items = array_values(array_filter($items, static function ($item) { return $item->ID !== get_queried_object_id(); }));
    if (!$selected) { $items = array_slice($items, 0, 4); }
}
if (!$items) { return; }
$args['posts'] = $items; ?>
<section class="ss-section ss-ingredients catalog-cards<?php echo $related ? ' catalog-related' : ''; ?>" data-section="<?php echo esc_attr($args['acf_fc_layout']); ?>">
    <?php get_template_part('template-parts/home/ingredients', null, $args); ?>
</section>

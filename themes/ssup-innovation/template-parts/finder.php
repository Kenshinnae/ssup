<?php
defined('ABSPATH') || exit;
$formula = !empty($args['formula']);
$title = $formula ? (ssup_page_value('formula_finder') ?: 'Formulation Finder') : 'Ingredient Finder';
$filters = $args['filters'];
$counts = $args['counts'];
$query = $args['query'];
$page = $args['page'];
$total = (int) $query->found_posts;
$descending = !empty($args['descending']);
$results_url = static function ($selection = [], $number = 1) use ($descending) {
    return ssup_finder_url($selection, $number, $descending);
};
$labels = ssup_finder_taxonomies();
$keys = ssup_finder_keys();
$all_terms = [];
foreach ($labels as $taxonomy => $label) { $all_terms[$taxonomy] = ssup_sorted_terms($taxonomy); }
?>
<div class="finder-layout" id="ingredient-finder" data-canonical-url="<?php echo esc_url($results_url($filters, $page)); ?>" data-result-count="<?php echo esc_attr($total); ?>" aria-busy="false">
    <button type="button" id="finder-toggle" class="ss-button ss-outline" aria-expanded="false" aria-controls="finder-filters" aria-haspopup="dialog">Filter<?php if ($filters) { echo ' (' . array_sum(array_map('count', $filters)) . ')'; } ?></button>
    <aside id="finder-filters" class="finder-sidebar" aria-labelledby="finder-title">
        <div class="finder-heading"><h2 id="finder-title"><?php echo esc_html($title); ?></h2><button type="button" class="filter-close" aria-label="Close filters">×</button><a class="reset-link" data-finder-link href="<?php echo esc_url(ssup_finder_url()); ?>">Reset</a></div>
        <form id="finder-form" action="<?php echo esc_url(ssup_finder_url()); ?>" method="get">
            <?php if ($formula && is_preview()) : ?>
                <input type="hidden" name="page_id" value="<?php echo absint(get_queried_object_id()); ?>">
                <input type="hidden" name="preview" value="true">
            <?php elseif (!get_option('permalink_structure')) : ?>
                <?php if ($formula) : ?><input type="hidden" name="page_id" value="<?php echo absint(get_queried_object_id()); ?>">
                <?php else : ?><input type="hidden" name="post_type" value="ssup_ingredient"><?php endif; ?>
            <?php endif; ?>
            <?php foreach (ssup_listing_groups() as $group_index => $group) :
                if (!$group['taxonomies']) { continue; }
                $pending = false;
                foreach ($group['taxonomies'] as $taxonomy) {
                    foreach ($all_terms[$taxonomy] as $term) { if (!ssup_term_ready($term)) { $pending = true; } }
                }
                ?>
                <details class="filter-group" id="filter-group-<?php echo esc_attr($group['id']); ?>" open>
                    <summary><span><span class="filter-group-title"><?php echo esc_html($group['label']); ?></span><?php if ($pending) : ?><span class="filter-note">data pending</span><?php endif; ?></span><span class="chevron" aria-hidden="true"></span></summary>
                    <div class="filter-options">
                    <?php foreach ($group['taxonomies'] as $taxonomy) : ?>
                        <fieldset class="filter-taxonomy" id="<?php echo esc_attr($taxonomy); ?>" data-filter-key="<?php echo esc_attr($keys[$taxonomy]); ?>">
                            <legend class="<?php echo count($group['taxonomies']) > 1 ? 'taxonomy-subtitle' : 'screen-reader-text'; ?>"><?php echo esc_html($labels[$taxonomy]); ?></legend>
                            <?php foreach (ssup_term_tree($all_terms[$taxonomy]) as $term_row) :
                                $term = $term_row['term'];
                                $selected = in_array($term->slug, $filters[$taxonomy] ?? [], true);
                                $ready = ssup_term_ready($term);
                                $count = $counts[$taxonomy][$term->term_id] ?? 0;
                                $disabled = !$ready || (!$count && !$selected);
                                ?>
                                <label class="filter-option <?php echo $disabled ? 'is-disabled' : ''; ?>" style="--filter-depth:<?php echo esc_attr(min(4, $term_row['depth'])); ?>" for="filter-<?php echo esc_attr($term->term_id); ?>">
                                    <input type="checkbox" id="filter-<?php echo esc_attr($term->term_id); ?>" data-label="<?php echo esc_attr($term->name); ?>" name="filters[<?php echo esc_attr($taxonomy); ?>][]" value="<?php echo esc_attr(rawurldecode($term->slug)); ?>" <?php checked($selected); ?> <?php disabled($disabled); ?>>
                                    <span><?php echo esc_html($term->name); ?><?php if ($ready) : ?> <span class="facet-count">(<?php echo esc_html($count); ?>)</span><?php else : ?><span class="screen-reader-text"> — data pending</span><?php endif; ?></span>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                    <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
            <button type="submit" class="button apply-filters">Apply filters <span aria-hidden="true">→</span></button>
        </form>
        <div class="filter-actions">
            <button type="button" class="filter-clear">Clear all</button>
            <button class="filter-apply" type="submit" form="finder-form">Finder <output aria-live="polite"><?php echo esc_html($total); ?></output></button>
        </div>
    </aside>
    <section class="finder-results" aria-labelledby="results-heading">
        <div class="results-heading">
            <h2 id="results-heading" tabindex="-1">Showing <?php echo esc_html($total); ?> <?php echo $total === 1 ? 'Product' : 'Products'; ?></h2>
            <label class="sort-label">Sort by :
                <select id="finder-order" name="ingredient_order" form="finder-form">
                    <option value="asc">Product Name (A-Z)</option>
                    <option value="desc" <?php selected($descending); ?>>Product Name (Z-A)</option>
                </select>
            </label>
            <noscript><button class="button" type="submit" form="finder-form">Sort</button></noscript>
        </div>
        <div class="active-filters" aria-label="Active Filters"><span class="active-label">Active Filters</span>
            <?php if (!$filters) : ?><span class="no-filters"><?php echo $formula ? 'All formulations' : 'All ingredients'; ?></span><?php endif; ?>
            <?php foreach ($filters as $taxonomy => $slugs) : foreach ($all_terms[$taxonomy] as $term) :
                if (!in_array($term->slug, $slugs, true)) { continue; }
                $remaining = $filters;
                $remaining[$taxonomy] = array_values(array_diff($slugs, [$term->slug]));
                if (!$remaining[$taxonomy]) { unset($remaining[$taxonomy]); }
                ?>
                <a class="active-chip" data-finder-link href="<?php echo esc_url($results_url($remaining)); ?>" aria-label="<?php echo esc_attr('Remove ' . $term->name . ' filter'); ?>"><?php echo esc_html($term->name); ?><span aria-hidden="true">×</span></a>
            <?php endforeach; endforeach; ?>
            <?php if ($filters) : ?><a class="clear-all" data-finder-link href="<?php echo esc_url(ssup_finder_url()); ?>">Clear all</a><?php endif; ?>
        </div>
        <div class="finder-items">
        <?php if ($query->have_posts()) : ?>
            <div class="ingredient-grid ss-ingredients<?php if ($formula) { echo ' formula-list'; } ?>">
            <?php while ($query->have_posts()) : $query->the_post(); get_template_part($formula ? 'template-parts/formula-card' : 'template-parts/ingredient-card', null, ['sample'=>ssup_setting('sample')['title'] ?? '']); endwhile; wp_reset_postdata(); ?>
            </div>
        <?php else : ?>
            <div class="empty-state"><span class="empty-symbol" aria-hidden="true">⌕</span><h3>No <?php echo $formula ? 'formulations' : 'ingredients'; ?> found</h3><p>Try removing a filter to discover more possibilities.</p><a class="button" data-finder-link href="<?php echo esc_url(ssup_finder_url()); ?>">Clear filters <span aria-hidden="true">→</span></a></div>
        <?php endif; ?>
        </div>
        <?php if ($query->max_num_pages > 1) : ?>
            <nav class="pagination" aria-label="Result pages">
                <?php if ($page > 1) : ?><a data-finder-link href="<?php echo esc_url($results_url($filters, $page - 1)); ?>" aria-label="Previous page">←</a><?php endif; ?>
                <?php for ($number = 1; $number <= $query->max_num_pages; $number++) :
                    if ($number !== 1 && $number !== (int) $query->max_num_pages && abs($number - $page) > 2) {
                        if ($number === $page - 3 || $number === $page + 3) { echo '<span class="pagination-gap">…</span>'; }
                        continue;
                    }
                    ?>
                    <a data-finder-link href="<?php echo esc_url($results_url($filters, $number)); ?>" <?php if ($number === $page) { echo 'aria-current="page"'; } ?> aria-label="<?php echo esc_attr('Page ' . $number); ?>"><?php echo esc_html($number); ?></a>
                <?php endfor; ?>
                <?php if ($page < $query->max_num_pages) : ?><a data-finder-link href="<?php echo esc_url($results_url($filters, $page + 1)); ?>" aria-label="Next page">→</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
</div>

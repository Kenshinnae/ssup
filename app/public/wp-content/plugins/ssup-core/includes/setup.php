<?php
defined('ABSPATH') || exit;

function ssup_seed_catalog() {
    return [
        'ssup_function' => ['Brightening', 'Whitening', 'Moisturizing', 'Barrier', 'Soothing', 'Anti-aging', 'Longevity', 'Skin regeneration', 'Antioxidant', 'Acne & oil control', 'Sun protection', 'Microbiome care', 'Encapsulation'],
        'ssup_technology' => ['Double-BioFermentation™', 'PhytoSync Technology™', 'GreenPhyto-Extraction Technology™', 'Controlled Biofermentation', 'MultiSphere Encapsulation'],
        'ssup_platform' => ['Material Science', 'Formulation Technology', 'Sun Care Technology', 'Second Skin Technology', 'Green Technology', 'White Technology'],
        'ssup_origin' => ['Thai botanical', 'Upcycled Materials', 'Microbial fermentation'],
        'ssup_recognition' => ['COSMOS', 'Vegan', 'Halal', 'China-compliant', 'B-Corp', 'INTARG® 2026', 'BSB Innovation Award® 2026', 'Taiwan Innotech Expo 2026'],
        'ssup_application' => ['Skin care', 'Hair care', 'Sun care', 'Body care', 'Colour cosmetics'],
        'ssup_physical_form' => ['Liquid', 'Powder', 'Gel / paste'],
    ];
}

function ssup_seed_terms() {
    $map = get_option('ssup_seeded_terms', []);
    foreach (ssup_seed_catalog() as $taxonomy => $names) {
        if (!isset(ssup_taxonomies()[$taxonomy]) || !taxonomy_exists($taxonomy)) { continue; }
        foreach ($names as $index => $name) {
            $slug = sanitize_title(str_replace(['™', '®'], '', $name));
            $key = $taxonomy . ':' . $slug;
            if (!empty($map[$key]) && term_exists((int) $map[$key], $taxonomy)) { continue; }
            $existing = term_exists($slug, $taxonomy);
            $result = $existing ?: wp_insert_term($name, $taxonomy, ['slug' => $slug]);
            if (is_wp_error($result)) { continue; }
            $id = (int) $result['term_id'];
            $map[$key] = $id;
            if (!$existing) {
                $pending = in_array($taxonomy, ['ssup_origin', 'ssup_application', 'ssup_physical_form'], true) || ($taxonomy === 'ssup_recognition' && $index < 5);
                update_term_meta($id, 'ssup_filter_status', $pending ? 'pending' : 'ready');
                update_term_meta($id, '_ssup_filter_status', 'field_ssup_filter_status');
                update_term_meta($id, 'ssup_filter_order', ($index + 1) * 10);
                update_term_meta($id, '_ssup_filter_order', 'field_ssup_filter_order');
            }
        }
    }
    update_option('ssup_seeded_terms', $map, false);
}

function ssup_seed_demo() {
    $catalog = [];
    foreach (ssup_taxonomies() as $taxonomy => $label) {
        $catalog[$taxonomy] = array_values(array_filter(ssup_sorted_terms($taxonomy), 'ssup_term_ready'));
    }
    for ($i = 1; $i <= 12; $i++) {
        $existing = get_posts(['post_type' => 'ssup_ingredient', 'post_status' => ['publish', 'draft', 'pending', 'private', 'future', 'trash'], 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_ssup_demo_key', 'meta_value' => (string) $i]);
        if ($existing) { continue; }
        $id = wp_insert_post([
            'post_type' => 'ssup_ingredient', 'post_status' => 'publish',
            'post_title' => sprintf('Demo Ingredient %02d', $i),
            'post_content' => '<!-- wp:paragraph --><p>This is synthetic demo content for testing the SSUP Ingredient Finder locally. The assigned functions, technologies and awards do not describe a real product or a verified claim.</p><!-- /wp:paragraph -->',
            'meta_input' => [
                '_ssup_demo' => '1', '_ssup_demo_key' => (string) $i,
                'ssup_short_description' => 'Local test data for exploring ingredient functions and technology platforms.',
                '_ssup_short_description' => 'field_ssup_short_description',
                'ssup_featured' => $i === 1 ? '1' : '0', '_ssup_featured' => 'field_ssup_featured',
            ],
        ], true);
        if (is_wp_error($id)) { continue; }
        foreach (['ssup_function', 'ssup_technology', 'ssup_platform'] as $taxonomy) {
            $terms = $catalog[$taxonomy] ?? [];
            if (!$terms) { continue; }
            $assigned = [(int) $terms[($i - 1) % count($terms)]->term_id];
            if ($taxonomy === 'ssup_function') { $assigned[] = (int) $terms[($i + 1) % count($terms)]->term_id; }
            wp_set_object_terms($id, array_unique($assigned), $taxonomy);
        }
        if ($i <= 3 && !empty($catalog['ssup_recognition'])) {
            wp_set_object_terms($id, [(int) $catalog['ssup_recognition'][($i - 1) % count($catalog['ssup_recognition'])]->term_id], 'ssup_recognition');
        }
    }
}

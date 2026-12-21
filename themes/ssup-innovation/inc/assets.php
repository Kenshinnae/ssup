<?php
/** Load the Vite production manifest from the installed theme. No dev server at runtime. */
defined('ABSPATH') || exit;

function ssup_asset_manifest() {
    static $manifest;
    if (!isset($manifest)) {
        $path = get_theme_file_path('dist/manifest.json');
        $manifest = is_readable($path) ? json_decode(file_get_contents($path), true) : [];
        if (!is_array($manifest)) { $manifest = []; }
    }
    return $manifest;
}

add_action('admin_notices', static function () {
    if (current_user_can('switch_themes') && !isset(ssup_asset_manifest()['src/site.js'])) {
        echo '<div class="notice notice-error"><p>SSUP Innovation — ' .
            esc_html__('Theme assets are missing. Install the complete theme ZIP with its dist folder.', 'ssup-innovation') .
            '</p></div>';
    }
});

add_action('wp_enqueue_scripts', static function () {
    $manifest = ssup_asset_manifest();
    $finder = is_post_type_archive('ssup_ingredient') || is_page_template('page-formulations.php');
    $inner = is_page_template(['page-formulations.php','page-contact.php','page-news.php','page-sustainability.php']) || is_singular('post');
    $builder = is_page_template('template-sections.php') || (is_page() && get_post_meta(get_queried_object_id(), 'ssup_extra_sections', true));
    $catalog = is_page_template('page-our-ingredients.php') || is_page('our-ingredients') || is_singular('ssup_ingredient');
    $technology = is_page_template('page-technology.php') || is_page('technology') || is_singular('ssup_science');
    $about = is_page_template('page-about.php') || is_page('about');
    $catalog = $catalog || $technology || $about || is_page_template('page-sustainability.php');
    $entries = ['src/site.js'];
    if (is_front_page() || $catalog || $inner || $builder) { $entries[] = 'src/showcase.js'; }
    if (is_front_page() || $catalog || $finder || $inner || $builder) { $entries[] = 'src/cards.js'; }
    if ($catalog || $finder) { $entries[] = 'src/catalog.css'; }
    if ($technology) { $entries[] = 'src/technology.css'; }
    if ($about) { $entries[] = 'src/about.css'; }
    if ($finder) { $entries[] = 'src/finder.jsx'; }

    if ($inner || is_singular('ssup_ingredient')) { $entries[] = 'src/pages.js'; }
    if (is_page_template('page-news.php')) { $entries[] = 'src/news.jsx'; }

    // Respect cascade order: design system, Swiper, cards, catalog overrides.
    $previous = [];
    foreach ($entries as $source) {
        $entry = $manifest[$source] ?? null;
        if (empty($entry['file'])) { continue; }
        $handle = 'ssup-' . pathinfo($source, PATHINFO_FILENAME);
        $style_only = substr($entry['file'], -4) === '.css';
        $styles = $style_only ? [$entry['file']] : ($entry['css'] ?? []);
        foreach ($styles as $index => $file) {
            $style = $handle . ($index ? '-' . $index : '');
            wp_enqueue_style($style, get_theme_file_uri('dist/' . $file), $previous, null);
            $previous = [$style];
        }
        if (!$style_only) {
            $deps = in_array($source, ['src/finder.jsx', 'src/news.jsx'], true) ? ['wp-element'] : [];
            wp_enqueue_script($handle, get_theme_file_uri('dist/' . $entry['file']), $deps, null, true);
        }
    }
});

// ES modules stay scoped. Use the classic script queue so wp-element loads first on WP 6.2+.
add_filter('wp_script_attributes', static function ($attributes) {
    if (in_array($attributes['id'] ?? '', ['ssup-site-js','ssup-showcase-js','ssup-cards-js','ssup-finder-js','ssup-pages-js','ssup-news-js'], true)) {
        $attributes['type'] = 'module';
    }
    return $attributes;
});

add_filter('wp_preload_resources', static function ($resources) {
    foreach (['google-sans-latin-wght-normal.woff2','montserrat.woff2'] as $file) {
        $resources[] = ['href'=>get_theme_file_uri('assets/fonts/'.$file), 'as'=>'font', 'type'=>'font/woff2', 'crossorigin'=>'anonymous'];
    }
    return $resources;
});

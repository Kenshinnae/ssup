<?php
defined('ABSPATH') || exit;
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('responsive-embeds');
    add_theme_support('editor-styles');
    add_editor_style('assets/editor.css');
    add_image_size('ssup-card', 800, 800, true);
});
add_action('after_switch_theme', function () { flush_rewrite_rules(false); });

function ssup_theme_archive_url() {
    return post_type_exists('ssup_ingredient') ? get_post_type_archive_link('ssup_ingredient') : home_url('/');
}

function ssup_theme_image($post_id, $size = 'ssup-card') {
    if (has_post_thumbnail($post_id)) {
        echo get_the_post_thumbnail($post_id, $size, ['class' => 'ingredient-image', 'loading' => 'lazy']);
    } else {
        echo '<img class="ingredient-image placeholder-image" src="' . esc_url(get_theme_file_uri('assets/ingredient-placeholder.svg')) . '" alt="" width="800" height="800" loading="lazy">';
    }
}

require_once get_theme_file_path('inc/home.php');
require_once get_theme_file_path('inc/navigation.php');
require_once get_theme_file_path('inc/catalog.php');
require_once get_theme_file_path('inc/sections.php');

add_filter('nav_menu_link_attributes', static function ($attrs) {
    if (($attrs['href'] ?? '') === '#') {
        unset($attrs['href']);
        $attrs['aria-disabled'] = 'true';
    }
    if (isset($attrs['href']) && strpos($attrs['href'], '#') !== false) { unset($attrs['aria-current']); }
    return $attrs;
});
add_action('after_setup_theme', static function () {
    register_nav_menus(['main' => 'Main navigation', 'footer' => 'Footer navigation', 'legal' => 'Legal links']);
});

add_action('acf/input/admin_enqueue_scripts', static function () {
    $screen = get_current_screen();
    if (!$screen) { return; }
    $settings = $screen->id === 'toplevel_page_ssup-settings';
    if (!$settings && ($screen->base !== 'post' || !in_array($screen->post_type, ['page','ssup_ingredient','ssup_science'], true))) { return; }
    foreach (['css', 'js'] as $extension) {
        $asset = "assets/section-editor.$extension";
        $version = filemtime(get_theme_file_path($asset));
        if ($extension === 'css') {
            wp_enqueue_style('ssup-editor', get_theme_file_uri($asset), [], $version);
        } else {
            wp_enqueue_script('ssup-editor', get_theme_file_uri($asset), ['acf-input'], $version, true);
        }
    }
    $images = glob(get_theme_file_path('assets/examples/*.webp')) ?: [];
    wp_add_inline_script('ssup-editor', 'window.ssupSectionExamples = ' . wp_json_encode([
        'base' => trailingslashit(get_theme_file_uri('assets/examples')),
        'names' => array_map(static function ($file) { return basename($file, '.webp'); }, $images),
    ]) . ';', 'before');
});

require_once get_theme_file_path('inc/assets.php');

add_action('pre_get_posts', static function ($query) {
    if (is_admin() || !$query->is_main_query() || !$query->is_search()) { return; }
    $query->set('post_type', ['post','page','ssup_ingredient','ssup_science']);
    $query->set('has_password', false);
    $query->set('post_status', 'publish');
});

// Match the public detail metadata while allowing SEO plugins to own it when installed.
add_action('wp_head', static function () {
    if (!is_singular(['ssup_ingredient','ssup_science']) || post_password_required() || defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION')) { return; }
    $id = get_queried_object_id();
    $science = is_singular('ssup_science');
    $description = get_post_meta($id, $science ? 'ssup_science_description' : 'ssup_short_description', true);
    $profile = ssup_catalog_field($science ? 'ssup_platform_intro' : 'ssup_profile', $id);
    $image = ($profile['cover'] ?? 0) ?: get_post_thumbnail_id($id);
    if ($description) {
        echo '<meta name="description" content="' . esc_attr($description) . '">' . PHP_EOL;
        echo '<meta property="og:description" content="' . esc_attr($description) . '">' . PHP_EOL;
    }
    echo '<meta property="og:title" content="' . esc_attr(get_the_title($id)) . '">' . PHP_EOL;
    if ($image) { echo '<meta property="og:image" content="' . esc_url(wp_get_attachment_image_url($image, 'full')) . '">' . PHP_EOL; }
}, 5);

require_once get_theme_file_path('inc/pages.php');

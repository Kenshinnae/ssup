<?php
/**
 * Plugin Name: SSUP Core
 * Description: Content types, ACF field definitions and faceted search for SSUP Innovation.
 * Version: 1.10.0
 * Author: Yoh Dev
 * Author URI: https://yoh-dev.space/
 * Text Domain: ssup-core
 * Requires PHP: 7.4
 */
defined('ABSPATH') || exit;
define('SSUP_CORE_DIR', plugin_dir_path(__FILE__));
require_once SSUP_CORE_DIR . 'includes/categories.php';
require_once SSUP_CORE_DIR . 'includes/category-terms.php';
require_once SSUP_CORE_DIR . 'includes/category-editor.php';
require_once SSUP_CORE_DIR . 'includes/content.php';
require_once SSUP_CORE_DIR . 'includes/fields.php';
require_once SSUP_CORE_DIR . 'includes/detail-sections.php';
require_once SSUP_CORE_DIR . 'includes/page-sections.php';
require_once SSUP_CORE_DIR . 'includes/settings.php';
require_once SSUP_CORE_DIR . 'includes/home.php';
require_once SSUP_CORE_DIR . 'includes/awards.php';
require_once SSUP_CORE_DIR . 'includes/ingredient-editor.php';
require_once SSUP_CORE_DIR . 'includes/pages.php';
require_once SSUP_CORE_DIR . 'includes/enquiries.php';
require_once SSUP_CORE_DIR . 'includes/finder.php';
require_once SSUP_CORE_DIR . 'includes/setup.php';

add_action('init', 'ssup_register_content');
register_activation_hook(__FILE__, function () {
    ssup_register_content();
    ssup_register_editorial_types();
    ssup_seed_terms();
    flush_rewrite_rules(false);
});
register_deactivation_hook(__FILE__, function () { flush_rewrite_rules(false); });

add_action('admin_notices', function () {
    if (!function_exists('acf')) {
        echo '<div class="notice notice-warning"><p>' . esc_html__('Activate Advanced Custom Fields to edit Ingredient and filter fields. Page layouts, Technology profiles and Theme Settings require ACF Pro. Your content and taxonomies are preserved.', 'ssup-core') . '</p></div>';
    } elseif (!function_exists('acf_add_options_page') && current_user_can('activate_plugins')) {
        echo '<div class="notice notice-warning"><p>' . esc_html__('Activate ACF Pro to edit page layouts, Technology profiles and Theme Settings.', 'ssup-core') . '</p></div>';
    }
});

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('ssup seed', function ($args, $assoc) {
        ssup_seed_terms();
        ssup_sync_initial_fields();
        if (isset($assoc['demo'])) {
            if (wp_get_environment_type() !== 'local') {
                WP_CLI::error('Demo content can only be seeded in a local environment.');
            }
            ssup_seed_demo();
        }
        WP_CLI::success('SSUP terms and field groups are ready.' . (isset($assoc['demo']) ? ' Local demo content is ready.' : ''));
    });
    WP_CLI::add_command('ssup remove-demo', function () {
        $ids = get_posts(['post_type' => 'ssup_ingredient', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_ssup_demo', 'meta_value' => '1']);
        foreach ($ids as $id) { wp_trash_post($id); }
        WP_CLI::success(count($ids) . ' marked demo ingredients moved to Trash.');
    });
}

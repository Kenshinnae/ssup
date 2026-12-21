<?php
/** Add the Feedback submenus to the original local starter menu without replacing main links. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || wp_parse_url(home_url(), PHP_URL_HOST) !== 'ssup.local') {
    throw new RuntimeException('Local SSUP installer only.');
}
if (get_option('ssup_mega_installed')) {
    WP_CLI::success('Mega menu already installed. No changes made.');
    return;
}
$menu = wp_get_nav_menu_object(get_nav_menu_locations()['main'] ?? 0);
if (!$menu || $menu->name !== 'SSUP Feedback Main' || !function_exists('acf_import_field_group')) {
    WP_CLI::error('Requires the Feedback main menu and ACF.');
}
$parents = [];
$installed = [];
foreach (wp_get_nav_menu_items($menu) as $item) {
    if (!$item->menu_item_parent) {
        $parents[$item->title] = $item->ID;
    } elseif ($key = get_post_meta($item->ID, '_ssup_menu_key', true)) {
        $installed[$key] = true;
    } else {
        WP_CLI::error('This menu already has custom children. No changes made.');
    }
}
$plan = [
    'Our Ingredients' => [
        'ingredients' => ['SSUP R&I active ingredients', home_url('/#ingredients')],
        'pdrn' => 'ssup_ingredient', 'fair' => 'ssup_ingredient', 'hydra' => 'ssup_ingredient', 'orchid' => 'ssup_ingredient',
        'all' => ['View All Ingredients', ssup_theme_archive_url()],
    ],
    'Technology' => [
        'technology' => ['Science & Technology', home_url('/#science')],
        'fermentation' => 'ssup_science', 'skin' => 'ssup_science',
    ],
    'News & Insight' => [
        'news' => ['News & Insight', home_url('/#updates')],
        'events' => ['Events', home_url('/#events')],
    ],
];
if (array_diff_key($plan, $parents)) { WP_CLI::error('Starter menu headings have changed.'); }
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
if (!acf_get_field_group_post('group_ssup_menu')) {
    acf_import_field_group(json_decode(file_get_contents(SSUP_CORE_DIR . 'acf-json/group_ssup_menu.json'), true));
}
$find = static function ($type, $key) {
    return get_posts(['post_type'=>$type, 'post_status'=>$type === 'attachment' ? 'inherit' : 'publish',
        'meta_key'=>'_ssup_home_key', 'meta_value'=>$key, 'fields'=>'ids', 'numberposts'=>1])[0] ?? 0;
};
foreach ($plan as $name => $children) {
    foreach ($children as $key => $child) {
        if (isset($installed[$key])) { continue; }
        $args = ['menu-item-status'=>'publish', 'menu-item-parent-id'=>$parents[$name]];
        $image = 0;
        if (is_string($child)) {
            $id = $find($child, $key);
            if (!$id) { WP_CLI::error('Missing published sample ' . $key); }
            $args += ['menu-item-type'=>'post_type', 'menu-item-object'=>$child, 'menu-item-object-id'=>$id];
        } else {
            $args += ['menu-item-type'=>'custom', 'menu-item-title'=>$child[0], 'menu-item-url'=>$child[1]];
            if ($key !== 'all') {
                $image = $find('attachment', 'menu-'.$key);
                if (!$image) {
                    $name_on_disk = "menu-$key.webp";
                    $file = dirname(ABSPATH, 2) . '/scripts/home-media/menu/' . $name_on_disk;
                    $tmp = wp_tempnam($file);
                    if (!copy($file, $tmp)) { WP_CLI::error('Missing ' . $file); }
                    $image = media_handle_sideload(['name'=>'ssup-'.$name_on_disk, 'tmp_name'=>$tmp], 0);
                    if (is_wp_error($image)) { WP_CLI::error($image->get_error_message()); }
                    update_post_meta($image, '_ssup_home_key', 'menu-'.$key);
                }
            }
        }
        $item_id = wp_update_nav_menu_item($menu->term_id, 0, $args);
        if (is_wp_error($item_id)) { WP_CLI::error($item_id->get_error_message()); }
        if ($image) { update_field('field_ssup_menu_image', $image, $item_id); }
        update_post_meta($item_id, '_ssup_menu_key', $key);
    }
}
update_option('ssup_mega_installed', 1, false);
WP_CLI::success('Feedback submenus installed.');

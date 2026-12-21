<?php
/** Import the Feedback About sample on ssup.local only, preserving editor changes on rerun. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || wp_parse_url(home_url(), PHP_URL_HOST) !== 'ssup.local') {
    throw new RuntimeException('Local SSUP installer only.');
}
if (get_option('ssup_about_installed')) { WP_CLI::success('About already installed. No changes.'); return; }
if (!function_exists('acf_add_options_page') || !defined('SSUP_CORE_DIR')) { WP_CLI::error('Activate ACF Pro and SSUP Core first.'); }
$page = get_page_by_path('about');
if ($page && get_page_template_slug($page) !== 'page-about.php') { WP_CLI::error('The About URL is in use.'); }
$dir = dirname(ABSPATH, 2) . '/scripts';
$rows = json_decode(file_get_contents("$dir/about-content.json"), true, 512, JSON_THROW_ON_ERROR);
$home = array_column(get_field('ssup_sections', get_option('page_on_front')) ?: [], null, 'acf_fc_layout');
$catalog = get_page_by_path('our-ingredients');
$blocks = $catalog ? array_column(get_field('ssup_catalog_sections', $catalog->ID) ?: [], null, 'acf_fc_layout') : [];
$awards = $blocks['catalog_awards'] ?? [];
if (empty($home['partners']['logos']) || empty($awards['image'])) { WP_CLI::error('Install the home and catalog samples first.'); }
$check = static function ($result) {
    if (is_wp_error($result)) { WP_CLI::error($result->get_error_message()); }
    return $result;
};
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
if (!acf_get_field_group_post('group_ssup_about')) {
    acf_import_field_group(json_decode(file_get_contents(SSUP_CORE_DIR.'acf-json/group_ssup_about.json'), true));
}
$media = [];
foreach (glob("$dir/about-media/*.{webp,mp4}", GLOB_BRACE) as $source) {
    $name = pathinfo($source, PATHINFO_FILENAME);
    $media[$name] = get_posts(['post_type'=>'attachment', 'post_status'=>'inherit', 'meta_key'=>'_ssup_about_media',
        'meta_value'=>$name, 'fields'=>'ids', 'numberposts'=>1])[0] ?? 0;
    if ($media[$name]) { continue; }
    $tmp = wp_tempnam($source);
    if (!copy($source, $tmp)) { WP_CLI::error("Cannot stage $name."); }
    $media[$name] = $check(media_handle_sideload(['name'=>'ssup-about-'.basename($source), 'tmp_name'=>$tmp], 0));
    update_post_meta($media[$name], '_ssup_about_media', $name);
}
array_walk_recursive($rows, static function (&$value, $key) use ($media) {
    if (!in_array($key, ['image','video','icon'], true)) { return; }
    if (empty($media[$value])) { WP_CLI::error("Missing About media $value."); }
    $value = $media[$value];
});
foreach ($rows as &$row) {
    if ($row['acf_fc_layout'] === 'about_partners') { $row['logos'] = $home['partners']['logos']; }
    if ($row['acf_fc_layout'] !== 'about_awards') { continue; }
    $row['image'] = $awards['image'];
    $row['mobile'] = $awards['mobile'];
    foreach ($row['prizes'] as &$prize) {
        $logo = get_posts(['post_type'=>'attachment', 'post_status'=>'inherit', 'meta_key'=>'_ssup_home_key',
            'meta_value'=>'catalog-'.$prize['logo'], 'fields'=>'ids', 'numberposts'=>1])[0] ?? 0;
        if (!$logo) { WP_CLI::error('Missing award logo '.$prize['logo']); }
        $prize['logo'] = $logo;
    }
    unset($prize);
}
unset($row);
$id = $page ? $page->ID : $check(wp_insert_post([
    'post_title'=>'About SSUP R&I', 'post_name'=>'about', 'post_type'=>'page',
    'post_status'=>'publish', 'page_template'=>'page-about.php',
], true));
if (!metadata_exists('post', $id, 'ssup_about_sections')) { update_field('field_ssup_about_sections', $rows, $id); }
if (!get_field('ssup_about_sections', $id)) { WP_CLI::error('About sections could not be saved.'); }

// Point only the original About placeholders at the page. Keep the menu item IDs and nesting.
foreach (get_nav_menu_locations() as $location=>$menu) {
    $labels = ['main'=>['About SSUP R&I'], 'footer'=>['SSUP R&I','Our Story']];
    if (!isset($labels[$location])) { continue; }
    foreach (wp_get_nav_menu_items($menu) ?: [] as $item) {
        if ($item->type !== 'custom' || $item->url !== home_url('/#research') || !in_array($item->title, $labels[$location], true)) { continue; }
        update_post_meta($item->ID, '_menu_item_type', 'post_type');
        update_post_meta($item->ID, '_menu_item_object', 'page');
        update_post_meta($item->ID, '_menu_item_object_id', $id);
        clean_post_cache($item->ID);
    }
}
update_option('ssup_about_installed', $id, false);
WP_CLI::success("About page $id configured.");

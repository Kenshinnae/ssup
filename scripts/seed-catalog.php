<?php
/** One-time local installer. Requires the Feedback homepage sample data. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || wp_parse_url(home_url(), PHP_URL_HOST) !== 'ssup.local') {
    throw new RuntimeException('This installer is for ssup.local only.');
}
if (get_option('ssup_catalog_installed')) { WP_CLI::success('Catalog already installed. No changes.'); return; }
if (!function_exists('acf_add_options_page') || !function_exists('ssup_finder_url')) { WP_CLI::error('Activate SSUP Core and ACF Pro.'); }
$check = static function ($result) {
    if (is_wp_error($result)) { WP_CLI::error($result->get_error_message()); }
    return $result;
};
$lookup = static function ($type, $key) {
    $ids = get_posts(['post_type'=>$type, 'post_status'=>$type === 'attachment' ? 'inherit' : 'publish',
        'meta_key'=>'_ssup_home_key', 'meta_value'=>$key, 'fields'=>'ids', 'numberposts'=>1]);
    return $ids[0] ?? 0;
};
$page = get_page_by_path('our-ingredients');
if (($page && get_page_template_slug($page) !== 'page-our-ingredients.php') || get_page_by_path('ingredient-finder')) {
    WP_CLI::error('An existing page uses a catalog URL. No existing page will be replaced.');
}
foreach (['orchid','pdrn','fair','hydra'] as $key) {
    $ids[$key] = $lookup('ssup_ingredient', $key);
    if (!$ids[$key]) { WP_CLI::error("Missing homepage content $key."); }
}
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
foreach (['catalog','profile'] as $name) {
    $key = 'group_ssup_' . $name;
    if (!acf_get_field_group_post($key)) {
        acf_import_field_group(json_decode(file_get_contents(SSUP_CORE_DIR . "acf-json/$key.json"), true));
    }
}
foreach (glob(dirname(ABSPATH,2) . '/scripts/ingredient-media/*.webp') as $source) {
    $name = pathinfo($source, PATHINFO_FILENAME);
    $media[$name] = $lookup('attachment','catalog-'.$name);
    if (!$media[$name]) {
        $temp = wp_tempnam($source);
        if (!copy($source, $temp)) { WP_CLI::error("Cannot stage $name."); }
        $media[$name] = $check(media_handle_sideload(['name'=>'ssup-catalog-'.basename($source),'tmp_name'=>$temp], 0));
        update_post_meta($media[$name], '_ssup_home_key', 'catalog-'.$name);
    }
}
if (count($media) < 16) { WP_CLI::error('Missing catalog assets.'); }
$page_id = $page ? $page->ID : $check(wp_insert_post([
    'post_title'=>'Our Ingredients', 'post_name'=>'our-ingredients', 'post_type'=>'page', 'post_status'=>'publish',
    'page_template'=>'page-our-ingredients.php',
], true));
flush_rewrite_rules(false);
$finder = ssup_finder_url();
$landing = get_permalink($page_id);
$link = static function ($title, $url) { return compact('title','url') + ['target'=>'']; };
$save = static function ($group, $field, $data, $post_id) {
    if (metadata_exists('post',$post_id,$field)) { return; }
    if (!update_field("field_ssup_{$group}_{$field}", $data, $post_id)) { WP_CLI::error("Unable to save $field."); }
};
$cards = ['sample'=>'Request Sample','details'=>'View Details','link'=>$link('View All',$finder)];
$awards = ['heading'=>'Awards & Recognition','image'=>$media['award-bg'],'mobile'=>$media['award-bg-mobile']];
$save('catalog','ssup_catalog_sections',[
    ['acf_fc_layout'=>'catalog_hero','eyebrow'=>'Our Ingredients','heading'=>'Discover SSUP R&I Active Ingredients',
     'description'=>'Thai botanical biotech — engineered into cosmetic actives the world trusts','image'=>$media['discover']],
    ['acf_fc_layout'=>'catalog_browse','heading'=>'Ingredient Finder',
     'description'=>"Discover active ingredients for your formulation.\nBrowse by function or technology.",
     'image'=>$media['browse'],'mobile'=>$media['browse-mobile'],
     'function_link'=>$link('Browse by Function',$finder.'#ssup_function'),
     'technology_link'=>$link('Browse by Technology',$finder.'#ssup_technology')],
    ['acf_fc_layout'=>'catalog_signature','eyebrow'=>'Award-Winning Innovations','heading'=>'Signature Ingredients',
     'description'=>'Our most awarded and commercially validated actives — curated for you',
     'items'=>[$ids['orchid'],$ids['pdrn'],$ids['fair'],$ids['hydra']]] + $cards,
    ['acf_fc_layout'=>'catalog_awards','eyebrow'=>'Award-winning research',
     'description'=>'Honours in 2026 for ingredients and technologies developed at SSUP R&I.',
     'award_ids'=>['intarg','bsb-concept','taiwan-silver','national'],
     'link'=>$link('View More',home_url('/about/#awards'))] + $awards,
],$page_id);
$save('catalog','ssup_finder_intro',['eyebrow'=>'active ingredients','heading'=>'Our Ingredients','description'=>'Find the right active for your formula by function, technology or application.','image'=>$media['finder']],$page_id);
$save('profile','ssup_profile',[
    'cover'=>$media['orchid-full'],
    'heading'=>'What is Oriental Orchid PDRN™',
    'description'=>'A standardized plant-derived PDRN active developed from non-export-grade Thai Phalaenopsis orchids for skin regeneration and longevity.',
    'inci'=>'PHALAENOPSIS AMABILIS FLOWER EXTRACT, SODIUM DNA','badge_heading'=>'Award Badges',
    'award_ids'=>['bsb-environment','bsb-concept'],'show_awards'=>1,
],$ids['pdrn']);
$details = [
    ['acf_fc_layout'=>'detail_facts','heading'=>'At a glance','facts'=>[
        ['value'=>'<65 kDa','label'=>'Ultra-low molecular plant-derived PDRN'],
        ['value'=>'PhytoSync™','label'=>'Resource-efficient hydrothermal refinement'],
        ['value'=>'Thai Orchid','label'=>'Upcycled non-export-grade Phalaenopsis']]],
    ['acf_fc_layout'=>'detail_overview','heading'=>'Overview','subtitle'=>'About This Ingredient','image'=>$media['overview'],
     'description'=>"Oriental Orchid PDRN™ transforms non-export-grade Thai Phalaenopsis orchids into a standardized plant-derived PDRN active through PhytoSync Technology™.\nIts ultra-low molecular profile supports a new botanical approach to skin regeneration and longevity, combining cosmetic science with sustainable resource utilization."],
    ['acf_fc_layout'=>'detail_benefits','heading'=>'Key Benefits','image'=>$media['benefits'],
     'description'=>"Skin regeneration\nSkin longevity\nCellular renewal support\nSkin resilience"],
    ['acf_fc_layout'=>'detail_technology','eyebrow'=>'Technology','heading'=>'PhytoSync Technology™','image'=>$media['phytosync'],
     'description'=>'A resource-efficient hydrothermal refinement platform designed to transform upcycled botanical biomass into standardized, low-molecular bio-actives.',
     'note'=>'Patent Pending', 'link'=>$link('Explore PhytoSync Technology',ssup_finder_url(['ssup_technology'=>['phytosync-technology']]))],
    ['acf_fc_layout'=>'detail_applications','heading'=>'Applications','uses'=>[['label'=>'Regenerative skincare'],['label'=>'Skin longevity & well-aging care'],['label'=>'Anti-aging serums and treatments']]],
    ['acf_fc_layout'=>'detail_awards'] + $awards,
];
require_once __DIR__ . '/seed-detail-sections.php';
$related = ['acf_fc_layout'=>'detail_related','heading'=>'You might also be interested'] + $cards;
foreach (['orchid','pdrn','fair','hydra'] as $key) {
    $sections = $key === 'pdrn' ? $details : [];
    if ($key === 'orchid' || $key === 'fair') {
        $save('profile','ssup_profile',['award_ids'=>[$key === 'orchid' ? 'intarg' : 'taiwan-silver']],$ids[$key]);
        $sections[] = ['acf_fc_layout'=>'detail_awards'] + $awards;
    }
    $sections[] = $related;
    ssup_seed_detail_sections($ids[$key], $sections);
}
// Update only the original menu destinations and exact homepage Finder links.
foreach (get_nav_menu_locations() as $menu_id) {
    foreach (wp_get_nav_menu_items($menu_id) ?: [] as $item) {
        if ($item->type !== 'custom') { continue; }
        if (in_array($item->title, ['Ingredient Finder','View All Ingredients'], true) && $item->url === $landing) {
            update_post_meta($item->ID,'_menu_item_url',$finder);
        } elseif ($item->title === 'SSUP R&I active ingredients' && $item->url === home_url('/#ingredients')) {
            update_post_meta($item->ID,'_menu_item_url',$landing);
        }
    }
}
$home = (int) get_option('page_on_front');
foreach (get_post_meta($home) as $key=>$unused) {
    if (!preg_match('/^ssup_sections_[0-9]+_link$/',$key)) { continue; }
    $button = get_post_meta($home,$key,true);
    if (($button['url'] ?? '') === $landing && in_array($button['title'], ['Ingredient Finder','View All Ingredient'],true)) {
        $button['url'] = $finder;
        update_post_meta($home,$key,$button);
    }
}
update_option('ssup_catalog_installed', $page_id, false);
WP_CLI::success("Our Ingredients $page_id, Finder $finder and four sample profiles ready.");

<?php
/** WP-CLI only. Add the Feedback pages to the existing local SSUP sample site. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || wp_parse_url(home_url(), PHP_URL_HOST) !== 'ssup.local') {
    throw new RuntimeException('Local SSUP installer only.');
}
if (get_option('ssup_technology_installed')) { WP_CLI::success('Technology already installed. No changes.'); return; }
if (!function_exists('acf_add_options_page') || !function_exists('ssup_science_items')) { WP_CLI::error('Activate ACF Pro and SSUP Core first.'); }
$check = static function ($result) {
    if (is_wp_error($result)) { WP_CLI::error($result->get_error_message()); }
    return $result;
};
$page = get_page_by_path('technology');
if ($page && get_page_template_slug($page) !== 'page-technology.php') { WP_CLI::error('The Technology URL is in use.'); }
$home_id = (int)get_option('page_on_front');
$catalog = get_page_by_path('our-ingredients');
if (!$catalog) { WP_CLI::error('Install the ingredient catalog first.'); }
$sections = array_column(get_field('ssup_sections', $home_id) ?: [], null, 'acf_fc_layout');
$blocks = array_column(get_field('ssup_catalog_sections', $catalog->ID) ?: [], null, 'acf_fc_layout');
if (!isset($sections['stats'],$blocks['catalog_awards'],$blocks['catalog_signature'])) { WP_CLI::error('Missing Feedback content.'); }
$technology = [
    'double-biofermentation'=>['Double-BioFermentation™','orchid',36.5,'mint'],
    'phytosync-technology'=>['PhytoSync Technology™','phytosync',50,'mint'],
    'greenphyto-extraction-technology'=>['GreenPhyto-Extraction Technology™','',50,'none'],
];
$platforms = [
    'skin-science'=>['Skin Science','skin-science',0.2,'none','Cell-based assays, ex vivo human skin models, microbiome and clinical evaluation',
        ['Cell-based assays','Ex vivo human skin models','Microbiome','Clinical evaluation']],
    'delivery-systems'=>['Delivery Systems','delivery',32.9,'mint','Bicelle lipid-bilayer encapsulation, second skin technology, controlled release',
        ['Bicelle lipid-bilayer encapsulation','Second skin technology','Controlled release']],
    'green-technology'=>['Green Technology','green',50,'green','Plant tissue culture, upcycled materials, utilization of Thai agricultural by-products',
        ['Plant tissue culture','Upcycled materials','Utilization of Thai agricultural by-products']],
    'white-technology'=>['White Technology','white',18.6,'green','Eco-friendly fermentation, green sourcing, Clean Formulation framework, bioconversion',
        ['Eco-friendly fermentation','Green sourcing','Clean Formulation framework','Bioconversion']],
];
require_once __DIR__ . '/seed-detail-sections.php';
foreach ($technology + $platforms as $slug=>$spec) {
    $record = get_page_by_path($slug, OBJECT, ['ssup_science']);
    if ((!$record && isset($technology[$slug])) || ($record && $record->post_status !== 'publish')) {
        WP_CLI::error("Check existing technology $slug before importing.");
    }
    $ids[$slug] = $record ? $record->ID : 0;
}
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
foreach (['technology','platform'] as $group) {
    $key = "group_ssup_$group";
    if (!acf_get_field_group_post($key)) {
        acf_import_field_group(json_decode(file_get_contents(SSUP_CORE_DIR."acf-json/$key.json"),true));
    }
}
foreach (glob(dirname(ABSPATH,2) . '/scripts/technology-media/*.{webp,mp4}',GLOB_BRACE) as $source) {
    $name = pathinfo($source, PATHINFO_FILENAME);
    $media[$name] = get_posts(['post_type'=>'attachment','post_status'=>'inherit','meta_key'=>'_ssup_tech_media',
        'meta_value'=>$name,'fields'=>'ids','numberposts'=>1])[0] ?? 0;
    if (!$media[$name]) {
        $tmp = wp_tempnam($source);
        if (!copy($source, $tmp)) { WP_CLI::error("Cannot stage $name."); }
        $media[$name] = $check(media_handle_sideload(['name'=>'ssup-tech-'.basename($source),'tmp_name'=>$tmp], 0));
        update_post_meta($media[$name], '_ssup_tech_media', $name);
    }
}
if (count($media) < 11) { WP_CLI::error('Missing Technology source media.'); }
$save = static function ($id,$name,$value,$group='platform') {
    if (!metadata_exists('post',$id,$name)) {
        update_field("field_ssup_{$group}_{$name}",$value,$id);
        if (!metadata_exists('post',$id,$name)) { WP_CLI::error("Failed to save $name for $id."); }
    }
};
$landing = $page ? $page->ID : $check(wp_insert_post([
    'post_title'=>'Science & Technology','post_name'=>'technology','post_type'=>'page',
    'post_status'=>'publish','page_template'=>'page-technology.php',
],true));
$powered = ['acf_fc_layout'=>'tech_powered','heading'=>'Powered Ingredients','sample'=>'Request Sample','details'=>'View Details'];
foreach ($technology + $platforms as $slug=>$spec) {
    [$title,$image,$focus,$tint] = $spec;
    $platform = isset($platforms[$slug]);
    if (!$ids[$slug]) {
        $ids[$slug] = $check(wp_insert_post(['post_type'=>'ssup_science','post_title'=>$title,'post_name'=>$slug,'post_status'=>'publish'],true));
        set_post_thumbnail($ids[$slug], $media[$image]);
    }
    $post_id = $ids[$slug];
    $old_link = get_field('ssup_science_link', $post_id);
    if (($old_link['url'] ?? '') === '#research' && ($old_link['title'] ?? '') === 'Learn More') {
        delete_field('ssup_science_link', $post_id);
    }
    $save($post_id,'ssup_science_slot',$platform ? 'platform' : 'featured');
    $save($post_id,'ssup_science_type',$platform ? 'Platform' : 'Technology','science');
    if ($platform) { $save($post_id,'ssup_science_description',$spec[4],'science'); }
    $card = ['image'=>$media[$image] ?? 0,'focus'=>$focus,'tint'=>$tint];
    $intro = ['cover'=>$media[$image] ?? 0];
    $body = [];
    if ($slug === 'double-biofermentation') {
        $card['description'] = "SSUP R&I's patented dual-fermentation process — the only platform in the world to combine lactic acid fermentation + saccharomyces fermentation for botanical PDRN liberation.";
        $intro = ['cover'=>$media['biofermentation'],'heading'=>"Double-\nBioFermentation™",
            'description'=>'Enhancing Nature’s Bioactive Potential Through Advanced Biofermentation'];
        $body[] = ['acf_fc_layout'=>'tech_overview','heading'=>'Technology Overview',
            'description'=>'Double-BioFermentation Technology is an innovative biotechnology platform that enhances the bioactive potential of botanical materials through a proprietary two-stage microbial fermentation process. By harnessing selected microorganisms, the technology enriches valuable bioactive compounds and enhances their biological activity, enabling the development of high-performance cosmetic ingredients.',
            'image'=>$media['overview'],'video'=>$sections['research']['video'] ?? 0];
        $body[] = ['acf_fc_layout'=>'tech_strengths','heading'=>'Key Strengths','image'=>$media['strengths'],'points'=>[
            ['heading'=>'Bioactive Enhancement','description'=>'Enhances the content and biological activity of valuable botanical compounds through microbial fermentation.'],
            ['heading'=>'Scientifically Validated Performance','description'=>'Delivers enhanced bioactivity supported by biochemical, in vitro, and clinical evaluations of its featured ingredient.'],
            ['heading'=>'Botanical Value Creation','description'=>'Transforms underutilized botanical materials into high-performance cosmetic bioactives through biotechnology.'],
        ]];
        $body[] = $powered + ['items'=>$blocks['catalog_signature']['items']];
    } else {
        // Use existing short copy and highlights where the design has no individual article.
        $features = $spec[5] ?? array_column(get_field('ssup_science_features',$post_id) ?: [],'label');
        if ($features) {
            $body[] = ['acf_fc_layout'=>'tech_strengths','heading'=>'Key Strengths','points'=>array_map(static function ($heading) {
                return compact('heading');
            },$features)];
        }
        $body[] = $powered;
    }
    $save($post_id,'ssup_science_card',$card);
    $save($post_id,'ssup_platform_intro',$intro);
    ssup_seed_detail_sections($post_id, $body);
}
$save($landing,'ssup_technology_sections',[
    ['acf_fc_layout'=>'tech_hero','heading'=>'Science & Technology','eyebrow'=>'platforms',
     'description'=>'Every SSUP R&I ingredient begins on a research platform: a technology paired with the methods that prove it works.',
     'image'=>$media['laboratory-poster'],'video'=>$media['laboratory']],
    ['acf_fc_layout'=>'tech_stats','numbers'=>$sections['stats']['numbers']],
    ['acf_fc_layout'=>'tech_featured','heading'=>'Featured technologies','related'=>'Ingredients Used in This Process',
     'more'=>['title'=>'View More','url'=>get_permalink($catalog)],'items'=>[$ids['double-biofermentation'],$ids['phytosync-technology']]],
    ['acf_fc_layout'=>'tech_platforms','label'=>'Learn More','items'=>array_values(array_intersect_key($ids,$platforms))],
    ['acf_fc_layout'=>'tech_awards'] + array_diff_key($blocks['catalog_awards'], ['award_ids'=>true]),
], 'technology');

// Only migrate placeholder links. Preserve menu IDs, labels, images, order and custom destinations.
$targets = ['Technology'=>$landing,'Science & Technology'=>$landing,'Our Technologies'=>$landing];
foreach ($ids as $id) { $targets[get_the_title($id)] = $id; }
$locations = get_nav_menu_locations();
foreach (['main','footer'] as $location) {
    $menu = $locations[$location] ?? 0;
    if (!$menu) { continue; }
    $linked = [];
    foreach (wp_get_nav_menu_items($menu) as $item) {
        if ($item->title === 'Technology' && !$item->menu_item_parent) { $parent = $item->ID; }
        $target = $targets[$item->title] ?? 0;
        if ($target && $item->type === 'custom' && $item->url === home_url('/#science')) {
            update_post_meta($item->ID,'_menu_item_type','post_type');
            update_post_meta($item->ID,'_menu_item_object',get_post_type($target));
            update_post_meta($item->ID,'_menu_item_object_id',$target);
            clean_post_cache($item->ID);
        }
        if ($item->object === 'ssup_science') { $linked[] = (int)$item->object_id; }
    }
    if ($location === 'main' && !empty($parent)) {
        foreach (['delivery-systems','green-technology','white-technology'] as $slug) {
            if (in_array($ids[$slug],$linked,true)) { continue; }
            $child = $check(wp_update_nav_menu_item($menu,0,['menu-item-type'=>'post_type','menu-item-object'=>'ssup_science',
                'menu-item-object-id'=>$ids[$slug],'menu-item-parent-id'=>$parent,'menu-item-status'=>'publish']));
            update_post_meta($child,'_ssup_menu_key',$slug);
        }
    }
}
foreach (get_post_meta($home_id) as $key=>$_) {
    if (preg_match('/^ssup_sections_\d+_link$/',$key)) {
        $link = get_post_meta($home_id,$key,true);
        if (($link['title'] ?? '') === 'Explore Our Technologies' && ($link['url'] ?? '') === '#research') {
            $link['url'] = get_permalink($landing);
            update_post_meta($home_id,$key,$link);
        }
    }
}
$profile = get_page_by_path('oriental-orchid-pdrn', OBJECT, ['ssup_ingredient']);
if ($profile) {
    foreach (get_post_meta($profile->ID) as $key=>$_) {
        if ($key !== 'ssup_detail_technology_link' && !preg_match('/^ssup_detail_sections_\d+_link$/',$key)) { continue; }
        $link = get_post_meta($profile->ID,$key,true);
        if (($link['title'] ?? '') === 'Explore PhytoSync Technology' && strpos($link['url'],ssup_theme_archive_url()) === 0) {
            $link['url'] = get_permalink($ids['phytosync-technology']);
            update_post_meta($profile->ID,$key,$link);
        }
    }
}
flush_rewrite_rules(false);
update_option('ssup_technology_installed',$landing,false);
WP_CLI::success('Technology page '.$landing.' and '.count($ids).' profiles configured.');

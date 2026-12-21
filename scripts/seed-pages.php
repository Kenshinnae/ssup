<?php
/** Feedback inner pages for this Local site. Do not run on a live site. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || wp_parse_url(home_url(), PHP_URL_HOST) !== 'ssup.local') {
    throw new RuntimeException('This installer is for ssup.local only.');
}
if (get_option('ssup_inner_installed')) { WP_CLI::success('Already installed. Nothing changed.'); return; }
if (!function_exists('acf_add_options_page') || !post_type_exists('ssup_formula')) { WP_CLI::error('Activate ACF Pro and SSUP Core first.'); }
require_once ABSPATH.'wp-admin/includes/media.php';
require_once ABSPATH.'wp-admin/includes/file.php';
require_once ABSPATH.'wp-admin/includes/image.php';
$check = static function ($result) {
    if (is_wp_error($result)) { WP_CLI::error($result->get_error_message()); }
    return $result;
};
$root = dirname(ABSPATH,2).'/scripts/';
$data = json_decode(file_get_contents($root.'page-content.json'),true,512,JSON_THROW_ON_ERROR);
$pages = [
    'sustainability'=>['sustainability','Sustainability'],
    'contact'=>['contact-us','Contact Us'],
    'news'=>['news-insight','News & Insight'],
    'formulations'=>['formulation-concepts','Formulation Concepts'],
];
foreach ($pages as $group=>[$slug,$title]) {
    $existing = get_page_by_path($slug);
    if ($existing && get_page_template_slug($existing) !== "page-$group.php") { WP_CLI::error("URL in use: $slug"); }
}
foreach (array_merge(array_keys($pages),['article','formula']) as $group) {
    $key = 'group_ssup_'.$group;
    if (!acf_get_field_group_post($key)) { acf_import_field_group(json_decode(file_get_contents(SSUP_CORE_DIR."acf-json/$key.json"),true)); }
}
$media = [];
foreach (glob($root.'pages-media/*.*') as $file) {
    $name = pathinfo($file, PATHINFO_FILENAME);
    $previous = get_posts(['post_type'=>'attachment','post_status'=>'inherit','meta_key'=>'_ssup_pages_media','meta_value'=>$name,'fields'=>'ids','numberposts'=>1]);
    if (!$previous) {
        $temp = wp_tempnam($file);
        if (!copy($file,$temp)) { WP_CLI::error("Unable to copy $name"); }
        $id = $check(media_handle_sideload(['name'=>'ssup-page-'.basename($file),'tmp_name'=>$temp],0));
        update_post_meta($id,'_ssup_pages_media',$name);
        $media[$name] = $id;
    } else { $media[$name] = $previous[0]; }
}
array_walk_recursive($data,static function (&$value) use ($media) {
    if (is_string($value) && str_starts_with($value,'@')) {
        if (!isset($media[substr($value,1)])) { WP_CLI::error("Missing $value"); }
        $value = $media[substr($value,1)];
    }
});
foreach (['news-pr','scientific-publications','trend-article','events-trade-shows'] as $slug) {
    $category = get_category_by_slug($slug);
    if ($category) { $data['news']['updates_terms'][] = $category->term_id; }
}
foreach (['thailand-research-expo-2026','in-cosmetics-asia-2026'] as $slug) {
    $event = get_page_by_path($slug,OBJECT,'ssup_event');
    if ($event) { $data['news']['events_picks'][] = $event->ID; }
}
$save = static function ($id,$group,$values) {
    foreach ($values as $name=>$value) {
        if (!metadata_exists('post',$id,$name)) { update_field('field_ssup_'.$group.'_'.$name,$value,$id); }
    }
};
foreach ($pages as $group=>[$slug,$title]) {
    $existing = get_page_by_path($slug);
    $id = $existing ? $existing->ID : $check(wp_insert_post([
        'post_name'=>$slug,'post_title'=>$title,'post_type'=>'page','post_status'=>$group==='formulations'?'draft':'publish','page_template'=>"page-$group.php",
    ],true));
    $save($id,$group,$data[$group]);
    $links[$group] = $group === 'formulations' ? home_url('/formulation-concepts/') : get_permalink($id);
    WP_CLI::log("$id $title");
}
$bio = get_page_by_path('oriental-orchid-bioferment',OBJECT,'ssup_ingredient');
$formulas = [
    'crystal'=>['Crystal Clear Longevity Serum','A lightweight, high-penetration serum designed for ultimate radiance and skin regeneration.',
        [['ingredient'=>$bio->ID ?? 0,'label'=>'Oriental Orchid BioFerment™','amount'=>'2%'],['label'=>'Ry White','amount'=>'1.5%']],
        ['function'=>['brightening','longevity','skin-regeneration'],'technology'=>['double-biofermentation'],'platform'=>['white-technology'],'moq'=>['Bulk']]],
    'barrier'=>['Biome-Restore Barrier Cream','A comforting emulsion that instantly soothes inflammaging while balancing skin flora.',
        [['label'=>'BioRevita-GHP','amount'=>'1%'],['label'=>'Bicelle Delivery System']],
        ['function'=>['barrier','moisturizing','soothing','microbiome-care'],'technology'=>['multisphere-encapsulation'],'platform'=>['formulation-technology'],'moq'=>['Pilot']]],
];
foreach ($formulas as $key=>[$title,$summary,$items,$taxonomies]) {
    $slug = sanitize_title($title);
    $existing = get_page_by_path($slug,OBJECT,'ssup_formula');
    if ($existing && !get_post_meta($existing->ID,'_ssup_pages_demo',true)) { continue; }
    $id = $existing ? $existing->ID : $check(wp_insert_post([
        'post_title'=>$title,'post_name'=>$slug,'post_type'=>'ssup_formula','post_status'=>'publish','meta_input'=>['_ssup_pages_demo'=>1],
    ],true));
    if (!has_post_thumbnail($id)) { set_post_thumbnail($id,$media[$key]); }
    $values = ['formula_summary'=>$summary,'formula_items'=>$items,'formula_star'=>(int)($key==='crystal')];
    foreach ($taxonomies as $name=>$terms) {
        $tax = 'ssup_'.$name;
        foreach ($terms as $slug) {
            $term = get_term_by('slug',sanitize_title($slug),$tax);
            if (!$term && $name==='moq') { $term = get_term($check(wp_insert_term($slug,$tax))['term_id']); }
            if ($term) { $values['formula_'.$tax][] = $term->term_id; }
        }
    }
    $save($id,'formula',$values);
}
$story = get_page_by_path('intarg-2026-gold-medal-for-oriental-orchid-bioferment',OBJECT,'post');
if ($story && $story->post_content === '<!-- wp:paragraph --><p>'.$story->post_title.'</p><!-- /wp:paragraph -->') {
    $blocks = [
        ['paragraph','Oriental Orchid BioFerment™ received a Gold Medal and the High TRL Award at INTARG 2026. The event took place in Katowice, Poland, on 2–3 June.'],
        ['heading','A second use for orchid pollen'],
        ['paragraph','The work began with Phalaenopsis orchids grown in Thailand. Some flowers do not meet export standards, but their pollen can still be used in cosmetic research.'],
        ['paragraph','SSUP R&I uses Double-BioFermentation™ to turn the pollen into Oriental Orchid BioFerment™. The ingredient is used in Oriental Princess Youth Revival Essence.'],
        ['heading','Explore the ingredient'],
        ['paragraph','<a href="'.esc_url(get_permalink($bio)).'">Read the Oriental Orchid BioFerment™ profile</a> for an overview of the ingredient and the research behind it.'],
    ];
    $body = '';
    foreach ($blocks as [$block,$copy]) {
        $tag = $block==='paragraph' ? 'p' : 'h2';
        $class = $tag==='h2' ? ' class="wp-block-heading"' : '';
        $body .= "<!-- wp:$block -->\n<$tag$class>$copy</$tag>\n<!-- /wp:$block -->\n\n";
    }
    $check(wp_update_post(wp_slash(['ID'=>$story->ID,'post_content'=>$body]),true));
}
$replacements = [
    home_url('/#sustainability')=>$links['sustainability'],home_url('/#science')=>$links['formulations'],
    home_url('/#updates')=>$links['news'],home_url('/#events')=>$links['news'].'#events',
];
foreach (get_nav_menu_locations() as $name=>$menu) {
    $parent = 0;
    $has_formula = false;
    foreach (wp_get_nav_menu_items($menu) ?: [] as $item) {
        if ($name==='main' && !$item->menu_item_parent && $item->url === home_url('/our-ingredients/')) { $parent=$item->ID; }
        if ($item->url === $links['formulations']) { $has_formula=true; }
        if (isset($replacements[$item->url])) { update_post_meta($item->ID,'_menu_item_url',$replacements[$item->url]); }
    }
    if ($parent && !$has_formula) {
        $check(wp_update_nav_menu_item($menu,0,['menu-item-title'=>'Formulation Concepts','menu-item-url'=>$links['formulations'],
            'menu-item-type'=>'custom','menu-item-status'=>'publish','menu-item-parent-id'=>$parent]));
    }
}
foreach (['contact'=>[home_url('/#contact'),$links['contact']], 'cta_link'=>['mailto:ibhs.ifr@ssup.co.th',ssup_contact_url('general')],
    'cta_secondary'=>['#',ssup_contact_url('sample')],'sample'=>['#',ssup_contact_url('sample')]] as $key=>[$old,$new]) {
    $link = ssup_setting($key);
    if (($link['url'] ?? '') === $old) { $link['url'] = $new; update_field('ssup_'.$key,$link,'option'); }
}
$front = get_option('page_on_front');
foreach (get_field('ssup_sections',$front) ?: [] as $i=>$section) {
    $layout = $section['acf_fc_layout'];
    $target = ['updates'=>$links['news'],'events'=>$links['news'].'#events','sustainability'=>$links['sustainability']][$layout] ?? '';
    $key = "ssup_sections_{$i}_link";
    $link = get_post_meta($front,$key,true);
    if ($target && in_array($link['url'] ?? '',['#',home_url('/category/news-pr/'),home_url('/category/events-trade-shows/')],true)) {
        $link['url']=$target;
        update_post_meta($front,$key,$link);
    }
}
update_option('ssup_inner_installed',1,false);
WP_CLI::success('SSUP inner pages installed.');

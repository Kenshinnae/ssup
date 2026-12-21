<?php
/** Local installation only. Run with sh scripts/wp-local.sh eval-file scripts/seed-home.php */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local' || wp_parse_url(home_url(), PHP_URL_HOST) !== 'ssup.local') {
    throw new RuntimeException('This installer is for ssup.local only.');
}
if (!function_exists('acf_add_options_page') || !function_exists('ssup_home_items')) {
    WP_CLI::error('Activate SSUP Core and ACF Pro first.');
}
if ((int) get_option('ssup_home_installed') >= 3) {
    WP_CLI::success('Homepage installed previously. No content changed.');
    return;
}
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/taxonomy.php';
foreach (['home','settings','event','science'] as $group) {
    $key = 'group_ssup_' . $group;
    if (!acf_get_field_group_post($key) || ((int)get_option('ssup_home_installed') < 2 && in_array($group,['home','settings','science'],true))) {
        acf_import_field_group(json_decode(file_get_contents(SSUP_CORE_DIR . "acf-json/$key.json"), true));
    }
}
$ensure = static function ($value) {
    if (is_wp_error($value)) { WP_CLI::error($value->get_error_message()); }
    return $value;
};
$existing = static function ($type, $key) {
    $matches = get_posts(['post_type'=>$type, 'post_status'=>array_keys(get_post_stati()), 'numberposts'=>1,
        'meta_key'=>'_ssup_home_key', 'meta_value'=>$key, 'fields'=>'ids']);
    return $matches[0] ?? 0;
};
$menu_url = home_url('/');
$finder = ssup_finder_url();
$link = static function ($title, $url='#') { return compact('title','url') + ['target'=>'']; };
$home = $existing('page','home');
if ($home && (int) get_option('ssup_home_installed') === 1) {
    $previous = get_field('ssup_sections',$home);
    if (array_column($previous,'acf_fc_layout') !== ssup_home_layouts() || ($previous[0]['heading'] ?? '') !== 'Innovators in Thai Botanical Actives' || get_post_meta($previous[0]['image'],'_ssup_home_key',true) !== 'sample-hero') {
        WP_CLI::error('The Home layout has been customized. Review the section changes before upgrading.');
    }
    add_option('ssup_v1_home_rows',$previous,'',false);
}
if (get_option('page_on_front') && (int) get_option('page_on_front') !== (int) $home) {
    WP_CLI::error('An existing front page is configured. No replacement was made.');
}
$media = [];
foreach (glob(dirname(ABSPATH, 2) . '/scripts/home-media/feedback/*.{webp,mp4}', GLOB_BRACE) as $source) {
    $name = pathinfo($source, PATHINFO_FILENAME);
    $id = $existing('attachment','feedback-'.$name);
    if (!$id) {
        $temporary = wp_tempnam($source);
        if (!copy($source, $temporary)) { WP_CLI::error("Cannot stage $source."); }
        $id = $ensure(media_handle_sideload(['name'=>'ssup-' . basename($source), 'tmp_name'=>$temporary], 0));
        update_post_meta($id, '_ssup_home_key', 'feedback-'.$name);
        if (in_array($name,['logo','white'],true)) { update_post_meta($id, '_wp_attachment_image_alt', 'SSUP Research & Innovation'); }
    }
    $media[$name] = $id;
}
if (count($media)<27 || empty($media['hero-film'])) { WP_CLI::error('Missing sample media. Check scripts/home-media.'); }
$create = static function ($type, $key, $title, $picture='', $fields=[], $extra=[]) use ($existing,$ensure,$media) {
    $id = $existing($type,$key);
    if ($id) {
        // Only the v1 installer’s own content is eligible for the local design upgrade.
        if ($picture) { set_post_thumbnail($id,$media[$picture]); }
        if ($type === 'ssup_event') {
            $ensure(wp_update_post(['ID'=>$id,'post_title'=>$title],true));
        }
        foreach ($fields as $field=>$value) { update_field('field_ssup_' . $field, $value, $id); }
        return $id;
    }
    $id = $ensure(wp_insert_post($extra + ['post_type'=>$type,'post_status'=>'publish','post_title'=>$title,
        'meta_input'=>['_ssup_home_key'=>$key]],true));
    if ($picture) { set_post_thumbnail($id,$media[$picture]); }
    foreach ($fields as $field=>$value) { update_field('field_ssup_' . $field, $value, $id); }
    return $id;
};
$home = $create('page','home','Home');
$ingredients = [];
foreach ([
    'orchid'=>['Oriental Orchid BioFerment™','Phalaenopsis orchid pollen · Double-BioFermentation',['brightening','anti-aging','antioxidant'],'double-biofermentation','intarg-2026'],
    'pdrn'=>['Oriental Orchid PDRN™','Ultra-Low Molecular Plant-Derived PDRN from Upcycled Thai Orchids',['skin-regeneration','longevity','anti-aging'],'phytosync-technology','bsb-innovation-award-2026'],
    'fair'=>['FairLumino™','Multi-Target Botanical Brightening from Thai Fairy Petticoats',['brightening','antioxidant'],'greenphyto-extraction-technology','taiwan-innotech-expo-2026'],
    'hydra'=>['HydraPlus RicePGA™','Low-molecular-weight PGA from upcycled Thai Riceberry',['moisturizing','barrier','anti-aging'],'controlled-biofermentation',''],
] as $key=>[$title,$description,$functions,$tech,$award]) {
    $new = !$existing('ssup_ingredient',$key);
    $id = $create('ssup_ingredient',$key,$title,$key,['short_description'=>$description,'featured'=>(int) ($key==='orchid')]);
    $ingredients[$key] = $id;
    if (!$new) { continue; }
    foreach (['ssup_function'=>$functions,'ssup_technology'=>[$tech],'ssup_recognition'=>[$award]] as $tax=>$slugs) {
        if (!taxonomy_exists($tax)) { continue; }
        $terms = [];
        foreach (array_filter($slugs) as $slug) {
            $term = get_term_by('slug',$slug,$tax);
            if ($term) { $terms[] = $term->term_id; }
        }
        if ($terms) { $ensure(wp_set_object_terms($id,$terms,$tax)); }
    }
}
$science = [];
foreach ([
    'fermentation'=>['Double-BioFermentation™','Technology','Our flagship proprietary platform combining lactic acid and saccharomyces fermentation. It liberates potent active fractions—like orchid PDRN—creating cleaner, more effective natural formulations.','science',['Eco-friendly process','Eco-friendly process','Two-step fermentation','Orchid pollen'],['orchid','pdrn','hydra']],
    'skin'=>['Skin Science','Platforms','Cell-based assays, ex vivo human skin models, microbiome and clinical evaluation','skin',['Cell-based assays','Microbiome','Ex vivo human skin models','Clinical evaluation'],['pdrn','hydra']],
] as $key=>[$title,$type,$copy,$photo,$features,$ids]) {
    $science[] = $create('ssup_science',$key,$title,$photo,[
        'science_ssup_science_type'=>$type,
        'science_ssup_science_description'=>$copy,
        'science_ssup_science_features'=>array_map(static function ($label,$icon) { return compact('label','icon'); },$features,['microscope','power','recycle','rabbit']),
        'science_ssup_science_link'=>$link('Learn More','#research'),
        'science_ssup_science_ingredients'=>array_map(static function ($name) use ($ingredients) { return $ingredients[$name]; },$ids)
    ]);
}
$stories = [];
foreach ([
    ['news','INTARG 2026: Gold Medal for Oriental Orchid BioFerment™','News & PR'],
    ['trend','Longevity beauty: the next decade of cosmetic actives','Trend Article'],
    ['publications','BioFermentation™: orchid PDRN characterization study — IFSCC 2026','Scientific publications'],
    ['expo','Thailand Research Expo 2026','Events & trade shows'],
    ['cosmetics','In-cosmetics Asia 2026','Events & trade shows'],
] as [$photo,$title,$category]) {
    $cat = $ensure(wp_create_category($category));
    $stories[] = $create('post','feedback-'.$photo,$title,$photo,[],['post_category'=>[$cat],'post_date'=>'2026-10-10 09:00:00',
        'post_content'=>'<!-- wp:paragraph --><p>'.esc_html($title).'</p><!-- /wp:paragraph -->']);
}
$events = [];
foreach ([
    'research-expo'=>['Thailand Research Expo 2026','20260820','20260825','expo',''],
    'cosmetics-2026'=>['In-cosmetics Asia 2026','20261103','20261105','cosmetics','Booth C42'],
] as $key=>[$title,$start,$end,$photo,$booth]) {
    $events[] = $create('ssup_event',$key,$title,$photo,[
        'event_ssup_event_start'=>$start,'event_ssup_event_end'=>$end,'event_ssup_event_place'=>'Bangkok','event_ssup_event_booth'=>$booth,
    ]);
}
$logos = [];
foreach (['op'=>'Oriental Princess','cp'=>'Cute Press','lalil'=>'Lalil','rien'=>'Rien','bisous'=>'Bisous Bisous'] as $key=>$name) {
    $logos[] = ['image'=>$media[$key],'name'=>$name];
}
$questions = [];
foreach ([
    'What is the minimum order quantity for ingredients?'=>'Contact our team with the ingredient and volume you need. We can discuss quantities for laboratory trials, pilot batches and commercial production.',
    'How can I check compliance in my market?'=>'Tell us the ingredient and the countries where your product will be sold so our team can share the relevant documentation.',
    'Do you provide guide formulations?'=>'Our formulation scientists can share examples for the ingredient you are evaluating. Include the intended application in your enquiry.',
    'Can we visit the R&D Center and Open Lab?'=>'Contact our team to arrange a visit to the Open Lab in Bangkok.',
    'How do I request an ingredient sample?'=>'Send our team the ingredient name, your planned application and the quantity required for testing.',
] as $question=>$answer) { $questions[] = compact('question','answer'); }
$slides = [
    ['heading'=>"Oriental Orchid\nBioFerment™",'image'=>$media['banner'],'mobile'=>$media['banner-mobile']],
    ['heading'=>"Oriental Orchid\nPDRN™",'image'=>$media['pdrn']],
    ['heading'=>"GreenPhyto-Extraction\nTechnology™",'image'=>$media['fair']],
];
$numbers = [];
foreach ([['42','','Years of R&D'],['00','+','Scientists and researchers'],['00','+','Innovation awards'],['00','+','Patents and patent applications']] as [$value,$suffix,$label]) {
    $numbers[] = compact('value','suffix','label');
}
$functions = [];
foreach (['brightening'=>'','moisturizing'=>'','acne-oil-control'=>'Anti-acne','barrier'=>'','longevity'=>'','skin-regeneration'=>'Skin Regeneration','sun-protection'=>''] as $slug=>$label) {
    $term = get_term_by('slug',$slug,'ssup_function');
    if ($term) { $functions[] = ['term'=>$term->term_id,'label'=>$label]; }
}
$sections = [
    'hero'=>['eyebrow'=>'SSUP RESEARCH & INNOVATION','heading'=>"Innovators in Thai\nBotanical Actives",'description'=>"Award-winning cosmetic ingredients from Asia's leading botanical R&D institute.\nEngineered for efficacy, validated globally.",'image'=>$media['hero'],'video'=>$media['hero-film'],'link'=>$link('Ingredient Finder',$finder)],
    'stats'=>compact('numbers'),
    'awards'=>['eyebrow'=>'Award-winning research','heading'=>'Awards & Recognition','description'=>'Honours in 2026 for ingredients and technologies developed at SSUP R&I.','image'=>$media['awards'],'background'=>$media['awards-bg']],
    'banner'=>compact('slides'),
    'ingredients'=>['heading'=>'Our Ingredients','description'=>'Find the right active for your formula: start from a function, or explore the full range.','functions'=>$functions,'popular'=>'Popular Functions :','sample'=>'Request Sample','details'=>'View Details','link'=>$link('View All Ingredient',$finder)],
    'science'=>['heading'=>'Technologies & Platforms','description'=>'The technologies behind our ingredients.','items'=>$science,'related'=>'Ingredients Used in This Process','more'=>$link('View More',$finder),'link'=>$link('Explore Our Technologies','#research')],
    'research'=>['eyebrow'=>'RESEARCH & INNOVATION','heading'=>'See Our Research in Action','image'=>$media['research'],'video'=>$media['research-film'],'description'=>'Short films on our research, ingredients and technologies.'],
    'sustainability'=>['intro'=>'Rooted in biodiversity.','heading'=>'Responsible to the world.','description'=>'Everything we do at SSUP R&I is rooted in respect for Thai nature. From plant tissue culture to upcycled agricultural residues, our research turns local biodiversity into cosmetic actives.','image'=>$media['sustainability'],'highlight'=>'≈20%','caption'=>"of Thai Phalaenopsis orchid production is rejected for export.\nWe turn that pollen into Oriental Orchid BioFerment™ through Double-BioFermentation.",'link'=>$link('Explore our 3-Positive Framework','#')],
    'updates'=>['eyebrow'=>'NEWS & INSIGHT , EVENTS','heading'=>'Latest Updates','items'=>$stories,'link'=>$link('View All',get_category_link(get_cat_ID('News & PR')))],
    'partners'=>['heading'=>'Our Trusted Partners','logos'=>$logos],
    'faq'=>['eyebrow'=>'FAQs','heading'=>'Common queries from our partners and formulators','questions'=>$questions],
    'events'=>['heading'=>'Upcoming Events','items'=>$events,'link'=>$link('See All Events',get_category_link(get_cat_ID('Events & trade shows')))],
    'contact'=>[],
];
$rows = [];
foreach ($sections as $name=>$values) { $rows[] = ['acf_fc_layout'=>$name] + $values; }
// Flexible Content retains old values for omitted fields during an upgrade.
foreach ($rows as &$row) {
    switch ($row['acf_fc_layout']) {
        case 'awards': $row['link'] = false; break;
        case 'banner':
            foreach ($row['slides'] as &$slide) { $slide += ['link'=>false,'description'=>'']; }
            unset($slide);
            break;
        case 'ingredients': $row['brochure'] = false; break;
        case 'updates': $row['details'] = ''; break;
        case 'faq': $row['description'] = ''; $row['link'] = false; break;
    }
}
unset($row);
update_field('field_ssup_home_ssup_sections',$rows,$home);
$settings = [
    'logo'=>$media['logo'],'footer_logo'=>$media['logo'],'search_label'=>'I’m looking for...','sample'=>$link('Request Sample'),'contact'=>$link('Contact Us',$menu_url.'#contact'),'en'=>$menu_url,
    'company'=>'SSUP Research & Innovation','phone'=>'+66 2 700 5800','phone_extension'=>'9503','email'=>'ibhs.ifr@ssup.co.th',
    'cta_title'=>'Have a question for our R&I team?','cta_description'=>'Tell us what you are developing and we will point you to the right ingredient or technology.',
    'cta_link'=>$link('Contact Sales','mailto:ibhs.ifr@ssup.co.th'),'cta_secondary'=>$link('Request a Sample'),
    'news_heading'=>'Stay updated','news_description'=>'Monthly news on SSUP R&I ingredients, awards and events.','news_placeholder'=>'e.g. john@email.com','news_label'=>'Subscribe',
    'consent'=>'I agree to receive monthly updates from SSUP R&I and have read the Privacy Policy (PDPA). Unsubscribe anytime.',
    'footer_contact_label'=>'Contact',
    'footer_description'=>'Thai botanicals, engineered into award-winning cosmetic actives. Research and innovation since 1984.',
    'copyright'=>'© 2026 SSUP Research & Innovation. All rights reserved.',
    'social'=>[['name'=>'LinkedIn','url'=>''],['name'=>'Facebook','url'=>'']],
];
foreach ($settings as $name=>$value) {
    if (in_array($name,['email','phone','company','social','en','sample','contact','copyright'],true) && get_option('options_ssup_'.$name,null)!==null) { continue; }
    update_field('field_ssup_settings_ssup_'.$name,$value,'option');
}
$locations = get_theme_mod('nav_menu_locations',[]);
foreach ([
    'main'=>[['About SSUP R&I','#research'],['Our Ingredients',$finder],['Technology','#science'],['Sustainability','#sustainability'],['News & Insight','#updates']],
    'footer'=>[
        ['Our Ingredients',$finder,['SSUP R&I active ingredients'=>'#ingredients','Ingredient Finder'=>$finder,'Formulation Concepts'=>'#science']],
        ['Science & Technology','#science',['Our Technologies'=>'#science','Double-BioFermentation™'=>'#science','Skin Science'=>'#science','Delivery Systems'=>'#science','Green Technology'=>'#science','White Technology'=>'#science']],
        ['SSUP R&I','#research',['Our Story'=>'#research','Sustainability'=>'#sustainability','News & Insight'=>'#updates']],
    ],
    'legal'=>[['Privacy Policy','#'],['Terms of Use','#']],
] as $location=>$menu) {
    $old = !empty($locations[$location]) ? wp_get_nav_menu_object($locations[$location]) : false;
    if ($old && $old->name !== 'SSUP '.ucfirst($location)) { continue; }
    $menu_name = 'SSUP Feedback ' . ucfirst($location);
    $found = wp_get_nav_menu_object($menu_name);
    if ($found) { continue; }
    $menu_id = $ensure(wp_create_nav_menu($menu_name));
    $add = static function ($title,$url,$parent=0) use ($ensure,$menu_id,$menu_url) {
        return $ensure(wp_update_nav_menu_item($menu_id,0,['menu-item-type'=>'custom','menu-item-title'=>$title,
            'menu-item-url'=>strlen($url)>1 && strpos($url,'#')===0 ? $menu_url.$url : $url,'menu-item-parent-id'=>$parent,'menu-item-status'=>'publish']));
    };
    foreach ($menu as $entry) {
        $parent = $add($entry[0],$entry[1]);
        foreach ($entry[2] ?? [] as $label=>$url) { $add($label,$url,$parent); }
    }
    $locations[$location]=$menu_id;
}
set_theme_mod('nav_menu_locations',$locations);
acf_flush_value_cache($home,'ssup_sections');
$check = get_field('ssup_sections',$home);
if (count($check ?: [])!==13 || empty($check[0]['video'])) { WP_CLI::error('Check the ACF layout import.'); }
update_option('page_on_front',$home);
update_option('show_on_front','page');
update_option('ssup_home_installed',3,false);
WP_CLI::success("Home $home, 13 layouts, " . count($media) . " media files.");

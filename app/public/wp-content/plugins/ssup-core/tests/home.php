<?php
/** Exercise the homepage model with disposable records, without editing Home. */
defined('ABSPATH') || exit;
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') { throw new RuntimeException('Local WP-CLI only.'); }
$checks = 0;
$assert = static function ($ok,$message) use (&$checks) {
    if (!$ok) { throw new RuntimeException($message); }
    $checks++;
};
$created = [];
$make = static function ($type,$status='draft',$pass='') use (&$created) {
    $id = wp_insert_post(['post_title'=>'SSUP QA ' . wp_generate_uuid4(), 'post_type'=>$type, 'post_status'=>$status, 'post_password'=>$pass],true);
    if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); }
    $created[] = $id;
    return $id;
};
try {
    $home = (int) get_option('page_on_front');
    $assert($home && get_option('show_on_front')==='page','Static front page');
    $assert(taxonomy_exists('ssup_technology') && post_type_exists('ssup_science'),'Technology taxonomy and CPT coexist');
    $assert(!function_exists('get_field') || !use_block_editor_for_post($home),'Front page uses ACF editor');
    foreach (['ssup_science','ssup_award','ssup_event','ssup_ingredient','post'] as $type) {
        $one = $make($type,'publish');
        $two = $make($type,'publish');
        $hidden = $make($type,'publish','local');
        $draft = $make($type);
        if ($type==='ssup_event') { update_post_meta($one,'ssup_event_start','20990201'); }
        $assert(in_array($one,wp_list_pluck(ssup_home_items($type,[],-1),'ID'),true),'Automatic query includes new '.$type);
        $assert(wp_list_pluck(ssup_home_items($type,[$draft,$two,$hidden,$one]),'ID')===[$two,$one],'Manual order and visibility '.$type);
        wp_update_post(['ID'=>$one,'post_title'=>'Updated SSUP QA']);
        $assert(ssup_home_items($type,[$one])[0]->post_title==='Updated SSUP QA','Reflect edited title');
        wp_trash_post($one);
        $assert(!ssup_home_items($type,[$one,$draft]),'Trashed items and drafts omitted');
        $assert(count(ssup_home_items($type,[$two]))===1,'Single-item list');
    }
    if (function_exists('get_field')) {
        foreach (['home','settings','science','award','event'] as $key) {
            $assert((bool)acf_get_field_group_post('group_ssup_'.$key),'Editable ACF group '.$key);
        }
        $page = $make('page');
        $key = 'field_ssup_home_ssup_sections';
        $a = ['acf_fc_layout'=>'hero','heading'=>'Temporary heading'];
        $b = ['acf_fc_layout'=>'faq','questions'=>[['question'=>'Question','answer'=>'Answer']]];
        $write = static function ($rows) use ($page,$key) {
            update_field($key,$rows,$page);
            // Simulate a new request. ACF separately caches the row visibility flags.
        $flex = acf_get_field_type('flexible_content');
        unset($flex->layout_meta[$page . ':ssup_sections']);
        acf_flush_value_cache($page,'ssup_sections');
            return array_values(get_field($key,$page) ?: []);
        };
        $rows = $write([$a,$b,$a]);
        $assert(count($rows)===3 && $rows[1]['questions'][0]['answer']==='Answer','Duplicate layouts and nested fields');
        $rows = $write([$b,$a]);
        $assert($rows[0]['acf_fc_layout']==='faq' && $rows[1]['heading']==='Temporary heading','Remove and reorder');
        $rows = $write([$b,$a+['acf_fc_layout_disabled'=>1]]);
        $assert(get_post_meta($page,'ssup_sections_1_heading',true)==='Temporary heading','Disabled content remains saved');
        $assert(count($rows)===1 && $rows[0]['acf_fc_layout']==='faq','Hidden content omitted on the site');
        $rows = $write([$b,$a]);
        $assert(count($rows)===2 && $rows[1]['heading']==='Temporary heading','Restore hidden content');
    }
    $assert(ssup_youtube_id('https://www.youtube.com/watch?v=abcdefghijk')==='abcdefghijk','YouTube ID');
    $assert(ssup_youtube_id('https://invalid.test/watch?v=abcdefghijk')==='','Ignore arbitrary embed hosts');
    $assert(ssup_youtube_id('https://youtube.com/watch?v[]=a')==='','Ignore malformed URLs');
} finally {
    foreach ($created as $id) { wp_delete_post($id,true); }
}
WP_CLI::success("$checks homepage checks passed, temporary posts removed.");

<?php
/** Template Name: News & Insight */
defined('ABSPATH') || exit;
$fragment = !post_password_required() && ($_GET['ssup_fragment'] ?? '') === 'news';
if (!$fragment) {
    if (!ssup_inner_open('ss-news')) { return; }
    ssup_inner_hero('pastel');
}
$category_ids = ssup_page_value('updates_terms', []);
$categories = $category_ids ? get_categories(['include'=>$category_ids,'orderby'=>'include','hide_empty'=>false]) : get_categories(['exclude'=>[get_option('default_category')]]);
$topic = isset($_GET['topic']) && is_string($_GET['topic']) ? sanitize_title(wp_unslash($_GET['topic'])) : '';
if (!in_array($topic, wp_list_pluck($categories,'slug'),true)) { $topic = ''; }
$oldest = ($_GET['order_by'] ?? '') === 'oldest';
$number = isset($_GET['pg']) && is_scalar($_GET['pg']) ? min(9999,max(1,absint($_GET['pg']))) : 1;
$base = get_permalink(get_queried_object_id());
$news_link = static function ($slug, $asc, $pg = 1) use ($base) {
    return add_query_arg(array_filter(['topic'=>$slug,'order_by'=>$asc ? 'oldest' : '', 'pg'=>$pg>1 ? $pg : 0]), $base) . '#latest';
};
$query_args = [
    'post_type'=>'post','post_status'=>'publish','ignore_sticky_posts'=>true,'has_password'=>false,
    'posts_per_page'=>wp_is_mobile() ? 6 : 12,'paged'=>$number,'orderby'=>['date'=>$oldest ? 'ASC' : 'DESC','ID'=>'ASC'],
];
if ($topic) { $query_args['category_name'] = $topic; }
elseif ($categories) { $query_args['category__in'] = wp_list_pluck($categories, 'term_id'); }
$stories = new WP_Query($query_args);
if ($number > 1 && !$stories->posts) { $number = 1; $query_args['paged']=1; $stories = new WP_Query($query_args); }
$results = compact('stories', 'topic', 'oldest', 'number', 'news_link');
if ($fragment) {
    nocache_headers();
    header('X-Robots-Tag: noindex');
    get_template_part('template-parts/news-results', null, $results);
    return;
}
?>
<section class="ss-section ss-updates" data-section="news">
    <div class="ss-wrap" id="latest">
        <h2 class="ss-title" tabindex="-1"><?php echo esc_html(ssup_page_value('updates_title','Latest Updates')); ?></h2>
        <div class="news-tools">
            <nav class="tab-strip" aria-label="Article categories">
                <?php foreach ([''=>'All'] + wp_list_pluck($categories, 'name','slug') as $slug=>$label) :
                    // The collection tab is plural. Keep the singular badge and editorial renames.
                    if ($slug === 'trend-article' && $label === 'Trend Article') {
                        $label = __('Trend articles', 'ssup-innovation');
                    } ?>
                <a href="<?php echo esc_url($news_link($slug,$oldest)); ?>" <?php if ($topic===$slug) { echo 'aria-current="page"'; } ?>><?php echo esc_html($label); ?></a>
                <?php endforeach; ?>
            </nav>
            <form method="get" action="<?php echo esc_url($base.'#latest'); ?>" class="news-sort">
                <?php if ($topic) : ?><input type="hidden" name="topic" value="<?php echo esc_attr($topic); ?>"><?php endif; ?>
                <label>Sort by : <select name="order_by">
                    <option value="newest">Newest</option>
                    <option value="oldest" <?php selected($oldest); ?>>Oldest</option>
                </select></label><noscript><button>Sort</button></noscript>
            </form>
        </div>
        <div role="status" class="screen-reader-text" id="news-status"></div>
        <div class="news-body" aria-busy="false">
            <div id="news-loading" aria-hidden="true"></div>
            <?php get_template_part('template-parts/news-results', null, $results); ?>
        </div>
    </div>
</section>
<?php if (function_exists('ssup_home_items') && function_exists('get_field')) : ?>
<section id="events" class="ss-section ss-events">
    <?php get_template_part('template-parts/home/events', null, [
        'items'=>ssup_page_value('events_picks',[]),'heading'=>ssup_page_value('events_title','Upcoming Events'),
        'link'=>in_array('events-trade-shows',wp_list_pluck($categories,'slug'),true)
            ? ['title'=>'See All Events','url'=>$news_link('events-trade-shows',false)] : [],
    ]); ?>
</section>
<?php endif; ?>
<?php ssup_inner_close(); ?>

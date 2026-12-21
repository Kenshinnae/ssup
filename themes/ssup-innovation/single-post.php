<?php
defined('ABSPATH') || exit;
if (!ssup_inner_open('ss-article')) { return; }
while (have_posts()) : the_post();
    $id = get_the_ID();
    $url = rawurlencode(get_permalink());
    $share = ['fb'=>['Facebook','https://www.facebook.com/sharer/sharer.php?u='],
              'line'=>['LINE','https://social-plugins.line.me/lineit/share?url='],
              'in'=>['LinkedIn','https://www.linkedin.com/sharing/share-offsite/?url=']]; ?>
    <article class="article-body ss-section ss-wrap ss-updates">
        <header><?php ssup_story_category($id); ?><h1 class="ss-title"><?php the_title(); ?></h1><?php ssup_story_date($id); ?></header>
        <?php if (has_post_thumbnail()) { the_post_thumbnail('full',['class'=>'article-cover','loading'=>'eager']); } ?>
        <div class="entry-content"><?php the_content(); ?></div>
        <footer class="share-story"><strong>Share this article</strong>
            <div><?php foreach ($share as $icon=>[$label,$service]) : ?>
                <a href="<?php echo esc_url($service.$url); ?>" rel="noopener noreferrer" target="_blank" aria-label="<?php echo esc_attr('Share on '.$label); ?>">
                    <img width="24" height="24" alt="" src="<?php echo esc_url(get_theme_file_uri('assets/icons/share-'.$icon.'.svg')); ?>">
                </a>
            <?php endforeach; ?></div>
        </footer>
    </article>
    <?php
    $ids = ssup_page_value('related_posts', []);
    $related = get_posts([
        'post_type'=>'post','post_status'=>'publish','has_password'=>false,'numberposts'=>6,
        'post__in'=>$ids ? array_map('absint',$ids) : [], 'orderby'=>$ids ? 'post__in' : 'date',
        'category__not_in'=>[get_option('default_category')], 'exclude'=>$ids ? [] : [$id],
    ]);
    $related = array_filter($related, static function ($story) use ($id) { return $story->ID !== $id; });
    if ($related) : ?>
    <section class="ss-section ss-updates more-stories" data-section="related">
        <div class="ss-wrap">
            <h2 class="ss-title"><?php echo esc_html(ssup_page_value('related_heading','You might also be interested')); ?></h2>
            <div class="swiper ss-carousel" data-slider="updates" aria-label="Related articles">
                <div class="swiper-wrapper">
                    <?php foreach ($related as $story) { get_template_part('template-parts/story', null, ['item'=>$story,'slide'=>true]); } ?>
                </div>
                <?php ssup_carousel_controls(count($related)); ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
<?php endwhile; ?>
<?php ssup_inner_close(); ?>

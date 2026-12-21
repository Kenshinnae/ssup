<?php
defined('ABSPATH') || exit;
$stories = $args['stories'];
$number = $args['number'];
$page_url = static function ($page) use ($args) {
    return $args['news_link']($args['topic'], $args['oldest'], $page);
};
?>
<div id="news-results" data-url="<?php echo esc_url($page_url($number)); ?>" data-total="<?php echo (int) $stories->found_posts; ?>">
    <div class="story-grid">
        <?php foreach ($stories->posts as $story) { get_template_part('template-parts/story', null, ['item'=>$story]); } ?>
    </div>
    <?php if (!$stories->posts) : ?><p>No articles in this category yet.</p><?php endif; ?>
    <?php if ($stories->max_num_pages > 1) : ?>
    <nav class="pagination" aria-label="News pages">
        <?php for ($i=1; $i<=$stories->max_num_pages; $i++) :
            if ($i>1 && $i<$stories->max_num_pages && abs($number-$i)>2) {
                if (abs($number-$i)===3) { echo '<span>…</span>'; }
                continue;
            } ?>
            <a href="<?php echo esc_url($page_url($i)); ?>" <?php if ($number===$i) { echo 'aria-current="page"'; } ?>><?php echo (int)$i; ?></a>
        <?php endfor; ?>
    </nav>
    <?php endif; ?>
</div>

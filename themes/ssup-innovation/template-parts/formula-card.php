<?php
defined('ABSPATH') || exit;
$id = get_the_ID();
$items = ssup_catalog_field('formula_items', $id);
$link = ssup_formulations_live() ? ssup_contact_url('general', ['formula'=>$id]) : '';
?>
<article class="formula-card">
    <div class="formula-photo">
        <?php if (has_post_thumbnail()) { the_post_thumbnail('ssup-card'); }
        elseif (ssup_setting('logo')) { echo wp_get_attachment_image(ssup_setting('logo'), 'medium'); } ?>
    </div>
    <div class="formula-text">
        <div class="card-title-row"><h3><?php the_title(); ?></h3>
        <?php if (get_post_meta($id, 'formula_star', true)) : ?><span class="featured-star" aria-label="Featured">★</span><?php endif; ?></div>
        <p><?php echo esc_html(get_post_meta($id,'formula_summary',true)); ?></p>
        <?php if ($items) : ?>
        <strong><?php echo esc_html(ssup_page_value('formula_label', 'Key SSUP R&I Ingredients')); ?></strong>
        <div class="formula-tags">
            <?php foreach ($items as $row) :
                $item = !empty($row['ingredient']) ? get_post($row['ingredient']) : null;
                if ($item && ($item->post_type !== 'ssup_ingredient' || $item->post_status !== 'publish' || $item->post_password)) { continue; }
                $name = $item ? get_the_title($item) : $row['label'];
                if (!$name) { continue; }
                $tag = $name . (!empty($row['amount']) ? ' (' . $row['amount'] . ')' : '');
                if ($item) : ?><a href="<?php echo esc_url(get_permalink($item)); ?>"><?php echo esc_html($tag); ?></a>
                <?php else : ?><span><?php echo esc_html($tag); ?></span><?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if ($link) : ?><a class="formula-enquire" href="<?php echo esc_url($link); ?>"><?php echo esc_html(ssup_page_value('formula_cta','Request More Information')); ?></a><?php endif; ?>
    </div>
</article>

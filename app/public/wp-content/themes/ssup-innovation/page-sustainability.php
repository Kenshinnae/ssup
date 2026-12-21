<?php
/** Template Name: Sustainability */
defined('ABSPATH') || exit;
if (!ssup_inner_open('ss-catalog ss-sustain')) { return; }
ssup_inner_hero('forest');
$principles = ssup_page_value('principles_list', []);
$title = explode(' ', ssup_page_value('framework_title'), 2);
?>
<section class="ss-section sustain-story" data-section="framework">
    <div class="ss-wrap">
        <div class="framework">
            <h2><span><?php echo count($principles); ?></span><span><b><?php echo esc_html($title[0]); ?></b> <?php echo esc_html($title[1] ?? ''); ?></span></h2>
            <?php foreach ($principles as $point) : ?>
                <article style="--tone:<?php echo esc_attr(sanitize_hex_color($point['color']) ?: 'var(--pale)'); ?>">
                    <?php echo wp_get_attachment_image($point['icon'],'thumbnail'); ?>
                    <h3><?php echo esc_html($point['title']); ?></h3><p><?php echo esc_html($point['text']); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="ss-heading"><?php ssup_intro(['heading'=>ssup_page_value('story_title'),'description'=>ssup_page_value('story_description')]); ?></div>
        <dl class="orchid-steps">
            <?php foreach (ssup_page_value('steps',[]) as $step) : ?>
                <div><dt><?php echo esc_html($step['value']); ?></dt><dd><?php echo esc_html($step['text']); ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <?php ssup_button(ssup_page_value('story_link'),'ss-teal'); ?>
    </div>
    <?php foreach (['left','right'] as $side) { echo wp_get_attachment_image((int)ssup_page_value('story_'.$side),'large',false,['class'=>'orchid-'.$side,'alt'=>'']); } ?>
</section>
<section class="ss-section sustain-impact" data-section="impact">
    <div class="ss-wrap">
        <div class="ss-heading"><?php ssup_intro(['heading'=>ssup_page_value('impact_title'),'description'=>ssup_page_value('impact_intro')]); ?></div>
        <div class="impact-grid">
            <?php foreach (ssup_page_value('metrics',[]) as $metric) : ?>
                <article><strong><?php echo esc_html($metric['value']); ?></strong><p><?php echo esc_html($metric['text']); ?></p><em><?php echo esc_html($metric['source']); ?></em></article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<section class="ss-section sustain-community" data-section="community">
    <?php ssup_picture(['image'=>ssup_page_value('community_photo')], 'ss-cover', false, 710); ?>
    <div class="ss-wrap">
        <h2 class="ss-title"><?php echo esc_html(ssup_page_value('community_title')); ?></h2>
        <aside><strong><?php echo esc_html(ssup_page_value('community_lead')); ?></strong><ul>
            <?php foreach (ssup_page_value('community_list',[]) as $entry) : ?><li><?php echo esc_html($entry['text']); ?></li><?php endforeach; ?>
        </ul></aside>
    </div>
</section>
<section class="ss-section ss-partners standards" data-section="standards">
    <h2 class="ss-title"><?php echo esc_html(ssup_page_value('standards_title')); ?></h2>
    <div class="ss-wrap">
        <?php foreach (ssup_page_value('standards_list',[]) as $standard) : ?>
            <figure><?php echo wp_get_attachment_image($standard['logo'],'medium'); ?>
                <figcaption><strong><?php echo esc_html($standard['title']); ?></strong><?php echo esc_html($standard['caption']); ?></figcaption></figure>
        <?php endforeach; ?>
    </div>
</section>
<?php get_template_part('template-parts/catalog/awards', null, [
    'acf_fc_layout'=>'sustain_awards','heading'=>ssup_page_value('recognition_title'),'description'=>ssup_page_value('recognition_intro'),
    'eyebrow'=>ssup_page_value('recognition_label'),'image'=>ssup_page_value('recognition_photo'),'mobile'=>ssup_page_value('recognition_mobile'),
]); ?>
<?php ssup_inner_close(); ?>

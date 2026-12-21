<?php defined('ABSPATH') || exit;
if (empty($args['logos'])) { return; } ?>
<div class="ss-wrap">
    <div class="ss-heading"><?php ssup_intro($args); ?></div>
    <div class="ss-logos">
        <?php foreach ($args['logos'] as $logo) :
            $image = wp_get_attachment_image((int) $logo['image'],'medium',false,['alt'=>$logo['name']]) ?: esc_html($logo['name']); ?>
            <?php if ($logo['url']) : ?><a href="<?php echo esc_url($logo['url']); ?>"><?php echo $image; ?></a>
            <?php else : ?><span><?php echo $image; ?></span><?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>

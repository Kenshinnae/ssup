<?php defined('ABSPATH') || exit;
$events = ssup_home_items('ssup_event', $args['items'] ?? [], 4);
if (!$events) { return; } ?>
<div class="ss-wrap ss-group">
    <div class="ss-heading"><?php ssup_intro($args); ?></div>
    <div class="ss-actions"><?php ssup_button($args['link'] ?? null); ?></div>
    <div class="ss-events-grid">
        <?php foreach ($events as $event) :
            $start = get_field('ssup_event_start', $event->ID);
            $end = get_field('ssup_event_end', $event->ID);
            $place = get_field('ssup_event_place', $event->ID);
            $booth = get_field('ssup_event_booth', $event->ID);
            $days = $start ? date_i18n('d',strtotime($start)) : '';
            if ($start && $end && $start !== $end) {
                $days = substr($start,0,6) === substr($end,0,6)
                    ? $days . '-' . date_i18n('d',strtotime($end))
                    : date_i18n('j M Y',strtotime($start)) . ' – ' . date_i18n('j M Y',strtotime($end));
            } ?>
            <article>
                <?php echo get_the_post_thumbnail($event,'large'); ?>
                <div>
                    <?php if ($start) : ?>
                    <strong><?php echo esc_html(date_i18n('M Y',strtotime($start))); ?></strong>
                    <span class="ss-days<?php if (strlen($days)>5) { echo ' ss-range'; } ?>"><?php echo esc_html($days); ?></span>
                    <?php endif; ?>
                    <h3><?php echo esc_html(get_the_title($event)); ?></h3>
                    <?php if ($place || $booth) : ?><p><?php echo esc_html(implode('  ·  ',array_filter([$place,$booth]))); ?></p><?php endif; ?>
                    <?php ssup_button(get_field('ssup_event_link',$event->ID), 'ss-text'); ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</div>

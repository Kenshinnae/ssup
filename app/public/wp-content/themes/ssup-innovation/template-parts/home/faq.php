<?php defined('ABSPATH') || exit;
if (empty($args['questions'])) { return; }
$group_id = wp_unique_id('ssup-faq-'); ?>
<div class="ss-wrap ss-faq-grid">
    <div><?php ssup_intro($args); ssup_button($args['link'] ?? null, 'ss-outline'); ?></div>
    <div>
        <?php foreach ($args['questions'] as $entry) : ?>
            <details name="<?php echo esc_attr($group_id); ?>"><summary><?php echo esc_html($entry['question']); ?></summary><div><p><?php echo nl2br(esc_html($entry['answer'])); ?></p></div></details>
        <?php endforeach; ?>
    </div>
</div>

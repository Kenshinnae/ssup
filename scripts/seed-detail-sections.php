<?php
/** Seed only untouched profiles. Already installed sites use the legacy reader. */
defined('WP_CLI') && WP_CLI || exit;
function ssup_seed_detail_sections($post_id, $sections) {
    $type = get_post_type($post_id);
    $legacy = $type === 'ssup_science' ? 'ssup_platform_sections' : 'ssup_detail_sections';
    if (metadata_exists('post', $post_id, '_' . $legacy)) { return; }
    $rows = array_column($sections, null, 'acf_fc_layout');
    foreach (ssup_detail_order($type) as $layout) {
        $name = 'ssup_' . $layout;
        if (metadata_exists('post', $post_id, '_' . $name)) { continue; }
        $row = $rows[$layout] ?? [];
        unset($row['acf_fc_layout']);
        $row['visible'] = (int) (isset($rows[$layout]) || $layout === 'detail_awards');
        update_field('field_' . $name, $row, $post_id);
        if (!metadata_exists('post', $post_id, '_' . $name)) {
            throw new RuntimeException("Could not save $name for $post_id.");
        }
    }
}

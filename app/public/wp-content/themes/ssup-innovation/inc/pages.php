<?php
defined('ABSPATH') || exit;

function ssup_page_value($key, $default = '') {
    if (!function_exists('get_field')) { return $default; }
    $id = get_queried_object_id();
    $value = get_field($key, $id);
    // A status-only revision may have no ACF metadata. Draft covers and labels
    // are saved as image IDs and plain text on the Formulation listing itself.
    if ($value === null && is_preview() && is_page_template('page-formulations.php')
        && current_user_can('edit_post', $id)) {
        $value = get_post_meta($id, $key, true);
    }
    return $value === false || $value === null || $value === '' ? $default : $value;
}
function ssup_public_page($slug) {
    $page = get_page_by_path($slug);
    return $page && $page->post_status === 'publish' && !$page->post_password ? get_permalink($page) : '';
}
function ssup_contact_url($kind = 'general', $context = []) {
    $page = ssup_public_page('contact-us');
    return $page ? add_query_arg(['enquiry'=>$kind] + $context, $page) . '#enquiry' : '';
}
function ssup_inner_open($classes) {
    get_header();
    echo '<main class="ss-home ss-inner ' . esc_attr($classes) . '" id="main-content">';
    if (post_password_required()) {
        echo '<div class="ss-section ss-wrap">' . get_the_password_form() . '</div></main>';
        get_footer();
        return false;
    }
    return true;
}
function ssup_inner_close() {
    if (is_page()) { ssup_extra_sections(); }
    ssup_catalog_contact();
    echo '</main>';
    get_footer();
}

function ssup_inner_hero($kind) {
    $data = [];
    foreach (['eyebrow','heading','description','image','mobile'] as $field) {
        $data[$field] = ssup_page_value('page_' . $field);
    }
    if (!$data['heading']) { $data['heading'] = get_the_title(get_queried_object_id()); }
    ?>
    <section class="inner-hero inner-<?php echo esc_attr($kind); ?>" data-section="cover">
        <?php ssup_picture($data, 'ss-cover', true, $kind==='forest' ? 630 : 375); ?>
        <div class="ss-wrap"><div><?php ssup_intro($data, 'h1'); ?></div></div>
    </section>
    <?php
}

function ssup_story_category($id) {
    $terms = get_the_category($id);
    if (!$terms) { return; }
    echo '<div class="ss-story-meta"><span class="' . esc_attr(sanitize_html_class($terms[0]->slug)) . '">' . esc_html($terms[0]->name) . '</span></div>';
}
function ssup_story_date($id) {
    echo '<time datetime="' . esc_attr(get_the_date('c', $id)) . '">' . esc_html(get_the_date('j M Y', $id)) . '</time>';
}

function ssup_sample_detail_id() {
    if (!is_singular(['ssup_ingredient', 'ssup_science'])) { return 0; }
    $id = get_queried_object_id();
    return function_exists('ssup_sample_available') && ssup_sample_available($id) ? $id : 0;
}

function ssup_sample_url($id) {
    return get_post_type($id) === 'ssup_ingredient'
        ? ssup_contact_url('sample', ['ingredient'=>$id])
        : ssup_contact_url('general', ['technology'=>$id]);
}

/** Only the side tab on eligible detail pages creates a sales panel. */
function ssup_sales_button($link,$class) {
    $id = ssup_sample_detail_id();
    if (!$id || empty($link['title'])) { return; }
    if (in_array($link['url'] ?? '', ['', '#', ssup_contact_url(), ssup_public_page('contact-us')], true)) {
        $link['url'] = ssup_sample_url($id);
        if (!empty(ssup_form_ids_for_theme()['quick'])) {
            $GLOBALS['ssup_sales_label'] = $link['title'];
            $class .= ' js-sales';
        }
    }
    ssup_button($link,$class);
}

function ssup_form_ids_for_theme() {
    return function_exists('ssup_form_ids') ? ssup_form_ids() : [];
}

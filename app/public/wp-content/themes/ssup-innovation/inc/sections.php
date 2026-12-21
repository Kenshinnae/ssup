<?php
defined('ABSPATH') || exit;

function ssup_showcase_sections($sections, $allow_title = true) {
    $shown = [];
    foreach ($sections as $section) :
        $layout = $section['acf_fc_layout'] ?? '';
        if (ssup_standard_section($section)) { continue; }
        if (!in_array($layout, ssup_home_layouts(), true)) { continue; }
        $shown[$layout] = ($shown[$layout] ?? 0) + 1;
        $anchor = $layout . ($shown[$layout] > 1 ? '-' . $shown[$layout] : '');
        $section['first_hero'] = $allow_title && $layout === 'hero' && $shown[$layout] === 1;
        ob_start();
        get_template_part('template-parts/home/' . $layout, null, $section);
        $markup = trim(ob_get_clean());
        if ($markup !== '') :
            ?><section class="ss-section ss-<?php echo esc_attr($layout); ?>" id="<?php echo esc_attr($anchor); ?>" data-section="<?php echo esc_attr($layout); ?>"><?php echo $markup; ?></section><?php
        endif;
    endforeach;
}

function ssup_standard_section($section) {
    $layout = $section['acf_fc_layout'] ?? '';
    if (!in_array($layout, ['standard_faq','standard_text','standard_media','standard_gallery','standard_cta'], true)) {
        return false;
    }
    if ($layout === 'standard_faq') {
        if (!empty($section['questions'])) {
            echo '<section class="ss-section ss-faq" data-section="standard_faq">';
            get_template_part('template-parts/home/faq', null, $section);
            echo '</section>';
        }
    } else {
        get_template_part('template-parts/standard', null, $section);
    }
    return true;
}

function ssup_extra_sections() {
    $sections = ssup_catalog_field('ssup_extra_sections', get_queried_object_id());
    if (!$sections) { return; }
    echo '<div class="ss-home ss-extra">';
    foreach ($sections as $section) { ssup_standard_section($section); }
    echo '</div>';
}

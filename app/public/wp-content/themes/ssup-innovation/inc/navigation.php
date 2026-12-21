<?php
defined('ABSPATH') || exit;

/** Keep unpublished and protected entries out of both public menus. */
add_filter('wp_nav_menu_objects', static function ($items, $args) {
    if (!in_array($args->theme_location, ['main','footer'], true)) { return $items; }
    $hide_formulas = !function_exists('ssup_formulations_live') || !ssup_formulations_live();
    $formula_path = untrailingslashit(wp_parse_url(home_url('/formulation-concepts/'),PHP_URL_PATH));
    foreach ($items as $i => $item) {
        if ($hide_formulas && (untrailingslashit((string)wp_parse_url($item->url,PHP_URL_PATH)) === $formula_path
            || ($item->object === 'page' && get_page_template_slug($item->object_id) === 'page-formulations.php'))) {
            unset($items[$i]);
            continue;
        }
        if ($item->type !== 'post_type' || !in_array($item->object, ['ssup_ingredient', 'ssup_science'], true)) { continue; }
        $post = get_post($item->object_id);
        if (!$post || $post->post_status !== 'publish' || $post->post_password !== '') {
            unset($items[$i]);
        }
    }
    return $items;
}, 10, 2);

/** Two-level Main navigation. Keep native WP link attributes and filters for every item. */
final class SSUP_Main_Menu extends Walker_Nav_Menu {
    public function display_element($element, &$children_elements, $max_depth, $depth, $args, &$output) {
        $id = $element->db_id;
        $children = $children_elements[$id] ?? [];
        if (!$children || $max_depth === 1) {
            parent::display_element($element, $children_elements, $max_depth, $depth, $args, $output);
            return;
        }

        $this->has_children = true;
        $this->start_el($output, $element, 0, $args[0]);
        $label = esc_html(wp_strip_all_tags($element->title));
        $panel = 'ss-panel-' . absint($id);
        $output .= '<button type="button" class="ss-disclosure" aria-expanded="false" aria-controls="' . $panel . '">'
            . '<span>' . $label . '</span></button>';
        $tiles = $links = '';
        $this->has_children = false;
        foreach ($children as $child) {
            $options = clone $args[0];
            $image = (int) get_post_meta($child->ID, 'ssup_menu_image', true);
            $photo = $image ? wp_get_attachment_image($image, 'large', false, [
                'alt'=>'', 'loading'=>'lazy', 'sizes'=>'(max-width: 960px) 1px, 420px',
            ]) : '';
            if ($photo) {
                $options->link_before = $photo . '<span>';
                $options->link_after = '</span>';
            }
            $html = '';
            $this->start_el($html, $child, 1, $options);
            $this->end_el($html, $child, 1, $options);
            if ($photo) { $tiles .= $html; } else { $links .= $html; }
        }
        unset($children_elements[$id]);
        $output .= '<div class="ss-mega" id="' . $panel . '"><div class="ss-mega-clip"><div class="ss-wrap ss-mega-grid">';
        if ($tiles) { $output .= '<ul class="sub-menu ss-mega-tiles">' . $tiles . '</ul>'; }
        if ($links) {
            $output .= '<div class="ss-mega-list"><span class="ss-mega-heading">' . $label . '</span>'
                . '<ul class="sub-menu ss-mega-links">' . $links . '</ul></div>';
        }
        $output .= '</div></div></div>';
        $this->end_el($output, $element, 0, $args[0]);
    }
}

<?php
defined('ABSPATH') || exit;

// WordPress owns the menus and their locations. Theme Settings is another view of those assignments.
function ssup_menu_slots() {
    return array_intersect_key(get_registered_nav_menus(), array_flip(['main','footer','legal']));
}

add_action('acf/render_field/key=field_ssup_navigation_panel', static function () {
    if (!current_user_can('edit_theme_options')) { return; }
    $locations = get_nav_menu_locations();
    $menus = wp_get_nav_menus();
    $links = static function ($items) {
        echo '<div class="ssup-settings-links">';
        foreach ($items as $label => $path) {
            printf('<a class="button" href="%s">%s</a>', esc_url(admin_url($path)), esc_html($label));
        }
        echo '</div>';
    };
    $pages = [];
    if (current_user_can('edit_pages')) {
        $pages['+ Create page · Page Builder'] = 'post-new.php?post_type=page&ssup_builder=1';
        $pages['All pages'] = 'edit.php?post_type=page';
        $home = get_option('page_on_front');
        if ($home && current_user_can('edit_post', $home)) { $pages['Edit homepage'] = 'post.php?action=edit&post=' . absint($home); }
    }
    if (current_user_can('manage_categories')) { $pages['Finder Categories'] = 'edit.php?post_type=ssup_ingredient&page=ssup-finder-categories'; }
    if (current_user_can('manage_options')) {
        if (defined('FLUENTFORM')) { $pages['Fluent Forms'] = 'admin.php?page=fluent_forms'; }
        $pages['Site title & icon'] = 'options-general.php';
    }
    $links($pages);
    echo '<h3>Navigation menus</h3><p>Choose a menu for each location and click Update. Use Edit menu to add links, reorder items or create submenus.</p>';
    wp_nonce_field('ssup_menu_locations','ssup_locations_nonce',false);
    echo '<div class="ssup-settings-grid">';
    foreach (ssup_menu_slots() as $slot => $label) {
        $current = (int) ($locations[$slot] ?? 0);
        printf('<div><label for="ssup-menu-%1$s"><strong>%2$s</strong></label><select id="ssup-menu-%1$s" name="ssup_locations[%1$s]">',esc_attr($slot),esc_html($label));
        echo '<option value="0">— No menu assigned —</option>';
        foreach ($menus as $menu) {
            printf('<option value="%d" %s>%s</option>', $menu->term_id, selected($current,$menu->term_id,false), esc_html($menu->name));
        }
        printf('</select><a data-edit-menu href="%s" target="_blank" rel="noopener">%s ↗</a></div>',
            esc_url(admin_url('nav-menus.php?menu='.$current)), $current ? 'Edit menu' : 'Create menu');
    }
    echo '</div>';
    $links(['Create menu'=>'nav-menus.php?menu=0','Manage all menus'=>'nav-menus.php']);
    echo '<p>Edit mega menu images and links in Main navigation. Use the tabs above to manage the logo, search, contact details, calls to action and footer.</p>';
});

add_action('acf/options_page/save', static function ($id, $slug) {
    if ($slug !== 'ssup-settings' || !current_user_can('edit_theme_options') ||
        !is_string($_POST['ssup_locations_nonce'] ?? null) ||
        !wp_verify_nonce(wp_unslash($_POST['ssup_locations_nonce']), 'ssup_menu_locations') ||
        !is_array($_POST['ssup_locations'] ?? null)) { return; }
    $locations = get_nav_menu_locations();
    foreach (ssup_menu_slots() as $slot => $label) {
        $value = $_POST['ssup_locations'][$slot] ?? null;
        if (!is_string($value) || !ctype_digit($value)) { continue; }
        $menu = (int) $value;
        if (!$menu || wp_get_nav_menu_object($menu)) { $locations[$slot] = $menu; }
    }
    if ($locations !== get_nav_menu_locations()) { set_theme_mod('nav_menu_locations', $locations); }
}, 10, 2);

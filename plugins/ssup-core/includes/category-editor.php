<?php
defined('ABSPATH') || exit;

/** One snapshot for the editor, including a revision covering schema and term metadata. */
function ssup_category_editor_state() {
    $schema = ssup_category_schema();
    $groups = [];
    $revisions = [];
    foreach (ssup_filter_groups() as $group) {
        $subgroups = [];
        foreach ($group['taxonomies'] as $taxonomy) {
            $terms = [];
            foreach (ssup_term_tree(ssup_sorted_terms($taxonomy)) as $row) {
                $term = $row['term'];
                $terms[] = ['id' => (string) $term->term_id, 'name' => $term->name, 'parent' => (string) $term->parent, 'status' => ssup_term_ready($term) ? 'ready' : 'pending'];
                $revisions[$term->term_id] = ssup_category_term_revision($term);
            }
            $subgroups[] = ['id' => $taxonomy, 'label' => $schema['taxonomies'][$taxonomy]['label'], 'terms' => $terms];
        }
        $groups[] = ['id' => $group['id'], 'label' => $group['label'], 'subgroups' => $subgroups];
    }
    ksort($revisions);
    return ['revision' => hash('sha256', wp_json_encode([$schema, $revisions])), 'groups' => $groups, 'deleted' => [], 'deleted_groups' => [], 'deleted_subgroups' => []];
}

/** Validate the whole draft before writing anything. Array order is the display order. */
function ssup_validate_category_draft($draft, $current) {
    $error = function ($message) { return new WP_Error('ssup_draft', $message); };
    if (!is_array($draft) || !isset($draft['revision']) || !is_string($draft['revision']) || !hash_equals($current['revision'], $draft['revision'])) {
        return new WP_Error('ssup_conflict', 'These settings have changed elsewhere. Refresh the page before saving again.', ['status' => 409]);
    }
    if (!isset($draft['groups']) || !is_array($draft['groups']) || count($draft['groups']) > 100 || !isset($draft['deleted']) || !is_array($draft['deleted'])) { return $error('The category structure is invalid.'); }
    $old_groups = $old_subgroups = $old_terms = [];
    foreach ($current['groups'] as $group) {
        $old_groups[$group['id']] = true;
        foreach ($group['subgroups'] as $subgroup) {
            $old_subgroups[$subgroup['id']] = $group['id'];
            foreach ($subgroup['terms'] as $term) { $old_terms[$term['id']] = $subgroup['id']; }
        }
    }
    $is_new = function ($id) { return is_string($id) && preg_match('/^new-[a-z0-9-]{1,64}$/D', $id); };
    $name = function ($value, $max) { return is_string($value) && trim(sanitize_text_field($value)) !== '' && mb_strlen(sanitize_text_field($value)) <= $max; };
    $seen = $seen_groups = $seen_subgroups = $seen_terms = $deleted = [];
    $deleted_groups = $deleted_subgroups = [];
    foreach (['deleted_groups' => $old_groups, 'deleted_subgroups' => $old_subgroups] as $key => $existing) {
        $requested = $draft[$key] ?? [];
        if (!is_array($requested)) { return $error('The list of categories to delete is invalid.'); }
        $ids = [];
        foreach ($requested as $id) {
            if (!is_string($id) || !isset($existing[$id]) || isset($ids[$id])) { return $error('A category marked for deletion is missing or listed twice.'); }
            $ids[$id] = true;
        }
        if ($key === 'deleted_groups') { $deleted_groups = $ids; } else { $deleted_subgroups = $ids; }
    }
    foreach ($old_subgroups as $taxonomy => $parent) {
        if (isset($deleted_groups[$parent])) { $deleted_subgroups[$taxonomy] = true; }
    }
    foreach ($deleted_subgroups as $taxonomy => $_) {
        $tax = get_taxonomy($taxonomy);
        if (!$tax || !current_user_can($tax->cap->manage_terms) || !current_user_can($tax->cap->delete_terms)) {
            return new WP_Error('ssup_forbidden', 'You do not have permission to delete this subgroup.', ['status' => 403]);
        }
    }
    foreach ($draft['deleted'] as $id) {
        if (!is_string($id) || !isset($old_terms[$id]) || isset($deleted[$id])) { return $error('The list of items to delete is invalid.'); }
        $tax = get_taxonomy($old_terms[$id]);
        if (!$tax || !current_user_can($tax->cap->delete_terms)) { return new WP_Error('ssup_forbidden', 'You do not have permission to delete this option.', ['status' => 403]); }
        $deleted[$id] = true;
    }
    // Removing a category explicitly authorizes removing all its own options.
    foreach ($old_terms as $id => $taxonomy) {
        if (isset($deleted_subgroups[$taxonomy])) { $deleted[$id] = true; }
    }
    foreach ($draft['groups'] as &$group) {
        if (!is_array($group) || !isset($group['id'], $group['label'], $group['subgroups']) || !is_string($group['id']) || isset($seen[$group['id']]) || isset($deleted_groups[$group['id']]) || (!$is_new($group['id']) && !isset($old_groups[$group['id']])) || !$name($group['label'], 80) || !is_array($group['subgroups']) || count($group['subgroups']) > 100) { return $error('Enter a name of up to 80 characters for each category and subgroup. Remove any categories marked for deletion.'); }
        $seen[$group['id']] = $seen_groups[$group['id']] = true;
        $group['label'] = sanitize_text_field($group['label']);
        foreach ($group['subgroups'] as &$subgroup) {
            if (!is_array($subgroup) || !isset($subgroup['id'], $subgroup['label'], $subgroup['terms']) || !is_string($subgroup['id']) || isset($seen[$subgroup['id']]) || isset($deleted_subgroups[$subgroup['id']]) || (!$is_new($subgroup['id']) && ($old_subgroups[$subgroup['id']] ?? '') !== $group['id']) || !$name($subgroup['label'], 80) || !is_array($subgroup['terms']) || count($subgroup['terms']) > 2000) { return $error('Check the subgroup details. Subgroups must stay in their original category.'); }
            if (isset($old_subgroups[$subgroup['id']])) {
                $tax = get_taxonomy($subgroup['id']);
                if (!$tax || !current_user_can($tax->cap->manage_terms) || !current_user_can($tax->cap->edit_terms)) { return new WP_Error('ssup_forbidden', 'You do not have permission to edit this subgroup.', ['status' => 403]); }
            }
            $seen[$subgroup['id']] = $seen_subgroups[$subgroup['id']] = true;
            $subgroup['label'] = sanitize_text_field($subgroup['label']);
            $parents = $names = [];
            foreach ($subgroup['terms'] as &$term) {
                if (!is_array($term) || !isset($term['id'], $term['name'], $term['parent'], $term['status']) || !is_string($term['id']) || isset($seen[$term['id']]) || isset($deleted[$term['id']]) || (!$is_new($term['id']) && ($old_terms[$term['id']] ?? '') !== $subgroup['id']) || !$name($term['name'], 200) || !is_string($term['parent']) || !in_array($term['status'], ['ready', 'pending'], true)) { return $error('Check the option name, parent and status.'); }
                $seen[$term['id']] = $seen_terms[$term['id']] = true;
                $term['name'] = sanitize_text_field($term['name']);
                $parents[$term['id']] = $term['parent'];
                $key = $term['parent'] . '|' . mb_strtolower($term['name']);
                if (isset($names[$key])) { return $error('An option with this name already exists at this level — ' . $term['name']); }
                $names[$key] = true;
            }
            unset($term);
            foreach ($parents as $id => $parent) {
                $ancestors = [(string) $id => true];
                while ($parent !== '0') {
                    if (!isset($parents[$parent]) || isset($ancestors[$parent])) { return $error('Choose a parent in the same subgroup. An option cannot be its own parent or a child of one of its descendants.'); }
                    $ancestors[$parent] = true;
                    $parent = $parents[$parent];
                }
            }
        }
        unset($subgroup);
    }
    unset($group);
    if (array_diff_key($old_groups, $seen_groups, $deleted_groups) || array_diff_key($old_subgroups, $seen_subgroups, $deleted_subgroups) || array_diff_key($old_terms, $seen_terms, $deleted)) { return $error('Some data is missing. Refresh the page before saving.'); }
    $draft['deleted'] = array_map('strval', array_keys($deleted));
    $draft['deleted_groups'] = array_keys($deleted_groups);
    $draft['deleted_subgroups'] = array_keys($deleted_subgroups);
    return $draft;
}

/** Save once: serialize saves, validate first, then commit all native WP changes together. */
function ssup_save_category_draft($draft) {
    global $wpdb;
    if (!current_user_can('manage_categories')) { return new WP_Error('ssup_forbidden', 'You do not have permission to manage categories.', ['status' => 403]); }
    $lock = 'ssup-categories-' . md5(DB_NAME . $wpdb->prefix);
    if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $lock)) !== 1) { return new WP_Error('ssup_busy', 'Another save is in progress. Try again shortly.', ['status' => 409]); }
    $transaction = false;
    $taxonomies = [];
    $touched = [];
    $new_taxonomies = [];
    $deleted_taxonomies = [];
    try {
        $draft = ssup_validate_category_draft($draft, ssup_category_editor_state());
        if (is_wp_error($draft)) { return $draft; }
        $deleted_taxonomies = $draft['deleted_subgroups'];
        // Core WordPress tables must support rollback before a multi-item write begins.
        foreach ([$wpdb->options, $wpdb->terms, $wpdb->term_taxonomy, $wpdb->term_relationships, $wpdb->termmeta] as $table) {
            $engine = $wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table));
            if (strtoupper((string) $engine) !== 'INNODB') { return new WP_Error('ssup_engine', 'The database tables must use InnoDB to save all changes together.'); }
        }
        if ($wpdb->query('START TRANSACTION') === false) { throw new RuntimeException('Could not start saving.'); }
        $transaction = true;
        $schema = ['version' => 1, 'groups' => [], 'taxonomies' => []];
        foreach (array_values($draft['groups']) as $gi => $group) {
            $group_id = strpos($group['id'], 'new-') === 0 ? 'group-' . substr(str_replace('-', '', wp_generate_uuid4()), 0, 12) : $group['id'];
            $keys = [];
            foreach (array_values($group['subgroups']) as $si => $subgroup) {
                $taxonomy = $subgroup['id'];
                if (strpos($taxonomy, 'new-') === 0) {
                    do { $taxonomy = 'ssup_f_' . substr(str_replace('-', '', wp_generate_uuid4()), 0, 12); } while (taxonomy_exists($taxonomy) || isset($schema['taxonomies'][$taxonomy]));
                    $new_taxonomies[] = $taxonomy;
                }
                $taxonomies[$subgroup['id']] = $taxonomy;
                $keys[] = $taxonomy;
                $schema['taxonomies'][$taxonomy] = ['label' => $subgroup['label'], 'order' => ($si + 1) * 10];
            }
            $schema['groups'][] = ['id' => $group_id, 'label' => $group['label'], 'order' => ($gi + 1) * 10, 'taxonomies' => $keys];
        }
        update_option('ssup_finder_categories', $schema, false);
        if ($wpdb->last_error) { throw new RuntimeException('Could not save the category structure.'); }
        ssup_register_content();
        foreach ($draft['groups'] as $group) {
            foreach ($group['subgroups'] as $subgroup) {
                $taxonomy = $taxonomies[$subgroup['id']];
                $resolved = ['0' => 0];
                $remaining = [];
                foreach (array_values($subgroup['terms']) as $i => $term) {
                    $term['order'] = ($i + 1) * 10;
                    $remaining[$term['id']] = $term;
                    // Detach changed parents first: a valid reversal must not hit WP's old hierarchy.
                    if (ctype_digit($term['id'])) {
                        $existing = get_term((int) $term['id'], $taxonomy);
                        if ((string) $existing->parent !== $term['parent'] && $existing->parent) {
                            $touched[] = (int) $term['id'];
                            $result = wp_update_term((int) $term['id'], $taxonomy, ['parent' => 0]);
                            if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); }
                        }
                    }
                }
                while ($remaining) {
                    $progress = false;
                    foreach ($remaining as $key => $term) {
                        if (!array_key_exists($term['parent'], $resolved)) { continue; }
                        $parent = $resolved[$term['parent']];
                        if (ctype_digit($term['id'])) {
                            $id = (int) $term['id'];
                            $existing = get_term($id, $taxonomy);
                            $result = ($existing->name !== $term['name'] || (int) $existing->parent !== $parent) ? wp_update_term($id, $taxonomy, ['name' => $term['name'], 'parent' => $parent]) : ['term_id' => $id];
                        } else {
                            $result = wp_insert_term($term['name'], $taxonomy, ['parent' => $parent]);
                        }
                        if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); }
                        $id = (int) $result['term_id'];
                        $touched[] = $id;
                        foreach (['ssup_filter_status' => $term['status'], '_ssup_filter_status' => 'field_ssup_filter_status', 'ssup_filter_order' => $term['order'], '_ssup_filter_order' => 'field_ssup_filter_order'] as $meta_key => $value) {
                            $result = update_term_meta($id, $meta_key, $value);
                            if (is_wp_error($result) || $wpdb->last_error) { throw new RuntimeException('Could not save the status or order.'); }
                        }
                        $resolved[$key] = $id;
                        unset($remaining[$key]);
                        $progress = true;
                    }
                    if (!$progress) { throw new RuntimeException('Check the order of parent options.'); }
                }
            }
        }
        // Deleting a parent can update child caches before their own deletion runs.
        $touched = array_merge($touched, array_map('intval', $draft['deleted']));
        foreach ($draft['deleted'] as $id) {
            $term = get_term((int) $id);
            $touched[] = (int) $id;
            $result = wp_delete_term((int) $id, $term->taxonomy);
            if (!$result || is_wp_error($result)) { throw new RuntimeException('Could not delete the option.'); }
        }
        if ($wpdb->query('COMMIT') === false) { throw new RuntimeException('Could not finish saving.'); }
        $transaction = false;
        foreach ($deleted_taxonomies as $taxonomy) {
            clean_taxonomy_cache($taxonomy);
            unregister_taxonomy($taxonomy);
        }
        return ssup_category_editor_state();
    } catch (Throwable $error) {
        if ($transaction) { $wpdb->query('ROLLBACK'); }
        // WP API writes invalidate caches before commit. Remove uncommitted cache entries too.
        wp_cache_delete('ssup_finder_categories', 'options');
        wp_cache_delete('alloptions', 'options');
        wp_cache_delete('notoptions', 'options');
        foreach (array_unique($touched) as $id) { wp_cache_delete($id, 'terms'); wp_cache_delete($id, 'term_meta'); }
        foreach (array_merge(array_values($taxonomies), $deleted_taxonomies) as $taxonomy) { delete_option($taxonomy . '_children'); clean_taxonomy_cache($taxonomy); }
        foreach ($new_taxonomies as $taxonomy) { unregister_taxonomy($taxonomy); }
        wp_cache_set_terms_last_changed();
        return new WP_Error('ssup_save', 'Changes were not saved. ' . $error->getMessage());
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
}

add_action('admin_post_ssup_save_categories', function () {
    if (!current_user_can('manage_categories')) { wp_send_json_error(['message' => 'You do not have permission to manage categories.'], 403); }
    $nonce = isset($_POST['_wpnonce']) && is_string($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
    if (!wp_verify_nonce($nonce, 'ssup_save_categories')) { wp_send_json_error(['message' => 'This page has expired. Refresh and try again.'], 403); }
    $json = isset($_POST['draft']) && is_string($_POST['draft']) ? wp_unslash($_POST['draft']) : '';
    if (strlen($json) > 2000000) { wp_send_json_error(['message' => 'The submitted data is too large.'], 413); }
    $result = ssup_save_category_draft(json_decode($json, true));
    if (is_wp_error($result)) { wp_send_json_error(['message' => $result->get_error_message()], $result->get_error_data()['status'] ?? 400); }
    wp_send_json_success(['state' => $result, 'message' => 'Changes saved. Refresh the Finder or ingredient editor to see the updates.']);
});

add_action('admin_post_nopriv_ssup_save_categories', function () {
    wp_send_json_error(['message' => 'Your session has expired. Sign in again before saving.'], 401);
});

function ssup_render_category_editor() {
    ?>
    <div class="wrap ssup-category-manager">
        <div class="ssup-manager-heading"><div><h1>Finder Categories</h1><p>Manage categories, subgroups and filter options in one place.</p></div><a class="button" href="<?php echo esc_url(ssup_finder_url()); ?>" target="_blank" rel="noopener">Open Ingredient Finder ↗</a></div>
        <p class="ssup-manager-help">Drag <strong>⠿</strong> or use <strong>↑ ↓</strong> to reorder items at the same level. Select <strong>Save changes</strong> at the bottom when you are done.</p>
        <noscript><div class="notice notice-warning"><p>Enable JavaScript to reorder categories and save changes together.</p></div></noscript>
        <?php // Keep the current scheme, host and port when Local or a proxy serves wp-admin at another origin. ?>
        <form id="ssup-category-editor" method="post" action="<?php echo esc_url(wp_make_link_relative(admin_url('admin-post.php'))); ?>" hidden>
            <?php wp_nonce_field('ssup_save_categories'); ?>
            <input type="hidden" name="action" value="ssup_save_categories">
            <div id="ssup-editor-groups"></div>
            <button type="button" class="button ssup-add-main" data-command="add-group">＋ Add category</button>
            <div class="ssup-save-bar"><p id="ssup-save-status" role="status" aria-live="polite" tabindex="-1">All changes saved</p><button type="submit" class="button button-primary button-hero" id="ssup-save-all" disabled>Save changes</button></div>
        </form>
        <script type="application/json" id="ssup-editor-state"><?php echo wp_json_encode(ssup_category_editor_state(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
    </div>
    <?php
}

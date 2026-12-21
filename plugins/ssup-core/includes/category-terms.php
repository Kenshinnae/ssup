<?php
defined('ABSPATH') || exit;

function ssup_category_term_revision($term) {
    return hash('sha256', wp_json_encode([
        $term->term_id, $term->taxonomy, $term->name, $term->slug, (int) $term->parent,
        get_term_meta($term->term_id, 'ssup_filter_status', true),
        get_term_meta($term->term_id, 'ssup_filter_order', true),
    ]));
}

/** Mutations stay on native WP terms, preserving ACF relationships and Finder URLs. */
function ssup_manage_category_term($action, $input) {
    $taxonomy = isset($input['taxonomy']) && is_string($input['taxonomy']) ? $input['taxonomy'] : '';
    $object = get_taxonomy($taxonomy);
    if (!isset(ssup_taxonomies()[$taxonomy]) || !$object) { return new WP_Error('ssup_taxonomy', 'Subgroup not found.'); }
    if (!current_user_can($object->cap->manage_terms)) { return new WP_Error('ssup_forbidden', 'You do not have permission to manage this option.', ['status' => 403]); }
    if (!in_array($action, ['add_term', 'save_term', 'delete_term'], true)) { return new WP_Error('ssup_action', 'Invalid action.'); }
    $id = isset($input['term_id']) && is_scalar($input['term_id']) ? absint($input['term_id']) : 0;
    $term = null;
    if ($action !== 'add_term') {
        $term = get_term($id, $taxonomy);
        if (!$term || is_wp_error($term)) { return new WP_Error('ssup_term', 'Option not found. Refresh the page.'); }
        $revision = isset($input['term_revision']) && is_string($input['term_revision']) ? $input['term_revision'] : '';
        if (!hash_equals(ssup_category_term_revision($term), $revision)) {
            return new WP_Error('ssup_conflict', 'This option has changed elsewhere. Refresh the page before saving again.', ['status' => 409]);
        }
    }
    if ($action === 'delete_term') {
        if (empty($input['confirm_delete'])) { return new WP_Error('ssup_confirm', 'Confirm that you want to delete this option.'); }
        if (!current_user_can($object->cap->delete_terms)) { return new WP_Error('ssup_forbidden', 'You do not have permission to delete this option.', ['status' => 403]); }
        $deleted = wp_delete_term($id, $taxonomy);
        if (is_wp_error($deleted)) { return $deleted; }
        if (!$deleted) { return new WP_Error('ssup_delete', 'Could not delete the option.'); }
        return ['taxonomy' => $taxonomy, 'term_id' => 0, 'message' => 'Option deleted. All ingredients have been kept.'];
    }
    $name = isset($input['term_name']) && is_string($input['term_name']) ? sanitize_text_field($input['term_name']) : '';
    if ($name === '' || mb_strlen($name) > 200) { return new WP_Error('ssup_name', 'Enter an option name of up to 200 characters.'); }
    $status = isset($input['filter_status']) && is_string($input['filter_status']) ? $input['filter_status'] : '';
    if (!in_array($status, ['ready', 'pending'], true)) { return new WP_Error('ssup_status', 'Select Ready or Pending.'); }
    $order = isset($input['filter_order']) && is_scalar($input['filter_order']) ? filter_var($input['filter_order'], FILTER_VALIDATE_INT) : false;
    if ($order === false || $order < 0) { return new WP_Error('ssup_order', 'Enter a whole number of zero or more.'); }
    $parent = isset($input['parent_id']) && is_scalar($input['parent_id']) ? filter_var($input['parent_id'], FILTER_VALIDATE_INT) : false;
    if ($parent === false || $parent < 0) { return new WP_Error('ssup_parent', 'Invalid parent option.'); }
    if ($parent) {
        $parent_term = get_term($parent, $taxonomy);
        if (!$parent_term || is_wp_error($parent_term)) { return new WP_Error('ssup_parent', 'Choose a parent in the same subgroup.'); }
        if ($term && ($parent === $id || in_array($parent, array_map('intval', get_term_children($id, $taxonomy)), true))) {
            return new WP_Error('ssup_cycle', 'An option cannot be its own parent or a child of one of its descendants.');
        }
    }
    $result = $term ? wp_update_term($id, $taxonomy, ['name' => $name, 'parent' => $parent]) : wp_insert_term($name, $taxonomy, ['parent' => $parent]);
    if (is_wp_error($result)) { return $result; }
    $id = (int) $result['term_id'];
    update_term_meta($id, 'ssup_filter_status', $status);
    update_term_meta($id, '_ssup_filter_status', 'field_ssup_filter_status');
    update_term_meta($id, 'ssup_filter_order', $order);
    update_term_meta($id, '_ssup_filter_order', 'field_ssup_filter_order');
    return ['taxonomy' => $taxonomy, 'term_id' => $id, 'message' => $term ? 'Option saved. The Finder is up to date.' : 'Option added. You can now select it in the ingredient editor.'];
}

function ssup_term_form_fields($taxonomy, $terms, $term = null) {
    $id = $term ? (int) $term->term_id : 0;
    $excluded = $id ? array_merge([$id], array_map('intval', get_term_children($id, $taxonomy))) : [];
    $status = $term && !ssup_term_ready($term) ? 'pending' : 'ready';
    $order = $term ? (int) get_term_meta($id, 'ssup_filter_order', true) : (count($terms) + 1) * 10;
    ?>
    <label class="ssup-term-name-field">Option name<input type="text" name="term_name" value="<?php echo esc_attr($term ? $term->name : ''); ?>" required maxlength="200" placeholder="e.g. Brightening"></label>
    <label>Parent option<select name="parent_id" required><option value="0">None — top level</option>
        <?php foreach (ssup_term_tree($terms) as $row) : $candidate = $row['term']; if (in_array((int) $candidate->term_id, $excluded, true)) { continue; } ?>
            <option value="<?php echo esc_attr($candidate->term_id); ?>" <?php selected($term ? (int) $term->parent : 0, (int) $candidate->term_id); ?>><?php echo esc_html(str_repeat('— ', $row['depth']) . $candidate->name); ?></option>
        <?php endforeach; ?>
    </select></label>
    <label>Status<select name="filter_status" required><option value="ready" <?php selected($status, 'ready'); ?>>Ready</option><option value="pending" <?php selected($status, 'pending'); ?>>Pending</option></select></label>
    <label class="ssup-order">Order<input type="number" name="filter_order" value="<?php echo esc_attr($order); ?>" min="0" step="1" required></label>
    <?php
}

function ssup_render_term_manager($taxonomy, $focus_id = 0, $force_open = false) {
    $terms = ssup_sorted_terms($taxonomy);
    $open_taxonomy = isset($_GET['focus_taxonomy']) && is_string($_GET['focus_taxonomy']) ? sanitize_key($_GET['focus_taxonomy']) : '';
    if (!$focus_id && isset($_GET['focus_term']) && is_scalar($_GET['focus_term'])) { $focus_id = absint($_GET['focus_term']); }
    $base = 'ssup-options-' . $taxonomy;
    ?>
    <details class="ssup-term-manager" id="<?php echo esc_attr($base); ?>" data-taxonomy="<?php echo esc_attr($taxonomy); ?>" <?php if ($force_open || $open_taxonomy === $taxonomy) { echo 'open'; } ?>>
        <summary><span>Manage options <span class="ssup-option-count"><?php echo esc_html(count($terms)); ?></span></span><span class="ssup-summary-hint">Add or edit options here</span></summary>
        <div class="ssup-term-manager-body">
            <p class="ssup-term-feedback" role="status" aria-live="polite" tabindex="-1"></p>
            <div class="ssup-term-add"><h3>Add a new option</h3>
                <form class="ssup-term-form" data-ssup-term-form data-form-key="add-<?php echo esc_attr($taxonomy); ?>" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php ssup_category_form_fields('add_term', '', $taxonomy); ssup_term_form_fields($taxonomy, $terms); ?>
                    <button class="button button-primary" type="submit">Add option</button>
                </form>
            </div>
            <?php if ($terms) : ?>
                <label class="ssup-term-search">Search options<input type="search" data-term-search placeholder="Search by name…" autocomplete="off"></label>
                <p class="ssup-search-empty" hidden>No matching options</p>
                <div class="ssup-term-list">
                <?php foreach (ssup_term_tree($terms) as $row) : $term = $row['term']; $id = (int) $term->term_id; ?>
                    <details class="ssup-term-item" id="ssup-term-<?php echo esc_attr($id); ?>" data-search-name="<?php echo esc_attr($term->name); ?>" style="--term-depth:<?php echo esc_attr(min(4, $row['depth'])); ?>" <?php if ($focus_id === $id) { echo 'open'; } ?>>
                        <summary><span class="ssup-term-label"><?php echo esc_html($term->name); ?></span><span class="ssup-term-status <?php echo ssup_term_ready($term) ? 'is-ready' : 'is-pending'; ?>"><?php echo ssup_term_ready($term) ? 'Ready' : 'Pending'; ?></span><span class="ssup-term-edit-label">Edit</span></summary>
                        <div class="ssup-term-editor">
                            <form class="ssup-term-form" data-ssup-term-form data-form-key="edit-<?php echo esc_attr($id); ?>" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                <?php ssup_category_form_fields('save_term', '', $taxonomy); ?>
                                <input type="hidden" name="term_id" value="<?php echo esc_attr($id); ?>">
                                <input type="hidden" name="term_revision" value="<?php echo esc_attr(ssup_category_term_revision($term)); ?>">
                                <?php ssup_term_form_fields($taxonomy, $terms, $term); ?>
                                <button class="button button-primary" type="submit">Save option</button>
                            </form>
                            <details class="ssup-term-delete"><summary>Delete this option</summary>
                                <p>Delete “<?php echo esc_html($term->name); ?>” and remove its links to ingredients? Child options will move up one level. Ingredients will be kept. This action cannot be undone.</p>
                                <form data-ssup-term-form data-form-key="delete-<?php echo esc_attr($id); ?>" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                    <?php ssup_category_form_fields('delete_term', '', $taxonomy); ?>
                                    <input type="hidden" name="term_id" value="<?php echo esc_attr($id); ?>">
                                    <input type="hidden" name="term_revision" value="<?php echo esc_attr(ssup_category_term_revision($term)); ?>">
                                    <input type="hidden" name="confirm_delete" value="1">
                                    <button class="button ssup-delete-button" type="submit">Confirm deletion</button>
                                </form>
                            </details>
                        </div>
                    </details>
                <?php endforeach; ?>
                </div>
            <?php else : ?><p class="ssup-no-options">No options yet. Use the form above to add the first one.</p><?php endif; ?>
        </div>
    </details>
    <?php
}

<?php
/** Template Name: Formulation Concepts */
defined('ABSPATH') || exit;
$available = !post_password_required() && function_exists('ssup_finder_state');
if ($available && ($_GET['ssup_fragment'] ?? '') === 'finder') {
    nocache_headers();
    header('X-Robots-Tag: noindex');
    get_template_part('template-parts/finder', null, ssup_finder_state());
    return;
}
if (!ssup_inner_open('ss-catalog ss-finder ss-formulations')) { return; }
ssup_inner_hero('concepts'); ?>
<div class="ss-wrap">
    <?php if ($available) { get_template_part('template-parts/finder', null, ssup_finder_state()); } ?>
    <p id="finder-status" class="screen-reader-text" role="status" aria-live="polite"></p>
</div>
<?php ssup_inner_close(); ?>

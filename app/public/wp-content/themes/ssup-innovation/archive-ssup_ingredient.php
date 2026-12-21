<?php
defined('ABSPATH') || exit;
// Give the enhanced Finder the same PHP markup as a normal GET, without the page chrome.
if (($_GET['ssup_fragment'] ?? '') === 'finder' && function_exists('ssup_finder_state')) {
    nocache_headers();
    header('X-Robots-Tag: noindex');
    get_template_part('template-parts/finder', null, ssup_finder_state());
    return;
}
get_header();
$landing = get_page_by_path('our-ingredients');
$intro = $landing && $landing->post_status === 'publish' && !$landing->post_password ? ssup_catalog_field('ssup_finder_intro', $landing->ID) : [];
?>
<main id="main-content" class="ss-home ss-catalog ss-finder">
    <?php get_template_part('template-parts/catalog/hero', null, $intro ?: ['heading'=>'Ingredient Finder']); ?>
    <div class="ss-wrap">
        <?php if (function_exists('ssup_finder_state')) :
            get_template_part('template-parts/finder', null, ssup_finder_state());
        else : ?>
            <p>The ingredient library is currently unavailable.</p>
        <?php endif; ?>
        <p id="finder-status" class="screen-reader-text" role="status" aria-live="polite" aria-atomic="true"></p>
    </div>
    <?php ssup_catalog_contact(); ?>
</main>
<?php get_footer(); ?>

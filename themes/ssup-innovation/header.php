<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php // Opt in before a cold stylesheet request can delay the incoming document. ?>
    <style>@media screen and (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}}</style>
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="ss-header">
    <div class="ss-wrap ss-headbar">
        <a class="ss-brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
            <?php echo wp_get_attachment_image((int) ssup_setting('logo'), 'medium', false, ['loading'=>'eager']) ?: esc_html(get_bloginfo('name')); ?>
        </a>
        <div class="ss-tools">
            <?php $search = ssup_setting('search'); ?>
            <?php if ($search) : ?>
                <a class="ss-search" aria-label="Search" href="<?php echo esc_url($search); ?>"><?php echo esc_html((string)ssup_setting('search_label')); ?></a>
            <?php else : ?>
                <form class="ss-search" role="search" action="<?php echo esc_url(home_url('/')); ?>" method="get" autocomplete="off">
                    <label>
                        <span class="screen-reader-text">Search</span>
                        <input type="search" name="s" autocomplete="off" enterkeyhint="search" placeholder="<?php echo esc_attr((string)ssup_setting('search_label')); ?>" required>
                    </label>
                    <button type="submit" aria-label="Submit search">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 12h16m-7-7 7 7-7 7"/>
                        </svg>
                    </button>
                </form>
            <?php endif; ?>
            <?php ssup_languages(); ?>
            <button class="ss-toggle" type="button" aria-expanded="false" aria-controls="site-navigation" aria-label="Menu"><span></span></button>
        </div>
    </div>
    <nav class="ss-nav" id="site-navigation" aria-label="Main navigation">
        <div class="ss-wrap">
            <?php if (has_nav_menu('main')) :
                wp_nav_menu(['theme_location'=>'main','container'=>false,'menu_class'=>'ss-main-menu','depth'=>2,'walker'=>new SSUP_Main_Menu()]);
            else : ?>
                <a href="<?php echo esc_url(ssup_theme_archive_url()); ?>">Our Ingredients</a>
            <?php endif; ?>
            <?php ssup_button(ssup_setting('contact'), 'ss-contact-link'); ?>
            <div class="ss-mobile-tools"><?php ssup_languages(); ?></div>
        </div>
    </nav>
</header>

<?php
defined('ABSPATH') || exit;

function ssup_setting($key) {
    return function_exists('get_field') ? get_field('ssup_' . $key, 'option') : null;
}

function ssup_picture($data, $class = '', $eager = false, $mobile_cover_height = 0) {
    $desktop = (int) (($data['image'] ?? 0) ?: ($data['mobile'] ?? 0));
    $mobile = (int) ($data['mobile'] ?? 0);
    if (!$desktop) { return; }
    $attrs = ['loading' => $eager ? 'eager' : 'lazy', 'decoding' => 'async'];
    if ($eager) { $attrs['fetchpriority'] = 'high'; }
    echo '<picture class="' . esc_attr($class) . '">';
    if (($mobile && $desktop !== $mobile) || $mobile_cover_height) {
        // A wide photograph cropped into a tall mobile section needs enough pixels for its height.
        $source_id = $mobile ?: $desktop;
        $src = wp_get_attachment_image_srcset($source_id, 'full') ?: wp_get_attachment_url($source_id);
        $meta = wp_get_attachment_metadata($source_id);
        $cover_width = !empty($meta['height']) ? (int) ceil($mobile_cover_height * $meta['width'] / $meta['height']) : 0;
        $sizes = $cover_width > 320 ? 'max(100vw, ' . $cover_width . 'px)' : '100vw';
        echo '<source media="(max-width: 700px)" srcset="' . esc_attr($src) . '" sizes="' . esc_attr($sizes) . '">';
    }
    echo wp_get_attachment_image($desktop, 'full', false, $attrs);
    echo '</picture>';
}

function ssup_button($link, $class = '', $icon = '') {
    if (empty($link['title'])) { return; }
    $url = esc_url($link['url'] ?? '');
    if ($url === '#') { $url = ''; }
    $target = ($link['target'] ?? '') === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '';
    $tag = $url ? 'a' : 'span';
    $attributes = $url ? 'href="' . $url . '"' . $target : 'aria-disabled="true"';
    echo '<' . $tag . ' class="ss-button ' . esc_attr($class) . '" ' . $attributes . '>' . esc_html($link['title']);
    if ($icon) { echo '<span aria-hidden="true">' . esc_html($icon) . '</span>'; }
    echo '</' . $tag . '>';
}

function ssup_intro($data, $tag = 'h2') {
    $tag = in_array($tag, ['h1', 'h2', 'h3'], true) ? $tag : 'h2';
    if (!empty($data['eyebrow'])) {
        echo '<p class="ss-eyebrow">' . esc_html($data['eyebrow']) . '</p>';
    }
    if (!empty($data['heading'])) {
        $intro = empty($data['intro']) ? '' : '<span>' . esc_html($data['intro']) . '</span>';
        echo "<$tag class=\"ss-title\">" . $intro . nl2br(esc_html($data['heading'])) . "</$tag>";
    }
    if (!empty($data['description'])) {
        echo '<p class="ss-lead">' . nl2br(esc_html($data['description'])) . '</p>';
    }
}

function ssup_carousel_controls($count, $arrows = false) {
    if ($count < 2) { return; }
    ?>
    <div class="ss-controls">
        <?php if ($arrows) : ?>
        <button type="button" data-prev aria-label="Previous slide">←</button>
        <button type="button" data-next aria-label="Next slide">→</button>
        <?php else : ?>
        <div class="ss-dots"></div>
        <?php endif; ?>
    </div>
    <?php
}

function ssup_home_layouts() {
    return ['hero','stats','awards','banner','ingredients','science','research','sustainability','updates','partners','faq','events','contact'];
}

function ssup_youtube_id($url) {
    $parts = wp_parse_url((string) $url);
    $host = strtolower($parts['host'] ?? '');
    $path = trim($parts['path'] ?? '', '/');
    $candidate = '';
    if ($host === 'youtu.be') {
        $candidate = $path;
    } elseif (in_array($host, ['www.youtube.com','youtube.com','m.youtube.com','www.youtube-nocookie.com'], true)) {
        parse_str($parts['query'] ?? '', $query);
        $candidate = $query['v'] ?? preg_replace('~^(embed|shorts)/~', '', $path);
    }
    return is_string($candidate) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $candidate) ? $candidate : '';
}

function ssup_languages() {
    $current = substr(get_locale(),0,2);
    echo '<div class="ss-languages">';
    foreach (['en','th'] as $key) {
        $url = ssup_setting($key);
        $attrs = $url ? 'href="' . esc_url($url) . '"' : 'aria-disabled="true"';
        if ($current === $key) { $attrs .= ' aria-current="true"'; }
        echo '<a ' . $attrs . '>' . esc_html(strtoupper($key)) . '</a>';
    }
    echo '</div>';
}

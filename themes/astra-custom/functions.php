<?php
// 부모 테마 + 커스텀 CSS 로드
add_action('wp_enqueue_scripts', function () {
    // 부모 테마 스타일
    wp_enqueue_style(
        'astra-parent',
        get_template_directory_uri() . '/style.css',
        [],
        wp_get_theme('astra')->get('Version')
    );
    // 자식 테마 커스텀 CSS (파일 변경 시 즉시 반영)
    $path = get_stylesheet_directory() . '/assets/css/custom.css';
    wp_enqueue_style(
        'astra-custom',
        get_stylesheet_directory_uri() . '/assets/css/custom.css',
        ['astra-parent'],
        file_exists($path) ? filemtime($path) : null
    );
});

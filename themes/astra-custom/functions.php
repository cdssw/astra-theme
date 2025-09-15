<?php
if (! defined('ABSPATH')) {
    exit;
}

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

/**
 * Rank Math 브레드크럼: article 안쪽, header.entry-header 바로 위(= astra_entry_top)
 * - 단일 글(post)에서만 출력
 * - 중복 방지(페이지 내 1회만)
 */
function parang_breadcrumbs_print_once_inside_article()
{
    static $printed = false;
    if ($printed) {
        return;
    }

    if (! is_singular('post')) {
        return;
    }                 // 단일 글만
    if (! function_exists('rank_math_the_breadcrumbs')) {   // Rank Math 로드 확인
        return;
    }

    echo '<nav class="site-breadcrumbs" aria-label="탐색 경로">';
    rank_math_the_breadcrumbs();
    echo '</nav>';

    $printed = true;
}

/* 핵심: <article> 오픈 직후(= header.entry-header 바로 위) */
add_action('astra_entry_top', 'parang_breadcrumbs_print_once_inside_article', 5);

/* 검색 페이지 본문 시작 ‘위’에 우리 H1을 삽입
   - Astra의 아카이브 레이아웃에서 상단 박스 자리에 들어갑니다. */
add_action('astra_primary_content_top', function () {
    if (! is_search()) return;

    echo '<header class="entry-header ast-archive-header">';
    echo '  <h1 class="entry-title ast-archive-title search-h1">검색 결과: ' . esc_html(get_search_query()) . '</h1>';
    echo '</header>';
}, 5);

add_action('init', function () {
    error_log('HIT:init ' . (is_admin() ? 'admin' : 'front'));
});






/**
 * 아스트라 기본 관련게시물 OFF 상태에서,
 * 기존 자리(기사 본문 아래, astra_entry_after)에 커스텀 관련게시물 출력
 */
add_action('wp', function () {
    // 출력 위치 선택: 환경에 맞게 하나만 사용하세요.
    add_action('astra_entry_content_after', 'parang_render_related_posts_custom', 10);
});

/**
 * 커스텀 관련게시물 렌더
 * - 썸네일 | (헤더+본문) 가로 레이아웃
 * - 아스트라 옵션을 일부 존중(개수/정렬/기반)
 */
function parang_render_related_posts_custom()
{
    if (! is_singular('post')) return;

    $post_id = get_the_ID();

    // 아스트라 옵션 일부 반영(없으면 기본값)
    $total_cnt = absint(function_exists('astra_get_option') ? astra_get_option('related-posts-total-count', 2) : 2);
    $total_cnt = max(1, $total_cnt);
    $based_on  = function_exists('astra_get_option') ? astra_get_option('related-posts-based-on', 'categories') : 'categories';
    $orderby   = function_exists('astra_get_option') ? astra_get_option('related-posts-orderby', 'date') : 'date';
    $order     = function_exists('astra_get_option') ? astra_get_option('related-posts-order', 'DESC') : 'DESC';

    // 기준 텀 수집
    $tax_key  = ('tags' === $based_on) ? 'tag__in' : 'category__in';
    $terms    = ('tags' === $based_on) ? get_the_tags($post_id) : get_the_category($post_id);
    $term_ids = ! empty($terms) && ! is_wp_error($terms) ? wp_list_pluck($terms, 'term_id') : [];

    // 쿼리
    $args = [
        'post_type'           => get_post_type($post_id),
        'post_status'         => 'publish',
        'posts_per_page'      => $total_cnt + 1, // 자기 자신 제외 여유분
        'orderby'             => $orderby,
        'order'               => $order,
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
        'fields'              => 'ids',
    ];
    if ($term_ids) $args[$tax_key] = $term_ids;

    $args = apply_filters('parang_related_posts_query_args', $args, $post_id);
    $q = new WP_Query($args);
    if (! $q->have_posts()) return;

    // 타이틀(원하시는 문구로 변경 가능)
    $heading_tag = apply_filters('parang_related_posts_heading_tag', 'h2');
    $title_text  = apply_filters('parang_related_posts_heading_text', '관련 게시물');

    echo '<div class="parang-related-posts ast-single-related-posts-container">';
    echo '  <div class="ast-related-posts-title-section">';
    echo '    <' . esc_attr($heading_tag) . ' class="ast-related-posts-title">' . esc_html($title_text) . '</' . esc_attr($heading_tag) . '>';
    echo '  </div>';
    echo '  <div class="parang-related-posts-wrapper">';

    $printed = 0;
    while ($q->have_posts() && $printed < $total_cnt) {
        $q->the_post();
        if (get_the_ID() === $post_id) continue; // 자기 자신 제외
        $printed++;

        echo '<article class="ast-related-post">'; // 간단 출력
        echo '  <div class="ast-related-posts-inner-section">';
        if (has_post_thumbnail()) {
            echo '    <div class="ast-related-post-content-thumb">';
        } else {
            echo '    <div class="ast-related-post-content">';
        }

        // 좌측: 썸네일
        if (has_post_thumbnail()) {
            echo '  <div class="ast-related-post-featured-section post-has-thumb">';
            echo '    <a class="post-thumb-link" href="' . esc_url(get_permalink()) . '">';
            echo          get_the_post_thumbnail(get_the_ID(), 'large', ['class' => 'post-image']);
            echo '    </a>';
            echo '  </div>';
        }

        // 우측: 헤더 + 본문
        echo '      <div class="ast-related-text-wrap">';
        echo '        <header class="entry-header related-entry-header">';
        echo '          <h3 class="ast-related-post-title entry-title"><a href="' . esc_url(get_permalink()) . '">' . esc_html(get_the_title()) . '</a></h3>';
        echo '        </header>';

        // 요약 20~30단어(원하면 조정)
        $excerpt = get_the_excerpt();
        if ($excerpt) {
            $excerpt = wp_trim_words(wp_strip_all_tags($excerpt), 28);
            echo '    <div class="entry-content clear"><p>' . esc_html($excerpt) . '</p></div>';
        }

        echo '      </div>'; // .ast-related-text-wrap
        echo '    </div>';   // .ast-related-post-content
        echo '  </div>';     // .ast-related-posts-inner-section
        echo '</article>';
    }
    wp_reset_postdata();

    echo '  </div>'; // .parang-related-posts-wrapper
    echo '</div>';   // .parang-related-posts
}

// 목록/아카이브 발췌 길이(단어 수) 조정
add_filter('excerpt_length', function ($length) {
    return 24; // 원하는 단어 수로 변경(예: 18~28 권장)
}, 999);

// 발췌 말줄임 기호(… 등) 변경
add_filter('excerpt_more', function ($more) {
    return '…';
}, 999);

/* 1-A) Astra 3.x 계열에서 자주 쓰이는 훅 */
add_filter('astra_pagination_args', function ($args) {
    $args['mid_size']  = 1;
    $args['end_size']  = 1;
    $args['prev_next'] = true;
    return $args;
}, 99);

/* 1-B) Astra 일부 템플릿에서 쓰는 래퍼 훅(존재 시만 동작) */
add_filter('astra_pagination_markup_args', function ($args) {
    if (isset($args['args']) && is_array($args['args'])) {
        $args['args']['mid_size']  = 1;
        $args['args']['end_size']  = 1;
        $args['args']['prev_next'] = true;
    }
    return $args;
}, 99);

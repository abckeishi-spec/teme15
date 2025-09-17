<?php
/**
 * Grant Insight Perfect - 1. Theme Setup File (Optimized)
 *
 * テーマの基本設定、スクリプト読込、ウィジェット、カスタマイザー、
 * パフォーマンス・セキュリティ最適化などを担当します。
 * 外部CDN依存を削除し、パフォーマンスを最適化しました。
 *
 * @package Grant_Insight_Perfect
 * @version 6.2.2
 */

// セキュリティチェック
if (!defined('ABSPATH')) {
    exit;
}

/**
 * テーマバージョン定数（重複チェック強化）
 */
if (!defined('GI_THEME_VERSION')) {
    $theme = wp_get_theme();
    define('GI_THEME_VERSION', $theme->get('Version') ?: '6.2.2');
}

/**
 * defer属性追加関数（重複チェック強化）
 */
if (!function_exists('gi_add_defer_attribute')) {
    function gi_add_defer_attribute($tag, $handle, $src) {
        // 管理画面では処理しない
        if (is_admin()) {
            return $tag;
        }
        
        // 既にdeferまたはasyncが付いている場合はスキップ
        if (strpos($tag, 'defer') !== false || strpos($tag, 'async') !== false) {
            return $tag;
        }
        
        // deferを追加するスクリプト
        $defer_scripts = array(
            'gi-main-js',
            'gi-frontend-js',
            'gi-mobile-menu',
            'ai-chatbot-js'
        );
        
        if (in_array($handle, $defer_scripts)) {
            return str_replace('<script ', '<script defer ', $tag);
        }
        
        return $tag;
    }
}

/**
 * テーマセットアップ
 */
function gi_setup() {
    // テーマサポート追加
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script'
    ));
    add_theme_support('custom-background');
    add_theme_support('custom-logo', array(
        'height'      => 250,
        'width'       => 250,
        'flex-width'  => true,
        'flex-height' => true,
    ));
    add_theme_support('menus');
    add_theme_support('customize-selective-refresh-widgets');
    add_theme_support('responsive-embeds');
    add_theme_support('align-wide');
    add_theme_support('wp-block-styles');
    
    // RSS フィード
    add_theme_support('automatic-feed-links');
    
    // 画像サイズ追加（CLS対策：固定サイズ）
    add_image_size('gi-card-thumb', 400, 300, true);
    add_image_size('gi-hero-thumb', 800, 600, true);
    add_image_size('gi-tool-logo', 120, 120, true);
    add_image_size('gi-banner', 1200, 400, true);
    add_image_size('gi-logo-sm', 80, 80, true); // ヘッダーロゴ用
    
    // 言語ファイル読み込み
    load_theme_textdomain('grant-insight', get_template_directory() . '/languages');
    
    // メニュー登録
    register_nav_menus(array(
        'primary' => 'メインメニュー',
        'footer' => 'フッターメニュー',
        'mobile' => 'モバイルメニュー'
    ));
}
add_action('after_setup_theme', 'gi_setup');

/**
 * 検索にカスタム投稿タイプを含める
 */
function gi_include_custom_post_types_in_search($query) {
    if (!is_admin() && $query->is_main_query()) {
        if ($query->is_search()) {
            $query->set('post_type', array('post', 'grant', 'tool', 'case_study', 'guide', 'grant_tip'));
        }
    }
}
add_action('pre_get_posts', 'gi_include_custom_post_types_in_search');

/**
 * 検索結果でカスタムフィールドも検索対象に含める（セキュリティ強化）
 */
function gi_extend_search_to_custom_fields($search, $wp_query) {
    global $wpdb;

    if (!is_search() || empty($search) || !$wp_query->is_main_query()) {
        return $search;
    }
    
    $search_term = $wp_query->query_vars['s'];
    if (!empty($search_term)) {
        // SQLインジェクション対策
        $search_term = esc_sql($wpdb->esc_like($search_term));
        
        $search .= $wpdb->prepare(
            " OR EXISTS (
                SELECT 1 FROM {$wpdb->postmeta} 
                WHERE {$wpdb->postmeta}.post_id = {$wpdb->posts}.ID 
                AND {$wpdb->postmeta}.meta_value LIKE %s
            )",
            '%' . $search_term . '%'
        );
    }
    
    return $search;
}
add_filter('posts_search', 'gi_extend_search_to_custom_fields', 500, 2);

/**
 * コンテンツ幅設定
 */
function gi_content_width() {
    $GLOBALS['content_width'] = apply_filters('gi_content_width', 1200);
}
add_action('after_setup_theme', 'gi_content_width', 0);

/**
 * 重複スクリプト削除（パフォーマンス最適化・改善版）
 */
function gi_remove_duplicate_scripts() {
    // 管理画面では処理しない
    if (is_admin()) {
        return;
    }
    
    // 重複しがちなスクリプトをチェック
    $duplicate_scripts = array(
        'jquery-ui-core',
        'jquery-ui-widget', 
        'jquery-ui-mouse',
        'jquery-effects-core'
    );
    
    foreach ($duplicate_scripts as $script) {
        if (wp_script_is($script, 'registered') && wp_script_is($script, 'enqueued')) {
            // 依存関係をチェックしてから削除
            $deps = wp_scripts()->registered[$script]->deps ?? array();
            if (empty($deps)) {
                wp_dequeue_script($script);
            }
        }
    }
    
    // Font Awesome重複チェック（改善版）
    global $wp_scripts;
    $fontawesome_handles = array();
    
    if (isset($wp_scripts->registered)) {
        foreach ($wp_scripts->registered as $handle => $script) {
            if (strpos($script->src, 'font-awesome') !== false || strpos($script->src, 'fontawesome') !== false) {
                $fontawesome_handles[] = $handle;
            }
        }
        
        // 最初のFont Awesomeのみ残す
        if (count($fontawesome_handles) > 1) {
            array_shift($fontawesome_handles); // 最初のものを保持
            foreach ($fontawesome_handles as $handle) {
                wp_dequeue_script($handle);
                wp_deregister_script($handle);
            }
        }
    }
}
add_action('wp_enqueue_scripts', 'gi_remove_duplicate_scripts', 100);

/**
 * スクリプト・スタイルの読み込み（最適化版・jQuery修正）
 */
function gi_enqueue_scripts() {
    // WordPressデフォルトのjQueryを使用（互換性向上）
    wp_enqueue_script('jquery');
    
    // jQueryマイグレーションを無効化（パフォーマンス向上）
    wp_deregister_script('jquery-migrate');
    
    // 最適化されたCSSファイル（外部CDN依存を削除）
    wp_enqueue_style('gi-optimized-css', get_template_directory_uri() . '/assets/css/optimized.css', array(), GI_THEME_VERSION);
    
    // Google Fonts（display=swapでパフォーマンス最適化）
    wp_enqueue_style('google-fonts-noto', 'https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@300;400;500;600;700&display=swap', array(), null);
    
    // インラインCSSでCLS対策（改善版）
    $inline_css = "
        /* CLS対策：固定サイズ */
        .gi-logo-container { 
            width: 80px; 
            height: 80px; 
            display: flex; 
            align-items: center; 
            justify-content: center;
        }
        .gi-logo-container img { 
            max-width: 100%; 
            height: auto; 
            width: auto;
            object-fit: contain;
        }
        /* モバイルメニュー対策 */
        .mobile-menu-overlay { 
            pointer-events: auto !important; 
        }
        .mobile-menu-toggle { 
            pointer-events: auto !important; 
            z-index: 9999; 
        }
        /* 画像の高さ予約 */
        .gi-card-thumb-wrapper {
            aspect-ratio: 4/3;
            overflow: hidden;
        }
        /* フォントの初期表示 */
        body {
            font-display: swap;
        }
    ";
    wp_add_inline_style('gi-optimized-css', $inline_css);
    
    // テーマスタイル
    wp_enqueue_style('gi-style', get_stylesheet_uri(), array('gi-optimized-css'), GI_THEME_VERSION);
    
    // メインJavaScript（最適化版）
    wp_enqueue_script(
        'gi-main-js', 
        get_template_directory_uri() . '/assets/js/main-optimized.js', 
        array('jquery'), 
        GI_THEME_VERSION, 
        true
    );
    
    // モバイルメニュー専用JavaScript
    if (wp_is_mobile() || !isset($_COOKIE['gi_is_mobile']) || $_COOKIE['gi_is_mobile'] === '1') {
        wp_enqueue_script(
            'gi-mobile-menu', 
            get_template_directory_uri() . '/assets/js/mobile-menu.js', 
            array('jquery'), 
            GI_THEME_VERSION, 
            true
        );
    }
    
    // AIチャットボット用の追加スクリプト（条件付き読み込み）
    if (is_page_template('page-ai-chat.php') || is_page('ai-chat')) {
        wp_enqueue_script(
            'ai-chatbot-js', 
            get_template_directory_uri() . '/assets/js/ai-chatbot.js', 
            array('jquery'), 
            GI_THEME_VERSION, 
            true
        );
        
        wp_localize_script('ai-chatbot-js', 'ai_chat_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ai_chat_action'),
            'strings' => array(
                'sending' => '送信中...',
                'error' => 'エラーが発生しました',
                'clear_confirm' => '会話履歴をクリアしてもよろしいですか？',
                'network_error' => 'ネットワークエラーが発生しました',
                'timeout_error' => 'タイムアウトしました'
            ),
            'settings' => array(
                'max_message_length' => 1000,
                'typing_indicator_delay' => 500
            )
        ));
    }
    
    // AJAX設定（最適化版）
    $ajax_data = array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('gi_ajax_nonce'),
        'homeUrl' => home_url('/'),
        'themeUrl' => get_template_directory_uri(),
        'uploadsUrl' => wp_upload_dir()['baseurl'],
        'isAdmin' => current_user_can('administrator'),
        'userId' => get_current_user_id(),
        'version' => GI_THEME_VERSION,
        'debug' => WP_DEBUG,
        'strings' => array(
            'loading' => '読み込み中...',
            'error' => 'エラーが発生しました',
            'noResults' => '結果が見つかりませんでした',
            'confirm' => '実行してもよろしいですか？',
            'saved' => '保存しました',
            'deleted' => '削除しました'
        )
    );
    
    // キャッシュ済みの設定を追加
    if (function_exists('gi_get_cached_stats')) {
        $ajax_data['cachedStats'] = gi_get_cached_stats();
    }
    
    wp_localize_script('gi-main-js', 'gi_ajax', $ajax_data);
    
    // 条件付きスクリプト読み込み
    if (is_singular() && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
    }
    
    // フロントページ専用スクリプト
    if (is_front_page() || is_home()) {
        wp_enqueue_script(
            'gi-frontend-js', 
            get_template_directory_uri() . '/assets/js/front-page.js', 
            array('gi-main-js'), 
            GI_THEME_VERSION, 
            true
        );
    }
    
    // 助成金アーカイブページ専用スクリプト
    if (is_post_type_archive('grant') || is_tax('grant_category') || is_tax('grant_prefecture')) {
        wp_enqueue_script(
            'gi-grant-archive-js',
            get_template_directory_uri() . '/assets/js/grant-archive.js',
            array('gi-main-js'),
            GI_THEME_VERSION,
            true
        );
    }
}
add_action('wp_enqueue_scripts', 'gi_enqueue_scripts');

/**
 * 管理画面用スクリプトの読み込み
 */
function gi_admin_enqueue_scripts($hook) {
    // 管理画面全体で使用するスタイル
    wp_enqueue_style(
        'gi-admin-style',
        get_template_directory_uri() . '/assets/css/admin.css',
        array(),
        GI_THEME_VERSION
    );
    
    // 特定のページでのみ読み込み
    if ('post.php' === $hook || 'post-new.php' === $hook) {
        global $post_type;
        if (in_array($post_type, array('grant', 'tool', 'grant_tip'))) {
            wp_enqueue_script(
                'gi-admin-post-js',
                get_template_directory_uri() . '/assets/js/admin-post.js',
                array('jquery'),
                GI_THEME_VERSION,
                true
            );
        }
    }
}
add_action('admin_enqueue_scripts', 'gi_admin_enqueue_scripts');

/**
 * script_loader_tagフィルターの適用（重複防止）
 */
remove_filter('script_loader_tag', 'gi_add_defer_attribute', 10);
remove_filter('script_loader_tag', 'gi_script_attributes', 10);

// 統合されたスクリプト属性フィルター
add_filter('script_loader_tag', function($tag, $handle, $src) {
    // 既に処理済みかチェック
    if (strpos($tag, 'defer') !== false || strpos($tag, 'async') !== false) {
        return $tag;
    }
    
    // 管理画面では処理しない
    if (is_admin()) {
        return $tag;
    }
    
    // deferを追加するスクリプト
    $defer_scripts = array(
        'gi-main-js',
        'gi-frontend-js',
        'gi-mobile-menu',
        'gi-grant-archive-js',
        'ai-chatbot-js'
    );
    
    // asyncを追加するスクリプト  
    $async_scripts = array(
        'google-analytics',
        'google-tag-manager'
    );
    
    if (in_array($handle, $defer_scripts)) {
        return str_replace('<script ', '<script defer ', $tag);
    }
    
    if (in_array($handle, $async_scripts)) {
        return str_replace('<script ', '<script async ', $tag);
    }
    
    return $tag;
}, 10, 3);

/**
 * プリロード設定（CLS対策・改善版）
 */
function gi_add_preload_links() {
    // 重要なフォントをプリロード
    ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@300;400;500;600;700&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@300;400;500;600;700&display=swap"></noscript>
    <?php
    
    // ロゴ画像をプリロード（CLS対策）
    $custom_logo_id = get_theme_mod('custom_logo');
    if ($custom_logo_id) {
        $logo_url = wp_get_attachment_image_url($custom_logo_id, 'gi-logo-sm');
        if ($logo_url) {
            echo '<link rel="preload" href="' . esc_url($logo_url) . '" as="image" type="image/png">' . "\n";
        }
    }
    
    // 重要なCSSをプリロード
    $critical_css = get_template_directory_uri() . '/assets/css/critical.css';
    if (file_exists(get_template_directory() . '/assets/css/critical.css')) {
        echo '<link rel="preload" href="' . esc_url($critical_css) . '" as="style">' . "\n";
    }
}
add_action('wp_head', 'gi_add_preload_links', 1);

/**
 * ウィジェットエリア登録
 */
function gi_widgets_init() {
    // メインサイドバー
    register_sidebar(array(
        'name'          => 'メインサイドバー',
        'id'            => 'sidebar-main',
        'description'   => 'メインサイドバーエリア',
        'before_widget' => '<div id="%1$s" class="widget %2$s mb-6">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="widget-title text-lg font-semibold mb-4 pb-2 border-b-2 border-emerald-500">',
        'after_title'   => '</h3>',
    ));
    
    // フッターエリア1
    register_sidebar(array(
        'name'          => 'フッターエリア1',
        'id'            => 'footer-1',
        'description'   => 'フッター左側エリア',
        'before_widget' => '<div id="%1$s" class="widget %2$s mb-6">',
        'after_widget'  => '</div>',
        'before_title'  => '<h4 class="widget-title text-white font-semibold mb-4">',
        'after_title'   => '</h4>',
    ));
    
    // フッターエリア2
    register_sidebar(array(
        'name'          => 'フッターエリア2',
        'id'            => 'footer-2',
        'description'   => 'フッター中央エリア',
        'before_widget' => '<div id="%1$s" class="widget %2$s mb-6">',
        'after_widget'  => '</div>',
        'before_title'  => '<h4 class="widget-title text-white font-semibold mb-4">',
        'after_title'   => '</h4>',
    ));
    
    // フッターエリア3
    register_sidebar(array(
        'name'          => 'フッターエリア3',
        'id'            => 'footer-3',
        'description'   => 'フッター右側エリア',
        'before_widget' => '<div id="%1$s" class="widget %2$s mb-6">',
        'after_widget'  => '</div>',
        'before_title'  => '<h4 class="widget-title text-white font-semibold mb-4">',
        'after_title'   => '</h4>',
    ));
}
add_action('widgets_init', 'gi_widgets_init');

/**
 * カスタマイザー設定
 */
function gi_customize_register($wp_customize) {
    // サイトカラー設定
    $wp_customize->add_section('gi_colors', array(
        'title' => 'サイトカラー',
        'priority' => 30,
    ));
    
    $wp_customize->add_setting('gi_primary_color', array(
        'default' => '#059669',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport' => 'postMessage'
    ));
    
    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'gi_primary_color', array(
        'label' => 'プライマリカラー',
        'section' => 'gi_colors',
    )));
    
    // パフォーマンス設定セクション
    $wp_customize->add_section('gi_performance', array(
        'title' => 'パフォーマンス設定',
        'priority' => 35,
    ));
    
    $wp_customize->add_setting('gi_lazy_loading', array(
        'default' => true,
        'sanitize_callback' => 'wp_validate_boolean',
    ));
    
    $wp_customize->add_control('gi_lazy_loading', array(
        'label' => 'Lazy Loading を有効にする',
        'section' => 'gi_performance',
        'type' => 'checkbox',
    ));
    
    // キャッシュ設定
    $wp_customize->add_setting('gi_enable_cache', array(
        'default' => true,
        'sanitize_callback' => 'wp_validate_boolean',
    ));
    
    $wp_customize->add_control('gi_enable_cache', array(
        'label' => 'キャッシュを有効にする',
        'section' => 'gi_performance',
        'type' => 'checkbox',
    ));
}
add_action('customize_register', 'gi_customize_register');

/**
 * カスタマイザーのライブプレビュー用JavaScript
 */
function gi_customize_preview_js() {
    wp_enqueue_script(
        'gi-customizer-preview',
        get_template_directory_uri() . '/assets/js/customizer-preview.js',
        array('customize-preview'),
        GI_THEME_VERSION,
        true
    );
}
add_action('customize_preview_init', 'gi_customize_preview_js');

/**
 * セキュリティ強化
 */
function gi_security_enhancements() {
    // WordPressバージョン情報を隠す
    remove_action('wp_head', 'wp_generator');
    
    // RSDリンクを削除
    remove_action('wp_head', 'rsd_link');
    
    // Windows Live Writerサポートを削除
    remove_action('wp_head', 'wlwmanifest_link');
    
    // 絵文字スクリプトを削除（パフォーマンス向上）
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
    
    // REST APIヘッダーを削除（必要に応じて）
    remove_action('wp_head', 'rest_output_link_wp_head');
    remove_action('wp_head', 'wp_oembed_add_discovery_links');
    remove_action('template_redirect', 'rest_output_link_header', 11);
    
    // XMLRPCを無効化
    add_filter('xmlrpc_enabled', '__return_false');
    
    // ファイルエディタへのアクセス制御（オプション）
    if (!defined('DISALLOW_FILE_EDIT') && !current_user_can('administrator')) {
        define('DISALLOW_FILE_EDIT', true);
    }
}
add_action('init', 'gi_security_enhancements');

/**
 * パフォーマンス最適化
 */
function gi_performance_optimizations() {
    // バージョン文字列を削除（キャッシュ対策）
    if (!is_admin()) {
        add_filter('script_loader_src', 'gi_remove_version_strings', 15, 1);
        add_filter('style_loader_src', 'gi_remove_version_strings', 15, 1);
    }
    
    // Gravatarにlazy loading追加
    add_filter('get_avatar', function($avatar) {
        if (strpos($avatar, 'loading=') === false) {
            $avatar = str_replace('src=', 'loading="lazy" src=', $avatar);
        }
        return $avatar;
    });
    
    // 画像にwidth/height属性を自動追加（CLS対策）
    add_filter('wp_get_attachment_image_attributes', function($attr, $attachment, $size) {
        if (empty($attr['width']) || empty($attr['height'])) {
            $image_meta = wp_get_attachment_metadata($attachment->ID);
            if (is_array($image_meta)) {
                if (isset($image_meta['sizes'][$size])) {
                    $attr['width'] = $image_meta['sizes'][$size]['width'];
                    $attr['height'] = $image_meta['sizes'][$size]['height'];
                } elseif (isset($image_meta['width'], $image_meta['height'])) {
                    $attr['width'] = $image_meta['width'];
                    $attr['height'] = $image_meta['height'];
                }
            }
        }
        return $attr;
    }, 10, 3);
    
    // DNS プリフェッチ
    add_action('wp_head', function() {
        echo '<link rel="dns-prefetch" href="//fonts.googleapis.com">' . "\n";
        echo '<link rel="dns-prefetch" href="//fonts.gstatic.com">' . "\n";
        echo '<link rel="dns-prefetch" href="//ajax.googleapis.com">' . "\n";
        
        // Google Analytics等を使用している場合
        if (defined('GA_TRACKING_ID')) {
            echo '<link rel="dns-prefetch" href="//www.google-analytics.com">' . "\n";
        }
    }, 1);
}
add_action('init', 'gi_performance_optimizations');

/**
 * バージョン文字列削除関数
 */
function gi_remove_version_strings($src) {
    if (strpos($src, 'ver=' . get_bloginfo('version'))) {
        $src = remove_query_arg('ver', $src);
    }
    return $src;
}

/**
 * 画像最適化フック
 */
function gi_optimize_images() {
    // Lazy Loading設定の確認
    $lazy_loading_enabled = get_theme_mod('gi_lazy_loading', true);
    
    if ($lazy_loading_enabled) {
        // すべての画像にloading="lazy"を追加
        add_filter('wp_get_attachment_image_attributes', function($attr, $attachment, $size) {
            if (!is_admin() && !wp_is_json_request()) {
                // ファーストビュー以外の画像にlazy loadingを適用
                if (!isset($attr['loading'])) {
                    $attr['loading'] = 'lazy';
                }
                // デコーディング属性も追加
                if (!isset($attr['decoding'])) {
                    $attr['decoding'] = 'async';
                }
            }
            return $attr;
        }, 10, 3);
    }
    
    // カスタムロゴの最適化
    add_filter('get_custom_logo', function($html) {
        if (empty($html)) return $html;
        
        // CLSを防ぐためloading="eager"を設定
        $html = str_replace('loading="lazy"', 'loading="eager"', $html);
        $html = str_replace('<img ', '<img loading="eager" decoding="sync" ', $html);
        
        return $html;
    });
}
add_action('init', 'gi_optimize_images');

/**
 * モバイルメニュー修正用CSS追加（改善版）
 */
function gi_mobile_menu_fix() {
    ?>
    <style id="gi-mobile-menu-fix">
    /* モバイルメニュー修正 */
    .mobile-menu-overlay {
        pointer-events: auto !important;
        touch-action: auto !important;
    }
    
    .mobile-menu-toggle,
    .mobile-menu-toggle * {
        pointer-events: auto !important;
        cursor: pointer !important;
    }
    
    .mobile-menu-container {
        pointer-events: auto !important;
    }
    
    .mobile-menu-container a,
    .mobile-menu-container button,
    .mobile-menu-container input {
        pointer-events: auto !important;
    }
    
    /* ヘッダー安定化 */
    .site-header {
        min-height: 80px;
    }
    
    .gi-logo-container {
        width: 80px !important;
        height: 80px !important;
    }
    
    /* スムーズスクロール */
    @media (prefers-reduced-motion: no-preference) {
        html {
            scroll-behavior: smooth;
        }
    }
    </style>
    <?php
}
add_action('wp_head', 'gi_mobile_menu_fix', 999);

/**
 * 緊急時のCSS/JS修正用フック
 */
function gi_emergency_fixes() {
    // 緊急時にすべてのカスタムJS/CSSを無効化するオプション
    if (isset($_GET['gi_safe_mode']) && $_GET['gi_safe_mode'] === '1' && current_user_can('administrator')) {
        // カスタムスクリプトを削除
        remove_action('wp_enqueue_scripts', 'gi_enqueue_scripts');
        
        // セーフモードCSS読み込み
        add_action('wp_enqueue_scripts', function() {
            wp_enqueue_style('gi-safe-mode', get_template_directory_uri() . '/assets/css/safe-mode.css', array(), GI_THEME_VERSION);
        });
        
        // 管理者に通知
        add_action('wp_footer', function() {
            echo '<div style="position:fixed;bottom:20px;right:20px;background:#ff0000;color:#fff;padding:10px;z-index:99999;">セーフモード有効</div>';
        });
    }
}
add_action('wp_head', 'gi_emergency_fixes', 1);

/**
 * 管理画面での設定パネル追加
 */
function gi_admin_menu() {
    add_theme_page(
        'Grant Insight 設定',
        'テーマ設定',
        'manage_options',
        'gi-settings',
        'gi_settings_page'
    );
}
add_action('admin_menu', 'gi_admin_menu');

/**
 * 設定ページのHTML
 */
function gi_settings_page() {
    // キャッシュクリア処理
    if (isset($_POST['clear_cache']) && wp_verify_nonce($_POST['gi_cache_nonce'], 'gi_clear_cache')) {
        if (function_exists('gi_clear_performance_cache')) {
            gi_clear_performance_cache();
            echo '<div class="notice notice-success"><p>キャッシュをクリアしました。</p></div>';
        }
    }
    ?>
    <div class="wrap">
        <h1>Grant Insight Perfect 設定</h1>
        
        <div class="notice notice-info">
            <p><strong>パフォーマンス最適化が適用されました（v<?php echo GI_THEME_VERSION; ?>）</strong></p>
            <ul style="list-style: disc; margin-left: 20px;">
                <li>✅ JavaScript重複削除</li>
                <li>✅ CLS（レイアウトシフト）対策</li>
                <li>✅ モバイルメニュー修正</li>
                <li>✅ 画像最適化（Lazy Loading）</li>
                <li>✅ セキュリティ強化</li>
                <li>✅ キャッシュ機能</li>
            </ul>
        </div>
        
        <div class="card" style="max-width: 600px; padding: 20px; background: #fff; margin-top: 20px;">
            <h2>キャッシュ管理</h2>
            <form method="post">
                <?php wp_nonce_field('gi_clear_cache', 'gi_cache_nonce'); ?>
                <p>サイトのキャッシュをクリアして、最新の情報を表示します。</p>
                <button type="submit" name="clear_cache" class="button button-primary">キャッシュをクリア</button>
            </form>
        </div>
        
        <div class="card" style="max-width: 600px; padding: 20px; background: #fff; margin-top: 20px;">
            <h2>緊急時対応</h2>
            <p>問題が発生した場合は、以下のURLでセーフモードを有効化できます：</p>
            <code style="display: block; padding: 10px; background: #f0f0f0; margin: 10px 0;">
                <?php echo home_url('/?gi_safe_mode=1'); ?>
            </code>
            <p class="description">※ 管理者のみ使用可能です</p>
        </div>
        
        <div class="card" style="max-width: 600px; padding: 20px; background: #fff; margin-top: 20px;">
            <h2>パフォーマンステスト</h2>
            <p>以下のツールでサイトの速度をテストしてください：</p>
            <ul style="list-style: disc; margin-left: 20px;">
                <li><a href="https://pagespeed.web.dev/" target="_blank">Google PageSpeed Insights</a></li>
                <li><a href="https://gtmetrix.com/" target="_blank">GTmetrix</a></li>
                <li><a href="https://webpagetest.org/" target="_blank">WebPageTest</a></li>
            </ul>
        </div>
        
        <div class="card" style="max-width: 600px; padding: 20px; background: #fff; margin-top: 20px;">
            <h2>開発者向け情報</h2>
            <div class="notice notice-success inline">
                <p><strong>テーマエディターは利用可能です</strong></p>
                <p>「外観 > テーマエディター」からファイルの編集が可能です。</p>
                <p>本番環境では、セキュリティのためFTPやSSHでの編集を推奨します。</p>
            </div>
            
            <?php if (WP_DEBUG): ?>
            <div style="margin-top: 20px;">
                <h3>デバッグ情報</h3>
                <ul style="list-style: disc; margin-left: 20px;">
                    <li>PHP Version: <?php echo PHP_VERSION; ?></li>
                    <li>WordPress Version: <?php echo get_bloginfo('version'); ?></li>
                    <li>Theme Version: <?php echo GI_THEME_VERSION; ?></li>
                    <li>Memory Limit: <?php echo WP_MEMORY_LIMIT; ?></li>
                    <li>Max Execution Time: <?php echo ini_get('max_execution_time'); ?>s</li>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

// エラーハンドリングとログ出力
if (WP_DEBUG) {
    error_log('Grant Insight Perfect theme setup completed - Version: ' . GI_THEME_VERSION);
}

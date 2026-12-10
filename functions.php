<?php
/** Theme setup and presentation helpers. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once get_template_directory() . '/inc/class-iao-reading-widget.php';
require_once get_template_directory() . '/inc/updates.php';
require_once get_template_directory() . '/inc/books.php';

function iao_widgets() {
    register_sidebar( array(
        'name' => __( 'Journal Sidebar', 'ink-and-ornament' ),
        'id' => 'journal-sidebar',
        'description' => __( 'Add text, images, Currently Reading, archives, or other widgets. Drag them into your preferred order.', 'ink-and-ornament' ),
        'before_widget' => '<section id="%1$s" class="margin-section sidebar-widget %2$s">',
        'after_widget' => '</section>',
        'before_title' => '<h2 class="widget-title">',
        'after_title' => '</h2>',
    ) );
    register_widget( 'IAO_Reading_Widget' );
}
add_action( 'widgets_init', 'iao_widgets' );

function iao_widget_editor_assets( $hook = '' ) {
    if ( $hook && ! in_array( $hook, array( 'widgets.php', 'customize.php' ), true ) ) { return; }
    wp_enqueue_media();
    wp_enqueue_script( 'iao-widget-editor', get_template_directory_uri() . '/assets/widget-editor.js', array( 'media-views' ), wp_get_theme()->get( 'Version' ), true );
    wp_localize_script( 'iao-widget-editor', 'iaoWidgetLabels', array(
        'title' => __( 'Choose a book cover', 'ink-and-ornament' ),
        'button' => __( 'Use this cover', 'ink-and-ornament' ),
    ) );
}
add_action( 'admin_enqueue_scripts', 'iao_widget_editor_assets' );
add_action( 'customize_controls_enqueue_scripts', 'iao_widget_editor_assets' );

function iao_setup() {
    load_theme_textdomain( 'ink-and-ornament', get_template_directory() . '/languages' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
    add_theme_support( 'editor-styles' );
    add_editor_style( array( 'assets/fonts.css', 'editor-style.css' ) );
    register_nav_menus( array( 'primary' => __( 'Masthead navigation', 'ink-and-ornament' ) ) );
    $GLOBALS['content_width'] = 560;
}
add_action( 'after_setup_theme', 'iao_setup' );

function iao_assets() {
    wp_enqueue_style( 'iao-fonts', get_template_directory_uri() . '/assets/fonts.css', array(), wp_get_theme()->get( 'Version' ) );
    wp_enqueue_style( 'iao-style', get_stylesheet_uri(), array( 'iao-fonts' ), wp_get_theme()->get( 'Version' ) );
    if ( is_home() ) {
        wp_enqueue_script( 'iao-journal-lines', get_template_directory_uri() . '/assets/journal-lines.js', array(), wp_get_theme()->get( 'Version' ), true );
    }
    // WordPress's own local script supplies accessible threaded-comment replies.
    if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
        wp_enqueue_script( 'comment-reply' );
    }
}
add_action( 'wp_enqueue_scripts', 'iao_assets' );

function iao_quiet_frontend() {
    // Avoid WordPress's remote emoji assets. Unicode still renders normally.
    remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
    remove_action( 'wp_print_styles', 'print_emoji_styles' );
    remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
    // Trim head tags that advertise the site to outside services but do nothing for readers.
    remove_action( 'wp_head', 'wp_generator' );
    remove_action( 'wp_head', 'rsd_link' );
    remove_action( 'wp_head', 'wlwmanifest_link' );
    remove_action( 'wp_head', 'wp_shortlink_wp_head' );
    remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
    remove_action( 'wp_head', 'wp_oembed_add_host_js' );
}
add_action( 'init', 'iao_quiet_frontend' );

/** Send only this site's origin (never full page addresses) when a reader follows an outside link. */
function iao_referrer_policy() {
    echo '<meta name="referrer" content="strict-origin-when-cross-origin">' . "\n";
}
add_action( 'wp_head', 'iao_referrer_policy', 1 );

/** No X-Pingback header: pingbacks are not displayed by this theme. */
function iao_remove_pingback_header( $headers ) {
    unset( $headers['X-Pingback'] );
    return $headers;
}
add_filter( 'wp_headers', 'iao_remove_pingback_header' );

/**
 * One-time update for sites that used an earlier version of this theme.
 * WordPress keeps theme settings saved before an update, so the older
 * "newest entry in full" mode and black-and-white images would otherwise
 * override the new defaults. Runs once; later Customizer choices are kept.
 */
function iao_upgrade_settings() {
    if ( version_compare( (string) get_theme_mod( 'iao_settings_version', '0' ), '1.5.3', '>=' ) ) { return; }
    if ( 'full' !== get_theme_mod( 'iao_home_mode', 'full' ) ) { set_theme_mod( 'iao_home_mode', 'full' ); }
    if ( get_theme_mod( 'iao_grayscale', false ) ) { set_theme_mod( 'iao_grayscale', false ); }
    set_theme_mod( 'iao_settings_version', '1.5.3' );
}
add_action( 'after_setup_theme', 'iao_upgrade_settings', 20 );

/** Posts per page on the blog page, set in the Customizer (default 10). */
function iao_home_posts_per_page( $query ) {
    if ( is_admin() || ! $query->is_main_query() || ! $query->is_home() ) { return; }
    $query->set( 'posts_per_page', iao_sanitize_per_page( get_theme_mod( 'iao_posts_per_page', 10 ) ) );
}
add_action( 'pre_get_posts', 'iao_home_posts_per_page' );

function iao_sanitize_mode( $value ) {
    return in_array( $value, array( 'latest', 'full', 'excerpts' ), true ) ? $value : 'full';
}
function iao_sanitize_per_page( $value ) {
    return max( 1, min( 50, absint( $value ) ) );
}
function iao_sanitize_palette( $value ) {
    return array_key_exists( $value, iao_palettes() ) ? $value : 'library';
}
function iao_sanitize_featured( $value ) {
    return in_array( $value, array( 'wide', 'cover' ), true ) ? $value : 'cover';
}
function iao_sanitize_title_spacing( $value ) {
    return 'original' === $value ? 'original' : 'optical';
}
function iao_palettes() {
    return array(
        'original' => __( 'Original — white paper, black ink', 'ink-and-ornament' ),
        'vellum'   => __( 'Vellum — warm cream, oxblood accents', 'ink-and-ornament' ),
        'library'  => __( 'Library — soft ivory, deep green accents', 'ink-and-ornament' ),
    );
}
function iao_customize( $manager ) {
    $manager->add_section( 'iao_reading', array( 'title' => __( 'Ink & Ornament', 'ink-and-ornament' ), 'priority' => 35 ) );
    $manager->add_setting( 'iao_home_mode', array( 'default' => 'full', 'sanitize_callback' => 'iao_sanitize_mode' ) );
    $manager->add_control( 'iao_home_mode', array(
        'section' => 'iao_reading', 'type' => 'select', 'label' => __( 'Posts on the blog page', 'ink-and-ornament' ),
        'choices' => array(
            'full' => __( 'Every entry in full', 'ink-and-ornament' ),
            'latest' => __( 'Newest entry in full; older entries as excerpts', 'ink-and-ornament' ),
            'excerpts' => __( 'Every entry as an excerpt', 'ink-and-ornament' ),
        ),
    ) );
    $manager->add_setting( 'iao_posts_per_page', array( 'default' => 10, 'sanitize_callback' => 'iao_sanitize_per_page' ) );
    $manager->add_control( 'iao_posts_per_page', array(
        'section' => 'iao_reading', 'type' => 'number', 'label' => __( 'Posts per blog page', 'ink-and-ornament' ),
        'input_attrs' => array( 'min' => 1, 'max' => 50, 'step' => 1 ),
    ) );
    $manager->add_setting( 'iao_title_spacing', array( 'default' => 'optical', 'sanitize_callback' => 'iao_sanitize_title_spacing' ) );
    $manager->add_control( 'iao_title_spacing', array(
        'section' => 'iao_reading', 'type' => 'radio', 'label' => __( 'Four-line title spacing', 'ink-and-ornament' ),
        'choices' => array(
            'optical' => __( 'Optically spaced', 'ink-and-ornament' ),
            'original' => __( 'Original spacing', 'ink-and-ornament' ),
        ),
    ) );
    $manager->add_setting( 'iao_palette', array( 'default' => 'library', 'sanitize_callback' => 'iao_sanitize_palette' ) );
    $manager->add_control( 'iao_palette', array( 'section' => 'iao_reading', 'type' => 'radio', 'label' => __( 'Paper and ink', 'ink-and-ornament' ), 'choices' => iao_palettes() ) );
    $manager->add_setting( 'iao_featured_style', array( 'default' => 'cover', 'sanitize_callback' => 'iao_sanitize_featured' ) );
    $manager->add_control( 'iao_featured_style', array(
        'section' => 'iao_reading', 'type' => 'radio', 'label' => __( 'Featured images', 'ink-and-ornament' ),
        'choices' => array(
            'wide' => __( 'Full column width (photographs)', 'ink-and-ornament' ),
            'cover' => __( 'Centered book cover with a soft shadow', 'ink-and-ornament' ),
        ),
    ) );
    $manager->add_setting( 'iao_drop_cap', array( 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ) );
    $manager->add_control( 'iao_drop_cap', array( 'section' => 'iao_reading', 'type' => 'checkbox', 'label' => __( 'Begin each entry with a large initial letter', 'ink-and-ornament' ) ) );
    $manager->add_setting( 'iao_grayscale', array( 'default' => false, 'sanitize_callback' => 'wp_validate_boolean' ) );
    $manager->add_control( 'iao_grayscale', array( 'section' => 'iao_reading', 'type' => 'checkbox', 'label' => __( 'Show featured images in black and white', 'ink-and-ornament' ) ) );
    $manager->add_setting( 'iao_folio_left', array( 'default' => iao_folio_default( 'left' ), 'sanitize_callback' => 'sanitize_text_field' ) );
    $manager->add_control( 'iao_folio_left', array( 'section' => 'iao_reading', 'type' => 'text', 'label' => __( 'Masthead top line, left', 'ink-and-ornament' ), 'description' => __( 'Leave both sides empty to hide the line.', 'ink-and-ornament' ) ) );
    $manager->add_setting( 'iao_folio_right', array( 'default' => iao_folio_default( 'right' ), 'sanitize_callback' => 'sanitize_text_field' ) );
    $manager->add_control( 'iao_folio_right', array( 'section' => 'iao_reading', 'type' => 'text', 'label' => __( 'Masthead top line, right', 'ink-and-ornament' ) ) );
}
add_action( 'customize_register', 'iao_customize' );

function iao_folio_default( $side ) {
    return 'left' === $side ? __( 'A commonplace book', 'ink-and-ornament' ) : __( 'Notes on reading & other matters', 'ink-and-ornament' );
}
function iao_folio_text( $side ) {
    return (string) get_theme_mod( 'iao_folio_' . $side, iao_folio_default( $side ) );
}

function iao_body_classes( $classes ) {
    if ( get_theme_mod( 'iao_grayscale', false ) ) { $classes[] = 'iao-monochrome'; }
    $classes[] = 'iao-palette-' . iao_sanitize_palette( get_theme_mod( 'iao_palette', 'library' ) );
    if ( 'cover' === iao_sanitize_featured( get_theme_mod( 'iao_featured_style', 'cover' ) ) ) { $classes[] = 'iao-featured-cover'; }
    if ( get_theme_mod( 'iao_drop_cap', true ) ) { $classes[] = 'iao-drop-cap'; }
    $classes[] = 'iao-title-' . iao_sanitize_title_spacing( get_theme_mod( 'iao_title_spacing', 'optical' ) );
    return $classes;
}
add_filter( 'body_class', 'iao_body_classes' );

/** Editable public text file; stored outside the theme to survive updates. */
function iao_lines_location() {
    $upload = wp_upload_dir( null, false );
    $path = $upload['basedir'] . '/ink-and-ornament/journal-lines.txt';
    if ( empty( $upload['error'] ) && is_readable( $path ) ) {
        return array( 'path' => $path, 'url' => $upload['baseurl'] . '/ink-and-ornament/journal-lines.txt' );
    }
    return array( 'path' => get_theme_file_path( 'journal-lines.txt' ), 'url' => get_theme_file_uri( 'journal-lines.txt' ) );
}

function iao_lines_text() {
    $location = iao_lines_location();
    $handle = @fopen( $location['path'], 'rb' );
    if ( false === $handle ) { return ''; }
    flock( $handle, LOCK_SH );
    $text = stream_get_contents( $handle, 102400 );
    flock( $handle, LOCK_UN );
    fclose( $handle );
    return is_string( $text ) ? wp_check_invalid_utf8( $text ) : '';
}

function iao_random_journal_line() {
    $text = preg_replace( '/^\x{FEFF}/u', '', iao_lines_text() );
    $lines = preg_split( '/\R/u', $text );
    $lines = array_values( array_filter( array_map( 'trim', $lines ? $lines : array() ), 'strlen' ) );
    return $lines ? $lines[ wp_rand( 0, count( $lines ) - 1 ) ] : __( 'The journal', 'ink-and-ornament' );
}

function iao_save_journal_lines( $text ) {
    $upload = wp_upload_dir( null, false );
    if ( ! empty( $upload['error'] ) ) { return new WP_Error( 'iao_uploads', $upload['error'] ); }
    $directory = $upload['basedir'] . '/ink-and-ornament';
    if ( ! wp_mkdir_p( $directory ) ) {
        return new WP_Error( 'iao_directory', __( 'The lines file could not be saved. Check that your WordPress uploads folder is writable.', 'ink-and-ornament' ) );
    }
    $text = sanitize_textarea_field( $text );
    $text = str_replace( array( "\r\n", "\r" ), "\n", $text );
    if ( strlen( $text ) > 102400 ) {
        return new WP_Error( 'iao_too_long', __( 'Keep the lines file under 100 KB.', 'ink-and-ornament' ) );
    }
    if ( false === @file_put_contents( $directory . '/journal-lines.txt', $text, LOCK_EX ) ) {
        return new WP_Error( 'iao_write', __( 'The lines file could not be saved. Check that the file is writable.', 'ink-and-ornament' ) );
    }
    return true;
}

function iao_initialize_journal_lines() {
    $upload = wp_upload_dir( null, false );
    if ( empty( $upload['error'] ) && ! file_exists( $upload['basedir'] . '/ink-and-ornament/journal-lines.txt' ) ) {
        $defaults = get_theme_file_path( 'journal-lines.txt' );
        if ( is_readable( $defaults ) ) {
            iao_save_journal_lines( file_get_contents( $defaults ) );
        }
    }
}
add_action( 'after_switch_theme', 'iao_initialize_journal_lines' );
add_action( 'admin_init', 'iao_initialize_journal_lines' );

function iao_process_journal_lines() {
    if ( ! isset( $_GET['page'], $_POST['iao_save_lines'] ) || 'iao-journal-lines' !== $_GET['page'] ) { return; }
    if ( ! current_user_can( 'edit_theme_options' ) ) {
        wp_die( esc_html__( 'You cannot edit these lines.', 'ink-and-ornament' ), 403 );
    }
    // Check and write before the dashboard sends headers or HTML.
    check_admin_referer( 'iao_save_lines' );
    $GLOBALS['iao_lines_save_result'] = iao_save_journal_lines( isset( $_POST['iao_lines'] ) && is_string( $_POST['iao_lines'] ) ? wp_unslash( $_POST['iao_lines'] ) : '' );
}
add_action( 'admin_init', 'iao_process_journal_lines' );

function iao_lines_menu() {
    add_theme_page( __( 'Journal Lines', 'ink-and-ornament' ), __( 'Journal Lines', 'ink-and-ornament' ), 'edit_theme_options', 'iao-journal-lines', 'iao_lines_admin' );
}
add_action( 'admin_menu', 'iao_lines_menu' );

function iao_lines_admin() {
    if ( ! current_user_can( 'edit_theme_options' ) ) { return; }
    $result = isset( $GLOBALS['iao_lines_save_result'] ) ? $GLOBALS['iao_lines_save_result'] : null;
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Journal Lines', 'ink-and-ornament' ); ?></h1>
        <?php if ( null !== $result ) : ?>
            <div class="notice <?php echo is_wp_error( $result ) ? 'notice-error' : 'notice-success'; ?>"><p><?php echo esc_html( is_wp_error( $result ) ? $result->get_error_message() : __( 'Your lines have been saved.', 'ink-and-ornament' ) ); ?></p></div>
        <?php endif; ?>
        <p><?php esc_html_e( 'One possible heading per line. Add, change, or remove any line below. Blank lines are ignored.', 'ink-and-ornament' ); ?></p>
        <form method="post">
            <?php wp_nonce_field( 'iao_save_lines' ); ?>
            <p><label for="iao-lines"><strong><?php esc_html_e( 'Possible headings', 'ink-and-ornament' ); ?></strong></label></p>
            <textarea id="iao-lines" name="iao_lines" rows="17" class="large-text code" aria-describedby="iao-lines-help"><?php echo esc_textarea( iao_lines_text() ); ?></textarea>
            <p id="iao-lines-help" class="description"><?php esc_html_e( 'A heading is chosen at random when someone opens the journal. The same heading can appear again. An empty list displays “The journal”. Your saved list stays in place when the theme is updated.', 'ink-and-ornament' ); ?></p>
            <?php submit_button( __( 'Save lines', 'ink-and-ornament' ), 'primary', 'iao_save_lines' ); ?>
        </form>
    </div>
    <?php
}

function iao_blog_url() {
    $page = (int) get_option( 'page_for_posts' );
    return $page ? get_permalink( $page ) : home_url( '/' );
}
function iao_fallback_menu() {
    echo '<ul class="masthead-menu"><li><a href="' . esc_url( iao_blog_url() ) . '">' . esc_html__( 'Latest entries', 'ink-and-ornament' ) . '</a></li>';
    wp_list_pages( array( 'title_li' => '', 'depth' => 1, 'exclude' => (string) get_option( 'page_for_posts' ) ) );
    echo '</ul>';
}

function iao_masthead_title() {
    $title = get_bloginfo( 'name' );
    if ( preg_match( '/^Whatever\s+the Opposite of\s+a Chinese Finger Trap\s+Is$/iu', trim( $title ) ) ) {
        echo '<span class="masthead-title-stack">';
        echo '<span class="masthead-title-first" aria-hidden="true">';
        foreach ( str_split( 'Whatever' ) as $letter ) { echo '<span>' . esc_html( $letter ) . '</span>'; }
        echo '</span>';
        echo '<span class="masthead-title-second">' . esc_html__( 'the Opposite of', 'ink-and-ornament' ) . '</span>';
        echo '<span class="masthead-title-third">' . esc_html__( 'a Chinese Finger Trap', 'ink-and-ornament' ) . '</span>';
        echo '<span class="masthead-title-last"><span>' . esc_html__( 'Is', 'ink-and-ornament' ) . '</span></span>';
        echo '</span>';
    } else {
        echo '<span class="masthead-title-general">' . esc_html( $title ) . '</span>';
    }
}
function iao_full_entry( $position ) {
    if ( is_singular() ) { return true; }
    if ( ! is_home() ) { return false; }
    $mode = iao_sanitize_mode( get_theme_mod( 'iao_home_mode', 'full' ) );
    return 'full' === $mode || ( 'latest' === $mode && 0 === $position && ! is_paged() );
}

// A local, avatar-free comment layout: no Gravatar requests.
function iao_comment( $comment, $args, $depth ) {
    if ( 'pingback' === $comment->comment_type || 'trackback' === $comment->comment_type ) {
        return;
    }
    ?>
    <li <?php comment_class(); ?> id="comment-<?php comment_ID(); ?>">
    <article id="div-comment-<?php comment_ID(); ?>" class="comment-body">
        <header class="comment-meta">
            <span class="comment-author"><?php echo esc_html( get_comment_author( $comment ) ); ?></span>
            <a href="<?php echo esc_url( get_comment_link( $comment ) ); ?>"><time datetime="<?php comment_time( 'c' ); ?>"><?php echo esc_html( get_comment_date() ); ?></time></a>
        </header>
        <?php if ( '0' === $comment->comment_approved ) : ?><p class="moderation-note"><?php esc_html_e( 'Your comment is awaiting moderation.', 'ink-and-ornament' ); ?></p><?php endif; ?>
        <div class="comment-content"><?php comment_text(); ?></div>
        <?php comment_reply_link( array_merge( $args, array( 'depth' => $depth, 'max_depth' => $args['max_depth'] ) ) ); ?>
    </article>
    <?php
}

<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main-content"><?php esc_html_e( 'Skip to content', 'ink-and-ornament' ); ?></a>
<div class="paper">
    <header class="masthead">
        <?php $folio_left = iao_folio_text( 'left' ); $folio_right = iao_folio_text( 'right' ); ?>
        <?php if ( '' !== $folio_left || '' !== $folio_right ) : ?>
            <div class="masthead-folio"><span><?php echo esc_html( $folio_left ); ?></span><span><?php echo esc_html( $folio_right ); ?></span></div>
        <?php else : ?>
            <div class="masthead-folio masthead-folio-empty" aria-hidden="true"></div>
        <?php endif; ?>
        <?php if ( is_front_page() && is_home() ) : ?>
            <h1 class="site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"><?php iao_masthead_title(); ?></a></h1>
        <?php else : ?>
            <p class="site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"><?php iao_masthead_title(); ?></a></p>
        <?php endif; ?>
        <?php if ( get_bloginfo( 'description' ) ) : ?><p class="site-description"><?php bloginfo( 'description' ); ?></p><?php endif; ?>
        <nav class="masthead-navigation" aria-label="<?php esc_attr_e( 'Main navigation', 'ink-and-ornament' ); ?>">
            <?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'masthead-menu', 'depth' => 2, 'fallback_cb' => 'iao_fallback_menu' ) ); ?>
        </nav>
    </header>
    <div class="paper-body">
        <main id="main-content" class="reading-column" tabindex="-1">

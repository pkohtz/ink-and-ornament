<?php if ( ! defined( 'ABSPATH' ) ) { exit; } get_header(); ?>
<section class="empty-state"><p class="eyebrow"><?php esc_html_e( 'A missing page', 'ink-and-ornament' ); ?></p><h1><?php esc_html_e( 'This particular has gone astray.', 'ink-and-ornament' ); ?></h1><p><?php esc_html_e( 'Look through the archive, or search for a passage below.', 'ink-and-ornament' ); ?></p><?php get_search_form(); ?><p><a href="<?php echo esc_url( iao_blog_url() ); ?>"><?php esc_html_e( 'Back to the journal', 'ink-and-ornament' ); ?></a></p></section>
<?php get_footer(); ?>

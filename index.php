<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
if ( is_search() ) : ?>
    <header class="collection-heading"><p class="eyebrow"><?php esc_html_e( 'From the archive', 'ink-and-ornament' ); ?></p><h1><?php printf( esc_html__( 'Search: %s', 'ink-and-ornament' ), esc_html( get_search_query() ) ); ?></h1></header>
<?php elseif ( is_archive() ) : ?>
    <header class="collection-heading"><p class="eyebrow"><?php esc_html_e( 'From the archive', 'ink-and-ornament' ); ?></p><?php the_archive_title( '<h1>', '</h1>' ); ?><?php the_archive_description( '<div class="archive-description">', '</div>' ); ?></header>
<?php elseif ( is_home() ) : ?>
    <?php $lines_location = iao_lines_location(); ?>
    <p class="section-label" data-journal-lines="<?php echo esc_url( $lines_location['url'] ); ?>"><?php echo esc_html( iao_random_journal_line() ); ?></p>
<?php endif;
$position = 0;
if ( have_posts() ) :
    while ( have_posts() ) : the_post();
        get_template_part( 'template-parts/entry', null, array( 'full' => iao_full_entry( $position ) ) );
        ++$position;
    endwhile;
    the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => __( 'Newer entries', 'ink-and-ornament' ), 'next_text' => __( 'Older entries', 'ink-and-ornament' ) ) );
else : ?>
    <section class="empty-state"><h2><?php esc_html_e( 'Nothing on this page, yet.', 'ink-and-ornament' ); ?></h2><p><?php esc_html_e( 'Try another word, or return to the latest entries.', 'ink-and-ornament' ); ?></p><?php get_search_form(); ?></section>
<?php endif;
get_footer();

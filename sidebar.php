<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<aside class="margin-column" aria-label="<?php esc_attr_e( 'Journal sidebar', 'ink-and-ornament' ); ?>">
    <?php if ( is_active_sidebar( 'journal-sidebar' ) ) : ?>
        <?php dynamic_sidebar( 'journal-sidebar' ); ?>
    <?php else : ?>
    <section class="margin-section margin-intro">
        <h2><?php esc_html_e( 'In the margins', 'ink-and-ornament' ); ?></h2>
        <p class="margin-note"><?php esc_html_e( 'The latest entry, and a few things from the days before.', 'ink-and-ornament' ); ?></p>
        <a href="<?php echo esc_url( iao_blog_url() ); ?>"><?php esc_html_e( 'Latest entries', 'ink-and-ornament' ); ?></a>
    </section>
    <section class="margin-section">
        <h2><?php esc_html_e( 'The archive', 'ink-and-ornament' ); ?></h2>
        <ul class="archive-list"><?php wp_get_archives( array( 'type' => 'monthly', 'limit' => 12 ) ); ?></ul>
    </section>
    <section class="margin-section">
        <h2><?php esc_html_e( 'Find a passage', 'ink-and-ornament' ); ?></h2>
        <?php get_search_form(); ?>
    </section>
    <?php endif; ?>
</aside>

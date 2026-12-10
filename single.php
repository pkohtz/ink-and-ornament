<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) : the_post();
    get_template_part( 'template-parts/entry', null, array( 'full' => true ) );
    the_post_navigation( array( 'prev_text' => '<span class="nav-label">' . esc_html__( 'Previous entry', 'ink-and-ornament' ) . '</span>%title', 'next_text' => '<span class="nav-label">' . esc_html__( 'Next entry', 'ink-and-ornament' ) . '</span>%title' ) );
    if ( comments_open() || get_comments_number() ) { comments_template(); }
endwhile;
get_footer();

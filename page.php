<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) : the_post();
    get_template_part( 'template-parts/entry', null, array( 'full' => true ) );
    if ( comments_open() || get_comments_number() ) { comments_template(); }
endwhile;
get_footer();

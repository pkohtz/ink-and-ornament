<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$full = ! empty( $args['full'] );
$singular = is_singular();
$is_page = 'page' === get_post_type();
$show_image = ! $is_page && has_post_thumbnail() && ! post_password_required();
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( $full ? 'journal-entry entry-full' : 'journal-entry entry-summary' ); ?>>
    <?php if ( $show_image ) : ?>
        <figure class="entry-featured">
            <?php if ( $singular ) : ?>
                <?php the_post_thumbnail( 'large', array( 'class' => 'entry-featured-image' ) ); ?>
            <?php else : ?>
                <a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'large', array( 'class' => 'entry-featured-image', 'alt' => '' ) ); ?></a>
            <?php endif; ?>
        </figure>
    <?php endif; ?>
    <header class="entry-heading">
        <?php if ( ! $is_page ) : ?>
            <div class="entry-meta"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date( 'F j, Y' ) ); ?></time><?php if ( is_sticky() && is_home() ) : ?><span class="sticky-label"><?php esc_html_e( 'Pinned', 'ink-and-ornament' ); ?></span><?php endif; ?></div>
        <?php endif; ?>
        <?php if ( $singular ) : ?><h1 class="entry-title"><?php the_title(); ?></h1>
        <?php else : ?><h2 class="entry-title"><a href="<?php the_permalink(); ?>" rel="bookmark"><?php the_title(); ?></a></h2><?php endif; ?>
    </header>
    <div class="entry-content">
        <?php if ( $full ) :
            // Show the whole entry, including text after a More block.
            global $more;
            $saved_more = $more;
            $more = 1;
            the_content();
            $more = $saved_more;
            wp_link_pages( array( 'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'Entry pages', 'ink-and-ornament' ) . '">', 'after' => '</nav>' ) );
        else :
            the_excerpt();
        endif; ?>
    </div>
    <?php if ( ! $singular ) : ?>
        <footer class="entry-footer">
            <a class="read-entry" href="<?php the_permalink(); ?>"><?php echo $full ? esc_html__( 'Permalink', 'ink-and-ornament' ) : esc_html__( 'Read the entry', 'ink-and-ornament' ); ?><span class="screen-reader-text">: <?php the_title(); ?></span></a>
            <?php if ( $full && ! post_password_required() && ( comments_open() || get_comments_number() ) ) : ?>
                <a class="read-entry entry-comments-link" href="<?php echo esc_url( get_comments_link() ); ?>"><?php
                    $count = (int) get_comments_number();
                    /* translators: %s: number of comments. */
                    echo $count ? esc_html( sprintf( _n( '%s comment', '%s comments', $count, 'ink-and-ornament' ), number_format_i18n( $count ) ) ) : esc_html__( 'Leave a comment', 'ink-and-ornament' );
                ?><span class="screen-reader-text"> <?php esc_html_e( 'on', 'ink-and-ornament' ); ?> <?php the_title(); ?></span></a>
            <?php endif; ?>
        </footer>
    <?php endif; ?>
    <?php if ( $singular && ! $is_page && ! post_password_required() ) : ?><footer class="entry-taxonomy"><?php iao_entry_books_footer(); ?><?php the_category( ', ' ); ?><?php the_tags( '<span class="entry-tags">', ', ', '</span>' ); ?></footer><?php endif; ?>
</article>

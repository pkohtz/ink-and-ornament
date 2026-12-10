<?php
/**
 * Template Name: Book list
 *
 * The page's own text appears first, then a tally and every book in the
 * Books list, with its status and links to the entries about it.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

$shelves = array(
    '' => __( 'All', 'ink-and-ornament' ),
    'reading' => __( 'Currently reading', 'ink-and-ornament' ),
    'read' => __( 'Read', 'ink-and-ornament' ),
    'unread' => __( 'Not yet read', 'ink-and-ornament' ),
);
$shelf = isset( $_GET['shelf'] ) && is_string( $_GET['shelf'] ) ? sanitize_key( $_GET['shelf'] ) : '';
if ( ! isset( $shelves[ $shelf ] ) ) { $shelf = ''; }

$all_books = iao_get_books();
$entries = iao_book_entries_map();
$counts = array( 'read' => 0, 'reading' => 0, 'unread' => 0 );
foreach ( $all_books as $book ) { ++$counts[ $book['status'] ]; }
$total = count( $all_books );
$books = $shelf ? array_values( array_filter( $all_books, function ( $book ) use ( $shelf ) { return $book['status'] === $shelf; } ) ) : $all_books;
$labels = array( 'read' => __( 'Read', 'ink-and-ornament' ), 'reading' => __( 'Reading', 'ink-and-ornament' ), 'unread' => '' );

while ( have_posts() ) : the_post(); ?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'journal-entry entry-full book-list-page' ); ?>>
    <header class="entry-heading">
        <h1 class="entry-title"><?php the_title(); ?></h1>
    </header>
    <?php if ( '' !== trim( get_the_content() ) ) : ?>
        <div class="entry-content"><?php the_content(); ?></div>
    <?php endif; ?>

    <?php if ( $total ) : ?>
        <p class="book-tally">
            <?php
            /* translators: 1: books read, 2: books in the list. */
            echo esc_html( sprintf( __( '%1$s of %2$s read', 'ink-and-ornament' ), number_format_i18n( $counts['read'] ), number_format_i18n( $total ) ) );
            ?>
            <?php if ( $counts['reading'] ) : ?>
                <span class="book-tally-sep" aria-hidden="true">·</span>
                <?php /* translators: %s: number of books. */ echo esc_html( sprintf( _n( '%s in hand', '%s in hand', $counts['reading'], 'ink-and-ornament' ), number_format_i18n( $counts['reading'] ) ) ); ?>
            <?php endif; ?>
        </p>
        <div class="book-progress" aria-hidden="true"><span style="width:<?php echo esc_attr( round( 100 * $counts['read'] / $total, 2 ) ); ?>%"></span></div>

        <nav class="book-shelves" aria-label="<?php esc_attr_e( 'Show books', 'ink-and-ornament' ); ?>">
            <?php foreach ( $shelves as $key => $label ) :
                $url = $key ? add_query_arg( 'shelf', $key, get_permalink() ) : get_permalink();
                $count = $key ? $counts[ $key ] : $total;
                ?>
                <a href="<?php echo esc_url( $url ); ?>"<?php echo $key === $shelf ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?> <span class="book-shelf-count"><?php echo esc_html( number_format_i18n( $count ) ); ?></span></a>
            <?php endforeach; ?>
        </nav>

        <?php if ( $books ) : ?>
            <ol class="book-ledger">
            <?php foreach ( $books as $book ) :
                $book_entries = isset( $entries[ $book['id'] ] ) ? $entries[ $book['id'] ] : array();
                ?>
                <li id="<?php echo esc_attr( iao_book_anchor( $book ) ); ?>" class="book book-<?php echo esc_attr( $book['status'] ); ?>">
                    <span class="book-number"><?php echo $book['number'] ? esc_html( number_format_i18n( $book['number'] ) ) : ''; ?></span>
                    <span class="book-body">
                        <cite class="book-title"><?php echo esc_html( $book['title'] ); ?></cite><?php if ( $book['author'] ) : ?><span class="book-author"><?php echo esc_html( $book['author'] ); ?></span><?php endif; ?>
                        <?php if ( $book_entries ) : ?>
                            <span class="book-entries">
                            <?php foreach ( $book_entries as $i => $entry ) : ?><?php echo $i ? '<span aria-hidden="true"> · </span>' : ''; ?><a href="<?php echo esc_url( get_permalink( $entry ) ); ?>"><?php echo esc_html( get_the_title( $entry ) ?: get_the_date( '', $entry ) ); ?></a><?php endforeach; ?>
                            </span>
                        <?php endif; ?>
                    </span>
                    <span class="book-status"><?php
                        echo esc_html( $labels[ $book['status'] ] );
                        if ( 'read' === $book['status'] && $book['finished'] ) {
                            echo ' <span class="book-year">' . esc_html( mysql2date( 'Y', $book['finished'] ) ) . '</span>';
                        }
                        if ( 'unread' === $book['status'] ) {
                            echo '<span class="screen-reader-text">' . esc_html__( 'Not yet read', 'ink-and-ornament' ) . '</span>';
                        }
                    ?></span>
                </li>
            <?php endforeach; ?>
            </ol>
        <?php else : ?>
            <p class="book-empty"><?php esc_html_e( 'No books on this shelf yet.', 'ink-and-ornament' ); ?></p>
        <?php endif; ?>
    <?php elseif ( current_user_can( 'edit_posts' ) ) : ?>
        <p class="book-empty"><?php esc_html_e( 'Your list is empty. Add books under Books in the dashboard, or use Books › Import list. (Only you see this note.)', 'ink-and-ornament' ); ?></p>
    <?php endif; ?>
</article>
<?php
endwhile;
get_footer();

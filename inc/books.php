<?php
/**
 * The book list: a Books area in the dashboard, a status for each book,
 * links between books and the entries that discuss them, and helpers for
 * the public list page (template-books.php) and the Currently Reading widget.
 *
 * Storage (all in the normal WordPress database, so it survives theme updates):
 * - each book is a private post of type iao_book; its title is the book's title
 *   and its featured image is the cover;
 * - book meta: _iao_author, _iao_number, _iao_status, _iao_started, _iao_finished;
 * - an entry that discusses a book carries one _iao_book meta row per book.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once get_template_directory() . '/inc/books-import.php';

function iao_book_statuses() {
    return array(
        'unread'  => __( 'Not yet read', 'ink-and-ornament' ),
        'reading' => __( 'Currently reading', 'ink-and-ornament' ),
        'read'    => __( 'Read', 'ink-and-ornament' ),
    );
}
function iao_sanitize_book_status( $value ) {
    return array_key_exists( $value, iao_book_statuses() ) ? $value : 'unread';
}
function iao_sanitize_book_date( $value ) {
    $value = is_string( $value ) ? trim( $value ) : '';
    return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
}

function iao_register_books() {
    register_post_type( 'iao_book', array(
        'labels' => array(
            'name' => __( 'Books', 'ink-and-ornament' ),
            'singular_name' => __( 'Book', 'ink-and-ornament' ),
            'menu_name' => __( 'Books', 'ink-and-ornament' ),
            'all_items' => __( 'All books', 'ink-and-ornament' ),
            'add_new' => __( 'Add a book', 'ink-and-ornament' ),
            'add_new_item' => __( 'Add a book', 'ink-and-ornament' ),
            'edit_item' => __( 'Edit book', 'ink-and-ornament' ),
            'new_item' => __( 'New book', 'ink-and-ornament' ),
            'search_items' => __( 'Search books', 'ink-and-ornament' ),
            'not_found' => __( 'No books yet. Add one, or use Import list.', 'ink-and-ornament' ),
            'not_found_in_trash' => __( 'No books in the trash.', 'ink-and-ornament' ),
            'featured_image' => __( 'Cover', 'ink-and-ornament' ),
            'set_featured_image' => __( 'Choose a cover', 'ink-and-ornament' ),
            'remove_featured_image' => __( 'Remove cover', 'ink-and-ornament' ),
            'use_featured_image' => __( 'Use as cover', 'ink-and-ornament' ),
            'enter_title_here' => __( 'Book title', 'ink-and-ornament' ),
        ),
        // Books have no pages of their own; they appear on the list page and in entries.
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_nav_menus' => false,
        'show_in_admin_bar' => true,
        'show_in_rest' => false,
        'exclude_from_search' => true,
        'menu_position' => 6,
        'menu_icon' => 'dashicons-book-alt',
        'supports' => array( 'title', 'thumbnail' ),
        'capability_type' => 'post',
        'map_meta_cap' => true,
        'rewrite' => false,
        'query_var' => false,
    ) );
}
add_action( 'init', 'iao_register_books' );

/** Book data as a plain array. */
function iao_book_data( $book ) {
    $book = get_post( $book );
    if ( ! $book || 'iao_book' !== $book->post_type ) { return null; }
    $number = get_post_meta( $book->ID, '_iao_number', true );
    return array(
        'id' => $book->ID,
        'title' => get_the_title( $book ),
        'author' => (string) get_post_meta( $book->ID, '_iao_author', true ),
        'number' => '' === $number ? 0 : (int) $number,
        'status' => iao_sanitize_book_status( get_post_meta( $book->ID, '_iao_status', true ) ),
        'started' => (string) get_post_meta( $book->ID, '_iao_started', true ),
        'finished' => (string) get_post_meta( $book->ID, '_iao_finished', true ),
    );
}

/**
 * Change a book's status. Starting a book stamps today's date as "started"
 * and finishing it stamps "finished", unless a date is already there.
 */
function iao_set_book_status( $book_id, $status ) {
    $status = iao_sanitize_book_status( $status );
    update_post_meta( $book_id, '_iao_status', $status );
    $today = current_time( 'Y-m-d' );
    if ( 'reading' === $status && ! get_post_meta( $book_id, '_iao_started', true ) ) {
        update_post_meta( $book_id, '_iao_started', $today );
    }
    if ( 'read' === $status && ! get_post_meta( $book_id, '_iao_finished', true ) ) {
        update_post_meta( $book_id, '_iao_finished', $today );
    }
}

/** Every book in list order: by number, then unnumbered books by title. */
function iao_get_books( $status = '' ) {
    $args = array(
        'post_type' => 'iao_book',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
        'no_found_rows' => true,
    );
    if ( $status ) {
        $args['meta_query'] = array( array( 'key' => '_iao_status', 'value' => $status ) );
    }
    $books = array();
    foreach ( get_posts( $args ) as $post ) { $books[] = iao_book_data( $post ); }
    usort( $books, 'iao_compare_books' );
    return $books;
}
function iao_compare_books( $a, $b ) {
    if ( $a['number'] && $b['number'] && $a['number'] !== $b['number'] ) { return $a['number'] < $b['number'] ? -1 : 1; }
    if ( $a['number'] xor $b['number'] ) { return $a['number'] ? -1 : 1; }
    return strnatcasecmp( $a['title'], $b['title'] );
}

/** Published entries linked to each book, oldest first: array( book_id => array( WP_Post, ... ) ). */
function iao_book_entries_map( $statuses = array( 'publish' ) ) {
    $posts = get_posts( array(
        'post_type' => 'post',
        'post_status' => $statuses,
        'posts_per_page' => -1,
        'orderby' => 'date',
        'order' => 'ASC',
        'meta_key' => '_iao_book',
        'no_found_rows' => true,
    ) );
    $map = array();
    foreach ( $posts as $post ) {
        foreach ( array_unique( array_map( 'intval', get_post_meta( $post->ID, '_iao_book' ) ) ) as $book_id ) {
            $map[ $book_id ][] = $post;
        }
    }
    return $map;
}
function iao_book_entries( $book_id, $statuses = array( 'publish' ) ) {
    return get_posts( array(
        'post_type' => 'post',
        'post_status' => $statuses,
        'posts_per_page' => -1,
        'orderby' => 'date',
        'order' => 'ASC',
        'meta_key' => '_iao_book',
        'meta_value' => (string) (int) $book_id,
        'no_found_rows' => true,
    ) );
}
function iao_entry_books( $post_id ) {
    $books = array();
    foreach ( array_unique( array_map( 'intval', get_post_meta( $post_id, '_iao_book' ) ) ) as $book_id ) {
        $data = iao_book_data( $book_id );
        if ( $data && 'publish' === get_post_status( $book_id ) ) { $books[] = $data; }
    }
    usort( $books, 'iao_compare_books' );
    return $books;
}
function iao_link_entry_to_book( $post_id, $book_id ) {
    $current = array_map( 'intval', get_post_meta( $post_id, '_iao_book' ) );
    if ( ! in_array( (int) $book_id, $current, true ) ) { add_post_meta( $post_id, '_iao_book', (int) $book_id ); }
}
function iao_unlink_entry_from_book( $post_id, $book_id ) {
    delete_post_meta( $post_id, '_iao_book', (string) (int) $book_id );
    delete_post_meta( $post_id, '_iao_book', (int) $book_id );
}

/** The first published page that uses the Book list template, if any. */
function iao_book_list_url() {
    static $url = null;
    if ( null !== $url ) { return $url; }
    $pages = get_posts( array(
        'post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'ASC',
        'meta_key' => '_wp_page_template', 'meta_value' => 'template-books.php', 'fields' => 'ids', 'no_found_rows' => true,
    ) );
    $url = $pages ? get_permalink( $pages[0] ) : '';
    return $url;
}
function iao_book_anchor( $book ) {
    return 'book-' . ( $book['number'] ? $book['number'] : 'id' . $book['id'] );
}

/** "No. 12" or "" for unnumbered books. */
function iao_book_number_label( $book ) {
    /* translators: %s: the book's number in the reading list. */
    return $book['number'] ? sprintf( __( 'No. %s', 'ink-and-ornament' ), number_format_i18n( $book['number'] ) ) : '';
}
/**
 * Catalogue order ("Hitchhiker's Guide to the Galaxy, The"; "Adams, Douglas") reads well in
 * the alphabetical list. In a sentence, such as under an entry, use reading order instead.
 */
function iao_reading_title( $title ) {
    return preg_match( '/^(.+),\s*(The|A|An)$/u', $title, $m ) ? $m[2] . ' ' . $m[1] : $title;
}
function iao_reading_author( $author ) {
    $parts = explode( ',', $author );
    return 2 === count( $parts ) && '' !== trim( $parts[1] ) ? trim( $parts[1] ) . ' ' . trim( $parts[0] ) : $author;
}

/** Plain one-line label used in the dashboard pickers. */
function iao_book_picker_label( $book ) {
    $label = $book['title'];
    if ( $book['author'] ) { $label .= ' — ' . $book['author']; }
    if ( $book['number'] ) { $label = $book['number'] . '. ' . $label; }
    return $label;
}

/* ---------- Book edit screen ---------- */

function iao_book_meta_boxes() {
    add_meta_box( 'iao-book-details', __( 'Book details', 'ink-and-ornament' ), 'iao_book_details_box', 'iao_book', 'normal', 'high' );
    add_meta_box( 'iao-book-entries', __( 'Entries about this book', 'ink-and-ornament' ), 'iao_book_entries_box', 'iao_book', 'normal', 'default' );
    add_meta_box( 'iao-entry-books', __( 'Books in this entry', 'ink-and-ornament' ), 'iao_entry_books_box', 'post', 'side', 'default' );
}
add_action( 'add_meta_boxes', 'iao_book_meta_boxes' );

function iao_book_details_box( $post ) {
    $book = iao_book_data( $post );
    if ( 'auto-draft' === $post->post_status ) { $book['number'] = iao_next_book_number(); }
    wp_nonce_field( 'iao_save_book', 'iao_book_nonce' );
    ?>
    <table class="form-table" role="presentation">
        <tr><th scope="row"><label for="iao-author"><?php esc_html_e( 'Author', 'ink-and-ornament' ); ?></label></th>
            <td><input type="text" id="iao-author" name="iao_author" class="regular-text" value="<?php echo esc_attr( $book['author'] ); ?>"></td></tr>
        <tr><th scope="row"><label for="iao-number"><?php esc_html_e( 'Number in the list', 'ink-and-ornament' ); ?></label></th>
            <td><input type="number" id="iao-number" name="iao_number" min="0" step="1" class="small-text" value="<?php echo $book['number'] ? (int) $book['number'] : ''; ?>">
            <p class="description"><?php esc_html_e( 'The list is shown in this order. Leave empty to place the book after the numbered ones.', 'ink-and-ornament' ); ?></p></td></tr>
        <tr><th scope="row"><?php esc_html_e( 'Status', 'ink-and-ornament' ); ?></th>
            <td><fieldset><legend class="screen-reader-text"><?php esc_html_e( 'Status', 'ink-and-ornament' ); ?></legend>
            <?php foreach ( iao_book_statuses() as $value => $label ) : ?>
                <label style="margin-right:18px;"><input type="radio" name="iao_status" value="<?php echo esc_attr( $value ); ?>" <?php checked( $book['status'], $value ); ?>> <?php echo esc_html( $label ); ?></label>
            <?php endforeach; ?>
            </fieldset></td></tr>
        <tr><th scope="row"><label for="iao-started"><?php esc_html_e( 'Started', 'ink-and-ornament' ); ?></label></th>
            <td><input type="date" id="iao-started" name="iao_started" value="<?php echo esc_attr( $book['started'] ); ?>">
            <label for="iao-finished" style="margin-left:18px;"><?php esc_html_e( 'Finished', 'ink-and-ornament' ); ?></label>
            <input type="date" id="iao-finished" name="iao_finished" value="<?php echo esc_attr( $book['finished'] ); ?>">
            <p class="description"><?php esc_html_e( 'Filled in with today’s date when you mark a book Currently reading or Read, if empty. Change or clear them freely.', 'ink-and-ornament' ); ?></p></td></tr>
    </table>
    <?php
}

function iao_book_entries_box( $post ) {
    $entries = iao_book_entries( $post->ID, array( 'publish', 'future', 'draft', 'pending', 'private' ) );
    $linked = wp_list_pluck( $entries, 'ID' );
    ?>
    <?php if ( $entries ) : ?>
        <ul style="margin-top:0;">
        <?php foreach ( $entries as $entry ) : ?>
            <li><label><input type="checkbox" name="iao_keep_entries[]" value="<?php echo (int) $entry->ID; ?>" checked> <?php echo esc_html( get_the_title( $entry ) ?: __( '(untitled)', 'ink-and-ornament' ) ); ?></label>
                <span class="description">(<?php echo esc_html( get_the_date( '', $entry ) ); ?><?php echo 'publish' !== $entry->post_status ? ', ' . esc_html( get_post_status_object( $entry->post_status )->label ) : ''; ?>)</span>
                · <a href="<?php echo esc_url( get_edit_post_link( $entry ) ); ?>"><?php esc_html_e( 'Edit', 'ink-and-ornament' ); ?></a></li>
        <?php endforeach; ?>
        </ul>
        <p class="description"><?php esc_html_e( 'Untick an entry and update the book to unlink it.', 'ink-and-ornament' ); ?></p>
    <?php else : ?>
        <p><?php esc_html_e( 'No entries are linked to this book yet.', 'ink-and-ornament' ); ?></p>
    <?php endif; ?>
    <input type="hidden" name="iao_entries_box" value="1">
    <p><label for="iao-add-entry"><strong><?php esc_html_e( 'Link an entry', 'ink-and-ornament' ); ?></strong></label><br>
    <input type="text" id="iao-add-entry" name="iao_add_entry" list="iao-entry-choices" class="large-text" autocomplete="off" placeholder="<?php esc_attr_e( 'Start typing an entry’s title', 'ink-and-ornament' ); ?>"></p>
    <datalist id="iao-entry-choices">
        <?php foreach ( iao_entry_choices() as $label => $id ) : if ( in_array( $id, $linked, true ) ) { continue; } ?>
            <option value="<?php echo esc_attr( $label ); ?>"></option>
        <?php endforeach; ?>
    </datalist>
    <p class="description"><?php esc_html_e( 'You can also link books while writing an entry, in its “Books in this entry” box.', 'ink-and-ornament' ); ?></p>
    <?php
}

/** label => post ID for every entry, newest first; labels made unique with the date. */
function iao_entry_choices() {
    $choices = array();
    $posts = get_posts( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ), 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true ) );
    foreach ( $posts as $post ) {
        $label = ( get_the_title( $post ) ?: __( '(untitled)', 'ink-and-ornament' ) ) . ' (' . get_the_date( 'Y-m-d', $post ) . ')';
        if ( isset( $choices[ $label ] ) ) { $label .= ' #' . $post->ID; }
        $choices[ $label ] = $post->ID;
    }
    return $choices;
}
/** label => book ID for every book. */
function iao_book_choices() {
    $choices = array();
    foreach ( iao_get_books() as $book ) {
        $label = iao_book_picker_label( $book );
        if ( isset( $choices[ $label ] ) ) { $label .= ' #' . $book['id']; }
        $choices[ $label ] = $book['id'];
    }
    return $choices;
}

function iao_next_book_number() {
    global $wpdb;
    $max = (int) $wpdb->get_var( $wpdb->prepare(
        "SELECT MAX(CAST(m.meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = %s AND p.post_type = %s AND p.post_status NOT IN ('trash','auto-draft')",
        '_iao_number', 'iao_book'
    ) );
    return $max + 1;
}

function iao_save_book( $post_id, $post ) {
    if ( ! isset( $_POST['iao_book_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['iao_book_nonce'] ), 'iao_save_book' ) ) { return; }
    if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) { return; }
    $author = isset( $_POST['iao_author'] ) && is_string( $_POST['iao_author'] ) ? sanitize_text_field( wp_unslash( $_POST['iao_author'] ) ) : '';
    update_post_meta( $post_id, '_iao_author', $author );
    $number = isset( $_POST['iao_number'] ) && is_scalar( $_POST['iao_number'] ) ? absint( $_POST['iao_number'] ) : 0;
    if ( $number ) { update_post_meta( $post_id, '_iao_number', $number ); } else { delete_post_meta( $post_id, '_iao_number' ); }
    foreach ( array( 'started', 'finished' ) as $field ) {
        $value = isset( $_POST[ 'iao_' . $field ] ) ? iao_sanitize_book_date( wp_unslash( $_POST[ 'iao_' . $field ] ) ) : '';
        update_post_meta( $post_id, '_iao_' . $field, $value );
    }
    $status = isset( $_POST['iao_status'] ) && is_string( $_POST['iao_status'] ) ? sanitize_key( $_POST['iao_status'] ) : 'unread';
    iao_set_book_status( $post_id, $status );

    if ( ! empty( $_POST['iao_entries_box'] ) ) {
        $keep = isset( $_POST['iao_keep_entries'] ) && is_array( $_POST['iao_keep_entries'] ) ? array_map( 'absint', $_POST['iao_keep_entries'] ) : array();
        foreach ( iao_book_entries( $post_id, array( 'publish', 'future', 'draft', 'pending', 'private' ) ) as $entry ) {
            if ( ! in_array( $entry->ID, $keep, true ) && current_user_can( 'edit_post', $entry->ID ) ) { iao_unlink_entry_from_book( $entry->ID, $post_id ); }
        }
        $add = isset( $_POST['iao_add_entry'] ) && is_string( $_POST['iao_add_entry'] ) ? trim( wp_unslash( $_POST['iao_add_entry'] ) ) : '';
        if ( '' !== $add ) {
            $choices = iao_entry_choices();
            if ( isset( $choices[ $add ] ) && current_user_can( 'edit_post', $choices[ $add ] ) ) {
                iao_link_entry_to_book( $choices[ $add ], $post_id );
            } else {
                set_transient( 'iao_book_notice_' . get_current_user_id(), sprintf( __( 'No entry matched “%s”. Choose one of the suggestions as you type.', 'ink-and-ornament' ), $add ), 60 );
            }
        }
    }
}
add_action( 'save_post_iao_book', 'iao_save_book', 10, 2 );

/* ---------- "Books in this entry" box on the post editor ---------- */

function iao_entry_books_box( $post ) {
    $books = array();
    foreach ( array_unique( array_map( 'intval', get_post_meta( $post->ID, '_iao_book' ) ) ) as $book_id ) {
        $data = iao_book_data( $book_id );
        if ( $data ) { $books[] = $data; }
    }
    usort( $books, 'iao_compare_books' );
    $linked = wp_list_pluck( $books, 'id' );
    wp_nonce_field( 'iao_save_entry_books', 'iao_entry_books_nonce' );
    if ( $books ) {
        echo '<ul style="margin-top:0;">';
        foreach ( $books as $book ) {
            echo '<li><label><input type="checkbox" name="iao_keep_books[]" value="' . (int) $book['id'] . '" checked> ' . esc_html( iao_book_picker_label( $book ) ) . '</label></li>';
        }
        echo '</ul>';
    }
    ?>
    <p><label for="iao-add-book"><?php esc_html_e( 'Link a book', 'ink-and-ornament' ); ?></label>
    <input type="text" id="iao-add-book" name="iao_add_book" list="iao-book-choices" class="widefat" autocomplete="off" placeholder="<?php esc_attr_e( 'Type a title, author or number', 'ink-and-ornament' ); ?>"></p>
    <datalist id="iao-book-choices">
        <?php foreach ( iao_book_choices() as $label => $id ) : if ( in_array( $id, $linked, true ) ) { continue; } ?>
            <option value="<?php echo esc_attr( $label ); ?>"></option>
        <?php endforeach; ?>
    </datalist>
    <p class="description"><?php esc_html_e( 'Choose a suggestion, then save the entry. Linked books show at the foot of the entry and on the book list. Untick a book to unlink it. The box refreshes when the editor is reloaded.', 'ink-and-ornament' ); ?></p>
    <?php
}

function iao_save_entry_books( $post_id ) {
    if ( ! isset( $_POST['iao_entry_books_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['iao_entry_books_nonce'] ), 'iao_save_entry_books' ) ) { return; }
    if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) { return; }
    $keep = isset( $_POST['iao_keep_books'] ) && is_array( $_POST['iao_keep_books'] ) ? array_map( 'absint', $_POST['iao_keep_books'] ) : array();
    foreach ( array_unique( array_map( 'intval', get_post_meta( $post_id, '_iao_book' ) ) ) as $book_id ) {
        if ( ! in_array( $book_id, $keep, true ) ) { iao_unlink_entry_from_book( $post_id, $book_id ); }
    }
    $add = isset( $_POST['iao_add_book'] ) && is_string( $_POST['iao_add_book'] ) ? trim( wp_unslash( $_POST['iao_add_book'] ) ) : '';
    if ( '' !== $add ) {
        $choices = iao_book_choices();
        if ( isset( $choices[ $add ] ) ) { iao_link_entry_to_book( $post_id, $choices[ $add ] ); }
    }
}
add_action( 'save_post_post', 'iao_save_entry_books' );

function iao_book_admin_notice() {
    $key = 'iao_book_notice_' . get_current_user_id();
    $message = get_transient( $key );
    if ( $message ) {
        delete_transient( $key );
        echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
    }
}
add_action( 'admin_notices', 'iao_book_admin_notice' );

/* ---------- The Books list screen ---------- */

function iao_book_columns( $columns ) {
    return array(
        'cb' => $columns['cb'],
        'iao_number' => __( 'No.', 'ink-and-ornament' ),
        'title' => __( 'Title', 'ink-and-ornament' ),
        'iao_author' => __( 'Author', 'ink-and-ornament' ),
        'iao_status' => __( 'Status', 'ink-and-ornament' ),
        'iao_entries' => __( 'Entries', 'ink-and-ornament' ),
    );
}
add_filter( 'manage_iao_book_posts_columns', 'iao_book_columns' );

function iao_book_column( $column, $post_id ) {
    $book = iao_book_data( $post_id );
    if ( 'iao_number' === $column ) {
        echo $book['number'] ? (int) $book['number'] : '—';
    } elseif ( 'iao_author' === $column ) {
        echo esc_html( $book['author'] );
    } elseif ( 'iao_status' === $column ) {
        $labels = iao_book_statuses();
        echo '<strong>' . esc_html( $labels[ $book['status'] ] ) . '</strong>';
        $dates = array();
        if ( $book['started'] ) { $dates[] = sprintf( __( 'started %s', 'ink-and-ornament' ), mysql2date( get_option( 'date_format' ), $book['started'] ) ); }
        if ( $book['finished'] ) { $dates[] = sprintf( __( 'finished %s', 'ink-and-ornament' ), mysql2date( get_option( 'date_format' ), $book['finished'] ) ); }
        if ( $dates ) { echo '<br><span class="description">' . esc_html( implode( ', ', $dates ) ) . '</span>'; }
    } elseif ( 'iao_entries' === $column ) {
        $entries = iao_book_entries( $post_id, array( 'publish', 'future', 'draft', 'pending', 'private' ) );
        if ( ! $entries ) { echo '—'; return; }
        $links = array();
        foreach ( $entries as $entry ) {
            $links[] = '<a href="' . esc_url( get_edit_post_link( $entry ) ) . '">' . esc_html( get_the_title( $entry ) ?: __( '(untitled)', 'ink-and-ornament' ) ) . '</a>';
        }
        echo implode( '<br>', $links ); // Escaped above.
    }
}
add_action( 'manage_iao_book_posts_custom_column', 'iao_book_column', 10, 2 );

function iao_book_sortable_columns( $columns ) {
    $columns['iao_number'] = 'iao_number';
    $columns['iao_author'] = 'iao_author';
    $columns['iao_status'] = 'iao_status';
    return $columns;
}
add_filter( 'manage_edit-iao_book_sortable_columns', 'iao_book_sortable_columns' );

/** Sort the dashboard list by number unless another order is chosen; filter by status; search authors too. */
function iao_book_admin_query( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() || 'iao_book' !== $query->get( 'post_type' ) ) { return; }
    $orderby = $query->get( 'orderby' );
    if ( ! $orderby || 'iao_number' === $orderby ) {
        // Numbered books first, in order; a NOT EXISTS clause keeps unnumbered ones in the list.
        $query->set( 'meta_query', array_merge( (array) $query->get( 'meta_query' ), array(
            'relation' => 'OR',
            'iao_number' => array( 'key' => '_iao_number', 'type' => 'UNSIGNED' ),
            'iao_no_number' => array( 'key' => '_iao_number', 'compare' => 'NOT EXISTS' ),
        ) ) );
        $query->set( 'orderby', array( 'iao_number' => $query->get( 'order' ) ? $query->get( 'order' ) : 'ASC', 'title' => 'ASC' ) );
    } elseif ( 'iao_author' === $orderby || 'iao_status' === $orderby ) {
        $query->set( 'meta_key', '_' . $orderby );
        $query->set( 'orderby', 'meta_value' );
    }
    if ( isset( $_GET['iao_status'] ) && array_key_exists( $_GET['iao_status'], iao_book_statuses() ) ) {
        $status = sanitize_key( $_GET['iao_status'] );
        $clause = 'unread' === $status
            ? array( 'relation' => 'OR', array( 'key' => '_iao_status', 'value' => 'unread' ), array( 'key' => '_iao_status', 'compare' => 'NOT EXISTS' ) )
            : array( 'key' => '_iao_status', 'value' => $status );
        $existing = (array) $query->get( 'meta_query' );
        $query->set( 'meta_query', $existing ? array( 'relation' => 'AND', $existing, $clause ) : array( $clause ) );
    }
}
add_action( 'pre_get_posts', 'iao_book_admin_query' );

function iao_book_search_authors( $search, $query ) {
    global $wpdb;
    if ( ! is_admin() || ! $query->is_main_query() || 'iao_book' !== $query->get( 'post_type' ) || '' === $search ) { return $search; }
    $term = $query->get( 's' );
    if ( '' === $term ) { return $search; }
    $like = '%' . $wpdb->esc_like( $term ) . '%';
    $authors = $wpdb->prepare( "{$wpdb->posts}.ID IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_iao_author' AND meta_value LIKE %s)", $like );
    // WordPress's clause looks like " AND (((title LIKE ...) OR ...))"; widen it with an author match.
    return preg_replace( '/^\s*AND\s*\(/', ' AND (' . $authors . ' OR ', $search, 1 );
}
add_filter( 'posts_search', 'iao_book_search_authors', 10, 2 );

/** Status links above the list: All | Not yet read (n) | Currently reading (n) | Read (n). */
function iao_book_views( $views ) {
    $base = admin_url( 'edit.php?post_type=iao_book' );
    $current = isset( $_GET['iao_status'] ) ? sanitize_key( $_GET['iao_status'] ) : '';
    $counts = iao_book_counts();
    $new = array( 'all' => isset( $views['all'] ) ? $views['all'] : '' );
    if ( $current && ! empty( $new['all'] ) ) { $new['all'] = str_replace( ' class="current" aria-current="page"', '', $new['all'] ); }
    foreach ( iao_book_statuses() as $status => $label ) {
        $new[ 'iao_' . $status ] = sprintf( '<a href="%s"%s>%s <span class="count">(%s)</span></a>', esc_url( add_query_arg( 'iao_status', $status, $base ) ), $current === $status ? ' class="current" aria-current="page"' : '', esc_html( $label ), number_format_i18n( $counts[ $status ] ) );
    }
    unset( $views['all'], $views['publish'] );
    return array_merge( $new, $views );
}
add_filter( 'views_edit-iao_book', 'iao_book_views' );

function iao_book_counts() {
    global $wpdb;
    $counts = array_fill_keys( array_keys( iao_book_statuses() ), 0 );
    $rows = $wpdb->get_results( $wpdb->prepare(
        "SELECT COALESCE(m.meta_value, 'unread') AS status, COUNT(*) AS n FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s WHERE p.post_type = %s AND p.post_status = 'publish' GROUP BY status",
        '_iao_status', 'iao_book'
    ) );
    foreach ( $rows as $row ) {
        $counts[ iao_sanitize_book_status( $row->status ) ] += (int) $row->n;
    }
    return $counts;
}

/** Bulk actions: tick books, choose "Mark as read", Apply. */
function iao_book_bulk_actions( $actions ) {
    $new = array();
    foreach ( iao_book_statuses() as $status => $label ) {
        /* translators: %s: a reading status, such as Read. */
        $new[ 'iao_mark_' . $status ] = sprintf( __( 'Mark as %s', 'ink-and-ornament' ), function_exists( 'mb_strtolower' ) ? mb_strtolower( $label ) : strtolower( $label ) );
    }
    return array_merge( $new, $actions );
}
add_filter( 'bulk_actions-edit-iao_book', 'iao_book_bulk_actions' );

function iao_book_handle_bulk( $redirect, $action, $ids ) {
    if ( 0 !== strpos( $action, 'iao_mark_' ) ) { return $redirect; }
    $status = iao_sanitize_book_status( substr( $action, 9 ) );
    $done = 0;
    foreach ( $ids as $id ) {
        if ( current_user_can( 'edit_post', $id ) && 'iao_book' === get_post_type( $id ) ) { iao_set_book_status( $id, $status ); ++$done; }
    }
    return add_query_arg( array( 'iao_marked' => $done, 'iao_marked_as' => $status ), remove_query_arg( array( 'iao_marked', 'iao_marked_as' ), $redirect ) );
}
add_filter( 'handle_bulk_actions-edit-iao_book', 'iao_book_handle_bulk', 10, 3 );

/** One-click status links under each book's title. */
function iao_book_row_actions( $actions, $post ) {
    if ( 'iao_book' !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) { return $actions; }
    $current = iao_sanitize_book_status( get_post_meta( $post->ID, '_iao_status', true ) );
    $short = array( 'unread' => __( 'Not yet read', 'ink-and-ornament' ), 'reading' => __( 'Reading', 'ink-and-ornament' ), 'read' => __( 'Read', 'ink-and-ornament' ) );
    $new = array();
    foreach ( $short as $status => $label ) {
        if ( $status === $current ) { continue; }
        $url = wp_nonce_url( add_query_arg( array( 'action' => 'iao_book_status', 'book' => $post->ID, 'status' => $status ), admin_url( 'admin-post.php' ) ), 'iao_book_status_' . $post->ID );
        /* translators: %s: a reading status. */
        $new[ 'iao_' . $status ] = '<a href="' . esc_url( $url ) . '">' . esc_html( sprintf( __( 'Mark: %s', 'ink-and-ornament' ), $label ) ) . '</a>';
    }
    unset( $actions['inline hide-if-no-js'] );
    return array_merge( $actions, $new );
}
add_filter( 'post_row_actions', 'iao_book_row_actions', 10, 2 );

function iao_book_status_action() {
    $id = isset( $_GET['book'] ) ? absint( $_GET['book'] ) : 0;
    check_admin_referer( 'iao_book_status_' . $id );
    if ( ! $id || 'iao_book' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
        wp_die( esc_html__( 'You cannot change this book.', 'ink-and-ornament' ), 403 );
    }
    $status = isset( $_GET['status'] ) ? iao_sanitize_book_status( sanitize_key( $_GET['status'] ) ) : 'unread';
    iao_set_book_status( $id, $status );
    $back = wp_get_referer();
    if ( ! $back ) { $back = admin_url( 'edit.php?post_type=iao_book' ); }
    wp_safe_redirect( add_query_arg( array( 'iao_marked' => 1, 'iao_marked_as' => $status ), remove_query_arg( array( 'iao_marked', 'iao_marked_as' ), $back ) ) );
    exit;
}
add_action( 'admin_post_iao_book_status', 'iao_book_status_action' );

function iao_book_marked_notice() {
    $screen = get_current_screen();
    if ( ! $screen || 'edit-iao_book' !== $screen->id || ! isset( $_GET['iao_marked'], $_GET['iao_marked_as'] ) ) { return; }
    $labels = iao_book_statuses();
    $status = iao_sanitize_book_status( sanitize_key( $_GET['iao_marked_as'] ) );
    $count = absint( $_GET['iao_marked'] );
    /* translators: 1: number of books, 2: status. */
    $message = sprintf( _n( '%1$s book marked %2$s.', '%1$s books marked %2$s.', $count, 'ink-and-ornament' ), number_format_i18n( $count ), $labels[ $status ] );
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
}
add_action( 'admin_notices', 'iao_book_marked_notice' );

/** Placeholder text and a short help line on new books. */
function iao_book_title_placeholder( $text, $post ) {
    return 'iao_book' === $post->post_type ? __( 'Book title', 'ink-and-ornament' ) : $text;
}
add_filter( 'enter_title_here', 'iao_book_title_placeholder', 10, 2 );

/** Keep the book list's entry link in the entry footer (see template-parts/entry.php). */
function iao_entry_books_footer() {
    if ( ! is_singular( 'post' ) ) { return; }
    $books = iao_entry_books( get_the_ID() );
    if ( ! $books ) { return; }
    $list_url = iao_book_list_url();
    $parts = array();
    foreach ( $books as $book ) {
        $title = '<cite>' . esc_html( iao_reading_title( $book['title'] ) ) . '</cite>';
        if ( $list_url ) { $title = '<a href="' . esc_url( $list_url . '#' . iao_book_anchor( $book ) ) . '">' . $title . '</a>'; }
        $line = $title;
        /* translators: %s: author name. */
        if ( $book['author'] ) { $line .= ' ' . esc_html( sprintf( __( 'by %s', 'ink-and-ornament' ), iao_reading_author( $book['author'] ) ) ); }
        if ( $book['number'] ) { $line = '<span class="entry-book-number">' . esc_html( iao_book_number_label( $book ) ) . '</span> ' . $line; }
        $parts[] = $line;
    }
    echo '<p class="entry-books"><span class="entry-books-label">' . esc_html( _n( 'The book', 'The books', count( $books ), 'ink-and-ornament' ) ) . '</span> ' . implode( '; ', $parts ) . '</p>'; // Escaped above.
}

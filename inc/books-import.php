<?php
/**
 * Books > Import list: paste a list or upload a CSV, check the preview, then import.
 *
 * Each line is one book. Accepted shapes, with an optional number first:
 *   12<TAB>Middlemarch<TAB>Eliot, George<TAB>read      (copied from a spreadsheet)
 *   12,"Middlemarch","Eliot, George",read                (CSV file)
 *   12. Middlemarch — George Eliot                       (typed)
 *   Middlemarch by George Eliot
 * A header row (one that mentions "title") is skipped.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! defined( 'IAO_IMPORT_BATCH' ) ) { define( 'IAO_IMPORT_BATCH', 150 ); }

function iao_import_menu() {
    add_submenu_page( 'edit.php?post_type=iao_book', __( 'Import a book list', 'ink-and-ornament' ), __( 'Import list', 'ink-and-ornament' ), 'edit_posts', 'iao-import-books', 'iao_import_page' );
}
add_action( 'admin_menu', 'iao_import_menu' );

/** Turn a status word from a list into one of the three statuses ('' when blank or unknown). */
function iao_import_status_word( $word ) {
    $word = strtolower( trim( (string) $word ) );
    $map = array(
        'read' => 'read', 'finished' => 'read', 'done' => 'read', 'yes' => 'read', 'x' => 'read',
        'reading' => 'reading', 'currently reading' => 'reading', 'current' => 'reading', 'in progress' => 'reading',
        'not yet read' => 'unread', 'not read' => 'unread', 'unread' => 'unread', 'to read' => 'unread', 'no' => 'unread',
    );
    return isset( $map[ $word ] ) ? $map[ $word ] : '';
}

/**
 * Parse pasted text or a CSV file into rows of number/title/author/status.
 * Returns array( 'rows' => array, 'skipped' => array of line descriptions ).
 */
function iao_parse_book_list( $text, $is_csv = false ) {
    $text = preg_replace( '/^\x{FEFF}/u', '', (string) $text );
    $text = str_replace( array( "\r\n", "\r" ), "\n", $text );
    $rows = array();
    $skipped = array();
    if ( $is_csv ) {
        // Parse the whole file so quoted fields may contain line breaks.
        $handle = fopen( 'php://temp', 'r+' );
        fwrite( $handle, $text );
        rewind( $handle );
        $records = array();
        while ( false !== ( $fields = fgetcsv( $handle, 0, ',', '"', '\\' ) ) ) { $records[] = $fields; }
        fclose( $handle );
    } else {
        $records = array();
        foreach ( explode( "\n", $text ) as $line ) {
            if ( false !== strpos( $line, "\t" ) ) {
                $records[] = explode( "\t", $line );
            } else {
                $records[] = iao_split_typed_line( $line );
            }
        }
    }
    foreach ( $records as $index => $fields ) {
        $fields = array_map( function ( $field ) { return trim( preg_replace( '/\s+/u', ' ', (string) $field ) ); }, (array) $fields );
        while ( $fields && '' === end( $fields ) ) { array_pop( $fields ); }
        if ( ! $fields || ( 1 === count( $fields ) && '' === $fields[0] ) ) { continue; }
        if ( 0 === $index && preg_grep( '/^(book\s*)?title$/i', $fields ) ) { continue; }
        $number = 0;
        if ( preg_match( '/^#?(\d{1,6})[.)]?$/', $fields[0], $m ) ) {
            $number = (int) $m[1];
            array_shift( $fields );
        }
        $title = isset( $fields[0] ) ? $fields[0] : '';
        $author = isset( $fields[1] ) ? $fields[1] : '';
        $status = isset( $fields[2] ) ? iao_import_status_word( $fields[2] ) : '';
        if ( '' === $title ) {
            /* translators: %d: line number in the pasted list. */
            $skipped[] = sprintf( __( 'Line %d has no title.', 'ink-and-ornament' ), $index + 1 );
            continue;
        }
        $rows[] = array(
            'number' => $number,
            'title' => sanitize_text_field( $title ),
            'author' => sanitize_text_field( $author ),
            'status' => $status,
        );
    }
    return array( 'rows' => $rows, 'skipped' => $skipped );
}

/** "12. Title — Author", "Title by Author", "Title - Author" or just "Title". */
function iao_split_typed_line( $line ) {
    $line = trim( $line );
    $fields = array();
    if ( preg_match( '/^#?(\d{1,6})[.)]?\s+(.*)$/u', $line, $m ) ) {
        $fields[] = $m[1];
        $line = $m[2];
    }
    $parts = preg_split( '/\s+[—–-]\s+/u', $line, 2 );
    if ( 2 === count( $parts ) ) {
        return array_merge( $fields, $parts );
    }
    if ( preg_match( '/^(.*\S)\s+by\s+(\S.*)$/iu', $line, $m ) ) {
        return array_merge( $fields, array( $m[1], $m[2] ) );
    }
    $fields[] = $line;
    return $fields;
}

/** Does a book with this number, or this title and author, already exist? */
function iao_existing_book_keys() {
    $keys = array( 'numbers' => array(), 'names' => array() );
    $ids = get_posts( array( 'post_type' => 'iao_book', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true ) );
    update_meta_cache( 'post', $ids );
    foreach ( $ids as $id ) {
        $number = (int) get_post_meta( $id, '_iao_number', true );
        if ( $number ) { $keys['numbers'][ $number ] = true; }
        $keys['names'][ iao_book_key( get_the_title( $id ), get_post_meta( $id, '_iao_author', true ) ) ] = true;
    }
    return $keys;
}
function iao_book_key( $title, $author ) {
    $normal = function ( $text ) {
        $text = html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
        $text = str_replace( array( '’', '‘', '“', '”' ), array( "'", "'", '"', '"' ), $text );
        return function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( $text ) ) : strtolower( trim( $text ) );
    };
    return $normal( $title ) . '|' . $normal( $author );
}

/** Mark rows as new or duplicate, and give unnumbered rows the next free numbers. */
function iao_plan_import( $rows ) {
    $existing = iao_existing_book_keys();
    $next = iao_next_book_number();
    $seen_numbers = array();
    $seen_names = array();
    foreach ( $rows as &$row ) {
        $key = iao_book_key( $row['title'], $row['author'] );
        if ( isset( $existing['names'][ $key ] ) || isset( $seen_names[ $key ] ) ) {
            $row['skip'] = __( 'already in the list', 'ink-and-ornament' );
        } elseif ( $row['number'] && ( isset( $existing['numbers'][ $row['number'] ] ) || isset( $seen_numbers[ $row['number'] ] ) ) ) {
            $row['skip'] = __( 'number already used', 'ink-and-ornament' );
        } else {
            $row['skip'] = '';
            $seen_names[ $key ] = true;
            if ( $row['number'] ) { $seen_numbers[ $row['number'] ] = true; }
        }
    }
    unset( $row );
    // Numbers for unnumbered new rows come after every number in use.
    $all = array_merge( array_keys( $existing['numbers'] ), array_keys( $seen_numbers ) );
    $next = max( $next, $all ? max( $all ) + 1 : 1 );
    foreach ( $rows as &$row ) {
        if ( '' === $row['skip'] && ! $row['number'] ) { $row['number'] = $next++; $row['numbered'] = true; }
    }
    unset( $row );
    return $rows;
}

function iao_run_import( $rows ) {
    if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 600 ); }
    wp_defer_term_counting( true );
    wp_suspend_cache_invalidation( true );
    $created = 0;
    foreach ( $rows as $row ) {
        if ( '' !== $row['skip'] ) { continue; }
        $id = wp_insert_post( array(
            'post_type' => 'iao_book',
            'post_status' => 'publish',
            'post_title' => $row['title'],
            'comment_status' => 'closed',
            'ping_status' => 'closed',
            'meta_input' => array(
                '_iao_author' => $row['author'],
                '_iao_number' => (int) $row['number'],
                '_iao_status' => $row['status'] ? $row['status'] : 'unread',
            ),
        ), true );
        if ( ! is_wp_error( $id ) ) { ++$created; }
    }
    wp_suspend_cache_invalidation( false );
    wp_defer_term_counting( false );
    return $created;
}

function iao_import_page() {
    if ( ! current_user_can( 'edit_posts' ) ) { return; }
    $step = 'form';
    $message = '';
    $error = '';
    $plan = array();
    $token = '';
    $transient = 'iao_import_' . get_current_user_id();

    if ( isset( $_POST['iao_import_confirm'] ) ) {
        check_admin_referer( 'iao_import_confirm' );
        $stored = get_transient( $transient );
        $given = isset( $_POST['iao_import_token'] ) ? sanitize_key( $_POST['iao_import_token'] ) : '';
        if ( ! is_array( $stored ) || ! hash_equals( $stored['token'], $given ) ) {
            $error = __( 'That preview has expired. Please paste or upload the list again.', 'ink-and-ornament' );
        } else {
            // Import in batches so a long list never runs into the host's time limit.
            $offset = isset( $stored['offset'] ) ? (int) $stored['offset'] : 0;
            $batch = array_slice( $stored['rows'], $offset, IAO_IMPORT_BATCH );
            $stored['created'] = ( isset( $stored['created'] ) ? (int) $stored['created'] : 0 ) + iao_run_import( iao_plan_import( $batch ) );
            $stored['offset'] = $offset + count( $batch );
            if ( $stored['offset'] < count( $stored['rows'] ) ) {
                set_transient( $transient, $stored, HOUR_IN_SECONDS );
                $token = $stored['token'];
                $step = 'continue';
            } else {
                delete_transient( $transient );
                $created = $stored['created'];
                /* translators: %s: number of books. */
                $message = sprintf( _n( '%s book was added to your list.', '%s books were added to your list.', $created, 'ink-and-ornament' ), number_format_i18n( $created ) );
            }
        }
    } elseif ( isset( $_POST['iao_import_preview'] ) ) {
        check_admin_referer( 'iao_import_preview' );
        $text = '';
        $is_csv = false;
        if ( ! empty( $_FILES['iao_import_file']['tmp_name'] ) && is_uploaded_file( $_FILES['iao_import_file']['tmp_name'] ) ) {
            if ( $_FILES['iao_import_file']['size'] > 2 * MB_IN_BYTES ) {
                $error = __( 'That file is larger than 2 MB. Is it the right file?', 'ink-and-ornament' );
            } else {
                $text = (string) file_get_contents( $_FILES['iao_import_file']['tmp_name'] );
                $name = isset( $_FILES['iao_import_file']['name'] ) ? strtolower( (string) $_FILES['iao_import_file']['name'] ) : '';
                $is_csv = '.csv' === substr( $name, -4 ) && false === strpos( $text, "\t" );
            }
        } elseif ( isset( $_POST['iao_import_text'] ) && is_string( $_POST['iao_import_text'] ) ) {
            $text = wp_unslash( $_POST['iao_import_text'] );
        }
        if ( ! $error ) {
            $text = wp_check_invalid_utf8( $text, true );
            $parsed = iao_parse_book_list( $text, $is_csv );
            if ( ! $parsed['rows'] ) {
                $error = __( 'No books were found. Paste one book per line, or choose a CSV file.', 'ink-and-ornament' );
            } else {
                $token = wp_generate_password( 20, false );
                set_transient( $transient, array( 'token' => strtolower( $token ), 'rows' => $parsed['rows'] ), HOUR_IN_SECONDS );
                $token = strtolower( $token );
                $plan = iao_plan_import( $parsed['rows'] );
                $skipped_lines = $parsed['skipped'];
                $step = 'preview';
            }
        }
    }
    $statuses = iao_book_statuses();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Import a book list', 'ink-and-ornament' ); ?></h1>
        <?php if ( $message ) : ?><div class="notice notice-success"><p><?php echo esc_html( $message ); ?> <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=iao_book' ) ); ?>"><?php esc_html_e( 'See all books', 'ink-and-ornament' ); ?></a></p></div><?php endif; ?>
        <?php if ( $error ) : ?><div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div><?php endif; ?>

        <?php if ( 'continue' === $step ) : ?>
            <p><?php
                /* translators: 1: rows done, 2: rows in the list. */
                echo esc_html( sprintf( __( 'Working through the list: %1$s of %2$s done. The next part starts by itself; if it does not, click Continue.', 'ink-and-ornament' ), number_format_i18n( $stored['offset'] ), number_format_i18n( count( $stored['rows'] ) ) ) );
            ?></p>
            <form method="post" id="iao-import-continue">
                <?php wp_nonce_field( 'iao_import_confirm' ); ?>
                <input type="hidden" name="iao_import_token" value="<?php echo esc_attr( $token ); ?>">
                <input type="hidden" name="iao_import_confirm" value="1">
                <?php submit_button( __( 'Continue', 'ink-and-ornament' ), 'primary', 'iao_import_continue', false ); ?>
            </form>
            <script>document.getElementById('iao-import-continue').submit();</script>
        <?php elseif ( 'preview' === $step ) :
            $new = array_filter( $plan, function ( $row ) { return '' === $row['skip']; } );
            $dupes = count( $plan ) - count( $new );
            ?>
            <h2><?php esc_html_e( 'Check before importing', 'ink-and-ornament' ); ?></h2>
            <p><?php
                /* translators: 1: books to add, 2: books skipped. */
                echo esc_html( sprintf( __( '%1$s new books will be added. %2$s will be skipped.', 'ink-and-ornament' ), number_format_i18n( count( $new ) ), number_format_i18n( $dupes + count( $skipped_lines ) ) ) );
            ?></p>
            <?php if ( $skipped_lines ) : ?><ul><?php foreach ( $skipped_lines as $line ) : ?><li><?php echo esc_html( $line ); ?></li><?php endforeach; ?></ul><?php endif; ?>
            <form method="post">
                <?php wp_nonce_field( 'iao_import_confirm' ); ?>
                <input type="hidden" name="iao_import_token" value="<?php echo esc_attr( $token ); ?>">
                <?php submit_button( sprintf( _n( 'Import %s book', 'Import %s books', count( $new ), 'ink-and-ornament' ), number_format_i18n( count( $new ) ) ), 'primary', 'iao_import_confirm', false, $new ? array() : array( 'disabled' => 'disabled' ) ); ?>
                <a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=iao_book&page=iao-import-books' ) ); ?>"><?php esc_html_e( 'Start over', 'ink-and-ornament' ); ?></a>
            </form>
            <table class="widefat striped" style="margin-top:16px;max-width:1000px;">
                <thead><tr><th style="width:60px;"><?php esc_html_e( 'No.', 'ink-and-ornament' ); ?></th><th><?php esc_html_e( 'Title', 'ink-and-ornament' ); ?></th><th><?php esc_html_e( 'Author', 'ink-and-ornament' ); ?></th><th><?php esc_html_e( 'Status', 'ink-and-ornament' ); ?></th><th><?php esc_html_e( 'Note', 'ink-and-ornament' ); ?></th></tr></thead>
                <tbody>
                <?php foreach ( $plan as $row ) : ?>
                    <tr<?php echo $row['skip'] ? ' style="opacity:.55;"' : ''; ?>>
                        <td><?php echo $row['number'] ? (int) $row['number'] : '—'; ?></td>
                        <td><?php echo esc_html( $row['title'] ); ?></td>
                        <td><?php echo esc_html( $row['author'] ); ?></td>
                        <td><?php echo esc_html( $statuses[ $row['status'] ? $row['status'] : 'unread' ] ); ?></td>
                        <td><?php echo esc_html( $row['skip'] ? sprintf( __( 'Skipped: %s', 'ink-and-ornament' ), $row['skip'] ) : ( ! empty( $row['numbered'] ) ? __( 'Numbered automatically', 'ink-and-ornament' ) : '' ) ); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else : ?>
            <p><?php esc_html_e( 'Add many books at once. You will see a preview before anything is saved, and books already in your list are skipped, so importing the same list twice does no harm.', 'ink-and-ornament' ); ?></p>
            <form method="post" enctype="multipart/form-data">
                <?php wp_nonce_field( 'iao_import_preview' ); ?>
                <h2><?php esc_html_e( 'Upload a CSV file', 'ink-and-ornament' ); ?></h2>
                <p><input type="file" name="iao_import_file" accept=".csv,.txt,.tsv,text/csv,text/plain"></p>
                <p class="description"><?php esc_html_e( 'Columns: number (optional), title, author, status (optional). Save a spreadsheet as CSV to get this file.', 'ink-and-ornament' ); ?></p>
                <h2><?php esc_html_e( 'Or paste the list', 'ink-and-ornament' ); ?></h2>
                <p><textarea name="iao_import_text" rows="14" class="large-text code" placeholder="<?php echo esc_attr( "1\tDesert Solitaire\tAbbey, Edward\n2. Flatland — Edwin A. Abbott\nMiddlemarch by George Eliot" ); ?>"></textarea></p>
                <p class="description"><?php esc_html_e( 'One book per line. Rows copied from a spreadsheet work as they are. Typed lines can look like “12. Title — Author” or “Title by Author”. A status column may say read, currently reading, or not yet read; anything else counts as not yet read.', 'ink-and-ornament' ); ?></p>
                <?php submit_button( __( 'Preview', 'ink-and-ornament' ), 'primary', 'iao_import_preview' ); ?>
            </form>
        <?php endif; ?>
    </div>
    <?php
}

<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** A simple reading note with an optional locally uploaded book cover. */
class IAO_Reading_Widget extends WP_Widget {
    public function __construct() {
        parent::__construct( 'iao_currently_reading', __( 'Currently Reading', 'ink-and-ornament' ), array(
            'description' => __( 'A book title, author, optional cover, and a short reading note.', 'ink-and-ornament' ),
            'show_instance_in_rest' => true,
        ) );
    }

    public function widget( $args, $instance ) {
        $heading = isset( $instance['title'] ) ? $instance['title'] : __( 'Currently reading', 'ink-and-ornament' );
        $heading = apply_filters( 'widget_title', $heading, $instance, $this->id_base );
        $book = isset( $instance['book'] ) ? $instance['book'] : '';
        $author = isset( $instance['author'] ) ? $instance['author'] : '';
        $note = isset( $instance['note'] ) ? $instance['note'] : '';
        $link = isset( $instance['link'] ) ? $instance['link'] : '';
        $cover = isset( $instance['cover'] ) ? absint( $instance['cover'] ) : 0;
        $from_list = ! empty( $instance['from_list'] ) ? iao_get_books( 'reading' ) : array();
        echo $args['before_widget']; // Trusted markup supplied by register_sidebar().
        if ( $heading ) { echo $args['before_title'] . wp_kses_post( $heading ) . $args['after_title']; }
        if ( $from_list ) {
            // Books marked Currently reading in the Books list; the typed book below is the fallback.
            foreach ( $from_list as $listed ) { $this->book_from_list( $listed ); }
            if ( $note ) { echo '<div class="reading-book-note">' . wpautop( esc_html( $note ) ) . '</div>'; }
            echo $args['after_widget'];
            return;
        }
        if ( $cover && wp_attachment_is_image( $cover ) ) {
            echo '<div class="reading-book-cover">';
            echo wp_get_attachment_image( $cover, 'medium', false, array( 'loading' => 'lazy', 'alt' => $book ? sprintf( __( 'Cover of %s', 'ink-and-ornament' ), $book ) : '' ) );
            echo '</div>';
        }
        if ( $book ) {
            echo '<p class="reading-book-title">';
            if ( $link ) { echo '<a href="' . esc_url( $link ) . '">'; }
            echo esc_html( $book );
            if ( $link ) { echo '</a>'; }
            echo '</p>';
        }
        if ( $author ) { echo '<p class="reading-book-author">' . esc_html( $author ) . '</p>'; }
        if ( $note ) { echo '<div class="reading-book-note">' . wpautop( esc_html( $note ) ) . '</div>'; }
        echo $args['after_widget'];
    }

    /** One book from the Books list: cover, title (linked to its latest entry, if any) and author. */
    private function book_from_list( $book ) {
        $cover = get_post_thumbnail_id( $book['id'] );
        $entries = iao_book_entries( $book['id'] );
        $latest = $entries ? end( $entries ) : null;
        $link = $latest ? get_permalink( $latest ) : '';
        if ( ! $link && iao_book_list_url() ) { $link = iao_book_list_url() . '#' . iao_book_anchor( $book ); }
        echo '<div class="reading-book">';
        if ( $cover ) {
            echo '<div class="reading-book-cover">';
            echo wp_get_attachment_image( $cover, 'medium', false, array( 'loading' => 'lazy', 'alt' => sprintf( __( 'Cover of %s', 'ink-and-ornament' ), $book['title'] ) ) );
            echo '</div>';
        }
        echo '<p class="reading-book-title">';
        if ( $link ) { echo '<a href="' . esc_url( $link ) . '">'; }
        echo esc_html( iao_reading_title( $book['title'] ) );
        if ( $link ) { echo '</a>'; }
        echo '</p>';
        if ( $book['author'] ) { echo '<p class="reading-book-author">' . esc_html( iao_reading_author( $book['author'] ) ) . '</p>'; }
        echo '</div>';
    }

    public function update( $new_instance, $old_instance ) {
        $clean = array();
        foreach ( array( 'title', 'book', 'author' ) as $field ) {
            $clean[ $field ] = sanitize_text_field( isset( $new_instance[ $field ] ) && is_string( $new_instance[ $field ] ) ? $new_instance[ $field ] : '' );
        }
        $clean['note'] = sanitize_textarea_field( isset( $new_instance['note'] ) && is_string( $new_instance['note'] ) ? $new_instance['note'] : '' );
        $clean['link'] = esc_url_raw( isset( $new_instance['link'] ) && is_string( $new_instance['link'] ) ? $new_instance['link'] : '' );
        $clean['from_list'] = ! empty( $new_instance['from_list'] ) ? 1 : 0;
        $clean['cover'] = isset( $new_instance['cover'] ) && is_scalar( $new_instance['cover'] ) ? absint( $new_instance['cover'] ) : 0;
        if ( $clean['cover'] && ! wp_attachment_is_image( $clean['cover'] ) ) { $clean['cover'] = 0; }
        return $clean;
    }

    public function form( $instance ) {
        $instance = wp_parse_args( $instance, array( 'title' => __( 'Currently reading', 'ink-and-ornament' ), 'book' => '', 'author' => '', 'note' => '', 'link' => '', 'cover' => 0, 'from_list' => 0 ) );
        ?>
        <p><input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id( 'from_list' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'from_list' ) ); ?>" value="1" <?php checked( ! empty( $instance['from_list'] ) ); ?>>
        <label for="<?php echo esc_attr( $this->get_field_id( 'from_list' ) ); ?>"><?php esc_html_e( 'Show the books marked “Currently reading” under Books', 'ink-and-ornament' ); ?></label><br>
        <span class="description"><?php esc_html_e( 'Uses each book’s cover and links to its latest entry. The book typed below shows only when no book is marked.', 'ink-and-ornament' ); ?></span></p>
        <?php
        $labels = array( 'title' => __( 'Widget heading', 'ink-and-ornament' ), 'book' => __( 'Book title', 'ink-and-ornament' ), 'author' => __( 'Author', 'ink-and-ornament' ), 'link' => __( 'Optional book link', 'ink-and-ornament' ) );
        foreach ( $labels as $field => $label ) : ?>
            <p><label for="<?php echo esc_attr( $this->get_field_id( $field ) ); ?>"><?php echo esc_html( $label ); ?></label>
            <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( $field ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( $field ) ); ?>" type="<?php echo 'link' === $field ? 'url' : 'text'; ?>" value="<?php echo esc_attr( $instance[ $field ] ); ?>"></p>
        <?php endforeach; ?>
        <div class="iao-book-controls">
            <p><strong><?php esc_html_e( 'Cover image (optional)', 'ink-and-ornament' ); ?></strong></p>
            <input class="iao-cover-id" type="hidden" name="<?php echo esc_attr( $this->get_field_name( 'cover' ) ); ?>" value="<?php echo absint( $instance['cover'] ); ?>">
            <div class="iao-cover-preview" style="margin-bottom:8px;max-width:120px;">
                <?php if ( $instance['cover'] ) { echo wp_get_attachment_image( absint( $instance['cover'] ), 'thumbnail', false, array( 'style' => 'max-width:100%;height:auto;' ) ); } ?>
            </div>
            <p><button type="button" class="button iao-choose-cover"><?php esc_html_e( 'Choose cover', 'ink-and-ornament' ); ?></button>
            <button type="button" class="button iao-remove-cover"><?php esc_html_e( 'Remove cover', 'ink-and-ornament' ); ?></button></p>
        </div>
        <p><label for="<?php echo esc_attr( $this->get_field_id( 'note' ) ); ?>"><?php esc_html_e( 'Reading note', 'ink-and-ornament' ); ?></label>
        <textarea class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'note' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'note' ) ); ?>" rows="3"><?php echo esc_textarea( $instance['note'] ); ?></textarea></p>
        <?php
    }
}

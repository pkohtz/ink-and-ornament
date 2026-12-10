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
        echo $args['before_widget']; // Trusted markup supplied by register_sidebar().
        if ( $heading ) { echo $args['before_title'] . wp_kses_post( $heading ) . $args['after_title']; }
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

    public function update( $new_instance, $old_instance ) {
        $clean = array();
        foreach ( array( 'title', 'book', 'author' ) as $field ) {
            $clean[ $field ] = sanitize_text_field( isset( $new_instance[ $field ] ) && is_string( $new_instance[ $field ] ) ? $new_instance[ $field ] : '' );
        }
        $clean['note'] = sanitize_textarea_field( isset( $new_instance['note'] ) && is_string( $new_instance['note'] ) ? $new_instance['note'] : '' );
        $clean['link'] = esc_url_raw( isset( $new_instance['link'] ) && is_string( $new_instance['link'] ) ? $new_instance['link'] : '' );
        $clean['cover'] = isset( $new_instance['cover'] ) && is_scalar( $new_instance['cover'] ) ? absint( $new_instance['cover'] ) : 0;
        if ( $clean['cover'] && ! wp_attachment_is_image( $clean['cover'] ) ) { $clean['cover'] = 0; }
        return $clean;
    }

    public function form( $instance ) {
        $instance = wp_parse_args( $instance, array( 'title' => __( 'Currently reading', 'ink-and-ornament' ), 'book' => '', 'author' => '', 'note' => '', 'link' => '', 'cover' => 0 ) );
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

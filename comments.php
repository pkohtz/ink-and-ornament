<?php
if ( ! defined( 'ABSPATH' ) || post_password_required() ) { return; }
?>
<section id="comments" class="comments-area">
    <?php if ( have_comments() ) : ?>
        <h2 class="comments-title"><?php esc_html_e( 'Letters in the margin', 'ink-and-ornament' ); ?></h2>
        <ol class="comment-list"><?php wp_list_comments( array( 'style' => 'ol', 'callback' => 'iao_comment', 'avatar_size' => 0, 'type' => 'comment' ) ); ?></ol>
        <?php the_comments_pagination( array( 'prev_text' => __( 'Earlier letters', 'ink-and-ornament' ), 'next_text' => __( 'Later letters', 'ink-and-ornament' ) ) ); ?>
        <?php if ( ! comments_open() ) : ?><p><?php esc_html_e( 'Comments are closed.', 'ink-and-ornament' ); ?></p><?php endif; ?>
    <?php endif; ?>
    <?php
    $fields = array(
        'author' => '<p class="comment-form-author"><label for="author">' . esc_html__( 'Name', 'ink-and-ornament' ) . ( get_option( 'require_name_email' ) ? ' <span aria-hidden="true">*</span>' : '' ) . '</label><input id="author" name="author" type="text" maxlength="245" autocomplete="name"' . ( get_option( 'require_name_email' ) ? ' required' : '' ) . '></p>',
        'email' => '<p class="comment-form-email"><label for="email">' . esc_html__( 'Email (not published)', 'ink-and-ornament' ) . ( get_option( 'require_name_email' ) ? ' <span aria-hidden="true">*</span>' : '' ) . '</label><input id="email" name="email" type="email" maxlength="100" autocomplete="email"' . ( get_option( 'require_name_email' ) ? ' required' : '' ) . '></p>',
        'url' => '', 'cookies' => '',
    );
    comment_form( array( 'title_reply' => __( 'Leave a letter', 'ink-and-ornament' ), 'label_submit' => __( 'Post comment', 'ink-and-ornament' ), 'fields' => $fields ) );
    ?>
</section>

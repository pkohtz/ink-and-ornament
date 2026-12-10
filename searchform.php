<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
    <label><span class="screen-reader-text"><?php esc_html_e( 'Search the journal', 'ink-and-ornament' ); ?></span><input type="search" class="search-field" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search…', 'ink-and-ornament' ); ?>"></label>
    <button type="submit" class="search-submit"><?php esc_html_e( 'Find', 'ink-and-ornament' ); ?></button>
</form>

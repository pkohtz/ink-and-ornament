<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
        </main>
        <?php get_sidebar(); ?>
    </div>
    <footer class="paper-footer">
        <p><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
        <a href="<?php echo esc_url( get_feed_link() ); ?>"><?php esc_html_e( 'RSS feed', 'ink-and-ornament' ); ?></a>
    </footer>
</div>
<?php wp_footer(); ?>
</body>
</html>

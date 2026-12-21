<?php if ( ! defined( 'ABSPATH' ) ) { exit; } $coming_soon = ! empty( $args['coming_soon'] ); ?>
<?php if ( ! $coming_soon ) : get_template_part( 'template-parts/newsletter' ); ?>
    <footer class="footer"><?php echo esc_html( book_talk_title() ); ?></footer>
</main>
<?php else : ?>
</main>
<footer class="footer"><?php echo esc_html( book_talk_title() ); ?></footer>
<?php endif; wp_footer(); ?>
</body>
</html>


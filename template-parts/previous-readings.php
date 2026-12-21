<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$current_id = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : get_the_ID();
$readings = new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 6, 'post__not_in' => array( $current_id ), 'date_query' => array( array( 'column' => 'post_date_gmt', 'before' => get_post_time( 'Y-m-d H:i:s', true, $current_id ), 'inclusive' => true ) ), 'orderby' => 'date', 'order' => 'DESC', 'ignore_sticky_posts' => true, 'no_found_rows' => true ) );
?>
<section class="content-section previous-readings" aria-labelledby="previous-title">
    <h2 id="previous-title"><span class="heading-highlight">Lecturas Anteriores</span></h2>
    <?php if ( $readings->have_posts() ) : ?>
    <div class="reading-grid">
        <?php while ( $readings->have_posts() ) : $readings->the_post(); ?>
        <article class="past-book" aria-labelledby="past-book-<?php the_ID(); ?>-title">
            <a class="past-book-link" href="<?php the_permalink(); ?>">
                <?php if ( has_post_thumbnail() ) : the_post_thumbnail( 'medium', array( 'class' => 'past-book-cover', 'loading' => 'lazy' ) ); endif; ?>
                <p class="past-book-month"><?php echo esc_html( get_the_date( 'F Y' ) ); ?></p>
                <h3 id="past-book-<?php the_ID(); ?>-title"><span class="heading-highlight"><?php the_title(); ?></span></h3>
            </a>
            <p class="past-book-author"><?php echo esc_html( btf_get_field( 'book_author' ) ); ?></p>
        </article>
        <?php endwhile; ?>
    </div>
    <?php else : ?><p class="video-caption">Las lecturas anteriores aparecerán acá.</p><?php endif; wp_reset_postdata(); ?>
</section>


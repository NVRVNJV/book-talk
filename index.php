<?php if ( ! defined( 'ABSPATH' ) ) { exit; } get_header(); ?>
<section class="content-section">
    <h1><span class="heading-highlight"><?php echo is_search() ? esc_html( 'Resultados para: ' . get_search_query() ) : esc_html( 'Lecturas' ); ?></span></h1>
    <?php if ( have_posts() ) : ?>
    <div class="reading-grid">
        <?php while ( have_posts() ) : the_post(); ?>
        <article class="past-book"><a class="past-book-link" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium', array( 'class' => 'past-book-cover', 'loading' => 'lazy' ) ); ?><h2><span class="heading-highlight"><?php the_title(); ?></span></h2></a><p class="past-book-author"><?php echo esc_html( btf_get_field( 'book_author' ) ); ?></p></article>
        <?php endwhile; ?>
    </div>
    <?php the_posts_pagination( array( 'prev_text' => 'Anteriores', 'next_text' => 'Siguientes' ) ); else : ?><p>No se encontraron lecturas.</p><?php endif; ?>
</section>
<?php get_footer(); ?>


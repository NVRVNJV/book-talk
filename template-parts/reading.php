<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$post_id = get_the_ID();
$protected = post_password_required();
$book_author = btf_get_field( 'book_author', $post_id );
$chooser = btf_get_field( 'book_chooser', $post_id );
$reason = btf_get_field( 'reason', $post_id );
$video = btf_youtube_embed( $post_id );
$summary = btf_rating_summary( $post_id );
?>
<article id="post-<?php the_ID(); ?>" aria-labelledby="book-title">
    <header class="book">
        <p class="month">Lectura del mes · <?php echo esc_html( get_the_date( 'F Y' ) ); ?></p>
        <?php if ( has_post_thumbnail() ) : the_post_thumbnail( 'large', array( 'class' => 'book-cover', 'fetchpriority' => 'high' ) ); endif; ?>
        <h1 id="book-title"><span class="heading-highlight"><?php the_title(); ?></span></h1>
        <?php if ( ! $protected ) : ?>
        <?php if ( $book_author ) : ?><h3 class="book-author"><span class="heading-highlight"><?php echo esc_html( $book_author ); ?></span></h3><?php endif; ?>
        <?php if ( $chooser ) : ?><p class="chosen-by"><em>elegido por <?php echo esc_html( $chooser ); ?></em></p><?php endif; ?>
        <div class="book-rating" role="status" aria-live="polite" aria-atomic="true" data-post-id="<?php echo absint( $post_id ); ?>">
            <p class="book-rating-score" id="book-rating-average"><?php echo $summary['count'] ? esc_html( number_format_i18n( $summary['average'], 1 ) . '/5 estrellas' ) : '—/5 estrellas'; ?></p>
            <p class="book-rating-count" id="book-rating-count"><?php echo $summary['count'] ? esc_html( $summary['count'] . ( 1 === $summary['count'] ? ' valoración' : ' valoraciones' ) ) : 'Sin valoraciones todavía'; ?></p>
        </div>
        <?php endif; ?>
    </header>
    <?php if ( $protected ) : echo get_the_password_form(); else : ?>
    <section class="content-section synopsis" aria-labelledby="synopsis-title">
        <h2 id="synopsis-title"><span class="heading-highlight">Sinopsis</span></h2>
        <?php the_content(); wp_link_pages(); ?>
    </section>
    <?php if ( $reason ) : ?>
    <section class="content-section introduction" aria-labelledby="introduction-title">
        <h2 id="introduction-title"><span class="heading-highlight">¿Por qué lo elegí?<?php if ( $chooser ) : ?> Una introducción por <?php echo esc_html( $chooser ); endif; ?></span></h2>
        <?php echo apply_filters( 'the_content', wp_kses_post( $reason ) ); ?>
    </section>
    <?php endif; ?>
    <section class="content-section" aria-labelledby="video-title">
        <h2 id="video-title"><span class="heading-highlight">Video debate</span></h2>
        <?php if ( $video ) : ?>
        <div class="video-frame"><iframe src="<?php echo esc_url( $video ); ?>" title="<?php echo esc_attr( 'Video debate: ' . get_the_title() ); ?>" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
        <?php else : ?><p class="video-caption">El video se publicará después del encuentro.</p><?php endif; ?>
    </section>
    <?php
    global $withcomments;
    $previous_withcomments = $withcomments;
    $withcomments = true;
    comments_template();
    $withcomments = $previous_withcomments;
    endif;
    get_template_part( 'template-parts/previous-readings', null, array( 'post_id' => $post_id ) );
    ?>
</article>

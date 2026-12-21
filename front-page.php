<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
// Respect a static front page, including the coming-soon page template.
if ( is_page() ) {
    if ( 'page-templates/coming-soon.php' === get_page_template_slug() ) {
        require get_template_directory() . '/page-templates/coming-soon.php';
    } else {
        require get_template_directory() . '/page.php';
    }
    return;
}
get_header();
$reading = new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1, 'orderby' => 'date', 'order' => 'DESC', 'ignore_sticky_posts' => true, 'no_found_rows' => true ) );
if ( $reading->have_posts() ) {
    while ( $reading->have_posts() ) { $reading->the_post(); get_template_part( 'template-parts/reading' ); }
    wp_reset_postdata();
} else {
    echo '<section class="book"><h1><span class="heading-highlight">' . esc_html( book_talk_title() ) . '</span></h1><p>La próxima lectura se anunciará acá.</p></section>';
}
get_footer();

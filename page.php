<?php if ( ! defined( 'ABSPATH' ) ) { exit; } get_header(); ?>
<?php while ( have_posts() ) : the_post(); ?>
<article class="content-section page-content">
    <h1><span class="heading-highlight"><?php the_title(); ?></span></h1>
    <?php the_content(); wp_link_pages(); ?>
</article>
<?php endwhile; get_footer(); ?>


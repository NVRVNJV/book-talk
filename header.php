<?php if ( ! defined( 'ABSPATH' ) ) { exit; } $coming_soon = ! empty( $args['coming_soon'] ); ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <?php if ( ! has_site_icon() ) : ?>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%23000'/%3E%3Cpath d='M6 8h7l3 2 3-2h7v17h-7l-3 2-3-2H6zM16 10v17' fill='none' stroke='%23fff' stroke-width='2' stroke-linejoin='round'/%3E%3C/svg%3E">
    <?php endif; wp_head(); ?>
</head>
<body <?php body_class( $coming_soon ? 'book-talk-coming-soon' : '' ); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#lectura">Ir al contenido</a>
<header class="navbar">
    <nav aria-label="Navegación principal">
        <a class="navbar-title" href="<?php echo esc_url( home_url( '/' ) ); ?>">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
            <span class="heading-highlight"><?php echo esc_html( book_talk_title() ); ?></span>
        </a>
    </nav>
</header>
<main class="<?php echo $coming_soon ? 'coming-soon-main' : 'reading-column'; ?>" id="lectura">


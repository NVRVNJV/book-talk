<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'BOOK_TALK_VERSION', '1.0.0' );

// A separately activated BTF plugin wins. Otherwise load the bundled copy automatically.
if ( ! defined( 'BTF_VERSION' ) ) { require_once get_template_directory() . '/inc/book-talk-fields/book-talk-fields.php'; }

function book_talk_setup() {
    load_theme_textdomain( 'book-talk', get_template_directory() . '/languages' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'html5', array( 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'editor-styles' );
    add_theme_support( 'align-wide' );
    add_editor_style( 'style.css' );
    $GLOBALS['content_width'] = 800;
}
add_action( 'after_setup_theme', 'book_talk_setup' );

function book_talk_assets() {
    wp_enqueue_style( 'book-talk', get_template_directory_uri() . '/style.css', array(), BOOK_TALK_VERSION );
    if ( is_child_theme() ) { wp_enqueue_style( 'book-talk-child', get_stylesheet_uri(), array( 'book-talk' ), wp_get_theme()->get( 'Version' ) ); }
    if ( is_page_template( 'page-templates/coming-soon.php' ) ) {
        wp_enqueue_script( 'book-talk-coming-soon', get_template_directory_uri() . '/assets/js/coming-soon.js', array(), BOOK_TALK_VERSION, true );
    } else {
        wp_enqueue_script( 'book-talk', get_template_directory_uri() . '/assets/js/script.js', array(), BOOK_TALK_VERSION, true );
        wp_localize_script( 'book-talk', 'BookTalk', array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ) ) );
    }
}
add_action( 'wp_enqueue_scripts', 'book_talk_assets' );

function book_talk_title() { return get_theme_mod( 'book_talk_title', 'Club de lectura' ); }
function book_talk_customizer( $customize ) {
    $customize->add_section( 'book_talk_brand', array( 'title' => 'Book Talk', 'priority' => 35 ) );
    $customize->add_setting( 'book_talk_title', array( 'default' => 'Club de lectura', 'sanitize_callback' => 'sanitize_text_field' ) );
    $customize->add_control( 'book_talk_title', array( 'label' => 'Título centrado en navbar y footer', 'section' => 'book_talk_brand', 'type' => 'text' ) );
}
add_action( 'customize_register', 'book_talk_customizer' );

function book_talk_order_comment_fields( $fields ) {
    $ordered = array();
    foreach ( array( 'author', 'email', 'comment', 'btf_rating', 'cookies' ) as $key ) { if ( isset( $fields[ $key ] ) ) { $ordered[ $key ] = $fields[ $key ]; } }
    return $ordered + $fields;
}

function book_talk_comment( $comment, $args, $depth ) {
    $post_id = (int) $comment->comment_post_ID;
    $recipient_id = (int) get_comment_meta( $comment->comment_ID, '_btf_reply_to', true );
    if ( ! $recipient_id ) { $recipient_id = (int) $comment->comment_parent; }
    $recipient = $recipient_id ? get_comment( $recipient_id ) : null;
    if ( $recipient && ( (int) $recipient->comment_post_ID !== $post_id || '1' !== (string) $recipient->comment_approved ) ) { $recipient = null; }
    $rating = function_exists( 'btf_comment_rating' ) ? btf_comment_rating( $comment ) : 0;
    ?>
    <li id="comment-<?php comment_ID(); ?>" <?php comment_class( array( 'comment', $depth > 1 ? 'comment-reply' : 'comment-thread' ), $comment ); ?> data-level="<?php echo esc_attr( min( 4, $depth ) ); ?>">
        <div class="comment-header">
            <p class="comment-name"><span class="heading-highlight"><?php echo esc_html( get_comment_author( $comment ) ); ?></span></p>
            <time class="comment-meta" datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>"><?php echo esc_html( get_comment_date( 'j M Y', $comment ) ); ?></time>
        </div>
        <?php if ( $rating ) : ?><p class="comment-rating"><?php echo esc_html( $rating . '/5 estrellas' ); ?></p><?php endif; ?>
        <?php if ( $recipient ) : ?><p class="reply-context">En respuesta a <a href="#comment-<?php echo absint( $recipient->comment_ID ); ?>"><?php echo esc_html( get_comment_author( $recipient ) ); ?></a></p><?php endif; ?>
        <?php if ( '0' === (string) $comment->comment_approved ) : ?><p class="reply-context">Tu comentario está pendiente de moderación.</p><?php endif; ?>
        <div class="comment-text"><?php comment_text( $comment ); ?></div>
        <?php if ( comments_open( $post_id ) && '1' === (string) $comment->comment_approved ) : ?>
        <div class="comment-actions"><a class="reply-button" data-action="reply" data-comment-id="<?php echo absint( $comment->comment_ID ); ?>" data-author="<?php echo esc_attr( get_comment_author( $comment ) ); ?>" href="<?php echo esc_url( add_query_arg( 'replytocom', $comment->comment_ID, get_permalink( $post_id ) ) ); ?>#respond" aria-controls="respond" aria-label="<?php echo esc_attr( 'Responder a ' . get_comment_author( $comment ) ); ?>">Responder</a></div>
        <?php endif;
}
function book_talk_comment_end() { echo '</li>'; }

function book_talk_notice( $type ) {
    $value = btf_request_value( $type, $_GET );
    $messages = array(
        'btf_vote' => array(
            'pending' => 'Te enviamos un email. Confirmá tu voto para sumarlo al promedio.',
            'verified' => 'Tu voto quedó confirmado. Se sumará al promedio cuando el comentario esté aprobado.',
            'mail-error' => 'Tu comentario se guardó, pero no pudimos enviar la confirmación del voto. Volvé a intentarlo más tarde.',
            'storage-error' => 'Tu comentario se guardó, pero la valoración no pudo registrarse.',
        ),
        'btf_newsletter' => array(
            'pending' => 'Revisá tu correo y confirmá la suscripción.',
            'subscribed' => 'Tu suscripción está confirmada.',
            'already' => 'Ese email ya está suscrito.',
            'unsubscribed' => 'Tu suscripción fue dada de baja.',
            'mail-error' => 'No pudimos enviar el email de confirmación. Volvé a intentarlo más tarde.',
            'storage-error' => 'No pudimos registrar la suscripción. Volvé a intentarlo más tarde.',
        ),
    );
    return isset( $messages[ $type ][ $value ] ) ? $messages[ $type ][ $value ] : '';
}


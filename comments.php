<?php
if ( ! defined( 'ABSPATH' ) || post_password_required() ) { return; }
$post_id = get_the_ID();
$total = (int) get_comments( array( 'post_id' => $post_id, 'status' => 'approve', 'type' => 'comment', 'count' => true ) );
$roots = (int) get_comments( array( 'post_id' => $post_id, 'status' => 'approve', 'type' => 'comment', 'parent' => 0, 'count' => true ) );
$replies = max( 0, $total - $roots );
$notice = book_talk_notice( 'btf_vote' );
$replying = isset( $_GET['replytocom'] ) && absint( $_GET['replytocom'] ) > 0;
?>
<section class="content-section comments" id="comments" aria-labelledby="comments-title">
    <div class="comments-heading">
        <h2 id="comments-title"><span class="heading-highlight">Comentarios</span></h2>
        <p class="comment-count"><?php echo esc_html( $roots . ( 1 === $roots ? ' comentario' : ' comentarios' ) . ' · ' . $replies . ( 1 === $replies ? ' respuesta' : ' respuestas' ) ); ?></p>
    </div>
    <?php if ( $notice ) : ?><p class="form-status vote-notice" role="status"><?php echo esc_html( $notice ); ?></p><?php endif; ?>
    <?php
    if ( comments_open() ) {
        $commenter = wp_get_current_commenter();
        $fields = array(
            'author' => '<div class="field"><label class="field-label" for="author">Tu nombre</label><input id="author" name="author" type="text" autocomplete="name" placeholder="¿Cómo te llamás?" maxlength="80" value="' . esc_attr( $commenter['comment_author'] ) . '" required></div>',
            'email' => '<div class="field"><label class="field-label" for="email">Tu email</label><input id="email" name="email" type="email" autocomplete="email" placeholder="nombre@ejemplo.com" maxlength="100" value="' . esc_attr( $commenter['comment_author_email'] ) . '" aria-describedby="email-notes" required></div>',
            'btf_rating' => btf_rating_fields_html( $post_id ),
            'cookies' => '<div class="comment-cookie-consent"><label><input name="wp-comment-cookies-consent" id="wp-comment-cookies-consent" type="checkbox" value="yes"> Recordar mi nombre y email en este navegador.</label></div>',
        );
        add_filter( 'comment_form_fields', 'book_talk_order_comment_fields' );
        comment_form( array(
            'fields' => $fields,
            'comment_field' => '<div class="field"><label class="field-label" for="comment">Tu comentario</label><textarea id="comment" name="comment" placeholder="¿Qué te dejó esta lectura?" maxlength="3000" required></textarea></div>',
            'title_reply' => '', 'title_reply_to' => 'En respuesta a %s',
            'title_reply_before' => '<p id="reply-title" class="reply-context"' . ( $replying ? '' : ' hidden' ) . '>', 'title_reply_after' => '</p>',
            'comment_notes_before' => '<p id="email-notes" class="preview-note email-note">Tu email no se publica. Se usa para confirmar un único voto por libro.</p>',
            'comment_notes_after' => '', 'cancel_reply_before' => '<span class="visually-hidden">', 'cancel_reply_after' => '</span>',
            'logged_in_as' => '<p class="preview-note email-note">Comentás con tu cuenta de WordPress. Confirmá tu primer voto desde el email de tu cuenta.</p>',
            'label_submit' => $replying ? 'Publicar respuesta' : 'Publicar comentario', 'class_submit' => 'submit-comment',
            'submit_button' => '<button name="%1$s" type="submit" id="%2$s" class="%3$s">%4$s</button>',
            'submit_field' => '<div class="reply-form-actions">%1$s <a class="cancel-reply" data-action="cancel-reply" href="' . esc_url( get_permalink( $post_id ) ) . '#respond"' . ( $replying ? '' : ' hidden' ) . '>Cancelar</a> %2$s</div>',
            'class_form' => 'comment-form', 'format' => 'html5',
        ), $post_id );
        remove_filter( 'comment_form_fields', 'book_talk_order_comment_fields' );
    }
    ?>
    <?php if ( have_comments() ) : ?>
    <ol class="comment-list" id="comment-list">
        <?php wp_list_comments( array( 'style' => 'ol', 'type' => 'comment', 'max_depth' => 4, 'callback' => 'book_talk_comment', 'end-callback' => 'book_talk_comment_end', 'avatar_size' => 0 ) ); ?>
    </ol>
    <?php the_comments_pagination( array( 'prev_text' => 'Comentarios anteriores', 'next_text' => 'Comentarios siguientes' ) ); ?>
    <?php endif; ?>
    <?php if ( ! comments_open() ) : ?><p class="video-caption">Los comentarios están cerrados para esta lectura.</p><?php endif; ?>
</section>

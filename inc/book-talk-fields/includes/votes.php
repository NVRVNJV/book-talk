<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function btf_vote_cookie_name( $post_id ) { return 'btf_vote_' . absint( $post_id ); }
function btf_vote_cookie( $post_id ) {
    global $wpdb;
    $value = isset( $_COOKIE[ btf_vote_cookie_name( $post_id ) ] ) && is_string( $_COOKIE[ btf_vote_cookie_name( $post_id ) ] ) ? $_COOKIE[ btf_vote_cookie_name( $post_id ) ] : '';
    $parts = explode( ':', $value );
    if ( 4 !== count( $parts ) || (string) absint( $post_id ) !== $parts[0] || ! ctype_digit( $parts[2] ) || (int) $parts[2] < time() || ! preg_match( '/^[a-f0-9]{64}$/', $parts[1] ) ) { return false; }
    $payload = implode( ':', array_slice( $parts, 0, 3 ) );
    if ( ! hash_equals( hash_hmac( 'sha256', $payload, wp_salt( 'secure_auth' ) ), $parts[3] ) ) { return false; }
    return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . btf_table( 'votes' ) . ' WHERE post_id = %d AND email_key = %s AND verified = 1', $post_id, $parts[1] ) );
}
function btf_set_vote_cookie( $post_id, $email_key ) {
    $expires = time() + YEAR_IN_SECONDS;
    $payload = absint( $post_id ) . ':' . $email_key . ':' . $expires;
    $value = $payload . ':' . hash_hmac( 'sha256', $payload, wp_salt( 'secure_auth' ) );
    if ( headers_sent() ) { return; }
    setcookie( btf_vote_cookie_name( $post_id ), $value, array(
        'expires' => $expires, 'path' => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
        'domain' => defined( 'COOKIE_DOMAIN' ) && COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
        'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax',
    ) );
    $_COOKIE[ btf_vote_cookie_name( $post_id ) ] = $value;
}

/** The stored tree never exceeds four levels. A separate reference retains the actual recipient. */
function btf_comment_depth( $comment_id ) {
    $depth = 0; $seen = array();
    while ( $comment_id ) {
        if ( isset( $seen[ $comment_id ] ) || $depth >= 100 ) { return 100; }
        $seen[ $comment_id ] = true;
        $comment = get_comment( $comment_id );
        if ( ! $comment ) { break; }
        ++$depth;
        $comment_id = (int) $comment->comment_parent;
    }
    return $depth;
}
function btf_prepare_comment( $data ) {
    $post_id = isset( $data['comment_post_ID'] ) ? absint( $data['comment_post_ID'] ) : 0;
    if ( 'post' !== get_post_type( $post_id ) || ! empty( $data['comment_type'] ) && 'comment' !== $data['comment_type'] ) { return $data; }
    $target_id = isset( $data['comment_parent'] ) ? absint( $data['comment_parent'] ) : 0;
    if ( $target_id ) {
        $target = get_comment( $target_id );
        if ( ! $target || (int) $target->comment_post_ID !== $post_id || '1' !== (string) $target->comment_approved || btf_comment_depth( $target_id ) >= 100 ) {
            wp_die( 'La respuesta debe pertenecer a un comentario publicado de este libro.', 'Respuesta inválida', array( 'response' => 400 ) );
        }
        $stored_parent = $target;
        while ( btf_comment_depth( $stored_parent->comment_ID ) >= 4 ) { $stored_parent = get_comment( $stored_parent->comment_parent ); }
        $data['comment_parent'] = (int) $stored_parent->comment_ID;
        $data['comment_meta'] = isset( $data['comment_meta'] ) && is_array( $data['comment_meta'] ) ? $data['comment_meta'] : array();
        $data['comment_meta']['_btf_reply_to'] = $target_id;
    }
    if ( ! isset( $_POST['btf_form'] ) && ! isset( $_POST['btf_rating'] ) ) { return $data; }
    if ( '1' !== btf_request_value( 'btf_form', $_POST ) || ! wp_verify_nonce( btf_request_value( 'btf_comment_nonce', $_POST ), 'btf_comment_' . $post_id ) ) {
        wp_die( 'El formulario venció. Recargá la página y volvé a enviar tu comentario.', 'Formulario vencido', array( 'response' => 403, 'back_link' => true ) );
    }
    $email = btf_email( isset( $data['comment_author_email'] ) ? $data['comment_author_email'] : '' );
    if ( ! $email ) { wp_die( 'Ingresá un email válido. No se publicará.', 'Email requerido', array( 'response' => 400, 'back_link' => true ) ); }
    $data['comment_author_email'] = $email;
    $rating = btf_request_value( 'btf_rating', $_POST );
    if ( isset( $_POST['btf_rating'] ) && ( ! is_string( $_POST['btf_rating'] ) || ! preg_match( '/^[1-5]$/', $rating ) ) ) {
        wp_die( 'La valoración debe ser un número entero de 1 a 5 estrellas.', 'Valoración inválida', array( 'response' => 400 ) );
    }
    $cookie = btf_vote_cookie( $post_id );
    if ( $rating && $cookie && ! is_user_logged_in() && ! hash_equals( $cookie->email_key, btf_email_key( $email ) ) ) {
        wp_die( 'Este navegador ya registra un voto para este libro. Podés seguir comentando sin agregar otra valoración.', 'Voto ya registrado', array( 'response' => 400, 'back_link' => true ) );
    }
    $data['comment_meta'] = isset( $data['comment_meta'] ) && is_array( $data['comment_meta'] ) ? $data['comment_meta'] : array();
    $data['comment_meta']['_btf_requested_rating'] = $rating ? (int) $rating : 0;
    return $data;
}
add_filter( 'preprocess_comment', 'btf_prepare_comment', 20 );

function btf_record_comment_vote( $comment_id, $approved, $data ) {
    global $wpdb;
    $comment = get_comment( $comment_id );
    if ( ! $comment || 'post' !== get_post_type( $comment->comment_post_ID ) || in_array( (string) $approved, array( 'spam', 'trash' ), true ) ) { return; }
    $rating = (int) get_comment_meta( $comment_id, '_btf_requested_rating', true );
    if ( $rating < 1 || $rating > 5 ) { return; }
    $email = btf_email( $comment->comment_author_email );
    if ( ! $email ) { return; }
    $post_id = (int) $comment->comment_post_ID;
    $key = btf_email_key( $email );
    $table = btf_table( 'votes' );
    $now = gmdate( 'Y-m-d H:i:s' );
    // The UNIQUE(post_id,email_key) index, not the cookie, enforces deduplication, including concurrent requests.
    $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $table (post_id,email_key,created_at,updated_at) VALUES (%d,%s,%s,%s)", $post_id, $key, $now, $now ) );
    $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE post_id = %d AND email_key = %s", $post_id, $key ) );
    if ( ! $row ) { update_comment_meta( $comment_id, '_btf_vote_state', 'storage-error' ); return; }
    update_comment_meta( $comment_id, '_btf_vote_id', (int) $row->id );
    $cookie = btf_vote_cookie( $post_id );
    $trusted = $cookie && hash_equals( $key, $cookie->email_key );
    if ( $trusted ) {
        $wpdb->update( $table, array( 'comment_id' => $comment_id, 'rating' => $rating, 'verified' => 1, 'pending_comment_id' => 0, 'pending_rating' => 0, 'token_hash' => '', 'expires_at' => null, 'updated_at' => $now ), array( 'id' => $row->id ) );
        update_comment_meta( $comment_id, '_btf_vote_state', 'verified' );
        btf_set_vote_cookie( $post_id, $key );
        return;
    }
    update_comment_meta( $comment_id, '_btf_vote_state', 'pending' );
    $throttle = 'btf_vote_mail_' . $post_id . '_' . substr( $key, 0, 24 );
    if ( get_transient( $throttle ) && $row->token_hash && $row->expires_at && strtotime( $row->expires_at . ' UTC' ) >= time() ) { return; }
    $token = bin2hex( random_bytes( 32 ) );
    $wpdb->update( $table, array( 'pending_comment_id' => $comment_id, 'pending_rating' => $rating, 'token_hash' => hash( 'sha256', $token ), 'expires_at' => gmdate( 'Y-m-d H:i:s', time() + 2 * DAY_IN_SECONDS ), 'updated_at' => $now ), array( 'id' => $row->id ) );
    $url = add_query_arg( array( 'action' => 'btf_verify_vote', 'id' => (int) $row->id, 'token' => $token ), admin_url( 'admin-post.php' ) );
    $body = "Elegiste $rating/5 estrellas para «" . wp_strip_all_tags( get_the_title( $post_id ) ) . "».\n\nConfirmá tu voto en este enlace:\n$url\n\nEl enlace vence en 48 horas. Si no hiciste esta valoración, ignorá este correo.\n\nTu email no se publicará.";
    if ( wp_mail( $email, 'Confirmá tu voto · ' . wp_strip_all_tags( get_bloginfo( 'name' ) ), $body ) ) { set_transient( $throttle, 1, 2 * MINUTE_IN_SECONDS ); }
    else { delete_transient( $throttle ); update_comment_meta( $comment_id, '_btf_vote_state', 'mail-error' ); }
}
add_action( 'comment_post', 'btf_record_comment_vote', 20, 3 );

function btf_valid_vote_token( $row, $token ) {
    return $row && preg_match( '/^[a-f0-9]{64}$/', $token ) && $row->token_hash && hash_equals( $row->token_hash, hash( 'sha256', $token ) ) && $row->expires_at && strtotime( $row->expires_at . ' UTC' ) >= time() && (int) $row->pending_rating >= 1 && (int) $row->pending_rating <= 5;
}
function btf_verify_vote() {
    global $wpdb;
    nocache_headers();
    $id = absint( btf_request_value( 'id' ) );
    $token = btf_request_value( 'token' );
    $table = btf_table( 'votes' );
    $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
    if ( ! btf_valid_vote_token( $row, $token ) ) { wp_die( 'El enlace venció, ya se usó o fue reemplazado por una confirmación más reciente.', 'Enlace no válido', array( 'response' => 410 ) ); }
    $comment = get_comment( $row->pending_comment_id );
    if ( ! $comment || (int) $comment->comment_post_ID !== (int) $row->post_id || ! hash_equals( $row->email_key, btf_email_key( $comment->comment_author_email ) ) || in_array( $comment->comment_approved, array( 'spam', 'trash' ), true ) || 'publish' !== get_post_status( $row->post_id ) ) {
        wp_die( 'La valoración ya no está disponible.', 'Voto no disponible', array( 'response' => 410 ) );
    }
    if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
        btf_confirmation_screen( 'Confirmar mi voto', 'Confirmá tu valoración de ' . (int) $row->pending_rating . '/5 estrellas para «' . wp_strip_all_tags( get_the_title( $row->post_id ) ) . '». Si tu comentario está en moderación, se sumará al promedio cuando sea aprobado.', 'btf_verify_vote', $id, $token );
    }
    if ( ! wp_verify_nonce( btf_request_value( 'btf_nonce', $_POST ), 'btf_verify_vote_' . $id ) ) { wp_die( 'Recargá esta pantalla para confirmar tu voto.', 'Formulario vencido', array( 'response' => 403 ) ); }
    $updated = $wpdb->query( $wpdb->prepare( "UPDATE $table SET comment_id = pending_comment_id, rating = pending_rating, verified = 1, pending_comment_id = 0, pending_rating = 0, token_hash = '', expires_at = NULL, updated_at = %s WHERE id = %d AND token_hash = %s AND expires_at >= %s", gmdate( 'Y-m-d H:i:s' ), $id, hash( 'sha256', $token ), gmdate( 'Y-m-d H:i:s' ) ) );
    if ( 1 !== $updated ) { wp_die( 'El enlace ya fue utilizado. No se agregó otro voto.', 'Voto ya procesado', array( 'response' => 409 ) ); }
    update_comment_meta( $row->pending_comment_id, '_btf_vote_state', 'verified' );
    btf_set_vote_cookie( $row->post_id, $row->email_key );
    wp_safe_redirect( add_query_arg( 'btf_vote', 'verified', get_permalink( $row->post_id ) ) . '#comments', 303 );
    exit;
}
add_action( 'admin_post_btf_verify_vote', 'btf_verify_vote' );
add_action( 'admin_post_nopriv_btf_verify_vote', 'btf_verify_vote' );

function btf_rating_summary( $post_id ) {
    global $wpdb;
    $table = btf_table( 'votes' );
    $row = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS total, AVG(v.rating) AS average FROM $table v INNER JOIN $wpdb->comments c ON c.comment_ID = v.comment_id AND c.comment_post_ID = v.post_id WHERE v.post_id = %d AND v.verified = 1 AND v.rating BETWEEN 1 AND 5 AND c.comment_approved = '1' AND (c.comment_type = '' OR c.comment_type = 'comment')", $post_id ) );
    return array( 'count' => $row ? (int) $row->total : 0, 'average' => $row && (int) $row->total ? round( (float) $row->average, 1 ) : null );
}
function btf_comment_rating( $comment ) {
    global $wpdb;
    if ( '1' !== (string) $comment->comment_approved ) { return 0; }
    return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT rating FROM ' . btf_table( 'votes' ) . ' WHERE post_id = %d AND email_key = %s AND verified = 1 AND rating BETWEEN 1 AND 5', $comment->comment_post_ID, btf_email_key( $comment->comment_author_email ) ) );
}
function btf_rating_summary_ajax() {
    $post_id = absint( btf_request_value( 'post_id', $_GET ) );
    if ( 'publish' !== get_post_status( $post_id ) || 'post' !== get_post_type( $post_id ) || post_password_required( $post_id ) ) { wp_send_json_error( array( 'message' => 'Libro no disponible.' ), 404 ); }
    nocache_headers();
    wp_send_json_success( btf_rating_summary( $post_id ) );
}
add_action( 'wp_ajax_btf_rating_summary', 'btf_rating_summary_ajax' );
add_action( 'wp_ajax_nopriv_btf_rating_summary', 'btf_rating_summary_ajax' );

function btf_comment_redirect( $location, $comment ) {
    $state = get_comment_meta( $comment->comment_ID, '_btf_vote_state', true );
    if ( $state ) { $location = add_query_arg( 'btf_vote', $state, $location ); }
    return $location;
}
add_filter( 'comment_post_redirect', 'btf_comment_redirect', 10, 2 );

function btf_rating_fields_html( $post_id ) {
    $cookie = btf_vote_cookie( $post_id );
    $rating = 0;
    ob_start(); ?>
    <fieldset class="rating-field">
        <legend class="field-label">Tu valoración del libro <span class="field-optional">(opcional)</span></legend>
        <div class="rating-picker">
            <?php for ( $star = 1; $star <= 5; ++$star ) : ?>
            <label class="rating-option" data-filled="<?php echo $star <= $rating ? 'true' : 'false'; ?>">
                <input class="visually-hidden" type="radio" name="btf_rating" value="<?php echo esc_attr( $star ); ?>" aria-label="<?php echo esc_attr( $star . ( 1 === $star ? ' estrella' : ' estrellas' ) ); ?>" <?php checked( $rating, $star ); ?>>
                <span class="rating-star" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"><path d="m12 3 2.78 5.63L21 9.54l-4.5 4.39 1.06 6.2L12 17.2l-5.56 2.93 1.06-6.2L3 9.54l6.22-.91L12 3Z"/></svg></span>
            </label>
            <?php endfor; ?>
        </div>
        <p class="rating-value" aria-live="polite"><?php echo $rating ? esc_html( $rating . '/5 estrellas' ) : 'Sin valoración'; ?></p>
        <button class="clear-rating" type="button" data-action="clear-rating">Sin valoración</button>
        <p class="rating-hint"><?php echo $cookie ? 'Ya registraste un voto. Podés actualizarlo con el mismo email o seguir comentando sin otra valoración.' : 'Un voto por email y libro. Confirmá tu primer voto desde el correo que te enviamos.'; ?></p>
    </fieldset>
    <input type="hidden" name="btf_form" value="1">
    <?php wp_nonce_field( 'btf_comment_' . absint( $post_id ), 'btf_comment_nonce', false ); ?>
    <?php return ob_get_clean();
}

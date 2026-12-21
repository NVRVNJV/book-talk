<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function btf_newsletter_return( $state, $post_id = 0 ) {
    $url = $post_id && 'publish' === get_post_status( $post_id ) ? get_permalink( $post_id ) : home_url( '/' );
    wp_safe_redirect( add_query_arg( 'btf_newsletter', $state, $url ) . '#newsletter', 303 );
    exit;
}
function btf_subscribe() {
    global $wpdb;
    if ( 'POST' !== $_SERVER['REQUEST_METHOD'] || ! wp_verify_nonce( btf_request_value( 'btf_nonce', $_POST ), 'btf_newsletter' ) ) {
        wp_die( 'Recargá la página para enviar el formulario.', 'Formulario vencido', array( 'response' => 403, 'back_link' => true ) );
    }
    $email = btf_email( btf_request_value( 'email', $_POST ) );
    $post_id = absint( btf_request_value( 'post_id', $_POST ) );
    if ( ! $email ) { wp_die( 'Ingresá un email válido.', 'Email inválido', array( 'response' => 400, 'back_link' => true ) ); }
    $key = btf_email_key( $email );
    $table = btf_table( 'subscribers' );
    $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $table (email,email_key,created_at) VALUES (%s,%s,%s)", $email, $key, gmdate( 'Y-m-d H:i:s' ) ) );
    $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE email_key = %s", $key ) );
    if ( ! $row ) { btf_newsletter_return( 'storage-error', $post_id ); }
    if ( 'subscribed' === $row->status ) { btf_newsletter_return( 'already', $post_id ); }
    $throttle = 'btf_news_mail_' . substr( $key, 0, 24 );
    if ( get_transient( $throttle ) && 'pending' === $row->status && $row->token_hash && $row->expires_at && strtotime( $row->expires_at . ' UTC' ) >= time() ) { btf_newsletter_return( 'pending', $post_id ); }
    $token = bin2hex( random_bytes( 32 ) );
    $wpdb->update( $table, array( 'status' => 'pending', 'token_hash' => hash( 'sha256', $token ), 'expires_at' => gmdate( 'Y-m-d H:i:s', time() + 2 * DAY_IN_SECONDS ) ), array( 'id' => $row->id ) );
    $url = add_query_arg( array( 'action' => 'btf_confirm_subscription', 'id' => $row->id, 'token' => $token ), admin_url( 'admin-post.php' ) );
    $body = "Confirmá que querés recibir el libro del próximo mes y la fecha del encuentro:\n\n$url\n\nEl enlace vence en 48 horas. Si no pediste esta suscripción, ignorá este correo.";
    $sent = wp_mail( $email, 'Confirmá tu suscripción · ' . wp_strip_all_tags( get_bloginfo( 'name' ) ), $body );
    if ( $sent ) { set_transient( $throttle, 1, 2 * MINUTE_IN_SECONDS ); }
    btf_newsletter_return( $sent ? 'pending' : 'mail-error', $post_id );
}
add_action( 'admin_post_btf_subscribe', 'btf_subscribe' );
add_action( 'admin_post_nopriv_btf_subscribe', 'btf_subscribe' );

function btf_confirm_subscription() {
    global $wpdb;
    nocache_headers();
    $id = absint( btf_request_value( 'id' ) );
    $token = btf_request_value( 'token' );
    $table = btf_table( 'subscribers' );
    $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
    if ( ! $row || 'pending' !== $row->status || ! preg_match( '/^[a-f0-9]{64}$/', $token ) || ! hash_equals( $row->token_hash, hash( 'sha256', $token ) ) || ! $row->expires_at || strtotime( $row->expires_at . ' UTC' ) < time() ) {
        wp_die( 'El enlace venció o ya fue utilizado. Podés solicitar otra suscripción desde el sitio.', 'Enlace no válido', array( 'response' => 410 ) );
    }
    if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) { btf_confirmation_screen( 'Confirmar mi suscripción', 'Confirmá que querés recibir las próximas lecturas del club. Podés darte de baja cuando quieras.', 'btf_confirm_subscription', $id, $token ); }
    if ( ! wp_verify_nonce( btf_request_value( 'btf_nonce', $_POST ), 'btf_confirm_subscription_' . $id ) ) { wp_die( 'Recargá esta pantalla.', 'Formulario vencido', array( 'response' => 403 ) ); }
    $updated = $wpdb->query( $wpdb->prepare( "UPDATE $table SET status = 'subscribed', token_hash = '', expires_at = NULL, confirmed_at = %s WHERE id = %d AND status = 'pending' AND token_hash = %s AND expires_at >= %s", gmdate( 'Y-m-d H:i:s' ), $id, hash( 'sha256', $token ), gmdate( 'Y-m-d H:i:s' ) ) );
    if ( 1 !== $updated ) { wp_die( 'La confirmación ya fue procesada.', 'Suscripción ya procesada', array( 'response' => 409 ) ); }
    $unsubscribe = add_query_arg( array( 'action' => 'btf_unsubscribe', 'id' => $id, 'token' => btf_unsubscribe_token( $row ) ), admin_url( 'admin-post.php' ) );
    wp_mail( $row->email, 'Ya estás en el club de lectura', "Tu suscripción está confirmada.\n\nPara darte de baja:\n$unsubscribe" );
    btf_newsletter_return( 'subscribed' );
}
add_action( 'admin_post_btf_confirm_subscription', 'btf_confirm_subscription' );
add_action( 'admin_post_nopriv_btf_confirm_subscription', 'btf_confirm_subscription' );

function btf_unsubscribe_token( $row ) { return hash_hmac( 'sha256', 'unsubscribe:' . $row->id . ':' . $row->email_key, btf_secret() ); }
function btf_unsubscribe() {
    global $wpdb;
    nocache_headers();
    $id = absint( btf_request_value( 'id' ) );
    $table = btf_table( 'subscribers' );
    $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
    if ( ! $row || ! hash_equals( btf_unsubscribe_token( $row ), btf_request_value( 'token' ) ) ) { wp_die( 'El enlace no es válido.', 'Enlace no válido', array( 'response' => 410 ) ); }
    if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) { btf_confirmation_screen( 'Confirmar la baja', 'Ya no recibirás las próximas lecturas del club.', 'btf_unsubscribe', $id, btf_request_value( 'token' ) ); }
    if ( ! wp_verify_nonce( btf_request_value( 'btf_nonce', $_POST ), 'btf_unsubscribe_' . $id ) ) { wp_die( 'Recargá esta pantalla.', 'Formulario vencido', array( 'response' => 403 ) ); }
    $wpdb->update( $table, array( 'status' => 'unsubscribed', 'token_hash' => '', 'expires_at' => null ), array( 'id' => $id ) );
    btf_newsletter_return( 'unsubscribed' );
}
add_action( 'admin_post_btf_unsubscribe', 'btf_unsubscribe' );
add_action( 'admin_post_nopriv_btf_unsubscribe', 'btf_unsubscribe' );

function btf_newsletter_admin_menu() { add_management_page( 'Book Talk Newsletter', 'Book Talk Newsletter', 'manage_options', 'book-talk-newsletter', 'btf_newsletter_admin' ); }
add_action( 'admin_menu', 'btf_newsletter_admin_menu' );
function btf_newsletter_admin() {
    global $wpdb;
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    $page = isset( $_GET['btf_page'] ) ? max( 1, absint( $_GET['btf_page'] ) ) : 1;
    $table = btf_table( 'subscribers' );
    $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" );
    $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id,email,status,created_at,confirmed_at FROM $table ORDER BY id DESC LIMIT 50 OFFSET %d", ( $page - 1 ) * 50 ) );
    $export = wp_nonce_url( admin_url( 'admin-post.php?action=btf_export_subscribers' ), 'btf_export_subscribers' );
    echo '<div class="wrap"><h1>Book Talk Newsletter</h1><p>Solo las direcciones confirmadas se incluyen en el CSV. Este plugin guarda la lista; las campañas se envían desde el servicio que elijas.</p><p><a class="button button-primary" href="' . esc_url( $export ) . '">Exportar confirmados a CSV</a></p><table class="widefat striped"><thead><tr><th>Email</th><th>Estado</th><th>Registro (UTC)</th><th>Confirmación (UTC)</th></tr></thead><tbody>';
    $labels = array( 'pending' => 'Pendiente', 'subscribed' => 'Confirmado', 'unsubscribed' => 'Dado de baja' );
    foreach ( $rows as $row ) { echo '<tr><td>' . esc_html( $row->email ) . '</td><td>' . esc_html( isset( $labels[ $row->status ] ) ? $labels[ $row->status ] : $row->status ) . '</td><td>' . esc_html( $row->created_at ) . '</td><td>' . esc_html( $row->confirmed_at ) . '</td></tr>'; }
    if ( ! $rows ) { echo '<tr><td colspan="4">Todavía no hay suscriptores.</td></tr>'; }
    echo '</tbody></table><p>' . esc_html( $total . ' registros' ) . '</p>';
    echo paginate_links( array( 'base' => add_query_arg( array( 'page' => 'book-talk-newsletter', 'btf_page' => '%#%' ), admin_url( 'tools.php' ) ), 'format' => '', 'current' => $page, 'total' => max( 1, (int) ceil( $total / 50 ) ) ) );
    echo '</div>';
}
function btf_export_subscribers() {
    global $wpdb;
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'No tenés permisos.', 'Acceso denegado', array( 'response' => 403 ) ); }
    check_admin_referer( 'btf_export_subscribers' );
    nocache_headers();
    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="book-talk-newsletter.csv"' );
    $stream = fopen( 'php://output', 'w' );
    fputcsv( $stream, array( 'email', 'confirmed_at_utc' ), ',', '"', '' );
    $rows = $wpdb->get_results( "SELECT email,confirmed_at FROM " . btf_table( 'subscribers' ) . " WHERE status = 'subscribed' ORDER BY id ASC" );
    foreach ( $rows as $row ) {
        $email = preg_match( '/^[=+\-@\t\r]/', $row->email ) ? "'" . $row->email : $row->email;
        fputcsv( $stream, array( $email, $row->confirmed_at ), ',', '"', '' );
    }
    fclose( $stream ); exit;
}
add_action( 'admin_post_btf_export_subscribers', 'btf_export_subscribers' );

function btf_privacy_exporter( $email, $page = 1 ) {
    global $wpdb;
    $key = btf_email_key( $email );
    $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id,post_id,rating,verified FROM ' . btf_table( 'votes' ) . ' WHERE email_key = %s ORDER BY id LIMIT 100 OFFSET %d', $key, ( max( 1, (int) $page ) - 1 ) * 100 ) );
    $data = array();
    foreach ( $rows as $row ) {
        $data[] = array( 'group_id' => 'btf-votes', 'group_label' => 'Book Talk · Votos', 'item_id' => 'btf-vote-' . $row->id, 'data' => array( array( 'name' => 'Libro', 'value' => get_the_title( $row->post_id ) ), array( 'name' => 'Estrellas', 'value' => $row->rating ), array( 'name' => 'Confirmado', 'value' => $row->verified ? 'Sí' : 'No' ) ) );
    }
    if ( 1 === (int) $page ) {
        $subscriber = $wpdb->get_row( $wpdb->prepare( 'SELECT id,email,status FROM ' . btf_table( 'subscribers' ) . ' WHERE email_key = %s', $key ) );
        if ( $subscriber ) { $data[] = array( 'group_id' => 'btf-newsletter', 'group_label' => 'Book Talk · Newsletter', 'item_id' => 'btf-subscriber-' . $subscriber->id, 'data' => array( array( 'name' => 'Email', 'value' => $subscriber->email ), array( 'name' => 'Estado', 'value' => $subscriber->status ) ) ); }
    }
    return array( 'data' => $data, 'done' => count( $rows ) < 100 );
}
function btf_privacy_eraser( $email, $page = 1 ) {
    global $wpdb;
    $removed = $wpdb->delete( btf_table( 'votes' ), array( 'email_key' => btf_email_key( $email ) ) );
    $removed += $wpdb->delete( btf_table( 'subscribers' ), array( 'email_key' => btf_email_key( $email ) ) );
    return array( 'items_removed' => $removed > 0, 'items_retained' => false, 'messages' => array(), 'done' => true );
}
function btf_exporters( $exporters ) { $exporters['book-talk'] = array( 'exporter_friendly_name' => 'Book Talk', 'callback' => 'btf_privacy_exporter' ); return $exporters; }
function btf_erasers( $erasers ) { $erasers['book-talk'] = array( 'eraser_friendly_name' => 'Book Talk', 'callback' => 'btf_privacy_eraser' ); return $erasers; }
add_filter( 'wp_privacy_personal_data_exporters', 'btf_exporters' );
add_filter( 'wp_privacy_personal_data_erasers', 'btf_erasers' );

<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function btf_table( $name ) { global $wpdb; return $wpdb->prefix . 'btf_' . $name; }
function btf_secret() {
    $secret = get_option( 'btf_email_secret', '' );
    if ( ! $secret ) {
        add_option( 'btf_email_secret', bin2hex( random_bytes( 32 ) ), '', false );
        $secret = get_option( 'btf_email_secret' );
    }
    return $secret;
}
function btf_email_key( $email ) { return hash_hmac( 'sha256', strtolower( trim( $email ) ), btf_secret() ); }
function btf_email( $value ) {
    if ( ! is_string( $value ) ) { return ''; }
    $email = strtolower( trim( $value ) );
    return strlen( $email ) <= 100 && is_email( $email ) ? $email : '';
}
function btf_request_value( $name, $source = null ) {
    $source = null === $source ? $_REQUEST : $source;
    return isset( $source[ $name ] ) && is_string( $source[ $name ] ) ? wp_unslash( $source[ $name ] ) : '';
}

function btf_install() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $collate = $wpdb->get_charset_collate();
    $votes = btf_table( 'votes' );
    $subscribers = btf_table( 'subscribers' );
    dbDelta( "CREATE TABLE $votes (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        post_id bigint(20) unsigned NOT NULL,
        email_key char(64) NOT NULL,
        comment_id bigint(20) unsigned NOT NULL DEFAULT 0,
        rating tinyint(3) unsigned NOT NULL DEFAULT 0,
        verified tinyint(1) unsigned NOT NULL DEFAULT 0,
        pending_comment_id bigint(20) unsigned NOT NULL DEFAULT 0,
        pending_rating tinyint(3) unsigned NOT NULL DEFAULT 0,
        token_hash char(64) NOT NULL DEFAULT '',
        expires_at datetime DEFAULT NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY post_email (post_id,email_key),
        KEY post_verified (post_id,verified)
    ) $collate;" );
    dbDelta( "CREATE TABLE $subscribers (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        email varchar(100) NOT NULL,
        email_key char(64) NOT NULL,
        status varchar(20) NOT NULL DEFAULT 'pending',
        token_hash char(64) NOT NULL DEFAULT '',
        expires_at datetime DEFAULT NULL,
        created_at datetime NOT NULL,
        confirmed_at datetime DEFAULT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY email_key (email_key),
        KEY status (status)
    ) $collate;" );
    update_option( 'btf_db_version', BTF_VERSION, false );
}
function btf_maybe_install() { if ( get_option( 'btf_db_version' ) !== BTF_VERSION ) { btf_install(); } }

/** A small confirmation screen, independent of the active theme. */
function btf_confirmation_screen( $title, $message, $action = '', $id = 0, $token = '' ) {
    nocache_headers();
    $body = '<p>' . esc_html( $message ) . '</p>';
    if ( $action ) {
        $body .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        $body .= '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
        $body .= '<input type="hidden" name="id" value="' . absint( $id ) . '">';
        $body .= '<input type="hidden" name="token" value="' . esc_attr( $token ) . '">';
        $body .= wp_nonce_field( $action . '_' . absint( $id ), 'btf_nonce', true, false );
        $body .= '<p><button type="submit" style="border:0;background:#000;color:#fff;padding:12px 20px;font:inherit;cursor:pointer">' . esc_html( $title ) . '</button></p></form>';
    }
    $body .= '<p><a href="' . esc_url( home_url( '/' ) ) . '">Volver al club de lectura</a></p>';
    wp_die( $body, esc_html( $title ), array( 'response' => 200 ) );
}

function btf_privacy_content() {
    if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) { return; }
    wp_add_privacy_policy_content( 'Book Talk', '<p>Los comentarios guardan el nombre y email en WordPress. El email no se muestra públicamente. Las valoraciones se limitan a un voto por email y libro, requieren confirmación y usan un identificador de email con HMAC en una tabla privada. Una cookie firmada, HttpOnly y SameSite=Lax recuerda el voto por hasta un año sin guardar el email en texto plano. El newsletter guarda direcciones confirmadas para futuras comunicaciones. Su confirmación no envía campañas automáticamente.</p>' );
}
add_action( 'admin_init', 'btf_privacy_content' );

<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Store regular WordPress post meta so values survive a theme change. */
function btf_get_field( $name, $post_id = 0 ) {
    $post_id = $post_id ? absint( $post_id ) : get_the_ID();
    if ( ! in_array( $name, array( 'book_author', 'book_chooser', 'reason', 'video_debate' ), true ) ) { return ''; }
    $value = get_post_meta( $post_id, $name, true );
    return is_string( $value ) ? $value : '';
}

function btf_youtube_url( $value ) {
    if ( ! is_string( $value ) || '' === trim( $value ) ) { return ''; }
    $value = html_entity_decode( trim( $value ), ENT_QUOTES, 'UTF-8' );
    if ( preg_match( '/\bsrc\s*=\s*([\'"])(https?:\/\/[^\'"]+)\1/i', $value, $matches ) ) { $value = $matches[2]; }
    $parts = wp_parse_url( $value );
    if ( ! is_array( $parts ) || ! isset( $parts['host'], $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) { return ''; }
    $host = strtolower( $parts['host'] );
    if ( ! in_array( $host, array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtu.be', 'www.youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com' ), true ) ) { return ''; }
    $path = isset( $parts['path'] ) ? $parts['path'] : '';
    $query = array();
    if ( isset( $parts['query'] ) ) { parse_str( $parts['query'], $query ); }
    $id = '';
    if ( in_array( $host, array( 'youtu.be', 'www.youtu.be' ), true ) ) { $id = trim( $path, '/' ); }
    elseif ( preg_match( '~^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})/?$~', $path, $matches ) ) { $id = $matches[1]; }
    elseif ( '/watch' === $path && isset( $query['v'] ) && is_string( $query['v'] ) ) { $id = $query['v']; }
    if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $id ) ) { return ''; }
    return 'https://www.youtube.com/watch?v=' . $id;
}

function btf_youtube_embed( $post_id ) {
    $url = btf_youtube_url( btf_get_field( 'video_debate', $post_id ) );
    if ( ! $url ) { return ''; }
    $query = array();
    parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
    return 'https://www.youtube-nocookie.com/embed/' . $query['v'];
}

function btf_meta_permission( $allowed, $meta_key, $post_id ) { return current_user_can( 'edit_post', $post_id ); }
function btf_register_meta() {
    foreach ( array( 'book_author', 'book_chooser', 'reason', 'video_debate' ) as $name ) {
        $sanitizer = 'sanitize_text_field';
        if ( 'reason' === $name ) { $sanitizer = 'wp_kses_post'; }
        if ( 'video_debate' === $name ) { $sanitizer = 'btf_youtube_url'; }
        register_post_meta( 'post', $name, array(
            'type' => 'string', 'single' => true, 'show_in_rest' => true,
            'sanitize_callback' => $sanitizer, 'auth_callback' => 'btf_meta_permission',
            'revisions_enabled' => true,
        ) );
    }
}
add_action( 'init', 'btf_register_meta' );

function btf_acf_fields() {
    if ( ! function_exists( 'acf_add_local_field_group' ) ) { return; }
    acf_add_local_field_group( array(
        'key' => 'group_btf_book', 'title' => 'Book Talk Fields (BTF)',
        'fields' => array(
            array( 'key' => 'field_btf_book_author', 'label' => 'Book author', 'name' => 'book_author', 'type' => 'text' ),
            array( 'key' => 'field_btf_book_chooser', 'label' => 'Book chooser', 'name' => 'book_chooser', 'type' => 'text' ),
            array( 'key' => 'field_btf_reason', 'label' => 'Reason', 'name' => 'reason', 'type' => 'wysiwyg', 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1 ),
            array( 'key' => 'field_btf_video_debate', 'label' => 'Video debate · YouTube', 'name' => 'video_debate', 'type' => 'oembed', 'instructions' => 'Pegá la URL de un video de YouTube. No se admiten otros proveedores.' ),
        ),
        'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ),
        'position' => 'normal', 'style' => 'default', 'active' => true,
    ) );
}
add_action( 'acf/init', 'btf_acf_fields' );
if ( did_action( 'acf/init' ) ) { btf_acf_fields(); }
add_filter( 'acf/update_value/name=video_debate', 'btf_youtube_url' );
add_filter( 'acf/update_value/name=book_author', 'sanitize_text_field' );
add_filter( 'acf/update_value/name=book_chooser', 'sanitize_text_field' );
add_filter( 'acf/update_value/name=reason', 'wp_kses_post' );
function btf_validate_acf_video( $valid, $value ) {
    return $valid && $value && ! btf_youtube_url( $value ) ? 'Ingresá una URL válida de YouTube.' : $valid;
}
add_filter( 'acf/validate_value/name=video_debate', 'btf_validate_acf_video', 10, 2 );

function btf_add_meta_box() {
    if ( function_exists( 'acf_add_local_field_group' ) ) { return; }
    add_meta_box( 'btf-book-fields', 'Book Talk Fields (BTF)', 'btf_render_meta_box', 'post', 'normal', 'high' );
}
add_action( 'add_meta_boxes_post', 'btf_add_meta_box' );

function btf_render_meta_box( $post ) {
    wp_nonce_field( 'btf_save_book_' . $post->ID, 'btf_post_nonce' );
    foreach ( array( 'book_author' => 'Book author', 'book_chooser' => 'Book chooser' ) as $name => $label ) {
        echo '<p><label for="btf-' . esc_attr( $name ) . '"><strong>' . esc_html( $label ) . '</strong></label><br>';
        echo '<input class="widefat" id="btf-' . esc_attr( $name ) . '" name="btf[' . esc_attr( $name ) . ']" type="text" value="' . esc_attr( btf_get_field( $name, $post->ID ) ) . '"></p>';
    }
    echo '<p><strong>Reason</strong><br><span>Contenido de «¿Por qué lo elegí?».</span></p>';
    wp_editor( btf_get_field( 'reason', $post->ID ), 'btf_reason', array( 'textarea_name' => 'btf[reason]', 'textarea_rows' => 9, 'media_buttons' => true ) );
    echo '<p><label for="btf-video-debate"><strong>Video debate · YouTube</strong></label><br>';
    echo '<textarea class="widefat" id="btf-video-debate" name="btf[video_debate]" rows="3" placeholder="https://www.youtube.com/watch?v=…">' . esc_textarea( btf_get_field( 'video_debate', $post->ID ) ) . '</textarea></p>';
    echo '<p>Podés pegar la URL, un enlace youtu.be o el código iframe de YouTube. Se guardará únicamente una URL segura de YouTube.</p>';
    echo '<p><strong>Sinopsis:</strong> usá el cuerpo de esta entrada. <strong>Tapa:</strong> usá su imagen destacada.</p>';
}

function btf_save_post( $post_id ) {
    if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) { return; }
    if ( ! isset( $_POST['btf_post_nonce'] ) || ! is_string( $_POST['btf_post_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['btf_post_nonce'] ) ), 'btf_save_book_' . $post_id ) ) { return; }
    if ( ! isset( $_POST['btf'] ) || ! is_array( $_POST['btf'] ) ) { return; }
    $input = wp_unslash( $_POST['btf'] );
    foreach ( array( 'book_author', 'book_chooser', 'reason', 'video_debate' ) as $name ) {
        $value = isset( $input[ $name ] ) && is_string( $input[ $name ] ) ? $input[ $name ] : '';
        if ( 'video_debate' === $name ) {
            $clean = btf_youtube_url( $value );
            if ( trim( $value ) && ! $clean ) { set_transient( 'btf_video_error_' . get_current_user_id(), 1, 60 ); continue; }
            $value = $clean;
        } elseif ( 'reason' === $name ) { $value = wp_kses_post( $value ); }
        else { $value = sanitize_text_field( $value ); }
        update_post_meta( $post_id, $name, $value );
    }
}
add_action( 'save_post_post', 'btf_save_post' );

function btf_video_error_notice() {
    $key = 'btf_video_error_' . get_current_user_id();
    if ( ! get_transient( $key ) ) { return; }
    delete_transient( $key );
    echo '<div class="notice notice-error"><p>Book Talk Fields: el video ingresado no es una URL o iframe válido de YouTube. Se conservó el video anterior.</p></div>';
}
add_action( 'admin_notices', 'btf_video_error_notice' );

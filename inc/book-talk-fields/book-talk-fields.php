<?php
/**
 * Plugin Name: Book Talk Fields (BTF)
 * Description: Campos de libros, comentarios, votos por email y newsletter para Book Talk. Incluido en el theme y también instalable como plugin independiente.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Book Talk
 * License: GPL-2.0-or-later
 * Text Domain: book-talk-fields
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( defined( 'BTF_VERSION' ) ) { return; }
define( 'BTF_VERSION', '1.0.0' );
define( 'BTF_DIR', __DIR__ );

require_once BTF_DIR . '/includes/fields.php';
require_once BTF_DIR . '/includes/storage.php';
require_once BTF_DIR . '/includes/votes.php';
require_once BTF_DIR . '/includes/newsletter.php';

register_activation_hook( __FILE__, 'btf_install' );
add_action( 'after_switch_theme', 'btf_install' );
add_action( 'init', 'btf_maybe_install', 5 );


<?php
/*
Plugin Name: Blunt Wheel Control
Description: Integrates Woo Lucky Wheel visual spin with local ticket control (index-based), logs, admin table.
Version: 1.6.15
Author: Alexander Savchenko
*/

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BWC_PLUGIN_VERSION', '1.6.15' );
define( 'BWC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BWC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once BWC_PLUGIN_DIR . 'includes/db-handler.php';
require_once BWC_PLUGIN_DIR . 'includes/hooks.php';
require_once BWC_PLUGIN_DIR . 'includes/check-ticket-handler.php';
require_once BWC_PLUGIN_DIR . 'includes/spin-handler.php';

register_activation_hook( __FILE__, function() { Blunt_Wheel_DB::init(); });

add_action( 'plugins_loaded', function() {
    Blunt_Wheel_DB::init();
    Blunt_Wheel_Hooks::init();
    Blunt_Wheel_Check_Ticket::init();
    Blunt_Wheel_Spin::init();
});

add_action( 'wp_enqueue_scripts', function() {
    wp_enqueue_script(
        'blunt-wheel-frontend',
        BWC_PLUGIN_URL . 'assets/js/frontend.js',
        array('jquery'),
        BWC_PLUGIN_VERSION,
        true
    );
    wp_localize_script( 'blunt-wheel-frontend', 'BWC_Ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('bwc_nonce'),
    ));
});

add_action( 'admin_menu', function () {
    add_menu_page(
        'Blunt Wheel Tickets',
        'Wheel Tickets',
        'manage_options',
        'blunt-wheel-tickets',
        function () { include BWC_PLUGIN_DIR . 'templates/admin-table.php'; },
        'dashicons-tickets-alt',
        56
    );
});

// Defaults/filters
add_filter( 'blunt_wheel_ticket_sku', function( $sku ) { return 'TKT-1'; } );

// Index-based (0..5 for 6 slices) mapping to SKUs
add_filter( 'blunt_wheel_index_skus', function( $map ) {
    return array(
        0 => array('SKU-I1'),
        1 => array('SKU-I2'),
        2 => array('SKU-I3'),
        3 => array('SKU-I4'),
        4 => array('SKU-I5'),
        5 => array('SKU-I6'),
    );
});

if ( ! function_exists('bwc_log') ) {
    function bwc_log( $message, $context = array() ) {
        $upload_dir = wp_upload_dir();
        $log_dir = trailingslashit( $upload_dir['basedir'] ) . 'bwc';
        if ( ! file_exists( $log_dir ) ) { wp_mkdir_p( $log_dir ); }
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
        if ( ! empty( $context ) ) { $line .= ' ' . wp_json_encode( $context ); }
        $line .= "\n";
        @file_put_contents( $log_dir . '/log.txt', $line, FILE_APPEND );
    }
}

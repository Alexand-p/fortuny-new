<?php
/*
Plugin Name: Blunt Wheel Control
Description: Controls Woo Lucky Wheel access with email-based tickets; records prizes; shows admin list. Fully integrated with real wheel animation.
Version: 2.0.0
Author: Blunt
*/

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BWC_PLUGIN_VERSION', '2.0.0' );
define( 'BWC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BWC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// === Includes ===
require_once BWC_PLUGIN_DIR . 'includes/db-handler.php';
require_once BWC_PLUGIN_DIR . 'includes/hooks.php';
require_once BWC_PLUGIN_DIR . 'includes/check-ticket-handler.php';
require_once BWC_PLUGIN_DIR . 'includes/spin-handler.php';

// === Activation: create/update DB ===
register_activation_hook( __FILE__, function() {
    Blunt_Wheel_DB::init();
});

// === Init components ===
add_action( 'plugins_loaded', function() {
    Blunt_Wheel_DB::init();
    Blunt_Wheel_Hooks::init();
    Blunt_Wheel_Check_Ticket::init();
    Blunt_Wheel_Spin::init();
});

// === Assets (frontend) ===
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

// === Admin page ===
add_action( 'admin_menu', function () {
    add_menu_page(
        'Blunt Wheel Tickets',
        'Wheel Tickets',
        'manage_options',
        'blunt-wheel-tickets',
        function () {
            $tpl = BWC_PLUGIN_DIR . 'templates/admin-table.php';
            if ( file_exists( $tpl ) ) {
                include $tpl;
            } else {
                echo '<div class="notice notice-error"><p>Admin template not found: templates/admin-table.php</p></div>';
            }
        },
        'dashicons-tickets-alt',
        56
    );
});

// === Defaults / Filters ===
add_filter( 'blunt_wheel_ticket_sku', function( $sku ) { return 'TKT-1'; } );

// 6 sectors by default: indexes 0..5 in the same order as Wheel Slides UI
add_filter( 'blunt_wheel_index_skus', function( $map ) {
    return array(
        0 => array('SKU-I1'), // Not Lucky or consolation
        1 => array('SKU-I2'), // e.g., Coupon 5%
        2 => array('SKU-I3'), // e.g., Product A
        3 => array('SKU-I4'), // e.g., Coupon $10
        4 => array('SKU-I5'), // e.g., Product B
        5 => array('SKU-I6'), // e.g., Coupon $15
    );
});

// Optional fine-tuning if the pointer/index alignment is off (integer shift)
add_filter( 'blunt_wheel_index_offset', function( $offset ) { return 0; } );

// === Simple logger ===
if ( ! function_exists('bwc_log') ) {
    function bwc_log( $message, $context = array() ) {
        if ( defined('WP_DEBUG') && WP_DEBUG ) {
            error_log( '[BWC] ' . $message . ( !empty($context) ? ' ' . wp_json_encode($context) : '' ) );
        }
        $upload_dir = wp_upload_dir();
        $log_dir = trailingslashit( $upload_dir['basedir'] ) . 'bwc';
        if ( ! file_exists( $log_dir ) ) {
            wp_mkdir_p( $log_dir );
        }
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
        if ( ! empty( $context ) ) {
            $line .= ' ' . wp_json_encode( $context );
        }
        $line .= "\n";
        @file_put_contents( $log_dir . '/log.txt', $line, FILE_APPEND );
    }
}

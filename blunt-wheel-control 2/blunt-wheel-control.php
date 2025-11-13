<?php
/*
Plugin Name: Blunt Wheel Control
Description: Custom prize/ticket control for Woo Lucky Wheel (local ticket table, prize binding to sectors, admin list).
Version: 1.6.13
Author: Alexander Savchenko
*/

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BWC_PLUGIN_VERSION', '1.6.13' );
define( 'BWC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BWC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// === Includes ===
require_once BWC_PLUGIN_DIR . 'includes/db-handler.php';
require_once BWC_PLUGIN_DIR . 'includes/hooks.php';
require_once BWC_PLUGIN_DIR . 'includes/check-ticket-handler.php';
require_once BWC_PLUGIN_DIR . 'includes/spin-handler.php';

// === Activation: create/update DB ===
register_activation_hook( __FILE__, function() {
    Blunt_Wheel_DB::init(); // ensures table exists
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
    wp_enqueue_style( 'blunt-wheel-style', BWC_PLUGIN_URL . 'assets/js/frontend.css', array(), BWC_PLUGIN_VERSION );
});

// === Admin page ===
add_action( 'admin_menu', function () {
    add_menu_page(
        'Blunt Wheel Tickets',
        'Wheel Tickets',
        'manage_options',
        'blunt-wheel-tickets',
        function () {
            $path = BWC_PLUGIN_DIR . 'templates/admin-table.php';
            if ( file_exists( $path ) ) {
                include $path;
            } else {
                echo '<div class="notice notice-error"><p>Admin table not found.</p></div>';
            }
        },
        'dashicons-tickets-alt',
        56
    );
});

// === Defaults / Filters ===
// Ticket product SKU (can be changed via filter)
add_filter( 'blunt_wheel_ticket_sku', function( $sku ) { return 'TKT-1'; } );

// Default mapping sector -> list of SKUs (override via filter 'blunt_wheel_sector_skus')
add_filter( 'blunt_wheel_sector_skus', function( $map ) {
    return array(
        'c1' => array('SKU-C1-1','SKU-C1-2'),
        'c2' => array('SKU-C2-1'),
        'c3' => array('SKU-C3-1'),
        'c4' => array('SKU-C4-1'),
        'c5' => array('SKU-C5-1'),
        'c6' => array('SKU-C6-1'),
        'c7' => array('SKU-C7-1'),
        'c8' => array('SKU-C8-1') // может быть "утешительный" приз
    );
});

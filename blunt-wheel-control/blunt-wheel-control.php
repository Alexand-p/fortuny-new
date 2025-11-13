<?php
/*
Plugin Name: Blunt Wheel Control
Description: Custom prize control for Woo Lucky Wheel.
Version: 1.6.12
Author: Alexander Savchenko
*/

if ( ! defined( 'ABSPATH' ) ) exit;

// === Константы ===
define( 'BWC_PLUGIN_VERSION', '1.6.12' );
define( 'BWC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BWC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// === Подключение основных обработчиков ===
require_once BWC_PLUGIN_DIR . 'includes/db-handler.php';
require_once BWC_PLUGIN_DIR . 'includes/spin-handler.php';
require_once BWC_PLUGIN_DIR . 'includes/hooks.php';
require_once BWC_PLUGIN_DIR . 'includes/check-ticket-handler.php';

// === Инициализация логики плагина ===
add_action( 'init', function () {
	if ( class_exists( 'Blunt_Wheel_DB' ) ) {
		Blunt_Wheel_DB::init();
	}
	if ( class_exists( 'Blunt_Wheel_Spin' ) ) {
		Blunt_Wheel_Spin::init();
	}
	if ( class_exists( 'Blunt_Wheel_Hooks' ) ) {
		Blunt_Wheel_Hooks::init();
	}
	if ( class_exists( 'Blunt_Wheel_Check_Ticket' ) ) {
		Blunt_Wheel_Check_Ticket::init();
	}
} );

// === Создание таблицы при активации ===
register_activation_hook( __FILE__, function () {
	if ( class_exists( 'Blunt_Wheel_DB' ) ) {
		Blunt_Wheel_DB::init();
	}
} );

// === Подключение фронтенд скриптов и стилей ===
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_admin() ) {
		// JS
		wp_enqueue_script(
			'blunt-wheel-frontend',
			BWC_PLUGIN_URL . 'assets/js/frontend.js',
			[ 'jquery' ],
			filemtime( BWC_PLUGIN_DIR . 'assets/js/frontend.js' ),
			true
		);

		// CSS (если появится)
		if ( file_exists( BWC_PLUGIN_DIR . 'assets/css/style.css' ) ) {
			wp_enqueue_style(
				'blunt-wheel-style',
				BWC_PLUGIN_URL . 'assets/css/style.css',
				[],
				filemtime( BWC_PLUGIN_DIR . 'assets/css/style.css' )
			);
		}

		wp_localize_script( 'blunt-wheel-frontend', 'blunt_wheel_control', [
			'ajax_url' => admin_url( 'admin-ajax.php' )
		] );
	}
} );

// === Раздел в админке: просмотр билетов ===
add_action( 'admin_menu', function () {
	add_menu_page(
		'Blunt Wheel',
		'Blunt Wheel',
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
} );

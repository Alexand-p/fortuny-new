<?php
/**
 * Plugin Name: Blunt Wheel Control
 * Version: 1.4
 * Description: Custom access control for Woo Lucky Wheel using ticket purchases.
 * Author: APE
 */

register_activation_hook(__FILE__, 'blunt_wheel_control_activate');
function blunt_wheel_control_activate() {
    global $wpdb;
    $table = $wpdb->prefix . 'blunt_wheel_tickets';
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS $table (
        id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        total_tickets INT NOT NULL DEFAULT 0,
        used_tickets INT NOT NULL DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) $charset_collate;";
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
}

add_action('woocommerce_order_status_processing', 'blunt_wheel_add_ticket');
add_action('woocommerce_order_status_completed', 'blunt_wheel_add_ticket');

function blunt_wheel_add_ticket($order_id) {
    $order = wc_get_order($order_id);
    foreach ($order->get_items() as $item) {
        if ($item->get_product()->get_sku() === 'TKT-1') {
            $email = $order->get_billing_email();
            $quantity = (int) $item->get_quantity();
            global $wpdb;
            $table = $wpdb->prefix . 'blunt_wheel_tickets';
            $exists = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE email = %s", $email));
            if ($exists) {
                $wpdb->query($wpdb->prepare("UPDATE $table SET total_tickets = total_tickets + %d WHERE email = %s", $quantity, $email));
            } else {
                $wpdb->insert($table, ['email' => $email, 'total_tickets' => $quantity, 'used_tickets' => 0]);
            }
        }
    }
}

add_action('wp_ajax_blunt_check_ticket', 'blunt_check_ticket');
add_action('wp_ajax_nopriv_blunt_check_ticket', 'blunt_check_ticket');
function blunt_check_ticket() {
    $email = sanitize_email($_POST['email']);
    global $wpdb;
    $table = $wpdb->prefix . 'blunt_wheel_tickets';
    $row = $wpdb->get_row($wpdb->prepare("SELECT total_tickets, used_tickets FROM $table WHERE email = %s", $email));
    if ($row && ($row->total_tickets - $row->used_tickets) > 0) {
        wp_send_json_success(['can_spin' => true]);
    } else {
        wp_send_json_success(['can_spin' => false]);
    }
}

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_script('blunt-wheel-check', plugin_dir_url(__FILE__) . 'script.js', ['jquery'], null, true);
    wp_localize_script('blunt-wheel-check', 'BluntWheel', ['ajaxurl' => admin_url('admin-ajax.php')]);
});

<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles AJAX request to check if the user has valid ticket(s) based on email.
 */
add_action('wp_ajax_blunt_check_ticket', 'blunt_check_ticket');
add_action('wp_ajax_nopriv_blunt_check_ticket', 'blunt_check_ticket');

function blunt_check_ticket() {
    // Check email from POST
    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';

    if ( ! is_email( $email ) ) {
        wp_send_json_error(['message' => 'Invalid email address.']);
    }

    // Get user by email
    $user = get_user_by('email', $email);

    if ( ! $user ) {
        wp_send_json_error(['message' => 'No user found with this email.']);
    }

    // Get orders with ticket product
    $ticket_product_id = get_option('blunt_ticket_product_id', 0);
    if ( ! $ticket_product_id ) {
        wp_send_json_error(['message' => 'Ticket product not configured.']);
    }

    $args = [
        'customer_id' => $user->ID,
        'limit'       => -1,
        'status'      => ['wc-completed', 'wc-processing'],
    ];

    $orders = wc_get_orders($args);
    $ticket_count = 0;

    foreach ( $orders as $order ) {
        foreach ( $order->get_items() as $item ) {
            if ( intval( $item->get_product_id() ) === intval( $ticket_product_id ) ) {
                $ticket_count += intval( $item->get_quantity() );
            }
        }
    }

    if ( $ticket_count > 0 ) {
        wp_send_json_success([
            'tickets' => $ticket_count,
            'email'   => $email,
        ]);
    } else {
        wp_send_json_error(['message' => 'No valid tickets found for this email.']);
    }
}

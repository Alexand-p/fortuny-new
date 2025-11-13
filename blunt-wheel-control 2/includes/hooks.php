<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Blunt_Wheel_Hooks {
    public static function init() {
        add_action( 'woocommerce_order_status_processing', [ __CLASS__, 'handle_ticket_order' ] );
        add_action( 'woocommerce_order_status_completed',  [ __CLASS__, 'handle_ticket_order' ] );
    }

    public static function handle_ticket_order( $order_id ) {
        if ( ! function_exists( 'wc_get_order' ) ) return;
        $order = wc_get_order( $order_id );
        if ( ! $order instanceof WC_Order ) return;

        // Avoid re-processing
        if ( get_post_meta( $order_id, '_blunt_wheel_tickets_handled', true ) ) return;

        $ticket_sku = apply_filters( 'blunt_wheel_ticket_sku', 'TKT-1' );
        $email = $order->get_billing_email();
        if ( ! is_email( $email ) ) return;

        $total_quantity = 0;
        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();
            if ( ! $product ) continue;
            $sku = $product->get_sku();
            if ( $sku === $ticket_sku ) {
                $total_quantity += intval( $item->get_quantity() );
            }
        }

        if ( $total_quantity > 0 ) {
            $result = Blunt_Wheel_DB::add_or_update_ticket( $email, $total_quantity );
            if ( $result ) {
                update_post_meta( $order_id, '_blunt_wheel_tickets_handled', 1 );
                error_log( "Blunt Wheel: Added $total_quantity ticket(s) for $email from order #$order_id" );
            } else {
                error_log( "Blunt Wheel: Failed to add ticket(s) for order #$order_id (email: $email)" );
            }
        } else {
            error_log( "Blunt Wheel: No ticket product(s) in order #$order_id (email: $email)" );
        }
    }
}

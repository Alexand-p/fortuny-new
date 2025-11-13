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

        if ( get_post_meta( $order_id, '_blunt_wheel_tickets_handled', true ) ) return;

        $ticket_sku = apply_filters( 'blunt_wheel_ticket_sku', 'TKT-1' );
        $email = $order->get_billing_email();
        if ( ! is_email( $email ) ) return;

        $qty = 0;
        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();
            if ( ! $product ) continue;
            if ( $product->get_sku() === $ticket_sku ) {
                $qty += intval( $item->get_quantity() );
            }
        }

        if ( $qty > 0 ) {
            $ok = Blunt_Wheel_DB::add_or_update_ticket( $email, $qty );
            if ( $ok ) {
                update_post_meta( $order_id, '_blunt_wheel_tickets_handled', 1 );
                bwc_log('Tickets added', array('email'=>$email, 'order_id'=>$order_id, 'qty'=>$qty));
            } else {
                bwc_log('Tickets add FAILED', array('email'=>$email, 'order_id'=>$order_id, 'qty'=>$qty));
            }
        } else {
            bwc_log('No ticket items in order', array('order_id'=>$order_id));
        }
    }
}

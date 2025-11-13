<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Blunt_Wheel_Spin {
    public static function init() {
        add_action( 'wp_ajax_blunt_wheel_spin', [ __CLASS__, 'handle_spin' ] );
        add_action( 'wp_ajax_nopriv_blunt_wheel_spin', [ __CLASS__, 'handle_spin' ] );
    }

    public static function handle_spin() {
        if ( ! isset($_POST['nonce']) || ! wp_verify_nonce( $_POST['nonce'], 'bwc_nonce' ) ) {
            wp_send_json_error([ 'message' => 'Invalid nonce.' ]);
        }
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        if ( ! is_email( $email ) ) {
            wp_send_json_error([ 'message' => 'Invalid email.', 'remaining' => 0 ]);
        }

        $u = Blunt_Wheel_DB::get_by_email( $email );
        if ( ! $u || intval($u->remaining) < 1 ) {
            bwc_log('Spin denied: no tickets', array('email'=>$email));
            wp_send_json_error([ 'message' => 'No spins left.', 'remaining' => 0 ]);
        }

        // decrement first to avoid race
        $remaining = Blunt_Wheel_DB::decrement_ticket( $email );
        if ( $remaining < 0 ) {
            bwc_log('Spin decrement failed', array('email'=>$email));
            wp_send_json_error([ 'message' => 'No spins left.', 'remaining' => 0 ]);
        }

        // Use provided index from real wheel, else fallback random
        $index = isset($_POST['index']) ? intval($_POST['index']) : -1;
        $map   = apply_filters( 'blunt_wheel_index_skus', array() );
        if ( $index < 0 ) {
            $keys = array_keys( $map );
            $index = $keys ? $keys[array_rand($keys)] : 0;
        }
        $offset = intval( apply_filters( 'blunt_wheel_index_offset', 0 ) );
        $index = ($index + $offset) % max(1, count($map));

        $pool  = isset($map[$index]) ? (array) $map[$index] : array('SKU-CONSOLATION');
        $sku   = $pool[ array_rand($pool) ];

        Blunt_Wheel_DB::record_prize( $email, $sku );

        bwc_log('Spin success', array('email'=>$email,'index'=>$index,'sku'=>$sku,'remaining'=>$remaining));

        if ( apply_filters('blunt_wheel_send_emails', false) ) {
            $subject = sprintf('[BluntDepot] Your prize: %s', $sku);
            $message = sprintf("Congratulations!\n\nYou have won: %s\nRemaining spins: %d\n", $sku, $remaining);
            @wp_mail( $email, $subject, $message, array('Content-Type: text/plain; charset=UTF-8') );
        }

        wp_send_json_success(array(
            'email'     => $email,
            'index'     => $index,
            'sku'       => $sku,
            'remaining' => $remaining
        ));
    }
}

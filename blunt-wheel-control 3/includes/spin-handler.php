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
            wp_send_json_error([ 'message' => 'No spins left.', 'remaining' => 0 ]);
        }

        $remaining = Blunt_Wheel_DB::decrement_ticket( $email );
        if ( $remaining < 0 ) {
            wp_send_json_error([ 'message' => 'No spins left.', 'remaining' => 0 ]);
        }

        $index = isset($_POST['index']) ? intval($_POST['index']) : -1;
        $map   = apply_filters( 'blunt_wheel_index_skus', array() );
        if ( $index >= 0 && isset($map[$index]) ) {
            $pool = (array) $map[$index];
        } else {
            $pool = array('SKU-CONSOLATION');
        }
        $sku = $pool[ array_rand($pool) ];

        $row = Blunt_Wheel_DB::get_by_email( $email );
        $spinNumber = 1;
        if ( $row ) { $spinNumber = max(1, intval($row->total) - intval($row->remaining)); }
        Blunt_Wheel_DB::record_prize( $email, $sku );

        wp_send_json_success(array(
            'email'     => $email,
            'index'     => $index,
            'sku'       => $sku,
            'remaining' => $remaining,
            'spin'      => $spinNumber
        ));
    }
}

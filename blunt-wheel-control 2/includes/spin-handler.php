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

        if ( ! isset( $_POST['email'] ) || ! is_email( $_POST['email'] ) ) {
            wp_send_json_error([ 'message' => 'Invalid email address.', 'remaining' => 0 ]);
        }

        $email = sanitize_email( $_POST['email'] );
        $user  = Blunt_Wheel_DB::get_by_email( $email );

        if ( ! $user ) {
            wp_send_json_error([ 'message' => 'No such email registered for tickets.', 'remaining' => 0 ]);
        }

        if ( intval( $user->remaining ) < 1 ) {
            wp_send_json_error([ 'message' => 'No spins left.', 'remaining' => 0 ]);
        }

        // Decrement first to avoid race conditions
        $remaining = Blunt_Wheel_DB::decrement_ticket( $email );
        if ( $remaining < 0 ) {
            wp_send_json_error([ 'message' => 'No spins left.', 'remaining' => 0 ]);
        }

        // Choose label and prize SKU
        $label = self::generate_random_label();
        $sector_map = apply_filters( 'blunt_wheel_sector_skus', array() );
        $choices = isset($sector_map[$label]) ? (array) $sector_map[$label] : array('SKU-CONSOLATION');
        $sku = $choices[ array_rand($choices) ];

        // Record prize
        Blunt_Wheel_DB::record_prize( $email, $sku );

        // Optionally: send prize email
        $subject = sprintf('[BluntDepot] Your prize: %s', $sku);
        $message = sprintf("Congratulations!\n\nYou have won: %s\nRemaining spins: %d\n\nIf you have any questions, reply to this email.", $sku, $remaining);
        $headers = array('Content-Type: text/plain; charset=UTF-8');
        if ( apply_filters('blunt_wheel_send_emails', true) ) {
            wp_mail( $email, $subject, $message, $headers );
        }

        wp_send_json_success([
            'email'     => $email,
            'label'     => $label,
            'sku'       => $sku,
            'message'   => 'Spin successful!',
            'remaining' => $remaining
        ]);
    }

    private static function generate_random_label() {
        $sectors = array( 'c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'c7', 'c8' );
        return $sectors[ array_rand( $sectors ) ];
    }
}

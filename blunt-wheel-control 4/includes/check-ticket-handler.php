<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Blunt_Wheel_Check_Ticket {
    public static function init() {
        add_action('wp_ajax_blunt_check_ticket', [__CLASS__, 'handle']);
        add_action('wp_ajax_nopriv_blunt_check_ticket', [__CLASS__, 'handle']);
    }

    public static function handle() {
        if ( ! isset($_POST['nonce']) || ! wp_verify_nonce( $_POST['nonce'], 'bwc_nonce' ) ) {
            wp_send_json_error(['message' => 'Invalid nonce.']);
        }
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        if ( ! is_email($email) ) {
            wp_send_json_error([ 'message' => 'Invalid email format.' ]);
        }
        $t = Blunt_Wheel_DB::get_by_email($email);
        $remaining = ($t && isset($t->remaining)) ? intval($t->remaining) : 0;
        if ($remaining > 0) {
            bwc_log('Ticket check OK', array('email'=>$email,'remaining'=>$remaining));
            wp_send_json_success(['remaining'=>$remaining]);
        }
        bwc_log('Ticket check FAIL', array('email'=>$email));
        wp_send_json_error(['remaining'=>0,'message'=>'No valid tickets']);
    }
}

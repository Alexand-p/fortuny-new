<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Blunt_Wheel_Check_Ticket {
    public static function init() {
        add_action('wp_ajax_blunt_check_ticket', [__CLASS__, 'handle']);
        add_action('wp_ajax_nopriv_blunt_check_ticket', [__CLASS__, 'handle']);
    }

    public static function handle() {
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';

        if ( ! is_email($email) ) {
            wp_send_json_error([
                'message' => 'Invalid email format.'
            ]);
        }

        $ticket = Blunt_Wheel_DB::get_by_email($email); // вернёт stdClass или null

        if ( is_object($ticket) && isset($ticket->remaining) && intval($ticket->remaining) > 0 ) {
            wp_send_json_success([
                'remaining' => intval($ticket->remaining),
                'message'   => 'Ticket is valid and has remaining spins.',
            ]);
        } else {
            wp_send_json_error([
                'remaining' => 0,
                'message' => 'No valid tickets or all spins used.'
            ]);
        }
    }
}

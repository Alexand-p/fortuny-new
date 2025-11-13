<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Blunt_Wheel_Spin {
	public static function init() {
		add_action( 'wp_ajax_blunt_wheel_spin', [ __CLASS__, 'handle_spin' ] );
		add_action( 'wp_ajax_nopriv_blunt_wheel_spin', [ __CLASS__, 'handle_spin' ] );
	}

	public static function handle_spin() {
		if ( ! isset( $_POST['email'] ) || ! is_email( $_POST['email'] ) ) {
			wp_send_json_error([
				'message'   => 'Invalid email address.',
				'remaining' => 0
			]);
		}

		$email = sanitize_email( $_POST['email'] );
		$user  = Blunt_Wheel_DB::get_by_email( $email );

		if ( ! $user ) {
			wp_send_json_error([
				'message'   => 'No such user found.',
				'remaining' => 0
			]);
		}

		if ( intval( $user->remaining ) < 1 ) {
			wp_send_json_error([
				'message'   => 'No spins left.',
				'remaining' => 0
			]);
		}

		// Генерация сектора (лейбла)
		$label = apply_filters( 'blunt_wheel_spin_label', self::generate_random_label(), $email );

		// Попытка списать билет
		$success = Blunt_Wheel_DB::use_ticket( $email, $label );

		if ( ! $success ) {
			error_log( "Blunt Wheel: Failed to deduct ticket for $email" );
			wp_send_json_error([
				'message'   => 'Failed to deduct a ticket.',
				'remaining' => intval( $user->remaining )
			]);
		}

		// Обновим данные пользователя
		$updated_user = Blunt_Wheel_DB::get_by_email( $email );
		$remaining    = intval( $updated_user->remaining );

		// Успешный ответ
		error_log( "Blunt Wheel: $email spun and landed on $label. Remaining: $remaining" );

		wp_send_json_success([
			'email'     => $email,
			'label'     => $label,
			'message'   => 'Spin successful!',
			'remaining' => $remaining
		]);
	}

	private static function generate_random_label() {
		$sectors = [ 'c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'c7', 'c8' ];
		return $sectors[ array_rand( $sectors ) ];
	}
}

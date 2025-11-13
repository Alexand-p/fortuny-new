<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Blunt_Wheel_DB {
	private static $table;

	public static function init() {
		global $wpdb;
		self::$table = $wpdb->prefix . 'blunt_wheel_tickets';

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE IF NOT EXISTS " . self::$table . " (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			email VARCHAR(255) NOT NULL,
			total INT NOT NULL DEFAULT 0,
			used INT NOT NULL DEFAULT 0,
			remaining INT NOT NULL DEFAULT 0,
			prizes TEXT DEFAULT NULL,
			last_spin DATETIME DEFAULT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY email (email)
		) $charset_collate;";

		dbDelta($sql);
	}

	public static function get_by_email($email) {
		global $wpdb;
		$email = sanitize_email($email);
		if ( ! is_email($email) ) return null;

		return $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM " . self::$table . " WHERE email = %s", $email)
		);
	}

	public static function get_ticket($email) {
		return self::get_by_email($email);
	}

	public static function add_or_update_ticket($email, $quantity) {
		global $wpdb;
		$email = sanitize_email($email);
		if ( ! is_email($email) || $quantity < 1 ) return false;

		$existing = self::get_by_email($email);

		if ( $existing ) {
			$updated = $wpdb->update(
				self::$table,
				[
					'total'     => intval($existing->total) + intval($quantity),
					'remaining' => intval($existing->remaining) + intval($quantity),
				],
				['email' => $email]
			);

			if ( $updated === false ) {
				error_log("BluntWheel: Failed to update ticket for $email");
				return false;
			}

			return true;
		} else {
			$inserted = $wpdb->insert(
				self::$table,
				[
					'email'     => $email,
					'total'     => intval($quantity),
					'used'      => 0,
					'remaining' => intval($quantity),
					'prizes'    => '',
					'last_spin' => current_time('mysql')
				]
			);

			if ( $inserted === false ) {
				error_log("BluntWheel: Failed to insert new ticket for $email");
				return false;
			}

			return true;
		}
	}

	public static function use_ticket($email, $prize = '') {
		global $wpdb;
		$email = sanitize_email($email);
		if ( ! is_email($email) ) return false;

		$user = self::get_by_email($email);
		if ( ! $user || intval($user->remaining) <= 0 ) {
			error_log("BluntWheel: Attempt to use ticket with none remaining for $email");
			return false;
		}

		$new_prizes = $user->prizes ? $user->prizes . ',' . $prize : $prize;

		$updated = $wpdb->update(
			self::$table,
			[
				'used'      => intval($user->used) + 1,
				'remaining' => max(0, intval($user->remaining) - 1),
				'prizes'    => $new_prizes,
				'last_spin' => current_time('mysql')
			],
			['email' => $email]
		);

		if ( $updated === false ) {
			error_log("BluntWheel: Failed to deduct ticket for $email");
			return false;
		}

		return true;
	}

	public static function has_ticket($email) {
		$user = self::get_by_email($email);
		return $user && intval($user->remaining) > 0;
	}

	public static function get_all() {
		global $wpdb;
		return $wpdb->get_results("SELECT * FROM " . self::$table . " ORDER BY last_spin DESC");
	}
}

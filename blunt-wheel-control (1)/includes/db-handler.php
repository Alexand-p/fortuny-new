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
            total INT UNSIGNED NOT NULL DEFAULT 0,
            used INT UNSIGNED NOT NULL DEFAULT 0,
            remaining INT UNSIGNED NOT NULL DEFAULT 0,
            prizes LONGTEXT NULL,
            last_spin DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY email_unique (email)
        ) $charset_collate;";

        dbDelta( $sql );
        return true;
    }

    public static function get_by_email( $email ) {
        global $wpdb;
        self::init();
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM " . self::$table . " WHERE email = %s LIMIT 1",
            $email
        ) );
    }

    public static function add_or_update_ticket( $email, $qty ) {
        global $wpdb;
        self::init();
        $qty = max( 0, intval( $qty ) );
        if ( $qty < 1 ) return false;

        $row = self::get_by_email( $email );
        if ( $row ) {
            $updated = $wpdb->update(
                self::$table,
                array(
                    'total'     => intval($row->total) + $qty,
                    'remaining' => intval($row->remaining) + $qty,
                    'updated_at'=> current_time('mysql')
                ),
                array( 'email' => $email ),
                array( '%d','%d','%s' ),
                array( '%s' )
            );
            return $updated !== false;
        } else {
            $inserted = $wpdb->insert(
                self::$table,
                array(
                    'email'     => $email,
                    'total'     => $qty,
                    'used'      => 0,
                    'remaining' => $qty,
                    'prizes'    => json_encode(array()),
                    'last_spin' => null,
                    'created_at'=> current_time('mysql'),
                    'updated_at'=> current_time('mysql'),
                ),
                array( '%s','%d','%d','%d','%s','%s','%s','%s' )
            );
            return (bool) $inserted;
        }
    }

    // Atomic decrement
    public static function decrement_ticket( $email ) {
        global $wpdb;
        self::init();
        $updated = $wpdb->query( $wpdb->prepare(
            "UPDATE " . self::$table . " 
             SET used = used + 1, remaining = remaining - 1, updated_at = %s
             WHERE email = %s AND remaining > 0",
            current_time('mysql'), $email
        ) );
        if ( $updated ) {
            return intval( $wpdb->get_var( $wpdb->prepare(
                "SELECT remaining FROM " . self::$table . " WHERE email = %s",
                $email
            ) ) );
        }
        return -1;
    }

    public static function record_prize( $email, $sku, $spin_number = null ) {
        global $wpdb;
        self::init();
        $row = self::get_by_email( $email );
        $list = array();
        if ( $row && ! empty($row->prizes) ) {
            $decoded = json_decode( $row->prizes, true );
            if ( is_array($decoded) ) $list = $decoded;
        }
        if ( is_null($spin_number) && $row ) {
            // After decrement: spin number equals total - remaining
            $spin_number = max(1, intval($row->total) - intval($row->remaining));
        }
        $list[] = array(
            'sku'  => sanitize_text_field($sku),
            'date' => current_time('mysql'),
            'spin' => intval($spin_number)
        );
        $wpdb->update(
            self::$table,
            array(
                'prizes'    => wp_json_encode($list),
                'last_spin' => current_time('mysql'),
                'updated_at'=> current_time('mysql')
            ),
            array( 'email' => $email ),
            array( '%s','%s','%s' ),
            array( '%s' )
        );
        return true;
    }

    public static function has_ticket($email) {
        $u = self::get_by_email($email);
        return $u && intval($u->remaining) > 0;
    }

    public static function get_all() {
        global $wpdb;
        self::init();
        return $wpdb->get_results("SELECT * FROM " . self::$table . " ORDER BY updated_at DESC");
    }
}

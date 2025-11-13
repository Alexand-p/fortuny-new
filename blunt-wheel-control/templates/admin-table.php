<?php
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$table_name = $wpdb->prefix . 'blunt_wheel_tickets';
$tickets = $wpdb->get_results("SELECT * FROM {$table_name} ORDER BY last_spin DESC");

echo '<div class="wrap blunt-admin-wrap">';
echo '<h1 style="margin-bottom: 20px;">🎡 Blunt Wheel Tickets</h1>';

if ( empty( $tickets ) ) {
    echo '<p>No tickets found.</p>';
} else {
    echo '<table class="widefat fixed striped">';
    echo '<thead>
        <tr>
            <th>ID</th>
            <th>Email</th>
            <th>Total</th>
            <th>Used</th>
            <th>Remaining</th>
            <th>Prizes</th>
            <th>Last Spin</th>
        </tr>
    </thead>';

    echo '<tbody>';
    foreach ( $tickets as $ticket ) {
        $id         = intval( $ticket->id );
        $email      = esc_html( $ticket->email );
        $total      = intval( $ticket->total );
        $used       = intval( $ticket->used );
        $remaining  = intval( $ticket->remaining );
        $last_spin  = $ticket->last_spin 
            ? esc_html( date_i18n( 'Y-m-d H:i', strtotime( $ticket->last_spin ) ) )
            : '—';

        $prizes_raw = $ticket->prizes ?? '';
        $prize_list = array_filter( array_map( 'trim', explode( ',', $prizes_raw ) ) );
        $prize_html = $prize_list ? esc_html( implode( ', ', $prize_list ) ) : '—';

        echo "<tr>
            <td>{$id}</td>
            <td>{$email}</td>
            <td>{$total}</td>
            <td>{$used}</td>
            <td>{$remaining}</td>
            <td>{$prize_html}</td>
            <td>{$last_spin}</td>
        </tr>";
    }
    echo '</tbody></table>';
}

echo '</div>';

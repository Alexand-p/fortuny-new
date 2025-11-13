<?php
if ( ! defined( 'ABSPATH' ) ) exit;
echo '<div class="wrap"><h1>Blunt Wheel Tickets</h1>';

$rows = Blunt_Wheel_DB::get_all();
if ( empty($rows) ) { echo '<p>No tickets found.</p></div>'; return; }

echo '<table class="widefat striped">';
echo '<thead><tr><th>Email</th><th>Total</th><th>Used</th><th>Remaining</th><th>Last spin</th><th>Prizes (history)</th></tr></thead><tbody>';
foreach ( $rows as $r ) {
    $prizes = '';
    if ( ! empty($r->prizes) ) {
        $arr = json_decode($r->prizes, true);
        if ( is_array($arr) ) {
            $parts = array_map(function($x){
                $spin = isset($x['spin']) ? intval($x['spin']) : 0;
                $sku  = esc_html( $x['sku'] ?? '' );
                $date = esc_html( $x['date'] ?? '' );
                return sprintf('spin %d → %s <small>(%s)</small>', $spin, $sku, $date);
            }, $arr);
            $prizes = implode('<br>', $parts);
        } else { $prizes = esc_html($r->prizes); }
    }
    printf('<tr><td>%s</td><td>%d</td><td>%d</td><td>%d</td><td>%s</td><td>%s</td></tr>',
        esc_html($r->email), intval($r->total), intval($r->used), intval($r->remaining),
        esc_html($r->last_spin), $prizes
    );
}
echo '</tbody></table></div>';

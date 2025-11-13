<?php
/**
 * Popup shown when the user has no active tickets
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>

<div id="blunt-no-ticket-popup" style="display: none;">
    <div class="blunt-popup-overlay"></div>
    <div class="blunt-popup-content">
        <h3>No Active Tickets Found</h3>
        <p>To spin the wheel, you need to purchase a ticket. Once purchased, you'll be able to spin immediately.</p>
        <a href="<?php echo esc_url( wc_get_product(get_option('blunt_ticket_product_id', '')) ? get_permalink(get_option('blunt_ticket_product_id')) : site_url('/shop/') ); ?>" class="blunt-buy-btn button">
            Buy Ticket
        </a>
        <button class="blunt-popup-close">Close</button>
    </div>
</div>

<style>
    #blunt-no-ticket-popup .blunt-popup-overlay {
        position: fixed;
        top: 0; left: 0;
        width: 100vw; height: 100vh;
        background: rgba(0,0,0,0.6);
        z-index: 9998;
    }
    #blunt-no-ticket-popup .blunt-popup-content {
        position: fixed;
        top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        background: #fff;
        padding: 30px;
        border-radius: 10px;
        max-width: 400px;
        text-align: center;
        z-index: 9999;
    }
    .blunt-popup-close {
        background: transparent;
        border: none;
        margin-top: 20px;
        color: #888;
        font-size: 14px;
        cursor: pointer;
    }
</style>

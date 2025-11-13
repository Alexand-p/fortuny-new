=== Blunt Wheel Control ===
Contributors: BluntDepot Dev Team
Tags: lucky wheel, woo lucky wheel, spin to win, prize control, ticket system
Requires at least: 5.8
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

== Description ==

Custom plugin that extends Woo Lucky Wheel functionality.

- Allows only users with paid tickets to spin
- Tracks ticket balance per email (registered or guest)
- Uses local DB table `wp_blunt_wheel_tickets` for logic
- Compatible with WooCommerce and virtual ticket products
- Assigns prizes based on sector label (label -> SKU pool)
- Attaches prize to original order and sends email
- Admin interface for monitoring usage and restoring data

== Features ==

* Block spin access unless tickets are available
* Deduct tickets on spin and store prize
* Assign WooCommerce product SKUs to each wheel sector
* Show "Spin Again" or "Buy Ticket" buttons based on balance
* Compatible with both registered and guest users
* Logs every action: ticket creation, spin, prize delivery

== Installation ==

1. Upload the plugin to `/wp-content/plugins/`.
2. Activate it through the 'Plugins' menu in WordPress.
3. Use WooCommerce to sell ticket products.
4. Monitor and manage from **Blunt Wheel** menu in admin.

== Changelog ==

= 1.6 =
* Initial stable release with local ticket DB, prize attachment, and spin control logic.

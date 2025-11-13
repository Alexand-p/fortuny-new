Blunt Wheel Control — v1.6.13
=============================

What it does
------------
- Local DB table for tickets (email-based).
- Adds tickets when WooCommerce order hits 'processing' or 'completed' and contains product with SKU 'TKT-1' (filterable).
- AJAX endpoints:
  - blunt_check_ticket — returns remaining spins for email.
  - blunt_wheel_spin  — decrements one spin and returns label + SKU prize.
- Sector-to-SKU map is filterable via 'blunt_wheel_sector_skus'.
- Admin page shows all tickets and prize history.

Override defaults
-----------------
add_filter('blunt_wheel_ticket_sku', fn($sku) => 'YOUR-SKU');
add_filter('blunt_wheel_sector_skus', function($m){ $m['c1'] = ['SKU1','SKU2']; return $m; });

Security
--------
- Nonces checked for AJAX.
- Atomic decrement query.

Notes
-----
Wire the spin endpoint to your wheel UI if you want server-controlled prize selection.

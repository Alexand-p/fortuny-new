<?php
// Выход при прямом доступе
if (!defined('ABSPATH')) exit;

class Blunt_Wheel_Manager {

    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_shortcode('blunt_lucky_wheel_check', [$this, 'render_email_check_form']);
    }

    public function enqueue_scripts() {
        // Подключаем JS-файл
        wp_enqueue_script(
            'blunt-custom-scripts',
            plugin_dir_url(__FILE__) . 'blunt-custom-scripts.js',
            ['jquery'],
            '1.0',
            true
        );

        // Передаем ajax_url в JS
        wp_localize_script('blunt-custom-scripts', 'blunt_ajax_obj', [
            'ajax_url' => admin_url('admin-ajax.php')
        ]);

        // Подключаем CSS (если нужно)
        wp_enqueue_style(
            'blunt-lucky-wheel-style',
            plugin_dir_url(__FILE__) . 'blunt-lucky-style.css',
            [],
            '1.0'
        );
    }

    public function render_email_check_form() {
        ob_start();
        ?>
        <div class="blunt-email-check">
            <form id="blunt-email-check-form">
                <label for="blunt-email">Enter your email to spin the wheel:</label><br>
                <input type="email" id="blunt-email" name="blunt-email" required placeholder="your@email.com">
                <button type="submit">Check & Spin</button>
            </form>
            <div id="blunt-check-result"></div>
        </div>

        <!-- Popup for buy ticket -->
        <div id="blunt-buy-popup" style="display:none;">
            <div class="popup-content">
                <span id="blunt-buy-popup-close" style="float:right;cursor:pointer;">&times;</span>
                <p>You don’t have any valid tickets yet.</p>
                <a href="/product/lucky-wheel-ticket/" class="button">Buy Ticket</a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Инициализация класса
new Blunt_Wheel_Manager();

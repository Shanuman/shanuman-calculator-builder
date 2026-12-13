<?php
/**
 * Plugin Name: Shanuman Calculator Builder
 * Description: No-code WordPress calculator builder for custom formula, dimension, quote, and unit calculators—powered by lightweight vanilla JavaScript.
 * Version: 1.0.2
 * Author: Shanuman
 * Author URI: https://github.com/Shanuman/shanuman-calculator-builder
 * Text Domain: shanuman-calculator-builder
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

define('UCB_VERSION', '1.0.2');
define('UCB_URL', plugin_dir_url(__FILE__));
define('UCB_PATH', plugin_dir_path(__FILE__));

require_once UCB_PATH . 'includes/class-ucb-cpt.php';
require_once UCB_PATH . 'includes/class-ucb-shortcode.php';
require_once UCB_PATH . 'includes/class-ucb-templates.php';

register_activation_hook(__FILE__, array('UCB_Templates', 'on_activate'));

/**
 * Initialize plugin classes.
 */
function ucb_init() {
    UCB_CPT::init();
    UCB_Shortcode::init();
    UCB_Templates::init();
    do_action('ucb_loaded');
}
add_action('plugins_loaded', 'ucb_init');

/**
 * Register frontend assets (vanilla JS, zero jQuery).
 */
function ucb_register_assets() {
    $css_ver = file_exists(UCB_PATH . 'assets/css/calculator.css') ? (string) filemtime(UCB_PATH . 'assets/css/calculator.css') : UCB_VERSION;
    $js_ver  = file_exists(UCB_PATH . 'assets/js/calculator.js') ? (string) filemtime(UCB_PATH . 'assets/js/calculator.js') : UCB_VERSION;

    wp_register_style(
        'ucb-calculator',
        UCB_URL . 'assets/css/calculator.css',
        array(),
        $css_ver
    );

    wp_register_script(
        'ucb-calculator',
        UCB_URL . 'assets/js/calculator.js',
        array(),
        $js_ver,
        true
    );

    // Ensure styles load inside Divi Visual Builder.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check for Divi Visual Builder preview parameter.
    if (isset($_GET['et_fb']) || (function_exists('et_core_is_fb_enabled') && et_core_is_fb_enabled())) {
        wp_enqueue_style('ucb-calculator');
    }
}
add_action('wp_enqueue_scripts', 'ucb_register_assets');

/**
 * Enqueue calculator styles in the Gutenberg block editor.
 */
function ucb_editor_assets() {
    $css_ver = file_exists(UCB_PATH . 'assets/css/calculator.css') ? (string) filemtime(UCB_PATH . 'assets/css/calculator.css') : UCB_VERSION;
    wp_enqueue_style(
        'ucb-calculator-editor',
        UCB_URL . 'assets/css/calculator.css',
        array(),
        $css_ver
    );
}
add_action('enqueue_block_editor_assets', 'ucb_editor_assets');

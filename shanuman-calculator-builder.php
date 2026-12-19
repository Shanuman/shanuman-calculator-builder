<?php
/**
 * Plugin Name: Shanuman Calculator Builder
 * Description: No-code WordPress calculator builder for custom formula, dimension, quote, and unit calculators—powered by lightweight vanilla JavaScript.
 * Version: 1.0.2
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Shanuman
 * Author URI: https://github.com/Shanuman/shanuman-calculator-builder
 * Text Domain: shanuman-calculator-builder
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SHANCB_VERSION', '1.0.2');
define('SHANCB_URL', plugin_dir_url(__FILE__));
define('SHANCB_PATH', plugin_dir_path(__FILE__));

require_once SHANCB_PATH . 'includes/class-shancb-cpt.php';
require_once SHANCB_PATH . 'includes/class-shancb-shortcode.php';
require_once SHANCB_PATH . 'includes/class-shancb-templates.php';

register_activation_hook(__FILE__, array('SHANCB_Templates', 'on_activate'));

/**
 * Initialize plugin classes.
 */
function shancb_init() {
    SHANCB_CPT::init();
    SHANCB_Shortcode::init();
    SHANCB_Templates::init();
    do_action('shancb_loaded');
}
add_action('plugins_loaded', 'shancb_init');

/**
 * Register frontend assets (vanilla JS, zero jQuery).
 */
function shancb_register_assets() {
    $css_ver = file_exists(SHANCB_PATH . 'assets/css/calculator.css') ? (string) filemtime(SHANCB_PATH . 'assets/css/calculator.css') : SHANCB_VERSION;
    $js_ver  = file_exists(SHANCB_PATH . 'assets/js/calculator.js') ? (string) filemtime(SHANCB_PATH . 'assets/js/calculator.js') : SHANCB_VERSION;

    wp_register_style(
        'shancb-calculator',
        SHANCB_URL . 'assets/css/calculator.css',
        array(),
        $css_ver
    );

    wp_register_script(
        'shancb-calculator',
        SHANCB_URL . 'assets/js/calculator.js',
        array(),
        $js_ver,
        true
    );

    // Ensure styles load inside Divi Visual Builder.
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check for Divi Visual Builder preview parameter.
    if (isset($_GET['et_fb']) || (function_exists('et_core_is_fb_enabled') && et_core_is_fb_enabled())) {
        wp_enqueue_style('shancb-calculator');
    }
}
add_action('wp_enqueue_scripts', 'shancb_register_assets');

/**
 * Enqueue calculator styles in the Gutenberg block editor.
 */
function shancb_editor_assets() {
    $css_ver = file_exists(SHANCB_PATH . 'assets/css/calculator.css') ? (string) filemtime(SHANCB_PATH . 'assets/css/calculator.css') : SHANCB_VERSION;
    wp_enqueue_style(
        'shancb-calculator-editor',
        SHANCB_URL . 'assets/css/calculator.css',
        array(),
        $css_ver
    );
}
add_action('enqueue_block_editor_assets', 'shancb_editor_assets');

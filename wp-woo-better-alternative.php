<?php

/**
 * Plugin Name: WP Woo Better Alternative
 * Description: Show a “Better alternative” block on WooCommerce product pages, powered by ACF fields.
 * Version: 0.1.0
 * Author: Rob Huijben
 * Text Domain: wp-woo-better-alternative
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */


if (! defined('ABSPATH')) exit;


// Constants
define('WPWBA_VERSION', '0.1.0');
define('WPWBA_FILE', __FILE__);
define('WPWBA_DIR', plugin_dir_path(__FILE__));


// Load text domain
add_action('plugins_loaded', function () {
    load_plugin_textdomain('wp-woo-better-alternative', false, dirname(plugin_basename(__FILE__)) . '/languages');
});


// Ensure WooCommerce active
add_action('admin_init', function () {
    if (is_admin() && current_user_can('activate_plugins') && ! class_exists('WooCommerce')) {
        add_action('admin_notices', function () {
            printf(
                '<div class="notice notice-error"><p>%s</p></div>',
                esc_html__('WP Woo Better Alternative requires WooCommerce to be active.', 'wp-woo-better-alternative')
            );
        });
    }
});


// Ensure ACF active
add_action('admin_init', function () {
    if (is_admin() && current_user_can('activate_plugins') && ! function_exists('acf_add_local_field_group')) {
        add_action('admin_notices', function () {
            printf(
                '<div class="notice notice-warning"><p>%s</p></div>',
                esc_html__('WP Woo Better Alternative requires Advanced Custom Fields (ACF) to be active.', 'wp-woo-better-alternative')
            );
        });
    }
});


// Bootstrap plugin
require_once WPWBA_DIR . 'includes/class-wpwba-plugin.php';
WPWBA_Plugin::init();

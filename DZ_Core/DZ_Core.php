<?php
/*
* @package dz-core
*/

/*
    Plugin Name: DZ Core
    Plugin URI:  ''
    Version: 1.0.5
    Description: This plugin contains enhancements that are automatically integrated when the plugin is activated..
    Author: Amine48
    License: GPLv2 or later
    License URI: http://www.gnu.org/licenses/old-licenses/gpl-2.0.html
    Text Domain: dz-core
    Requires at least: 4.9
    Requires PHP: 5.2.4
*/

if (!defined('ABSPATH')) exit;

add_filter('xmlrpc_enabled', '__return_false');

add_action('after_setup_theme', 'DZ_Core');

function DZ_Core()
{
    // التحقق من القالب النشط
    $current_theme = wp_get_theme();
    $theme_name = $current_theme->get('Name');
    if ($theme_name !== 'Rosita Theme - Oficial') return;

    require_once plugin_dir_path(__FILE__) . 'includes/advanced-caching.php';
    require_once plugin_dir_path(__FILE__) . 'includes/performance-optimizations.php';
    require_once plugin_dir_path(__FILE__) . 'includes/security-enhancements.php';
}

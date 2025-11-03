<?php
if (!defined('ABSPATH')) exit;

/** */
class Rosita_Performance_Optimizer
{
    public function __construct()
    {
        add_action('init', [$this, 'init_optimizations']);
        add_action('wp_enqueue_scripts', [$this, 'optimize_scripts_loading']);
        add_action('wp_head', [$this, 'add_preload_hints'], 1);
    }

    /** */
    public function init_optimizations()
    {
        add_filter('style_loader_src', [$this, 'remove_version_strings'], 9999);
        add_filter('script_loader_src', [$this, 'remove_version_strings'], 9999);

        $this->cleanup_wp_head();
    }

    /** */
    public function remove_version_strings($src)
    {
        if (strpos($src, 'ver='))  $src = remove_query_arg('ver', $src);
        return $src;
    }

    /** */
    public function optimize_scripts_loading()
    {
        if (!is_admin()) {
           /*  wp_deregister_script('jquery');
            wp_deregister_script('jquery-core');
            wp_deregister_script('jquery-migrate'); */
        }
    }

    /** */
    public function add_preload_hints()
    {
        echo '<link rel="preload" href="' . esc_url(get_template_directory_uri() . '/assets/css/fonts.css') . '" as="style" onload="this.onload=null;this.rel=\'stylesheet\'">' . "\n";

        $logo = isset_check('Rosita__logo_1', '', 'rositaData');
        if ($logo) echo '<link rel="preload" href="' . esc_url($logo) . '" as="image">' . "\n";
    }

    /** */
    private function cleanup_wp_head()
    {
        //remove_action('wp_head', 'wp_generator');
        remove_action('wp_head', 'wlwmanifest_link');
        remove_action('wp_head', 'rsd_link');
        remove_action('wp_head', 'wp_shortlink_wp_head');
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('wp_head', 'feed_links_extra', 3);
        remove_action('wp_head', 'feed_links', 2);
    }
}

/** */
new Rosita_Performance_Optimizer();

/** */
function rosita_optimize_widget_images()
{
    add_filter('wp_get_attachment_image_attributes', function ($attr, $attachment, $size) {
        if (!isset($attr['loading'])) $attr['loading'] = 'lazy';
        if (!isset($attr['decoding'])) $attr['decoding'] = 'async';
        return $attr;
    }, 10, 3);
}
add_action('init', 'rosita_optimize_widget_images');

/** */
function rosita_get_cached_data($key, $callback, $expiration = 3600)
{
    $cached_data = wp_cache_get($key, 'rosita_cache');
    if (false === $cached_data) {
        $cached_data = call_user_func($callback);
        wp_cache_set($key, $cached_data, 'rosita_cache', $expiration);
    }
    return $cached_data;
}

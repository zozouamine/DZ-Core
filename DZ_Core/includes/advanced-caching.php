<?php
if (!defined('ABSPATH')) exit;

class Rosita_Advanced_Cache
{
    private $cache_group = 'rosita_cache';
    private $default_expiration = 3600;

    public function __construct()
    {
        add_action('init', [$this, 'init_cache_hooks']);
        add_action('save_post', [$this, 'clear_post_cache']);
        add_action('wp_update_nav_menu', [$this, 'clear_menu_cache']);
    }

    /** */
    public function init_cache_hooks()
    {
        add_filter('pre_wp_nav_menu', [$this, 'get_cached_menu'], 10, 2);
        add_filter('wp_nav_menu', [$this, 'cache_menu'], 10, 2);
        add_filter('widget_display_callback', [$this, 'cache_widget_output'], 10, 3);
    }

    /** */
    public function get_cached_menu($nav_menu, $args)
    {
        if (!isset($args->theme_location)) {
            return $nav_menu;
        }

        $cache_key = 'nav_menu_' . $args->theme_location . '_' . get_current_user_id();
        $cached_menu = $this->get_cache($cache_key);

        if ($cached_menu !== false) return $cached_menu;
        return $nav_menu;
    }

    /** */
    public function cache_menu($nav_menu, $args)
    {
        if (!isset($args->theme_location)) return $nav_menu;

        $cache_key = 'nav_menu_' . $args->theme_location . '_' . get_current_user_id();
        $this->set_cache($cache_key, $nav_menu, 7200);

        return $nav_menu;
    }

    /** */
    public function cache_widget_output($instance, $widget, $args)
    {
        if (is_admin() || is_preview()) return $instance;

        $widget_id = $widget->id_base . '_' . $widget->number;
        $cache_key = 'widget_output_' . $widget_id;

        $cached_output = $this->get_cache($cache_key);

        if ($cached_output !== false) {
            echo $cached_output;
            return false;
        }

        ob_start();

        add_action('wp_footer', function () use ($cache_key) {
            $output = ob_get_contents();
            if (!empty($output)) $this->set_cache($cache_key, $output, 1800);
        });

        return $instance;
    }

    /** */
    public function cache_custom_query($args, $cache_key = null, $expiration = null)
    {
        if (!$cache_key) $cache_key = 'custom_query_' . md5(serialize($args));
        if (!$expiration)  $expiration = $this->default_expiration;
        $cached_query = $this->get_cache($cache_key);
        if ($cached_query !== false)  return $cached_query;

        $query = new WP_Query($args);
        $this->set_cache($cache_key, $query, $expiration);

        return $query;
    }

    /** */
    public function cache_post_data($post_id, $data_type = 'full')
    {
        $cache_key = "post_data_{$post_id}_{$data_type}";
        $cached_data = $this->get_cache($cache_key);

        if ($cached_data !== false) return $cached_data;

        $post_data = [];

        switch ($data_type) {
            case 'full':
                $post_data = [
                    'title' => get_the_title($post_id),
                    'content' => get_post_field('post_content', $post_id),
                    'excerpt' => get_the_excerpt($post_id),
                    'permalink' => get_permalink($post_id),
                    'thumbnail' => get_the_post_thumbnail_url($post_id),
                    'categories' => wp_get_post_categories($post_id, ['fields' => 'names']),
                    'tags' => wp_get_post_tags($post_id, ['fields' => 'names']),
                    'author' => get_the_author_meta('display_name', get_post_field('post_author', $post_id)),
                    'date' => get_the_date('Y-m-d H:i:s', $post_id),
                ];
                break;

            case 'meta':
                $post_data = get_post_meta($post_id);
                break;

            case 'basic':
                $post_data = [
                    'title' => get_the_title($post_id),
                    'permalink' => get_permalink($post_id),
                    'thumbnail' => get_the_post_thumbnail_url($post_id),
                ];
                break;
        }

        $this->set_cache($cache_key, $post_data, 1800);
        return $post_data;
    }

    /** */
    public function set_cache($key, $data, $expiration = null)
    {
        if (!$expiration) $expiration = $this->default_expiration;
        return wp_cache_set($key, $data, $this->cache_group, $expiration);
    }

    /** */
    public function get_cache($key)
    {
        return wp_cache_get($key, $this->cache_group);
    }

    /** */
    public function delete_cache($key)
    {
        return wp_cache_delete($key, $this->cache_group);
    }

    /** */
    public function clear_post_cache($post_id)
    {
        $cache_keys = [
            "post_data_{$post_id}_full",
            "post_data_{$post_id}_meta",
            "post_data_{$post_id}_basic",
        ];

        foreach ($cache_keys as $key) $this->delete_cache($key);
        wp_cache_flush_group($this->cache_group);
    }

    /** */
    public function clear_menu_cache()
    {
        $menu_locations = get_nav_menu_locations();
        foreach ($menu_locations as $location => $menu_id) {
            $cache_keys = [
                'nav_menu_' . $location . '_0',
                'nav_menu_' . $location . '_' . get_current_user_id(),
            ];

            foreach ($cache_keys as $key) $this->delete_cache($key);
        }
    }

    /** */
    public function clear_all_cache()
    {
        wp_cache_flush_group($this->cache_group);
    }

    /** */
    public function get_cache_stats()
    {
        return [
            'hits' => 0,
            'misses' => 0,
            'size' => 0,
        ];
    }
}

$rosita_cache = new Rosita_Advanced_Cache();

/** */
function rosita_cache_get_or_set($key, $callback, $expiration = 3600)
{
    global $rosita_cache;
    $cached_data = $rosita_cache->get_cache($key);
    if ($cached_data !== false) return $cached_data;
    $data = call_user_func($callback);
    $rosita_cache->set_cache($key, $data, $expiration);
    return $data;
}

/** */
function rosita_cached_query($args, $cache_key = null, $expiration = 3600)
{
    global $rosita_cache;
    return $rosita_cache->cache_custom_query($args, $cache_key, $expiration);
}

/** */
add_action('customize_save_after', function () {
    global $rosita_cache;
    $rosita_cache->clear_all_cache();
});

add_action('switch_theme', function () {
    global $rosita_cache;
    $rosita_cache->clear_all_cache();
});

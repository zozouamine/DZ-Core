<?php if (!defined('ABSPATH')) exit; ?>
<?php
/**
 * Security Enhancements for Rosita Theme
 */

if (!defined('ABSPATH')) exit;

class Rosita_Security_Enhancements
{

    public function __construct()
    {
        add_action('init', [$this, 'init_security']);
        add_action('wp_enqueue_scripts', [$this, 'add_security_nonces']);
    }

    /** */
    public function init_security()
    {
        add_filter('the_generator', '__return_empty_string');
        add_action('template_redirect', [$this, 'prevent_direct_access']);
        add_filter('pre_comment_content', [$this, 'sanitize_comment_content']);
        add_filter('wp_kses_allowed_html', [$this, 'customize_allowed_html'], 10, 2);
        add_action('wp_ajax_smart_post_search', [$this, 'rate_limit_search'], 1);
        add_action('wp_ajax_nopriv_smart_post_search', [$this, 'rate_limit_search'], 1);
    }

    /** */
    public function prevent_direct_access()
    {
        $restricted_files = [
            'functions.php',
            'wp-config.php',
            '.htaccess',
        ];

        $current_file = basename($_SERVER['REQUEST_URI']);
        if (in_array($current_file, $restricted_files)) wp_die('Access denied', 'Security Error', ['response' => 403]);
    }

    /** */
    public function sanitize_comment_content($content)
    {
        $content = wp_kses($content, [
            'p' => [],
            'br' => [],
            'strong' => [],
            'em' => [],
            'a' => ['href' => [], 'title' => []],
        ]);

        return $content;
    }

    /** */
    public function customize_allowed_html($allowed, $context)
    {
        if ($context === 'post') {
            $allowed['iframe'] = [
                'src' => true,
                'width' => true,
                'height' => true,
                'frameborder' => true,
                'allowfullscreen' => true,
            ];
        }

        return $allowed;
    }

    /** */
    public function rate_limit_search()
    {
        $user_ip = $_SERVER['REMOTE_ADDR'];
        $cache_key = 'search_rate_limit_' . md5($user_ip);
        $requests = wp_cache_get($cache_key, 'rosita_security');

        (false === $requests)
            ? $requests = 1
            : $requests++;


        if ($requests > 10) {
            wp_send_json_error('Too many requests. Please wait a moment.');
            return;
        }

        wp_cache_set($cache_key, $requests, 'rosita_security', 60);
    }

    /** */
    public function add_security_nonces()
    {
        wp_localize_script('globalJs', 'rosita_security', [
            'search_nonce' => wp_create_nonce('search_nonce'),
            'ajax_url' => admin_url('admin-ajax.php'),
        ]);
    }
}

/** */
new Rosita_Security_Enhancements();

/** */
function rosita_validate_input($input, $type = 'text')
{
    switch ($type) {
        case 'email':
            return is_email($input) ? sanitize_email($input) : false;

        case 'url':
            return filter_var($input, FILTER_VALIDATE_URL) ? esc_url_raw($input) : false;

        case 'int':
            return filter_var($input, FILTER_VALIDATE_INT);

        case 'text':
        default:
            return sanitize_text_field($input);
    }
}

/** */
function rosita_encrypt_data($data)
{
    if (!function_exists('openssl_encrypt')) return base64_encode($data);

    $key = wp_salt('secure_auth');
    $iv = openssl_random_pseudo_bytes(16);
    $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);

    return base64_encode($iv . $encrypted);
}

/** */
function rosita_decrypt_data($encrypted_data)
{
    if (!function_exists('openssl_decrypt')) return base64_decode($encrypted_data);

    $key = wp_salt('secure_auth');
    $data = base64_decode($encrypted_data);
    $iv = substr($data, 0, 16);
    $encrypted = substr($data, 16);

    return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
}

/** */
function rosita_log_security_event($event, $details = [])
{
    if (!WP_DEBUG_LOG) return;

    $log_entry = [
        'timestamp' => current_time('mysql'),
        'event' => $event,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'details' => $details,
    ];

    error_log('Rosita Security Event: ' . json_encode($log_entry));
}

/** */
if (isset_check('Rosita__Custom_Login_style', '', 'Rosita_check')) {
    add_action('login_enqueue_scripts', 'loginStyle');
    function loginStyle()
    {
        wp_enqueue_style('loginStyle', get_template_directory_uri() . '/assets/css/login.css', [], filemtime(get_template_directory() . '/assets/css/login.css'), 'all');
        $background_image_url = isset_check('Rosita__Custom_Login_style_img', '', 'rositaData');
        echo "<style type='text/css'>
        :root {
            --backGround: url('$background_image_url')
        }
    </style>";
    };
}
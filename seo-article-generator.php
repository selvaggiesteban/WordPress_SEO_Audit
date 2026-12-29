<?php
/**
 * Plugin Name:       SEO Article Generator
 * Plugin URI:        https://seo-article-generator.com
 * Description:       Generate SEO-optimized articles with AI. Powered by Google Gemini for text and image generation. Integrates with Yoast SEO, Rank Math, and Elementor.
 * Version:           1.0.0
 * Author:            Antigravity
 * Author URI:        https://antigravity.dev
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       seo-article-generator
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
if (!defined('SAG_VERSION')) {
    define('SAG_VERSION', '1.0.0');
}
if (!defined('SAG_PLUGIN_DIR')) {
    define('SAG_PLUGIN_DIR', plugin_dir_path(__FILE__));
}
if (!defined('SAG_PLUGIN_URL')) {
    define('SAG_PLUGIN_URL', plugin_dir_url(__FILE__));
}
if (!defined('SAG_PLUGIN_BASENAME')) {
    define('SAG_PLUGIN_BASENAME', plugin_basename(__FILE__));
}
if (!defined('SAG_API_BASE_URL')) {
    define('SAG_API_BASE_URL', 'https://seo-article-api-1051358661549.europe-west1.run.app');
}

/**
 * Main plugin class
 */
if (!class_exists('SEO_Article_Generator')) {
    class SEO_Article_Generator
    {

        /** @var SEO_Article_Generator Single instance */
        private static $instance = null;

        /**
         * Get singleton instance
         */
        public static function get_instance()
        {
            if (null === self::$instance) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        /**
         * Constructor
         */
        private function __construct()
        {
            $this->load_dependencies();
            $this->define_hooks();
        }

        /**
         * Load class files
         */
        private function load_dependencies()
        {
            require_once SAG_PLUGIN_DIR . 'includes/class-sag-api-client.php';
            require_once SAG_PLUGIN_DIR . 'includes/class-sag-article-creator.php';
            require_once SAG_PLUGIN_DIR . 'includes/class-sag-image-handler.php';
            require_once SAG_PLUGIN_DIR . 'includes/class-sag-seo-integration.php';
            require_once SAG_PLUGIN_DIR . 'includes/class-sag-elementor.php';
            require_once SAG_PLUGIN_DIR . 'includes/class-sag-scheduler.php';
            require_once SAG_PLUGIN_DIR . 'includes/class-sag-webp-converter.php';

            if (is_admin()) {
                require_once SAG_PLUGIN_DIR . 'admin/class-sag-admin.php';
            }
        }

    /**
     * Register hooks
     */
    private function define_hooks()
    {
        // Activation / Deactivation
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        // Admin
        if (is_admin()) {
            $admin = new SAG_Admin();
            add_action('admin_menu', array($admin, 'add_admin_menu'));
            add_action('admin_enqueue_scripts', array($admin, 'enqueue_assets'));
            add_action('admin_init', array($admin, 'register_settings'));
        }

        // AJAX handlers
        add_action('wp_ajax_sag_generate_article', array($this, 'ajax_generate_article'));
        add_action('wp_ajax_sag_optimize_image', array($this, 'ajax_optimize_image'));
        add_action('wp_ajax_sag_save_schedule', array($this, 'ajax_save_schedule'));

        // WP-Cron for autopilot
        add_action('sag_autopilot_check', array($this, 'run_autopilot'));

        // Load translations
        add_action('init', array($this, 'load_textdomain'));
    }

    /**
     * Plugin activation
     */
    public function activate()
    {
        // Schedule hourly cron for autopilot
        if (!wp_next_scheduled('sag_autopilot_check')) {
            wp_schedule_event(time(), 'hourly', 'sag_autopilot_check');
        }

        // Default options
        add_option('sag_license_key', '');
        add_option('sag_seo_plugin', 'auto');
        add_option('sag_post_format', 'standard');
        add_option('sag_default_status', 'draft');
        add_option('sag_autopilot_enabled', false);
        add_option('sag_autopilot_schedule', array());
        add_option('sag_autopilot_defaults', array());

        flush_rewrite_rules();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate()
    {
        wp_clear_scheduled_hook('sag_autopilot_check');
    }

    /**
     * Load translations
     */
    public function load_textdomain()
    {
        // First try standard .mo loading
        load_plugin_textdomain(
            'seo-article-generator',
            false,
            dirname(SAG_PLUGIN_BASENAME) . '/languages'
        );

        // Also load PHP-based translations as fallback (more reliable than .mo)
        $locale = determine_locale();
        $lang_code = substr($locale, 0, 2); // 'es' from 'es_ES'

        $php_translations_file = SAG_PLUGIN_DIR . 'languages/translations-' . $lang_code . '.php';

        if (file_exists($php_translations_file)) {
            $translations = include $php_translations_file;
            if (is_array($translations) && !empty($translations)) {
                // Store translations globally for the filter
                $GLOBALS['sag_php_translations'] = $translations;

                // Hook into gettext to provide translations
                add_filter('gettext', function ($translation, $text, $domain) {
                    if ($domain !== 'seo-article-generator') {
                        return $translation;
                    }
                    // If already translated (from .mo), keep it
                    if ($translation !== $text) {
                        return $translation;
                    }
                    // Use PHP translations
                    if (isset($GLOBALS['sag_php_translations'][$text])) {
                        return $GLOBALS['sag_php_translations'][$text];
                    }
                    return $translation;
                }, 10, 3);
            }
        }
    }

    /**
     * AJAX: Generate article
     */
    public function ajax_generate_article()
    {
        check_ajax_referer('sag_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'seo-article-generator')));
        }

        $creator = new SAG_Article_Creator();

        $params = array(
            'language' => sanitize_text_field($_POST['language'] ?? 'es'),
            'article_type' => sanitize_text_field($_POST['article_type'] ?? 'informative'),
            'tone' => sanitize_text_field($_POST['tone'] ?? 'professional'),
            'audience' => sanitize_text_field($_POST['audience'] ?? 'general'),
            'target_words' => intval($_POST['target_words'] ?? 1500),
            'focus_keyword' => sanitize_text_field($_POST['focus_keyword'] ?? ''),
            'secondary_keywords' => sanitize_text_field($_POST['secondary_keywords'] ?? ''),
            'custom_prompt' => sanitize_textarea_field($_POST['custom_prompt'] ?? ''),
            'generate_images' => filter_var($_POST['generate_images'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'num_images' => intval($_POST['num_images'] ?? 2),
            'generate_featured' => filter_var($_POST['generate_featured'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'post_status' => sanitize_text_field($_POST['post_status'] ?? 'draft'),
            'post_category' => intval($_POST['post_category'] ?? 0),
            'post_author' => intval($_POST['post_author'] ?? get_current_user_id()),
            'post_format' => sanitize_text_field($_POST['post_format'] ?? 'standard'),
            'seo_plugin' => sanitize_text_field($_POST['seo_plugin'] ?? 'auto'),
            'internal_links' => intval($_POST['internal_links'] ?? 2),
            'external_links' => intval($_POST['external_links'] ?? 1),
            'featured_image_id' => intval($_POST['featured_image_id'] ?? 0),
            'schedule_date' => sanitize_text_field($_POST['schedule_date'] ?? ''),
            'schedule_time' => sanitize_text_field($_POST['schedule_time'] ?? '09:00'),
        );

        // Process uploaded content images (when AI images are disabled)
        $uploaded_images = array();
        if (!empty($_FILES['uploaded_images']) && !$params['generate_images']) {
            $files = $_FILES['uploaded_images'];
            $alt_texts = isset($_POST['uploaded_images_alt']) ? $_POST['uploaded_images_alt'] : array();
            $focus_kw = $params['focus_keyword'];
            $sec_kws = array_filter(array_map('trim', explode(',', $params['secondary_keywords'])));

            $image_handler = new SAG_Image_Handler();

            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK)
                    continue;

                $file_data = array(
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => $files['error'][$i],
                    'size' => $files['size'][$i],
                );

                // Determine alt text: use user-provided alt, or generate from keywords
                $alt = '';
                if (isset($alt_texts[$i]) && !empty(trim($alt_texts[$i]))) {
                    $alt = sanitize_text_field($alt_texts[$i]);
                } else {
                    // Auto-generate alt from keywords
                    if (isset($sec_kws[$i]) && !empty($sec_kws[$i])) {
                        $alt = $sec_kws[$i];
                    } else {
                        $alt = $focus_kw . ' - ' . __('image', 'seo-article-generator') . ' ' . ($i + 1);
                    }
                }

                $position = 'content_' . ($i + 1);
                $uploaded_images[] = array(
                    'file' => $file_data,
                    'alt_text' => $alt,
                    'position' => $position,
                );
            }
        }

        $params['manual_images'] = $uploaded_images;

        $result = $creator->generate($params);

        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }


    /**
     * AJAX: Optimize uploaded image
     */
    public function ajax_optimize_image()
    {
        check_ajax_referer('sag_nonce', 'nonce');

        if (!current_user_can('upload_files')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'seo-article-generator')));
        }

        if (empty($_FILES['image'])) {
            wp_send_json_error(array('message' => __('No image file provided', 'seo-article-generator')));
        }

        $handler = new SAG_Image_Handler();
        $result = $handler->optimize_uploaded_image(
            $_FILES['image'],
            sanitize_text_field($_POST['focus_keyword'] ?? ''),
            sanitize_text_field($_POST['secondary_keywords'] ?? ''),
            sanitize_text_field($_POST['position'] ?? 'content_1')
        );

        wp_send_json($result);
    }

    /**
     * AJAX: Save autopilot schedule
     */
    public function ajax_save_schedule()
    {
        check_ajax_referer('sag_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'seo-article-generator')));
        }

        $scheduler = new SAG_Scheduler();
        $result = $scheduler->save_schedule(
            json_decode(stripslashes($_POST['schedule'] ?? '{}'), true),
            json_decode(stripslashes($_POST['defaults'] ?? '{}'), true),
            filter_var($_POST['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)
        );

        wp_send_json($result);
    }

    /**
     * Autopilot cron handler
     */
    public function run_autopilot()
    {
        $scheduler = new SAG_Scheduler();
        $scheduler->execute_scheduled();
    }
}

// Initialize the plugin
function sag_init()
{
    return SEO_Article_Generator::get_instance();
}
add_action('plugins_loaded', 'sag_init');
}

<?php
/**
 * Admin class - Handles admin pages, menus, settings, and assets.
 */

if (!defined('ABSPATH'))
    exit;

class SAG_Admin
{

    /**
     * Add admin menu pages
     */
    public function add_admin_menu()
    {
        // Main menu
        add_menu_page(
            __('SEO Article Generator', 'seo-article-generator'),
            __('SEO Articles', 'seo-article-generator'),
            'edit_posts',
            'sag-dashboard',
            array($this, 'render_dashboard'),
            'dashicons-edit-page',
            30
        );

        // Dashboard submenu
        add_submenu_page(
            'sag-dashboard',
            __('Dashboard', 'seo-article-generator'),
            __('Dashboard', 'seo-article-generator'),
            'edit_posts',
            'sag-dashboard',
            array($this, 'render_dashboard')
        );

        // Create Article
        add_submenu_page(
            'sag-dashboard',
            __('Create Article', 'seo-article-generator'),
            __('Create Article', 'seo-article-generator'),
            'edit_posts',
            'sag-create',
            array($this, 'render_create_article')
        );

        // Scheduler
        add_submenu_page(
            'sag-dashboard',
            __('Autopilot', 'seo-article-generator'),
            __('Autopilot', 'seo-article-generator'),
            'manage_options',
            'sag-scheduler',
            array($this, 'render_scheduler')
        );

        // History
        add_submenu_page(
            'sag-dashboard',
            __('History', 'seo-article-generator'),
            __('History', 'seo-article-generator'),
            'edit_posts',
            'sag-history',
            array($this, 'render_history')
        );

        // Settings
        add_submenu_page(
            'sag-dashboard',
            __('Settings', 'seo-article-generator'),
            __('Settings', 'seo-article-generator'),
            'manage_options',
            'sag-settings',
            array($this, 'render_settings')
        );
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_assets($hook)
    {
        // Only load on our pages
        if (strpos($hook, 'sag-') === false) {
            return;
        }

        wp_enqueue_style(
            'sag-admin-css',
            SAG_PLUGIN_URL . 'admin/css/sag-admin.css',
            array(),
            SAG_VERSION
        );

        wp_enqueue_script(
            'sag-admin-js',
            SAG_PLUGIN_URL . 'admin/js/sag-admin.js',
            array('jquery'),
            SAG_VERSION,
            true
        );

        wp_localize_script('sag-admin-js', 'sagData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('sag_nonce'),
            'pluginUrl' => SAG_PLUGIN_URL,
            'seoPlugin' => SAG_SEO_Integration::detect(),
            'hasElementor' => class_exists('Elementor\Plugin'),
            'strings' => array(
                'generating' => __('Generating article...', 'seo-article-generator'),
                'generateArticle' => __('Generate Article', 'seo-article-generator'),
                'success' => __('Article created successfully!', 'seo-article-generator'),
                'error' => __('Error generating article', 'seo-article-generator'),
                'confirmGenerate' => __('Generate article with these settings?', 'seo-article-generator'),
                'noKeyword' => __('Please enter a focus keyword', 'seo-article-generator'),
                'saving' => __('Saving...', 'seo-article-generator'),
                'saved' => __('Saved!', 'seo-article-generator'),
                'promptAdded' => __('Prompt added!', 'seo-article-generator'),
                'chooseFeaturedImage' => __('Choose Featured Image', 'seo-article-generator'),
                'useFeaturedImage' => __('Use as featured image', 'seo-article-generator'),
                'connectionError' => __('Connection error', 'seo-article-generator'),
                'done' => __('Done!', 'seo-article-generator'),
                'progressResearch' => __('Researching keywords...', 'seo-article-generator'),
                'progressLinks' => __('Analyzing internal links...', 'seo-article-generator'),
                'progressWriting' => __('Writing article...', 'seo-article-generator'),
                'progressSeo' => __('Generating SEO metadata...', 'seo-article-generator'),
                'progressImages' => __('Creating images...', 'seo-article-generator'),
                'progressOptimize' => __('Optimizing images to WebP...', 'seo-article-generator'),
                'progressSaving' => __('Saving post...', 'seo-article-generator'),
            ),
        ));

        // Article form page
        if (strpos($hook, 'sag-create') !== false) {
            wp_enqueue_media(); // For image upload
            wp_enqueue_script(
                'sag-article-form-js',
                SAG_PLUGIN_URL . 'admin/js/sag-article-form.js',
                array('jquery', 'sag-admin-js'),
                SAG_VERSION,
                true
            );
        }

        // Scheduler page
        if (strpos($hook, 'sag-scheduler') !== false) {
            wp_enqueue_script(
                'sag-scheduler-js',
                SAG_PLUGIN_URL . 'admin/js/sag-scheduler.js',
                array('jquery', 'sag-admin-js'),
                SAG_VERSION,
                true
            );
        }
    }

    /**
     * Register settings
     */
    public function register_settings()
    {
        register_setting('sag_settings', 'sag_gemini_api_key', 'sanitize_text_field');
        register_setting('sag_settings', 'sag_seo_plugin', 'sanitize_text_field');
        register_setting('sag_settings', 'sag_post_format', 'sanitize_text_field');
        register_setting('sag_settings', 'sag_default_status', 'sanitize_text_field');
    }

    /**
     * Render Dashboard page
     */
    public function render_dashboard()
    {
        include SAG_PLUGIN_DIR . 'admin/partials/sag-dashboard.php';
    }

    /**
     * Render Create Article page
     */
    public function render_create_article()
    {
        include SAG_PLUGIN_DIR . 'admin/partials/sag-create-article.php';
    }

    /**
     * Render Scheduler page
     */
    public function render_scheduler()
    {
        include SAG_PLUGIN_DIR . 'admin/partials/sag-scheduler.php';
    }

    /**
     * Render History page
     */
    public function render_history()
    {
        include SAG_PLUGIN_DIR . 'admin/partials/sag-history.php';
    }

    /**
     * Render Settings page
     */
    public function render_settings()
    {
        include SAG_PLUGIN_DIR . 'admin/partials/sag-settings.php';
    }
}

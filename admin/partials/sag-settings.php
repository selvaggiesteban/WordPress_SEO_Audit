<?php
/**
 * Settings partial
 */
if (!defined('ABSPATH'))
    exit;

$seo_plugin = get_option('sag_seo_plugin', 'auto');
$post_format = get_option('sag_post_format', 'standard');
$has_elementor = class_exists('Elementor\Plugin');
?>
<div class="sag-wrap">
    <div class="sag-header">
        <h1><span class="dashicons dashicons-admin-generic"></span>
            <?php _e('Settings', 'seo-article-generator'); ?>
        </h1>
    </div>

    <!-- General Settings -->
    <form method="post" action="options.php">
        <?php settings_fields('sag_settings'); ?>

        <div class="sag-card">
            <div class="sag-card-header">
                <h2><span class="dashicons dashicons-admin-settings"></span>
                    <?php _e('API Configuration', 'seo-article-generator'); ?>
                </h2>
            </div>
            <div class="sag-form-group">
                <label for="sag_gemini_api_key">
                    <?php _e('Gemini API Key', 'seo-article-generator'); ?>
                </label>
                <input type="password" id="sag_gemini_api_key" name="sag_gemini_api_key" 
                       value="<?php echo esc_attr(get_option('sag_gemini_api_key')); ?>" 
                       class="sag-input" style="max-width:500px;" 
                       placeholder="<?php _e('Enter your Google Gemini API Key', 'seo-article-generator'); ?>">
                <p class="description">
                    <?php _e('Get your API key from', 'seo-article-generator'); ?> 
                    <a href="https://aistudio.google.com/app/apikey" target="_blank">Google AI Studio</a>.
                </p>
            </div>
        </div>

        <div class="sag-card">
            <div class="sag-card-header">
                <h2><span class="dashicons dashicons-admin-settings"></span>
                    <?php _e('Default Settings', 'seo-article-generator'); ?>
                </h2>
            </div>
            <div class="sag-form-row">
                <div class="sag-form-group">
                    <label for="sag_seo_plugin">
                        <?php _e('SEO Plugin', 'seo-article-generator'); ?>
                    </label>
                    <select id="sag_seo_plugin" name="sag_seo_plugin" class="sag-select">
                        <option value="auto" <?php selected($seo_plugin, 'auto'); ?>>
                            <?php _e('Auto-detect', 'seo-article-generator'); ?>
                        </option>
                        <option value="yoast" <?php selected($seo_plugin, 'yoast'); ?>>Yoast SEO</option>
                        <option value="rankmath" <?php selected($seo_plugin, 'rankmath'); ?>>Rank Math</option>
                        <option value="none" <?php selected($seo_plugin, 'none'); ?>>
                            <?php _e('None', 'seo-article-generator'); ?>
                        </option>
                    </select>
                </div>
                <div class="sag-form-group">
                    <label for="sag_post_format">
                        <?php _e('Default Post Format', 'seo-article-generator'); ?>
                    </label>
                    <select id="sag_post_format" name="sag_post_format" class="sag-select">
                        <option value="standard" <?php selected($post_format, 'standard'); ?>>
                            <?php _e('Standard WordPress', 'seo-article-generator'); ?>
                        </option>
                        <?php if ($has_elementor): ?>
                            <option value="elementor" <?php selected($post_format, 'elementor'); ?>>Elementor</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            <div class="sag-form-group">
                <label for="sag_default_status">
                    <?php _e('Default Post Status', 'seo-article-generator'); ?>
                </label>
                <select id="sag_default_status" name="sag_default_status" class="sag-select" style="max-width:300px;">
                    <option value="draft" <?php selected(get_option('sag_default_status'), 'draft'); ?>>
                        <?php _e('Draft', 'seo-article-generator'); ?>
                    </option>
                    <option value="publish" <?php selected(get_option('sag_default_status'), 'publish'); ?>>
                        <?php _e('Publish', 'seo-article-generator'); ?>
                    </option>
                </select>
            </div>
            <?php submit_button(__('Save Settings', 'seo-article-generator'), 'sag-btn sag-btn-primary'); ?>
        </div>
    </form>
</div>
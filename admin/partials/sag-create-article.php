<?php
/**
 * Create Article form partial
 */
if (!defined('ABSPATH'))
    exit;

$can_generate = true; // Always allow without license
$categories = get_categories(array('hide_empty' => false));
$users = get_users(array('role__in' => array('administrator', 'editor', 'author')));
$seo_plugin = SAG_SEO_Integration::detect();
$has_elementor = defined('ELEMENTOR_VERSION');

// Predefined prompts
$prompts = array(
    'general' => array(
        'icon' => '📝',
        'label' => __('General Articles', 'seo-article-generator'),
        'prompts' => array(
            __('Write a comprehensive article about [keyword] covering all essential aspects a reader needs to know.', 'seo-article-generator'),
            __('Create an in-depth article about [keyword] with practical examples and actionable tips.', 'seo-article-generator'),
            __('Write an expert-level article about [keyword] that would rank on the first page of Google.', 'seo-article-generator'),
        ),
    ),
    'comparison' => array(
        'icon' => '📊',
        'label' => __('Comparisons', 'seo-article-generator'),
        'prompts' => array(
            __('Compare the best options for [keyword], analyzing pros, cons, and which is best for different needs.', 'seo-article-generator'),
            __('Write a detailed comparison article about [keyword] vs alternatives, with a clear recommendation.', 'seo-article-generator'),
        ),
    ),
    'guide' => array(
        'icon' => '📋',
        'label' => __('Guides', 'seo-article-generator'),
        'prompts' => array(
            __('Create a complete step-by-step guide on [keyword] for beginners, with clear and practical instructions.', 'seo-article-generator'),
            __('Write the ultimate guide on [keyword] covering everything from basics to advanced techniques.', 'seo-article-generator'),
        ),
    ),
    'faq' => array(
        'icon' => '❓',
        'label' => __('FAQ', 'seo-article-generator'),
        'prompts' => array(
            __('Write a comprehensive FAQ article about [keyword] answering the most common user questions.', 'seo-article-generator'),
        ),
    ),
    'local' => array(
        'icon' => '🔍',
        'label' => __('Local SEO', 'seo-article-generator'),
        'prompts' => array(
            __('Create an article focused on local SEO for [keyword] in [city], including local tips and recommendations.', 'seo-article-generator'),
        ),
    ),
    'b2b' => array(
        'icon' => '🏢',
        'label' => __('B2B', 'seo-article-generator'),
        'prompts' => array(
            __('Write a professional B2B article about [keyword] targeting business decision-makers.', 'seo-article-generator'),
        ),
    ),
    'news' => array(
        'icon' => '📰',
        'label' => __('News & Trends', 'seo-article-generator'),
        'prompts' => array(
            __('Write a trend analysis article about [keyword] with the latest news and future predictions.', 'seo-article-generator'),
        ),
    ),
);
?>
<div class="sag-wrap">
    <div class="sag-header">
        <h1><span class="dashicons dashicons-plus-alt2"></span>
            <?php _e('Create Article', 'seo-article-generator'); ?>
        </h1>
    </div>

    <?php if (!$can_generate): ?>
        <div class="sag-alert sag-alert-warning">
            <span class="dashicons dashicons-warning"></span>
            <div>
                <strong>
                    <?php _e('Cannot generate articles', 'seo-article-generator'); ?>
                </strong>
                <?php _e('You have reached your limit or your license is not active. Please check your plan.', 'seo-article-generator'); ?>
                <a href="https://autopilotia.es" target="_blank">
                    <?php _e('Upgrade Plan', 'seo-article-generator'); ?>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <form id="sag-article-form" method="post" enctype="multipart/form-data">
        <div class="sag-two-col">
            <!-- Main Column -->
            <div>
                <!-- Article Config -->
                <div class="sag-card">
                    <div class="sag-card-header">
                        <h2><span class="dashicons dashicons-admin-settings"></span>
                            <?php _e('Article Configuration', 'seo-article-generator'); ?>
                        </h2>
                    </div>
                    <div class="sag-form-row">
                        <div class="sag-form-group">
                            <label for="sag-language">
                                <?php _e('Language', 'seo-article-generator'); ?>
                            </label>
                            <select id="sag-language" name="language" class="sag-select">
                                <option value="es">🇪🇸 Español</option>
                                <option value="en">🇬🇧 English</option>
                                <option value="fr">🇫🇷 Français</option>
                                <option value="de">🇩🇪 Deutsch</option>
                                <option value="it">🇮🇹 Italiano</option>
                                <option value="pt">🇵🇹 Português</option>
                            </select>
                        </div>
                        <div class="sag-form-group">
                            <label for="sag-article-type">
                                <?php _e('Article Type', 'seo-article-generator'); ?>
                            </label>
                            <select id="sag-article-type" name="article_type" class="sag-select">
                                <option value="informative">
                                    <?php _e('Informative', 'seo-article-generator'); ?>
                                </option>
                                <option value="guide">
                                    <?php _e('Step-by-Step Guide', 'seo-article-generator'); ?>
                                </option>
                                <option value="listicle">
                                    <?php _e('List / Listicle', 'seo-article-generator'); ?>
                                </option>
                                <option value="comparison">
                                    <?php _e('Comparison', 'seo-article-generator'); ?>
                                </option>
                                <option value="review">
                                    <?php _e('Review', 'seo-article-generator'); ?>
                                </option>
                                <option value="tutorial">
                                    <?php _e('Tutorial', 'seo-article-generator'); ?>
                                </option>
                                <option value="case_study">
                                    <?php _e('Case Study', 'seo-article-generator'); ?>
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="sag-form-row">
                        <div class="sag-form-group">
                            <label for="sag-tone">
                                <?php _e('Tone', 'seo-article-generator'); ?>
                            </label>
                            <select id="sag-tone" name="tone" class="sag-select">
                                <option value="professional">
                                    <?php _e('Professional', 'seo-article-generator'); ?>
                                </option>
                                <option value="casual">
                                    <?php _e('Casual', 'seo-article-generator'); ?>
                                </option>
                                <option value="technical">
                                    <?php _e('Technical', 'seo-article-generator'); ?>
                                </option>
                                <option value="friendly">
                                    <?php _e('Friendly', 'seo-article-generator'); ?>
                                </option>
                                <option value="authoritative">
                                    <?php _e('Authoritative', 'seo-article-generator'); ?>
                                </option>
                            </select>
                        </div>
                        <div class="sag-form-group">
                            <label for="sag-audience">
                                <?php _e('Target Audience', 'seo-article-generator'); ?>
                            </label>
                            <select id="sag-audience" name="audience" class="sag-select">
                                <option value="general">
                                    <?php _e('General', 'seo-article-generator'); ?>
                                </option>
                                <option value="technical">
                                    <?php _e('Technical', 'seo-article-generator'); ?>
                                </option>
                                <option value="business">
                                    <?php _e('Business', 'seo-article-generator'); ?>
                                </option>
                                <option value="beginners">
                                    <?php _e('Beginners', 'seo-article-generator'); ?>
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="sag-form-row">
                        <div class="sag-form-group">
                            <label for="sag-target-words">
                                <?php _e('Target Length', 'seo-article-generator'); ?>
                            </label>
                            <select id="sag-target-words" name="target_words" class="sag-select">
                                <option value="800">~800
                                    <?php _e('words', 'seo-article-generator'); ?>
                                </option>
                                <option value="1000">~1000
                                    <?php _e('words', 'seo-article-generator'); ?>
                                </option>
                                <option value="1200">~1200
                                    <?php _e('words', 'seo-article-generator'); ?>
                                </option>
                                <option value="1500" selected>~1500
                                    <?php _e('words', 'seo-article-generator'); ?>
                                </option>
                            </select>
                        </div>
                        <div class="sag-form-group">
                            <label for="sag-post-status">
                                <?php _e('Post Status', 'seo-article-generator'); ?>
                            </label>
                            <select id="sag-post-status" name="post_status" class="sag-select">
                                <option value="draft">
                                    <?php _e('Draft (review before publishing)', 'seo-article-generator'); ?>
                                </option>
                                <option value="publish">
                                    <?php _e('Publish directly', 'seo-article-generator'); ?>
                                </option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Keywords -->
                <div class="sag-card">
                    <div class="sag-card-header">
                        <h2><span class="dashicons dashicons-tag"></span>
                            <?php _e('Keywords', 'seo-article-generator'); ?>
                        </h2>
                    </div>
                    <div class="sag-form-group">
                        <label for="sag-focus-keyword">
                            <?php _e('Focus Keyword', 'seo-article-generator'); ?> *
                        </label>
                        <input type="text" id="sag-focus-keyword" name="focus_keyword" class="sag-input"
                            placeholder="<?php _e('e.g., mejores herramientas SEO', 'seo-article-generator'); ?>"
                            required>
                        <span class="description">
                            <?php _e('The main keyword your article should rank for', 'seo-article-generator'); ?>
                        </span>
                    </div>
                    <div class="sag-form-group">
                        <label for="sag-secondary-keywords">
                            <?php _e('Secondary Keywords', 'seo-article-generator'); ?>
                        </label>
                        <input type="text" id="sag-secondary-keywords" name="secondary_keywords" class="sag-input"
                            placeholder="<?php _e('keyword1, keyword2, keyword3 (comma separated)', 'seo-article-generator'); ?>">
                        <span class="description">
                            <?php _e('Up to 5 secondary keywords, separated by commas', 'seo-article-generator'); ?>
                        </span>
                    </div>
                </div>

                <!-- Custom Prompt -->
                <div class="sag-card">
                    <div class="sag-card-header">
                        <h2><span class="dashicons dashicons-text-page"></span>
                            <?php _e('Custom Prompt', 'seo-article-generator'); ?>
                        </h2>
                    </div>
                    <div class="sag-form-group">
                        <label for="sag-custom-prompt">
                            <?php _e('Additional instructions', 'seo-article-generator'); ?>
                        </label>
                        <textarea id="sag-custom-prompt" name="custom_prompt" class="sag-textarea" rows="5"
                            placeholder="<?php _e('Add specific instructions for the AI, or click a predefined prompt from the sidebar →', 'seo-article-generator'); ?>"></textarea>
                        <span class="description">
                            <?php _e('Optional. Add specific instructions about content, structure, or style.', 'seo-article-generator'); ?>
                        </span>
                    </div>
                </div>

                <!-- Internal & External Links -->
                <div class="sag-card">
                    <div class="sag-card-header">
                        <h2><span class="dashicons dashicons-admin-links"></span>
                            <?php _e('Links', 'seo-article-generator'); ?>
                        </h2>
                    </div>
                    <div class="sag-form-row">
                        <div class="sag-form-group">
                            <label for="sag-internal-links">
                                <?php _e('Internal Links', 'seo-article-generator'); ?>
                            </label>
                            <select id="sag-internal-links" name="internal_links" class="sag-select">
                                <option value="0"><?php _e('None', 'seo-article-generator'); ?></option>
                                <option value="2" selected>2</option>
                                <option value="3">3</option>
                                <option value="5">5</option>
                                <option value="7">7</option>
                                <option value="10">10</option>
                            </select>
                            <span class="description">
                                <?php _e('Links to existing posts on your site. AI will analyze your content to find relevant matches.', 'seo-article-generator'); ?>
                            </span>
                        </div>
                        <div class="sag-form-group">
                            <label for="sag-external-links">
                                <?php _e('External Links', 'seo-article-generator'); ?>
                            </label>
                            <select id="sag-external-links" name="external_links" class="sag-select">
                                <option value="0"><?php _e('None', 'seo-article-generator'); ?></option>
                                <option value="1" selected>1</option>
                                <option value="2">2</option>
                                <option value="3">3</option>
                                <option value="5">5</option>
                            </select>
                            <span class="description">
                                <?php _e('Links to authoritative external sources for credibility.', 'seo-article-generator'); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Images -->
                <div class="sag-card">
                    <div class="sag-card-header">
                        <h2><span class="dashicons dashicons-format-image"></span>
                            <?php _e('Images', 'seo-article-generator'); ?>
                        </h2>
                    </div>
                    <div class="sag-form-group">
                        <div class="sag-toggle">
                            <input type="checkbox" id="sag-generate-images" name="generate_images" checked>
                            <label for="sag-generate-images" class="sag-toggle-slider"></label>
                            <span>
                                <?php _e('Generate images with AI', 'seo-article-generator'); ?>
                            </span>
                        </div>
                    </div>
                    <div id="sag-ai-images-options">
                        <div class="sag-form-row">
                            <div class="sag-form-group">
                                <label for="sag-num-images">
                                    <?php _e('Number of content images', 'seo-article-generator'); ?>
                                </label>
                                <select id="sag-num-images" name="num_images" class="sag-select">
                                    <option value="1">1</option>
                                    <option value="2" selected>2</option>
                                    <option value="3">3</option>
                                </select>
                            </div>
                            <div class="sag-form-group">
                                <div class="sag-toggle" style="margin-top:28px;">
                                    <input type="checkbox" id="sag-generate-featured" name="generate_featured" checked>
                                    <label for="sag-generate-featured" class="sag-toggle-slider"></label>
                                    <span>
                                        <?php _e('Generate featured image with AI', 'seo-article-generator'); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="sag-upload-images-area" style="display:none;">
                        <div class="sag-form-group">
                            <label>
                                <?php _e('Upload your own images', 'seo-article-generator'); ?>
                            </label>
                            <div class="sag-upload-zone" id="sag-upload-dropzone">
                                <span class="dashicons dashicons-cloud-upload"></span>
                                <p>
                                    <?php _e('Drag & drop images here or click to select', 'seo-article-generator'); ?>
                                </p>
                                <p><small>
                                        <?php _e('JPG, PNG, or WebP. They will be converted to optimized WebP automatically.', 'seo-article-generator'); ?>
                                    </small></p>
                                <input type="file" id="sag-file-upload" multiple accept="image/*" style="display:none">
                            </div>
                            <div id="sag-uploaded-preview" class="sag-uploaded-preview"></div>
                        </div>
                    </div>
                    <!-- Featured Image Manual Upload -->
                    <div class="sag-form-group" id="sag-featured-image-manual" style="margin-top:12px;">
                        <label>
                            <?php _e('Featured Image (manual upload)', 'seo-article-generator'); ?>
                        </label>
                        <div class="sag-featured-upload-wrap">
                            <button type="button" id="sag-upload-featured-btn"
                                class="sag-btn sag-btn-outline sag-btn-sm">
                                <span class="dashicons dashicons-format-image"></span>
                                <?php _e('Choose from Media Library', 'seo-article-generator'); ?>
                            </button>
                            <div id="sag-featured-preview" class="sag-featured-preview" style="display:none;">
                                <img id="sag-featured-preview-img" src="" alt="">
                                <button type="button" id="sag-remove-featured" class="sag-remove-featured">×</button>
                            </div>
                            <input type="hidden" id="sag-featured-image-id" name="featured_image_id" value="">
                        </div>
                        <span class="description">
                            <?php _e('Optional. Upload a custom featured image instead of AI-generated. Will be converted to WebP.', 'seo-article-generator'); ?>
                        </span>
                    </div>
                </div>

                <!-- Publishing Options -->
                <div class="sag-card">
                    <div class="sag-card-header">
                        <h2><span class="dashicons dashicons-admin-post"></span>
                            <?php _e('Publishing Options', 'seo-article-generator'); ?>
                        </h2>
                    </div>
                    <!-- Scheduled Publishing -->
                    <div class="sag-form-group">
                        <div class="sag-toggle">
                            <input type="checkbox" id="sag-schedule-toggle" name="schedule_enabled">
                            <label for="sag-schedule-toggle" class="sag-toggle-slider"></label>
                            <span>
                                <?php _e('Schedule publication', 'seo-article-generator'); ?>
                            </span>
                        </div>
                    </div>
                    <div id="sag-schedule-options" style="display:none;">
                        <div class="sag-form-row">
                            <div class="sag-form-group">
                                <label for="sag-schedule-date">
                                    <?php _e('Date', 'seo-article-generator'); ?>
                                </label>
                                <input type="date" id="sag-schedule-date" name="schedule_date" class="sag-input"
                                    min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="sag-form-group">
                                <label for="sag-schedule-time">
                                    <?php _e('Time', 'seo-article-generator'); ?>
                                </label>
                                <input type="time" id="sag-schedule-time" name="schedule_time" class="sag-input"
                                    value="09:00">
                            </div>
                        </div>
                    </div>

                    <div class="sag-form-row">
                        <div class="sag-form-group">
                            <label for="sag-category">
                                <?php _e('Category', 'seo-article-generator'); ?>
                            </label>
                            <select id="sag-category" name="post_category" class="sag-select">
                                <option value="0">
                                    <?php _e('-- Select --', 'seo-article-generator'); ?>
                                </option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat->term_id; ?>">
                                        <?php echo esc_html($cat->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="sag-form-group">
                            <label for="sag-author">
                                <?php _e('Author', 'seo-article-generator'); ?>
                            </label>
                            <select id="sag-author" name="post_author" class="sag-select">
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user->ID; ?>" <?php selected($user->ID, get_current_user_id()); ?>>
                                        <?php echo esc_html($user->display_name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="sag-form-row">
                        <div class="sag-form-group">
                            <label for="sag-seo-plugin">
                                <?php _e('SEO Plugin', 'seo-article-generator'); ?>
                            </label>
                            <select id="sag-seo-plugin" name="seo_plugin" class="sag-select">
                                <option value="auto">
                                    <?php _e('Auto-detect', 'seo-article-generator'); ?> (
                                    <?php echo esc_html($seo_plugin); ?>)
                                </option>
                                <option value="yoast">Yoast SEO</option>
                                <option value="rankmath">Rank Math</option>
                                <option value="none">
                                    <?php _e('None', 'seo-article-generator'); ?>
                                </option>
                            </select>
                        </div>
                        <div class="sag-form-group">
                            <label for="sag-post-format">
                                <?php _e('Post Format', 'seo-article-generator'); ?>
                            </label>
                            <select id="sag-post-format" name="post_format" class="sag-select">
                                <option value="standard">
                                    <?php _e('Standard WordPress', 'seo-article-generator'); ?>
                                </option>
                                <?php if ($has_elementor): ?>
                                    <option value="elementor">Elementor</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Generate Button -->
                <div style="margin-top:16px;">
                    <button type="submit" id="sag-generate-btn" class="sag-btn sag-btn-primary sag-btn-lg" <?php echo !$can_generate ? 'disabled' : ''; ?>>
                        <span class="dashicons dashicons-superhero"></span>
                        <?php _e('Generate Article', 'seo-article-generator'); ?>
                    </button>
                </div>

                <!-- Progress -->
                <div class="sag-progress" id="sag-progress">
                    <div class="sag-progress-bar-wrap">
                        <div class="sag-progress-bar" id="sag-progress-bar" style="width:0%"></div>
                    </div>
                    <div class="sag-progress-text" id="sag-progress-text">
                        <?php _e('Starting...', 'seo-article-generator'); ?>
                    </div>
                </div>

                <!-- Result -->
                <div class="sag-result" id="sag-result">
                    <div class="sag-alert sag-alert-success" id="sag-result-message"></div>
                    <div class="sag-result-content">
                        <a href="#" id="sag-result-edit" class="sag-btn sag-btn-primary" target="_blank">
                            <span class="dashicons dashicons-edit"></span>
                            <?php _e('Edit Post', 'seo-article-generator'); ?>
                        </a>
                        <a href="#" id="sag-result-view" class="sag-btn sag-btn-outline" target="_blank">
                            <span class="dashicons dashicons-visibility"></span>
                            <?php _e('View Post', 'seo-article-generator'); ?>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Sidebar: Predefined Prompts -->
            <div class="sag-prompts-sidebar">
                <h3>
                    <?php _e('💡 Predefined Prompts', 'seo-article-generator'); ?>
                </h3>
                <p style="font-size:12px; color: var(--sag-gray-500); margin-bottom:16px;">
                    <?php _e('Click any prompt to add it to the custom prompt field', 'seo-article-generator'); ?>
                </p>
                <?php foreach ($prompts as $key => $category): ?>
                    <div class="sag-prompt-category">
                        <h4>
                            <?php echo $category['icon']; ?>
                            <?php echo esc_html($category['label']); ?>
                        </h4>
                        <?php foreach ($category['prompts'] as $prompt): ?>
                            <button type="button" class="sag-prompt-btn" data-prompt="<?php echo esc_attr($prompt); ?>">
                                <?php echo esc_html($prompt); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </form>
</div>
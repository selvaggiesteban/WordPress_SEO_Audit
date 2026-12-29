<?php
/**
 * Scheduler (Autopilot) partial
 */
if (!defined('ABSPATH'))
    exit;

$enabled = get_option('sag_autopilot_enabled', false);
$schedule = get_option('sag_autopilot_schedule', array());
$defaults = get_option('sag_autopilot_defaults', array());
$categories = get_categories(array('hide_empty' => false));
$days = array(
    'monday' => __('Monday', 'seo-article-generator'),
    'tuesday' => __('Tuesday', 'seo-article-generator'),
    'wednesday' => __('Wednesday', 'seo-article-generator'),
    'thursday' => __('Thursday', 'seo-article-generator'),
    'friday' => __('Friday', 'seo-article-generator'),
    'saturday' => __('Saturday', 'seo-article-generator'),
    'sunday' => __('Sunday', 'seo-article-generator'),
);
$scheduler = new SAG_Scheduler();
$log = $scheduler->get_log(10);
?>
<div class="sag-wrap">
    <div class="sag-header">
        <h1><span class="dashicons dashicons-calendar-alt"></span>
            <?php _e('Autopilot', 'seo-article-generator'); ?>
        </h1>
    </div>

    <div class="sag-card">
        <div class="sag-card-header">
            <h2>
                <?php _e('Schedule Configuration', 'seo-article-generator'); ?>
            </h2>
            <div class="sag-toggle">
                <input type="checkbox" id="sag-autopilot-enabled" <?php checked($enabled); ?>>
                <label for="sag-autopilot-enabled" class="sag-toggle-slider"></label>
                <span>
                    <?php _e('Enable Autopilot', 'seo-article-generator'); ?>
                </span>
            </div>
        </div>

        <table class="sag-schedule-table" id="sag-schedule-table">
            <thead>
                <tr>
                    <th style="width:130px;">
                        <?php _e('Day', 'seo-article-generator'); ?>
                    </th>
                    <th style="width:80px;">
                        <?php _e('Active', 'seo-article-generator'); ?>
                    </th>
                    <th style="width:100px;">
                        <?php _e('Hour', 'seo-article-generator'); ?>
                    </th>
                    <th>
                        <?php _e('Keyword', 'seo-article-generator'); ?>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($days as $day_key => $day_label):
                    $day_slots = $schedule[$day_key] ?? array();
                    $first_slot = $day_slots[0] ?? array();
                    $is_active = !empty($day_slots);
                    $slot_hour = $first_slot['hour'] ?? 9;
                    $slot_keyword = $first_slot['keyword'] ?? '';
                    ?>
                    <tr data-day="<?php echo esc_attr($day_key); ?>">
                        <td><strong>
                                <?php echo esc_html($day_label); ?>
                            </strong></td>
                        <td>
                            <input type="checkbox" class="sag-day-active" <?php checked($is_active); ?>>
                        </td>
                        <td>
                            <select class="sag-hour-select">
                                <?php for ($h = 0; $h <= 23; $h++): ?>
                                    <option value="<?php echo $h; ?>" <?php selected($slot_hour, $h); ?>>
                                        <?php echo sprintf('%02d:00', $h); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </td>
                        <td>
                            <input type="text" class="sag-input sag-day-keyword"
                                value="<?php echo esc_attr($slot_keyword); ?>"
                                placeholder="<?php _e('Focus keyword (or leave empty for rotation)', 'seo-article-generator'); ?>">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Autopilot Defaults -->
    <div class="sag-card">
        <div class="sag-card-header">
            <h2>
                <?php _e('Autopilot Defaults', 'seo-article-generator'); ?>
            </h2>
        </div>

        <!-- Language & Article Type -->
        <div class="sag-form-row">
            <div class="sag-form-group">
                <label>
                    <?php _e('Language', 'seo-article-generator'); ?>
                </label>
                <select id="sag-ap-language" class="sag-select">
                    <option value="es" <?php selected($defaults['language'] ?? 'es', 'es'); ?>>🇪🇸 Español</option>
                    <option value="en" <?php selected($defaults['language'] ?? '', 'en'); ?>>🇬🇧 English</option>
                </select>
            </div>
            <div class="sag-form-group">
                <label>
                    <?php _e('Article Type', 'seo-article-generator'); ?>
                </label>
                <select id="sag-ap-type" class="sag-select">
                    <option value="informative" <?php selected($defaults['article_type'] ?? 'informative', 'informative'); ?>>
                        <?php _e('Informative', 'seo-article-generator'); ?>
                    </option>
                    <option value="guide" <?php selected($defaults['article_type'] ?? '', 'guide'); ?>>
                        <?php _e('Guide', 'seo-article-generator'); ?>
                    </option>
                    <option value="listicle" <?php selected($defaults['article_type'] ?? '', 'listicle'); ?>>
                        <?php _e('Listicle', 'seo-article-generator'); ?>
                    </option>
                    <option value="comparison" <?php selected($defaults['article_type'] ?? '', 'comparison'); ?>>
                        <?php _e('Comparison', 'seo-article-generator'); ?>
                    </option>
                    <option value="tutorial" <?php selected($defaults['article_type'] ?? '', 'tutorial'); ?>>
                        <?php _e('Tutorial', 'seo-article-generator'); ?>
                    </option>
                </select>
            </div>
        </div>

        <!-- Tone & Audience -->
        <div class="sag-form-row">
            <div class="sag-form-group">
                <label>
                    <?php _e('Tone', 'seo-article-generator'); ?>
                </label>
                <select id="sag-ap-tone" class="sag-select">
                    <option value="professional" <?php selected($defaults['tone'] ?? 'professional', 'professional'); ?>>
                        <?php _e('Professional', 'seo-article-generator'); ?>
                    </option>
                    <option value="casual" <?php selected($defaults['tone'] ?? '', 'casual'); ?>>
                        <?php _e('Casual', 'seo-article-generator'); ?>
                    </option>
                    <option value="technical" <?php selected($defaults['tone'] ?? '', 'technical'); ?>>
                        <?php _e('Technical', 'seo-article-generator'); ?>
                    </option>
                    <option value="friendly" <?php selected($defaults['tone'] ?? '', 'friendly'); ?>>
                        <?php _e('Friendly', 'seo-article-generator'); ?>
                    </option>
                    <option value="authoritative" <?php selected($defaults['tone'] ?? '', 'authoritative'); ?>>
                        <?php _e('Authoritative', 'seo-article-generator'); ?>
                    </option>
                </select>
            </div>
            <div class="sag-form-group">
                <label>
                    <?php _e('Target Audience', 'seo-article-generator'); ?>
                </label>
                <select id="sag-ap-audience" class="sag-select">
                    <option value="general" <?php selected($defaults['audience'] ?? 'general', 'general'); ?>>
                        <?php _e('General', 'seo-article-generator'); ?>
                    </option>
                    <option value="technical" <?php selected($defaults['audience'] ?? '', 'technical'); ?>>
                        <?php _e('Technical', 'seo-article-generator'); ?>
                    </option>
                    <option value="business" <?php selected($defaults['audience'] ?? '', 'business'); ?>>
                        <?php _e('Business', 'seo-article-generator'); ?>
                    </option>
                    <option value="beginners" <?php selected($defaults['audience'] ?? '', 'beginners'); ?>>
                        <?php _e('Beginners', 'seo-article-generator'); ?>
                    </option>
                </select>
            </div>
        </div>

        <!-- Post Status & Category -->
        <div class="sag-form-row">
            <div class="sag-form-group">
                <label>
                    <?php _e('Post Status', 'seo-article-generator'); ?>
                </label>
                <select id="sag-ap-status" class="sag-select">
                    <option value="draft" <?php selected($defaults['post_status'] ?? 'draft', 'draft'); ?>>
                        <?php _e('Draft', 'seo-article-generator'); ?>
                    </option>
                    <option value="publish" <?php selected($defaults['post_status'] ?? '', 'publish'); ?>>
                        <?php _e('Publish', 'seo-article-generator'); ?>
                    </option>
                </select>
            </div>
            <div class="sag-form-group">
                <label>
                    <?php _e('Category', 'seo-article-generator'); ?>
                </label>
                <select id="sag-ap-category" class="sag-select">
                    <option value="0">
                        <?php _e('-- Default --', 'seo-article-generator'); ?>
                    </option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat->term_id; ?>" <?php selected($defaults['post_category'] ?? 0, $cat->term_id); ?>>
                            <?php echo esc_html($cat->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Content Focus -->
        <div class="sag-form-group">
            <label>
                <?php _e('Content Focus', 'seo-article-generator'); ?>
            </label>
            <textarea id="sag-ap-content-focus" class="sag-textarea" rows="3"
                placeholder="<?php _e('E.g.: Focus on practical tips, include real-world examples, target local audience in Spain', 'seo-article-generator'); ?>"><?php echo esc_textarea($defaults['content_focus'] ?? ''); ?></textarea>
            <span class="description">
                <?php _e('Optional. Add specific content direction instructions that will be appended to every autopilot generation.', 'seo-article-generator'); ?>
            </span>
        </div>

        <!-- Image Settings -->
        <div class="sag-form-row">
            <div class="sag-form-group">
                <label>
                    <input type="checkbox" id="sag-ap-gen-images" <?php checked($defaults['generate_images'] ?? true); ?>>
                    <?php _e('Generate images with AI', 'seo-article-generator'); ?>
                </label>
            </div>
            <div class="sag-form-group">
                <label>
                    <?php _e('Number of content images', 'seo-article-generator'); ?>
                </label>
                <select id="sag-ap-num-images" class="sag-select">
                    <option value="0" <?php selected($defaults['num_images'] ?? 2, 0); ?>>0</option>
                    <option value="1" <?php selected($defaults['num_images'] ?? 2, 1); ?>>1</option>
                    <option value="2" <?php selected($defaults['num_images'] ?? 2, 2); ?>>2</option>
                </select>
            </div>
            <div class="sag-form-group">
                <label>
                    <input type="checkbox" id="sag-ap-gen-featured" <?php checked($defaults['generate_featured'] ?? true); ?>>
                    <?php _e('Generate featured image with AI', 'seo-article-generator'); ?>
                </label>
            </div>
        </div>

        <!-- Link Settings -->
        <div class="sag-form-row">
            <div class="sag-form-group">
                <label>
                    <?php _e('Internal Links', 'seo-article-generator'); ?>
                </label>
                <select id="sag-ap-internal-links" class="sag-select">
                    <?php for ($i = 0; $i <= 5; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php selected($defaults['internal_links'] ?? 3, $i); ?>>
                            <?php echo $i; ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="sag-form-group">
                <label>
                    <?php _e('External Links', 'seo-article-generator'); ?>
                </label>
                <select id="sag-ap-external-links" class="sag-select">
                    <?php for ($i = 0; $i <= 3; $i++): ?>
                        <option value="<?php echo $i; ?>" <?php selected($defaults['external_links'] ?? 1, $i); ?>>
                            <?php echo $i; ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <!-- Keywords Rotation -->
        <div class="sag-form-group">
            <label>
                <?php _e('Keywords rotation list (one per line)', 'seo-article-generator'); ?>
            </label>
            <textarea id="sag-ap-keywords" class="sag-textarea" rows="4"
                placeholder="<?php _e("keyword 1\nkeyword 2\nkeyword 3", 'seo-article-generator'); ?>"><?php echo esc_textarea(implode("\n", $defaults['keywords'] ?? array())); ?></textarea>
            <span class="description">
                <?php _e('The autopilot will rotate through these keywords. Leave empty to use the keyword from each day.', 'seo-article-generator'); ?>
            </span>
        </div>
        <button type="button" id="sag-save-schedule-btn" class="sag-btn sag-btn-primary">
            <span class="dashicons dashicons-saved"></span>
            <?php _e('Save Schedule', 'seo-article-generator'); ?>
        </button>
    </div>

    <!-- Autopilot Log -->
    <?php if (!empty($log)): ?>
        <div class="sag-card">
            <div class="sag-card-header">
                <h2>
                    <?php _e('Recent Activity', 'seo-article-generator'); ?>
                </h2>
            </div>
            <table class="sag-history-table">
                <thead>
                    <tr>
                        <th>
                            <?php _e('Date', 'seo-article-generator'); ?>
                        </th>
                        <th>
                            <?php _e('Hour', 'seo-article-generator'); ?>
                        </th>
                        <th>
                            <?php _e('Keyword', 'seo-article-generator'); ?>
                        </th>
                        <th>
                            <?php _e('Status', 'seo-article-generator'); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($log as $entry): ?>
                        <tr>
                            <td>
                                <?php echo esc_html($entry['date']); ?>
                            </td>
                            <td>
                                <?php echo sprintf('%02d:00', intval($entry['hour'])); ?>
                            </td>
                            <td>
                                <?php echo esc_html($entry['keyword']); ?>
                            </td>
                            <td>
                                <?php if ($entry['success']): ?>
                                    <span class="sag-badge sag-badge-success">
                                        <?php _e('OK', 'seo-article-generator'); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="sag-badge sag-badge-free">
                                        <?php _e('Failed', 'seo-article-generator'); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
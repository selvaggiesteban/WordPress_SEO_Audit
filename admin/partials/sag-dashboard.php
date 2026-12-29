<?php
/**
 * Dashboard partial
 */
if (!defined('ABSPATH'))
    exit;

$has_elementor = class_exists('Elementor\Plugin');
?>
<div class="sag-wrap">
    <div class="sag-header">
        <h1><span class="dashicons dashicons-edit-page"></span>
            <?php _e('SEO Article Generator', 'seo-article-generator'); ?>
        </h1>
        <span class="sag-badge sag-badge-free">
            <?php _e('FREE VERSION', 'seo-article-generator'); ?>
        </span>
    </div>

    <!-- Quick Actions -->
    <div class="sag-card">
        <div class="sag-card-header">
            <h2><span class="dashicons dashicons-admin-tools"></span>
                <?php _e('Quick Actions', 'seo-article-generator'); ?>
            </h2>
        </div>
        <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:16px;">
            <a href="<?php echo admin_url('admin.php?page=sag-create'); ?>" class="sag-btn sag-btn-primary sag-btn-lg">
                <span class="dashicons dashicons-plus-alt2"></span>
                <?php _e('Create Article', 'seo-article-generator'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=sag-scheduler'); ?>"
                class="sag-btn sag-btn-outline sag-btn-lg">
                <span class="dashicons dashicons-calendar-alt"></span>
                <?php _e('Configure Autopilot', 'seo-article-generator'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=sag-history'); ?>" class="sag-btn sag-btn-outline sag-btn-lg">
                <span class="dashicons dashicons-list-view"></span>
                <?php _e('View History', 'seo-article-generator'); ?>
            </a>
        </div>
    </div>

    <!-- Environment Info -->
    <div class="sag-card">
        <div class="sag-card-header">
            <h2><span class="dashicons dashicons-admin-plugins"></span>
                <?php _e('Detected Plugins', 'seo-article-generator'); ?>
            </h2>
        </div>
        <table class="sag-history-table">
            <tr>
                <td style="width:200px;"><strong>
                        <?php _e('SEO Plugin', 'seo-article-generator'); ?>
                    </strong></td>
                <td>
                    <?php
                    $seo = SAG_SEO_Integration::detect();
                    switch ($seo) {
                        case 'yoast':
                            echo '<span class="sag-badge sag-badge-success">Yoast SEO</span>';
                            break;
                        case 'rankmath':
                            echo '<span class="sag-badge sag-badge-success">Rank Math</span>';
                            break;
                        default:
                            echo '<span class="sag-badge sag-badge-free">' . __('None detected', 'seo-article-generator') . '</span>';
                    }
                    ?>
                </td>
            </tr>
            <tr>
                <td><strong>Elementor</strong></td>
                <td>
                    <?php if ($has_elementor): ?>
                        <span class="sag-badge sag-badge-success">
                            <?php _e('Active', 'seo-article-generator'); ?>
                        </span>
                    <?php else: ?>
                        <span class="sag-badge sag-badge-free">
                            <?php _e('Not installed', 'seo-article-generator'); ?>
                        </span>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>
</div>
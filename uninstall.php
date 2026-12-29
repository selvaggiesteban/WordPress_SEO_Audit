<?php
/**
 * Uninstall handler - Clean up plugin data when uninstalled.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Remove options
delete_option('sag_seo_plugin');
delete_option('sag_post_format');
delete_option('sag_default_status');
delete_option('sag_autopilot_enabled');
delete_option('sag_autopilot_schedule');
delete_option('sag_autopilot_defaults');
delete_option('sag_autopilot_executed_today');
delete_option('sag_autopilot_keyword_index');
delete_option('sag_autopilot_log');

// Clear scheduled cron
wp_clear_scheduled_hook('sag_autopilot_check');

// Note: Post meta (_sag_generated, etc.) is NOT removed to preserve article history

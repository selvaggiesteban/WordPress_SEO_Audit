<?php
/**
 * Scheduler - Handles autopilot article generation by day/hour.
 */

if (!defined('ABSPATH'))
    exit;

class SAG_Scheduler
{

    /**
     * Save autopilot schedule
     */
    public function save_schedule($schedule, $defaults, $enabled)
    {
        update_option('sag_autopilot_enabled', $enabled);
        update_option('sag_autopilot_schedule', $this->sanitize_schedule($schedule));
        update_option('sag_autopilot_defaults', $this->sanitize_defaults($defaults));

        // Reset execution tracking for today
        delete_option('sag_autopilot_executed_today');

        return array(
            'success' => true,
            'message' => $enabled
                ? __('Autopilot schedule saved and activated', 'seo-article-generator')
                : __('Autopilot schedule saved (disabled)', 'seo-article-generator'),
        );
    }

    /**
     * Execute scheduled articles (called by WP-Cron hourly)
     */
    public function execute_scheduled()
    {
        // Check if autopilot is enabled
        if (!get_option('sag_autopilot_enabled', false)) {
            return;
        }

        $schedule = get_option('sag_autopilot_schedule', array());
        if (empty($schedule)) {
            return;
        }

        // Get current day and hour (WordPress timezone)
        $current_day = strtolower(wp_date('l')); // monday, tuesday, etc.
        $current_hour = intval(wp_date('G'));      // 0-23

        // Get today's execution log
        $today = wp_date('Y-m-d');
        $executed = get_option('sag_autopilot_executed_today', array());

        // Reset log if it's a new day
        if (isset($executed['date']) && $executed['date'] !== $today) {
            $executed = array('date' => $today, 'slots' => array());
            update_option('sag_autopilot_executed_today', $executed);
        }

        if (!isset($executed['date'])) {
            $executed = array('date' => $today, 'slots' => array());
        }

        // Check if current day has scheduled slots
        if (!isset($schedule[$current_day]) || !is_array($schedule[$current_day])) {
            return;
        }

        foreach ($schedule[$current_day] as $slot) {
            $slot_hour = intval($slot['hour'] ?? -1);

            // Check if this hour slot should execute
            if ($slot_hour !== $current_hour) {
                continue;
            }

            // Check if already executed this slot today
            $slot_key = $current_day . '_' . $slot_hour;
            if (in_array($slot_key, $executed['slots'] ?? array())) {
                continue;
            }

            // Execute!
            $creator = new SAG_Article_Creator();
            $result = $creator->generate_from_autopilot(array(
                'focus_keyword' => $slot['keyword'] ?? '',
                'secondary_keywords' => $slot['secondary_keywords'] ?? '',
                'custom_prompt' => $slot['custom_prompt'] ?? '',
            ));

            // Mark as executed
            $executed['slots'][] = $slot_key;
            update_option('sag_autopilot_executed_today', $executed);

            // Log result
            $log_entry = array(
                'date' => $today,
                'hour' => $slot_hour,
                'keyword' => $slot['keyword'] ?? '',
                'success' => $result['success'] ?? false,
                'post_id' => $result['post_id'] ?? 0,
                'message' => $result['message'] ?? '',
            );
            $this->add_log_entry($log_entry);
        }
    }

    /**
     * Sanitize schedule data
     */
    private function sanitize_schedule($schedule)
    {
        if (!is_array($schedule)) {
            return array();
        }

        $valid_days = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');
        $sanitized = array();

        foreach ($valid_days as $day) {
            if (isset($schedule[$day]) && is_array($schedule[$day])) {
                $sanitized[$day] = array();
                foreach ($schedule[$day] as $slot) {
                    $hour = intval($slot['hour'] ?? 0);
                    if ($hour >= 0 && $hour <= 23) {
                        $sanitized[$day][] = array(
                            'hour' => $hour,
                            'keyword' => sanitize_text_field($slot['keyword'] ?? ''),
                            'secondary_keywords' => sanitize_text_field($slot['secondary_keywords'] ?? ''),
                            'custom_prompt' => sanitize_textarea_field($slot['custom_prompt'] ?? ''),
                        );
                    }
                }
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize defaults
     */
    private function sanitize_defaults($defaults)
    {
        if (!is_array($defaults)) {
            return array();
        }

        return array(
            'language' => sanitize_text_field($defaults['language'] ?? 'es'),
            'article_type' => sanitize_text_field($defaults['article_type'] ?? 'informative'),
            'tone' => sanitize_text_field($defaults['tone'] ?? 'professional'),
            'audience' => sanitize_text_field($defaults['audience'] ?? 'general'),
            'target_words' => intval($defaults['target_words'] ?? 1500),
            'generate_images' => !empty($defaults['generate_images']),
            'num_images' => min(2, max(0, intval($defaults['num_images'] ?? 2))),
            'generate_featured' => !empty($defaults['generate_featured']),
            'post_status' => sanitize_text_field($defaults['post_status'] ?? 'draft'),
            'post_category' => intval($defaults['post_category'] ?? 0),
            'post_author' => intval($defaults['post_author'] ?? 1),
            'post_format' => sanitize_text_field($defaults['post_format'] ?? 'standard'),
            'seo_plugin' => sanitize_text_field($defaults['seo_plugin'] ?? 'auto'),
            'keywords' => array_map('sanitize_text_field', $defaults['keywords'] ?? array()),
            'content_focus' => sanitize_textarea_field($defaults['content_focus'] ?? ''),
            'internal_links' => min(5, max(0, intval($defaults['internal_links'] ?? 3))),
            'external_links' => min(3, max(0, intval($defaults['external_links'] ?? 1))),
        );
    }

    /**
     * Add an entry to the autopilot log
     */
    private function add_log_entry($entry)
    {
        $log = get_option('sag_autopilot_log', array());
        array_unshift($log, $entry);
        $log = array_slice($log, 0, 100); // Keep last 100 entries
        update_option('sag_autopilot_log', $log);
    }

    /**
     * Get autopilot log
     */
    public function get_log($limit = 20)
    {
        $log = get_option('sag_autopilot_log', array());
        return array_slice($log, 0, $limit);
    }
}

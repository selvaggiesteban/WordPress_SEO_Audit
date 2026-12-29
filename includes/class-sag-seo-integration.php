<?php
/**
 * SEO Integration - Fills Yoast SEO and Rank Math fields.
 */

if (!defined('ABSPATH'))
    exit;

class SAG_SEO_Integration
{

    /**
     * Detect which SEO plugin is active
     */
    public static function detect()
    {
        $manual = get_option('sag_seo_plugin', 'auto');
        if ($manual !== 'auto') {
            return $manual;
        }
        
        if (defined('WPSEO_VERSION')) {
            return 'yoast';
        }
        if (defined('RANK_MATH_VERSION')) {
            return 'rankmath';
        }
        return 'none';
    }

    /**
     * Fill SEO fields for a post
     */
    public function fill_seo_fields($post_id, $seo_data)
    {
        $plugin = self::detect();

        switch ($plugin) {
            case 'yoast':
                $this->fill_yoast($post_id, $seo_data);
                break;
            case 'rankmath':
                $this->fill_rankmath($post_id, $seo_data);
                break;
            default:
                // No SEO plugin — just set basic WP fields
                break;
        }
    }

    /**
     * Fill Yoast SEO meta fields
     */
    private function fill_yoast($post_id, $data)
    {
        $focus_kw = $data['focus_keyword'] ?? '';
        $seo_title = $data['meta_title'] ?? '';
        $meta_desc = $data['meta_description'] ?? '';
        $slug = $data['slug'] ?? '';

        // Core Yoast fields
        update_post_meta($post_id, '_yoast_wpseo_focuskw', $focus_kw);
        update_post_meta($post_id, '_yoast_wpseo_title', $seo_title);
        update_post_meta($post_id, '_yoast_wpseo_metadesc', $meta_desc);

        // Open Graph fields
        update_post_meta($post_id, '_yoast_wpseo_opengraph-title', $seo_title);
        update_post_meta($post_id, '_yoast_wpseo_opengraph-description', $meta_desc);

        // Twitter fields
        update_post_meta($post_id, '_yoast_wpseo_twitter-title', $seo_title);
        update_post_meta($post_id, '_yoast_wpseo_twitter-description', $meta_desc);

        // Readability & SEO score triggers
        update_post_meta($post_id, '_yoast_wpseo_content_score', '');
        update_post_meta($post_id, '_yoast_wpseo_linkdex', '');

        // Canonical
        if (!empty($slug)) {
            // Let WP handle the slug normally
        }
    }

    /**
     * Fill Rank Math meta fields
     */
    private function fill_rankmath($post_id, $data)
    {
        $focus_kw = $data['focus_keyword'] ?? '';
        $seo_title = $data['meta_title'] ?? '';
        $meta_desc = $data['meta_description'] ?? '';
        $secondary_kws = $data['secondary_keywords'] ?? array();

        // Core Rank Math fields
        update_post_meta($post_id, 'rank_math_title', $seo_title);
        update_post_meta($post_id, 'rank_math_description', $meta_desc);
        update_post_meta($post_id, 'rank_math_focus_keyword', $focus_kw);

        // Robots
        update_post_meta($post_id, 'rank_math_robots', array('index', 'follow'));

        // Additional keywords
        if (!empty($secondary_kws)) {
            $all_keywords = $focus_kw;
            foreach ($secondary_kws as $kw) {
                $all_keywords .= ',' . trim($kw);
            }
            update_post_meta($post_id, 'rank_math_focus_keyword', $all_keywords);
        }

        // Open Graph
        update_post_meta($post_id, 'rank_math_og_title', $seo_title);
        update_post_meta($post_id, 'rank_math_og_description', $meta_desc);

        // Twitter
        update_post_meta($post_id, 'rank_math_twitter_title', $seo_title);
        update_post_meta($post_id, 'rank_math_twitter_description', $meta_desc);

        // Note: We intentionally do NOT set rank_math_schema_Article here.
        // Rank Math's JS expects a very specific internal format for schema data.
        // Setting it with a custom structure causes:
        //   TypeError: Cannot read properties of undefined (reading 'isPrimary')
        // By not setting it, Rank Math auto-generates a valid Article schema from
        // the title, description, and other meta we've already set above.

        // Advanced robots
        update_post_meta($post_id, 'rank_math_advanced_robots', array(
            'max-snippet' => '-1',
            'max-video-preview' => '-1',
            'max-image-preview' => 'large',
        ));
    }
}

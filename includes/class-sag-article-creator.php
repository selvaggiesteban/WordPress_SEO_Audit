<?php
/**
 * Article Creator - Orchestrates the full article creation workflow DIRECTLY.
 */

if (!defined('ABSPATH'))
    exit;

class SAG_Article_Creator
{

    private $api;
    private $image_handler;
    private $seo_integration;
    private $elementor;

    public function __construct()
    {
        $this->api = new SAG_API_Client();
        $this->image_handler = new SAG_Image_Handler();
        $this->seo_integration = new SAG_SEO_Integration();
        $this->elementor = new SAG_Elementor();
    }

    /**
     * Generate and create a full article post.
     */
    public function generate($params)
    {
        if (!$this->api->is_configured()) {
            return array('success' => false, 'message' => __('Please configure your Gemini API Key in Settings', 'seo-article-generator'));
        }

        $focus_keyword = $params['focus_keyword'] ?? '';
        if (empty($focus_keyword)) {
            return array('success' => false, 'message' => __('Focus keyword is required', 'seo-article-generator'));
        }

        // 1. Generate Outline/Structure
        $outline_prompt = $this->build_outline_prompt($params);
        $outline_res = $this->api->generate_content('gemini-1.5-flash', $outline_prompt, true);
        if (!$outline_res['success']) return $outline_res;
        
        $outline = json_decode($outline_res['text'], true);
        if (!$outline) return array('success' => false, 'message' => __('Failed to parse article structure', 'seo-article-generator'));

        // 2. Generate Full Content based on Outline
        $content_prompt = $this->build_content_prompt($params, $outline);
        $content_res = $this->api->generate_content('gemini-1.5-pro', $content_prompt);
        if (!$content_res['success']) return $content_res;
        
        $html_content = $content_res['text'];

        // 3. Generate SEO Metadata
        $seo_prompt = $this->build_seo_prompt($params, $html_content);
        $seo_res = $this->api->generate_content('gemini-1.5-flash', $seo_prompt, true);
        $seo_data = $seo_res['success'] ? json_decode($seo_res['text'], true) : array();

        // 4. Generate AI Images if requested
        $images = array();
        if ($params['generate_images'] ?? true) {
            $num_images = intval($params['num_images'] ?? 2);
            for ($i = 1; $i <= $num_images; $i++) {
                $img_prompt = "High quality professional photography for an article about '$focus_keyword', style: clean, modern, relevant to '$focus_keyword'";
                $img_res = $this->api->generate_image($img_prompt);
                if ($img_res['success']) {
                    $images[] = array(
                        'position' => 'content_' . $i,
                        'image_data' => $img_res['image_data'],
                        'prompt' => $img_prompt
                    );
                }
            }
        }
        
        if (($params['generate_featured'] ?? true) && empty($params['featured_image_id'])) {
            $f_prompt = "Stunning featured image for an article titled '{$outline['title']}', focus on '$focus_keyword', cinematic lighting, high resolution";
            $f_res = $this->api->generate_image($f_prompt);
            if ($f_res['success']) {
                $images[] = array(
                    'position' => 'featured',
                    'image_data' => $f_res['image_data'],
                    'prompt' => $f_prompt
                );
            }
        }

        // 5. Create the Post in WordPress
        return $this->finalize_post($params, $outline, $html_content, $seo_data, $images);
    }

    private function build_outline_prompt($params) {
        return "Create a detailed SEO-optimized article outline for the keyword '{$params['focus_keyword']}'. 
                Language: {$params['language']}. 
                Tone: {$params['tone']}. 
                Article Type: {$params['article_type']}.
                Target words: {$params['target_words']}.
                Return ONLY a JSON object with: 'title', 'slug', 'sections' (array of objects with 'heading', 'points', 'is_h2').";
    }

    private function build_content_prompt($params, $outline) {
        $sections_json = wp_json_encode($outline['sections']);
        return "Write a comprehensive, SEO-optimized article in HTML format based on this outline: $sections_json.
                Focus keyword: '{$params['focus_keyword']}'.
                Secondary keywords: '{$params['secondary_keywords']}'.
                Tone: '{$params['tone']}'.
                Audience: '{$params['audience']}'.
                Target words: '{$params['target_words']}'.
                Instructions: Use <h2> and <h3> for subheadings. Include a brief introduction and a conclusion. 
                Do NOT include the main <h1> title (it will be added by WordPress).
                Internal links to consider: " . wp_json_encode($this->get_internal_link_candidates($params['focus_keyword'])) . ".
                IMPORTANT: Return ONLY the HTML content.";
    }

    private function build_seo_prompt($params, $content) {
        return "Analyze this article content and provide SEO metadata.
                Content snippet: " . mb_substr(wp_strip_all_tags($content), 0, 1000) . "
                Return ONLY a JSON object with: 'meta_title' (max 60 chars), 'meta_description' (max 160 chars).";
    }

    private function finalize_post($params, $outline, $html_content, $seo_data, $ai_images) {
        $post_data = array(
            'post_title'   => $outline['title'],
            'post_content' => $html_content,
            'post_status'  => $params['post_status'] ?? 'draft',
            'post_author'  => $params['post_author'] ?? get_current_user_id(),
            'post_name'    => $outline['slug'],
            'post_type'    => 'post',
            'post_category'=> array($params['post_category'] ?? 0)
        );

        $post_id = wp_insert_post($post_data);
        if (is_wp_error($post_id)) return array('success' => false, 'message' => $post_id->get_error_message());

        // Process images
        $processed_images = array();
        foreach ($ai_images as $img) {
            $filename = sanitize_title($outline['title']) . '-' . $img['position'] . '.jpg';
            $attach = $this->image_handler->save_base64_image($img['image_data'], $filename, $params['focus_keyword'], $post_id);
            if ($attach) {
                $attach['position'] = $img['position'];
                $processed_images[] = $attach;
                if ($img['position'] === 'featured') {
                    set_post_thumbnail($post_id, $attach['attachment_id']);
                } else {
                    // Insert image into content placeholder logic could go here
                }
            }
        }

        // SEO Integration
        $full_seo = array_merge(array(
            'meta_title' => $outline['title'],
            'meta_description' => '',
            'focus_keyword' => $params['focus_keyword'],
            'slug' => $outline['slug']
        ), $seo_data);
        $this->seo_integration->fill_seo_fields($post_id, $full_seo);

        return array(
            'success' => true,
            'post_id' => $post_id,
            'edit_url' => get_edit_post_link($post_id, 'raw'),
            'view_url' => get_permalink($post_id),
            'message' => sprintf(__('Article "%s" created successfully!', 'seo-article-generator'), $outline['title'])
        );
    }

    private function get_internal_link_candidates($kw) {
        $posts = get_posts(array('s' => $kw, 'posts_per_page' => 5, 'post_status' => 'publish'));
        $candidates = array();
        foreach ($posts as $p) $candidates[] = array('title' => $p->post_title, 'url' => get_permalink($p->ID));
        return $candidates;
    }
}

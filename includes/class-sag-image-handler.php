<?php
/**
 * Image Handler - Manages image upload, AI generation, WebP conversion, and media library.
 */

if (!defined('ABSPATH'))
    exit;

class SAG_Image_Handler
{

    private $api;
    private $converter;

    public function __construct()
    {
        $this->api = new SAG_API_Client();
        $this->converter = new SAG_WebP_Converter();
    }

    /**
     * Process AI-generated images from the API response and add to media library.
     * Returns array of image data with WordPress attachment IDs and URLs.
     */
    public function process_ai_images($images, $post_id, $focus_keyword, $secondary_keywords = array())
    {
        $processed = array();

        foreach ($images as $image) {
            $result = $this->save_base64_image(
                $image['image_base64'],
                $image['filename'] ?? 'ai-generated-image.webp',
                $image['alt_text'] ?? $focus_keyword,
                $post_id
            );

            if ($result) {
                $result['position'] = $image['position'] ?? 'content_1';
                $processed[] = $result;
            }
        }

        return $processed;
    }

    /**
     * Save a base64-encoded image to the media library
     */
    public function save_base64_image($base64_data, $filename, $alt_text, $post_id = 0)
    {
        // Decode base64
        $image_data = base64_decode($base64_data);
        if (empty($image_data)) {
            return false;
        }

        // Ensure .webp extension
        if (!preg_match('/\.webp$/i', $filename)) {
            $filename = preg_replace('/\.[a-zA-Z]+$/', '.webp', $filename);
            if (!preg_match('/\.webp$/i', $filename)) {
                $filename .= '.webp';
            }
        }

        // Save to temp file
        $temp_file = wp_tempnam($filename);
        file_put_contents($temp_file, $image_data);

        // Prepare file array for wp_handle_sideload
        $file = array(
            'name' => $filename,
            'type' => 'image/webp',
            'tmp_name' => $temp_file,
            'error' => 0,
            'size' => strlen($image_data),
        );

        // Upload to media library
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');

        // Allow WebP uploads
        add_filter('upload_mimes', array($this, 'allow_webp'));

        $uploaded = wp_handle_sideload($file, array(
            'test_form' => false,
            'mimes' => array('webp' => 'image/webp'),
        ));

        remove_filter('upload_mimes', array($this, 'allow_webp'));

        if (isset($uploaded['error'])) {
            @unlink($temp_file);
            return false;
        }

        // Create attachment
        $attachment = array(
            'post_mime_type' => 'image/webp',
            'post_title' => sanitize_file_name(pathinfo($filename, PATHINFO_FILENAME)),
            'post_content' => '',
            'post_status' => 'inherit',
        );

        $attach_id = wp_insert_attachment($attachment, $uploaded['file'], $post_id);

        if (is_wp_error($attach_id)) {
            return false;
        }

        // Generate metadata
        $attach_data = wp_generate_attachment_metadata($attach_id, $uploaded['file']);
        wp_update_attachment_metadata($attach_id, $attach_data);

        // Set alt text
        update_post_meta($attach_id, '_wp_attachment_image_alt', $alt_text);

        return array(
            'attachment_id' => $attach_id,
            'url' => wp_get_attachment_url($attach_id),
            'alt_text' => $alt_text,
            'filename' => $filename,
        );
    }

    /**
     * Optimize a user-uploaded image (convert to WebP + set alt text)
     */
    public function optimize_uploaded_image($file, $focus_keyword, $secondary_keywords, $position)
    {
        if (empty($file['tmp_name'])) {
            return array('success' => false, 'error' => 'No file provided');
        }

        // Try local WebP conversion first
        $webp_data = $this->converter->convert($file['tmp_name']);

        if ($webp_data) {
            // Generate alt text locally
            $sec_kws = array_filter(array_map('trim', explode(',', $secondary_keywords)));
            $alt_text = $this->generate_alt_text($focus_keyword, $sec_kws, $position);

            // Generate filename
            $base_name = sanitize_title($focus_keyword ?: 'image');
            $filename = $base_name . '-' . $position . '.webp';

            return array(
                'success' => true,
                'image_data' => base64_encode($webp_data),
                'filename' => $filename,
                'alt_text' => $alt_text,
                'method' => 'local',
            );
        }

        // Fallback: send to Cloud Run API for optimization
        $result = $this->api->optimize_image(
            $file['tmp_name'],
            $focus_keyword,
            $secondary_keywords,
            $position
        );

        if (!empty($result['success'])) {
            $result['method'] = 'api';
        }

        return $result;
    }

    /**
     * Set featured image for a post
     */
    public function set_featured_image($post_id, $attachment_id)
    {
        set_post_thumbnail($post_id, $attachment_id);
    }

    /**
     * Insert image into post content at the specified position
     */
    public function insert_image_in_content($content, $attachment_id, $alt_text, $position_index = 1)
    {
        $image_url = wp_get_attachment_url($attachment_id);
        if (!$image_url)
            return $content;

        $img_html = sprintf(
            '<figure class="wp-block-image size-large"><img src="%s" alt="%s" class="wp-image-%d" loading="lazy" /></figure>',
            esc_url($image_url),
            esc_attr($alt_text),
            $attachment_id
        );

        // Replace placeholder or insert after Nth paragraph
        $placeholder = '<div class="sag-image-placeholder" data-position="' . $position_index . '">';
        if (strpos($content, $placeholder) !== false) {
            // Replace the placeholder div
            $content = preg_replace(
                '/<div class="sag-image-placeholder" data-position="' . $position_index . '">[^<]*<\/div>/',
                $img_html,
                $content,
                1
            );
        } else {
            // Insert after approximately the Nth third of the content
            $paragraphs = explode('</p>', $content);
            $total = count($paragraphs);
            $insert_after = max(1, intval($total * $position_index / 3));

            $new_content = '';
            foreach ($paragraphs as $i => $p) {
                $new_content .= $p;
                if ($i < $total - 1) {
                    $new_content .= '</p>';
                }
                if ($i === $insert_after - 1) {
                    $new_content .= "\n" . $img_html . "\n";
                }
            }
            $content = $new_content;
        }

        return $content;
    }

    /**
     * Generate alt text based on keywords
     */
    private function generate_alt_text($focus_keyword, $secondary_keywords, $position)
    {
        if ($position === 'featured') {
            return $focus_keyword;
        }
        $idx = intval(str_replace('content_', '', $position)) - 1;
        if (isset($secondary_keywords[$idx]) && !empty($secondary_keywords[$idx])) {
            return $secondary_keywords[$idx];
        }
        return $focus_keyword;
    }

    /**
     * Allow WebP uploads filter
     */
    public function allow_webp($mimes)
    {
        $mimes['webp'] = 'image/webp';
        return $mimes;
    }
}

<?php
/**
 * API Client - Communicates DIRECTLY with Google Gemini API (Stable v1).
 */

if (!defined('ABSPATH'))
    exit;

class SAG_API_Client
{

    private $api_key;
    private $base_url = 'https://generativelanguage.googleapis.com/v1/models/';
    private $beta_url = 'https://generativelanguage.googleapis.com/v1beta/models/';
    private $timeout = 180;

    public function __construct()
    {
        $this->api_key = get_option('sag_gemini_api_key', '');
    }

    /**
     * Check if API key is configured
     */
    public function is_configured()
    {
        return !empty($this->api_key);
    }

    /**
     * Call Gemini generateContent (using stable v1 by default)
     */
    public function generate_content($model, $prompt, $is_json = false)
    {
        if (!$this->is_configured()) {
            return array('success' => false, 'error' => __('API Key not configured in Settings', 'seo-article-generator'));
        }

        // Use v1beta for JSON mode if v1 fails, or just use v1beta for everything to be safe with new models
        // However, the error suggests v1beta is the problem, so let's use v1 for text.
        $url = $this->base_url . $model . ':generateContent?key=' . $this->api_key;

        $body = array(
            'contents' => array(
                array(
                    'parts' => array(
                        array('text' => $prompt)
                    )
                )
            ),
            'generationConfig' => array(
                'temperature' => 0.7,
                'maxOutputTokens' => 8192,
            )
        );

        if ($is_json) {
            $body['generationConfig']['responseMimeType'] = 'application/json';
        }

        $response = wp_remote_post($url, array(
            'timeout' => $this->timeout,
            'headers' => array('Content-Type' => 'application/json'),
            'body' => wp_json_encode($body),
        ));

        $result = $this->process_response($response);

        // Fallback to v1beta if v1 is not supported for this specific model/region
        if (!$result['success'] && strpos($result['error'], '404') !== false) {
            $url = $this->beta_url . $model . ':generateContent?key=' . $this->api_key;
            $response = wp_remote_post($url, array(
                'timeout' => $this->timeout,
                'headers' => array('Content-Type' => 'application/json'),
                'body' => wp_json_encode($body),
            ));
            $result = $this->process_response($response);
        }

        return $result;
    }

    /**
     * Call Gemini for Image Generation (Imagen 3)
     */
    public function generate_image($prompt)
    {
        if (!$this->is_configured()) {
            return array('success' => false, 'error' => __('API Key not configured', 'seo-article-generator'));
        }

        // Imagen 3 usually requires v1beta and the :predict method
        $url = $this->beta_url . 'imagen-3.0-generate-001:predict?key=' . $this->api_key;

        $body = array(
            'instances' => array(
                array('prompt' => $prompt)
            ),
            'parameters' => array(
                'sampleCount' => 1,
            )
        );

        $response = wp_remote_post($url, array(
            'timeout' => 60,
            'headers' => array('Content-Type' => 'application/json'),
            'body' => wp_json_encode($body),
        ));

        $result = $this->process_response($response);
        
        if ($result['success'] && isset($result['predictions'][0]['bytesBase64Encoded'])) {
            return array(
                'success' => true,
                'image_data' => $result['predictions'][0]['bytesBase64Encoded']
            );
        }

        // If Imagen fails, don't break the whole process
        return array('success' => false, 'error' => $result['error'] ?? 'Imagen 3 not available');
    }

    private function process_response($response)
    {
        if (is_wp_error($response)) {
            return array('success' => false, 'error' => $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $decoded = json_decode($body, true);

        if ($code >= 400) {
            $msg = $decoded['error']['message'] ?? "API Error (HTTP $code)";
            return array('success' => false, 'error' => $msg);
        }

        if (isset($decoded['candidates'][0]['content']['parts'][0]['text'])) {
            return array(
                'success' => true, 
                'text' => $decoded['candidates'][0]['content']['parts'][0]['text']
            );
        }

        return array_merge(array('success' => true), $decoded ?: array());
    }
}
